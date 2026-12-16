# Shared Translations in Editmode

The editmode of a document shows which texts come from shared translations. The button
"Highlight shared translations" in the left toolbar of the edit tab frames each of them.
Hovering a frame shows the translation key, clicking it opens the translation editor
filtered by that key. Without the `translations` permission, a click shows the key only.

Texts in attributes (`placeholder`, `title`, `alt`, `aria-label` and the `value` of buttons)
get a dashed frame on their element.

The button is disabled when the document renders no shared translation.

## How It Works

The page output is not changed. During an editmode request, the admin bundle decorates the
`translator` service and records every key it translates in a shared translation domain,
together with the rendered text (`SharedTranslationUsageRecordingTranslator`). The
`admin` domain is not recorded. The recorded usages are added to the editmode page as JSON
(`<script type="application/json" id="opendxp_shared_translation_usages">`).

In the browser, `opendxp.document.edit.sharedTranslationHighlighter` searches the visible
text of the page for these rendered texts and draws frames above the matches.

- A match has to start and end at a word boundary, so `Home` is not found in `Homeoffice`.
- Where translations overlap, the longer one wins.
- A translation that contains HTML is found when it is printed raw or escaped.
- Texts inside editables that hold user input (input, textarea, wysiwyg, link, …) and the
  editmode UI are not searched.

## Limitations

- The search compares texts. A text that equals a shared translation by chance is framed too,
  and a translation changed by a filter (e.g. `|upper`, `|slice`) is not found.
- Translations rendered by a request of their own after the page has loaded (e.g. a newly
  added areabrick) are found after the next reload of the editmode.
- A link opens the translation editor of the translation's domain. Translations from
  translation files only exist in the editor once they are saved as shared translations.
