/**
 * OpenDXP
 *
 * This source file is licensed under the GNU General Public License version 3 (GPLv3).
 *
 * Full copyright and license information is available in
 * LICENSE.md which is distributed with this source code.
 *
 * @copyright  Copyright (c) OpenDXP (https://www.opendxp.ch)
 * @license    https://www.gnu.org/licenses/gpl-3.0.html  GNU General Public License version 3 (GPLv3)
 */

opendxp.registerNS("opendxp.document.edit.sharedTranslationHighlighter");
/**
 * Highlights the shared translations rendered on the document in editmode and opens them in the
 * translation editor on click. The document markup is not modified, the highlights are overlays.
 *
 * @private
 */
opendxp.document.edit.sharedTranslationHighlighter = Class.create({

    usagesScriptElementId: "opendxp_shared_translation_usages",

    // content entered by editors and the editmode UI must not be matched against translations
    excludedElementsSelector: "script, style, noscript, template, textarea, select, iframe, "
        + ".opendxp_editable_input, .opendxp_editable_textarea, .opendxp_editable_wysiwyg, "
        + ".opendxp_editable_numeric, .opendxp_editable_date, .opendxp_editable_link, "
        + ".opendxp_editable_select, .opendxp_editable_multiselect, .opendxp_editable_table, "
        + ".opendxp_area_buttons, .x-component, .x-layer, .x-mask, .opendxp_shared_translation_highlights",

    highlightedAttributes: ["placeholder", "title", "alt", "aria-label", "value"],

    blockDisplayValues: ["block", "flex", "grid", "list-item", "table", "table-cell", "table-row", "flow-root"],

    initialize: function (usages) {
        this.active = false;
        this.highlightContainer = null;
        this.resizeObserver = null;
        this.redrawTimeout = null;
        this.searchTerms = this.buildSearchTerms(usages);
    },

    hasUsages: function () {
        return this.searchTerms.length > 0;
    },

    isActive: function () {
        return this.active;
    },

    setActive: function (active) {
        if (this.active === active) {
            return;
        }

        this.active = active;

        if (active) {
            this.draw();
            this.resizeObserver = new ResizeObserver(this.scheduleRedraw.bind(this));
            this.resizeObserver.observe(document.body);
        } else {
            this.resizeObserver.disconnect();
            this.resizeObserver = null;
            this.removeHighlights();
        }
    },

    scheduleRedraw: function () {
        window.clearTimeout(this.redrawTimeout);
        this.redrawTimeout = window.setTimeout(function () {
            if (this.active) {
                this.draw();
            }
        }.bind(this), 150);
    },

    /**
     * One search term per distinct rendered text. Longer terms first, so a translation containing
     * another translation is highlighted as a whole.
     */
    buildSearchTerms: function (usages) {
        const termsByText = new Map();

        usages.forEach(function (usage) {
            usage.translations.forEach(function (translation) {
                // the translation may be printed raw (as HTML) or escaped (as text)
                [this.htmlToText(translation), this.normalizeWhitespace(translation)].forEach(function (text) {
                    if (text === "") {
                        return;
                    }

                    const term = termsByText.get(text) ?? {text: text, usages: []};
                    if (!term.usages.includes(usage)) {
                        term.usages.push(usage);
                    }
                    termsByText.set(text, term);
                });
            }.bind(this));
        }.bind(this));

        return Array.from(termsByText.values()).sort(function (termA, termB) {
            return termB.text.length - termA.text.length;
        });
    },

    htmlToText: function (html) {
        const template = document.createElement("template");
        template.innerHTML = html;

        return this.normalizeWhitespace(template.content.textContent);
    },

    normalizeWhitespace: function (text) {
        return text.replace(/\s+/g, " ").trim();
    },

    draw: function () {
        this.removeHighlights();

        this.highlightContainer = document.createElement("div");
        this.highlightContainer.className = "opendxp_shared_translation_highlights";

        this.findTextMatches().forEach(function (match) {
            this.addHighlight(match.range.getClientRects(), match.term, false);
        }.bind(this));

        this.findAttributeMatches().forEach(function (match) {
            this.addHighlight([match.element.getBoundingClientRect()], match.term, match.attributeName);
        }.bind(this));

        document.body.appendChild(this.highlightContainer);
    },

    removeHighlights: function () {
        if (this.highlightContainer) {
            this.highlightContainer.remove();
            this.highlightContainer = null;
        }
    },

    /**
     * Concatenates the visible text of the document, so translations spanning several text nodes
     * (e.g. translations containing HTML) are found as well.
     */
    collectText: function () {
        const segments = [];
        let text = "";
        let previousBlockElement = null;
        const blockElementCache = new Map();

        const walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT, {
            acceptNode: function (node) {
                const parent = node.parentElement;
                if (!parent || parent.closest(this.excludedElementsSelector)) {
                    return NodeFilter.FILTER_REJECT;
                }

                return NodeFilter.FILTER_ACCEPT;
            }.bind(this)
        });

        while (walker.nextNode()) {
            const node = walker.currentNode;
            const blockElement = this.getBlockElement(node.parentElement, blockElementCache);

            // text of different blocks must not be matched as one sentence
            if (previousBlockElement !== null && blockElement !== previousBlockElement && text !== "" && !text.endsWith(" ")) {
                text += " ";
                segments.push({node: null, textStart: text.length - 1, textEnd: text.length});
            }
            previousBlockElement = blockElement;

            const nodeValue = node.nodeValue;
            for (let offset = 0; offset < nodeValue.length; offset++) {
                const character = /\s/.test(nodeValue[offset]) ? " " : nodeValue[offset];
                if (character === " " && (text === "" || text.endsWith(" "))) {
                    continue;
                }

                text += character;
                segments.push({node: node, offset: offset});
            }
        }

        return {text: text, segments: segments};
    },

    getBlockElement: function (element, blockElementCache) {
        if (!element || element === document.body) {
            return document.body;
        }

        if (!blockElementCache.has(element)) {
            const isBlock = this.blockDisplayValues.includes(window.getComputedStyle(element).display);
            blockElementCache.set(element, isBlock ? element : this.getBlockElement(element.parentElement, blockElementCache));
        }

        return blockElementCache.get(element);
    },

    findTextMatches: function () {
        const collectedText = this.collectText();
        const text = collectedText.text;
        const segments = collectedText.segments;
        const claimed = new Uint8Array(text.length);
        const matches = [];

        this.searchTerms.forEach(function (term) {
            let start = text.indexOf(term.text);

            while (start !== -1) {
                const end = start + term.text.length;

                if (this.isWordBoundary(text, start, end) && !claimed.subarray(start, end).includes(1)) {
                    claimed.fill(1, start, end);

                    const startSegment = segments[start];
                    const endSegment = segments[end - 1];
                    if (startSegment.node && endSegment.node) {
                        const range = document.createRange();
                        range.setStart(startSegment.node, startSegment.offset);
                        range.setEnd(endSegment.node, endSegment.offset + 1);
                        matches.push({range: range, term: term});
                    }
                }

                start = text.indexOf(term.text, start + 1);
            }
        }.bind(this));

        return matches;
    },

    isWordBoundary: function (text, start, end) {
        const isWordCharacter = function (character) {
            return character !== undefined && /[\p{L}\p{N}_]/u.test(character);
        };

        return !(isWordCharacter(text[start - 1]) && isWordCharacter(text[start]))
            && !(isWordCharacter(text[end - 1]) && isWordCharacter(text[end]));
    },

    findAttributeMatches: function () {
        const termsByText = new Map(this.searchTerms.map(function (term) {
            return [term.text, term];
        }));
        const matches = [];

        const selector = this.highlightedAttributes.map(function (attributeName) {
            return "[" + attributeName + "]";
        }).join(", ");

        document.body.querySelectorAll(selector).forEach(function (element) {
            if (element.closest(this.excludedElementsSelector)) {
                return;
            }

            this.highlightedAttributes.forEach(function (attributeName) {
                // the value attribute is only visible text on buttons
                if (attributeName === "value" && !element.matches("input[type=submit], input[type=button], input[type=reset]")) {
                    return;
                }

                const attributeValue = element.getAttribute(attributeName);
                const term = attributeValue === null ? undefined : termsByText.get(this.normalizeWhitespace(attributeValue));
                if (term) {
                    matches.push({element: element, attributeName: attributeName, term: term});
                }
            }.bind(this));
        }.bind(this));

        return matches;
    },

    addHighlight: function (clientRects, term, attributeName) {
        const keys = term.usages.map(function (usage) {
            return usage.key;
        });
        let tooltip = t("shared_translation") + ": " + keys.join(", ");
        if (attributeName) {
            tooltip += " (" + attributeName + ")";
        }

        Array.from(clientRects).forEach(function (rect) {
            if (rect.width === 0 || rect.height === 0) {
                return;
            }

            const highlight = document.createElement("div");
            highlight.className = "opendxp_shared_translation_highlight";
            if (attributeName) {
                highlight.classList.add("opendxp_shared_translation_highlight_attribute");
            }
            highlight.title = tooltip;
            highlight.style.left = (rect.left + window.scrollX) + "px";
            highlight.style.top = (rect.top + window.scrollY) + "px";
            highlight.style.width = rect.width + "px";
            highlight.style.height = rect.height + "px";

            highlight.addEventListener("click", function (event) {
                event.preventDefault();
                event.stopPropagation();
                this.openInTranslationEditor(term.usages[0]);
            }.bind(this));

            this.highlightContainer.appendChild(highlight);
        }.bind(this));
    },

    openInTranslationEditor: function (usage) {
        const user = opendxp.globalmanager.get("user");
        if (!user.isAllowed("translations")) {
            opendxp.helpers.showNotification(t("shared_translation"), usage.key, "info");
            return;
        }

        // a key translated in a file only is added as a new row, to override it
        parent.opendxp.layout.toolbar.prototype.editTranslations(usage.domain, usage.key, usage.key);
    }
});

Ext.onReady(function () {
    if (typeof editWindow !== "object" || !editWindow || typeof editWindow.onSharedTranslationHighlighterReady !== "function") {
        return;
    }

    const usagesScriptElement = document.getElementById(
        opendxp.document.edit.sharedTranslationHighlighter.prototype.usagesScriptElementId
    );
    const usages = usagesScriptElement ? JSON.parse(usagesScriptElement.textContent) : [];

    window.sharedTranslationHighlighter = new opendxp.document.edit.sharedTranslationHighlighter(usages);
    editWindow.onSharedTranslationHighlighterReady(window.sharedTranslationHighlighter);
});
