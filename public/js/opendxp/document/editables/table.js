/**
 * OpenDXP
 *
 * This source file is licensed under the GNU General Public License version 3 (GPLv3).
 *
 * Full copyright and license information is available in
 * LICENSE.md which is distributed with this source code.
 *
 * @copyright  Copyright (c) Pimcore GmbH (https://pimcore.com)
 * @copyright  Modification Copyright (c) OpenDXP (https://www.opendxp.ch)
 * @license    https://www.gnu.org/licenses/gpl-3.0.html  GNU General Public License version 3 (GPLv3)
 */

opendxp.registerNS("opendxp.document.editables.table");
/**
 * @private
 */
opendxp.document.editables.table = Class.create(opendxp.document.editable, {

    tooltipDelay: 250,
    doubleClickDelay: 250,

    initialize: function($super, id, name, config, data, inherited) {
        $super(id, name, config, data, inherited);

        this.tableOptionDefinitions = config.tableOptions || {};
        this.rowOptionDefinitions = config.rowOptions || {};
        this.columnOptionDefinitions = config.columnOptions || {};
        this.tableOptions = {};

        let rows = data;
        let rowOptions = [];
        let columnOptions = [];
        if (data && !Array.isArray(data)) {
            rows = data.data;
            rowOptions = data.rowOptions || [];
            columnOptions = data.columnOptions || [];
            this.tableOptions = Object.assign({}, data.tableOptions);
        }

        if (!rows || rows.length === 0) {
            rows = [
                [" "]
            ];
            if (config.defaults) {
                if (config.defaults.cols) {
                    for (let i = 0; i < (config.defaults.cols - 1); i++) {
                        rows[0].push(" ");
                    }
                }
                if (config.defaults.rows) {
                    for (let i = 0; i < (config.defaults.rows - 1); i++) {
                        rows.push(rows[0]);
                    }
                }
                if (config.defaults.data) {
                    rows = config.defaults.data;
                }
            }
        }

        delete config["height"];
        delete config["tableOptions"];
        delete config["rowOptions"];
        delete config["columnOptions"];

        this.config = config;

        this.initStore(rows, rowOptions, columnOptions);
    },

    refreshStoreGrid: function (rows, rowOptions, columnOptions) {
        this.initStore(rows, rowOptions, columnOptions);
        this.render();
    },

    render: function() {
        if (this.grid) {
            this.grid.destroy();
        }
        this.setupWrapper();
        this.clearSelectionState();

        var columns = [];

        if (this.store.getCount() > 0) {
            if (this.hasDefinitions(this.rowOptionDefinitions)) {
                columns.push({
                    cls: "opendxp_editable_table_corner",
                    tdCls: "opendxp_editable_table_handle",
                    width: 20,
                    renderer: this.renderRowHandle.bind(this),
                    menuDisabled: true,
                    hideable: false,
                    sortable: false,
                    draggable: false,
                    resizable: false
                });
            }

            for (var i = 0; i < this.columnCount; i++) {
                columns.push({
                    dataIndex: "col_" + i,
                    cls: this.getColumnHeaderClass(i),
                    editor: new Ext.form.TextField({
                        allowBlank: true
                    }),
                    renderer: this.renderCell.bind(this, i),
                    menuDisabled: true,
                    hideable: false,
                    sortable: false,
                    draggable: false,
                    listeners: {
                        afterrender: this.updateColumnHandleTooltip.bind(this)
                    }
                });
            }
        }

        this.cellEditing = Ext.create('Ext.grid.plugin.CellEditing', {
            clicksToEdit: 1,
            listeners: {
                beforeedit: this.onBeforeEdit.bind(this)
            }
        });

        this.deleteColumnButton = Ext.create("Ext.button.Button", {
            iconCls: "opendxp_icon_table_col opendxp_icon_overlay_delete",
            disabled: true,
            handler: this.deleteColumn.bind(this)
        });
        this.deleteRowButton = Ext.create("Ext.button.Button", {
            iconCls: "opendxp_icon_table_row opendxp_icon_overlay_delete",
            disabled: true,
            handler: this.deleteRow.bind(this)
        });
        this.rowOptionsButton = Ext.create("Ext.button.Button", {
            iconCls: "opendxp_icon_table_row opendxp_icon_overlay_edit",
            tooltip: this.createButtonTooltip("table_row_options"),
            disabled: true,
            hidden: !this.hasDefinitions(this.rowOptionDefinitions),
            handler: function () {
                this.openRowOptions(this.selectedRecord);
            }.bind(this)
        });

        this.columnOptionsButton = Ext.create("Ext.button.Button", {
            iconCls: "opendxp_icon_table_col opendxp_icon_overlay_edit",
            tooltip: this.createButtonTooltip("table_column_options"),
            disabled: true,
            hidden: !this.hasDefinitions(this.columnOptionDefinitions),
            handler: function () {
                this.openColumnOptions(this.selectedColumn);
            }.bind(this)
        });

        let tbar = [
            {
                iconCls: "opendxp_icon_table_col opendxp_icon_overlay_add",
                handler: this.addColumn.bind(this)
            },
            this.deleteColumnButton,
            {
                iconCls: "opendxp_icon_table_row opendxp_icon_overlay_add",
                handler: this.addRow.bind(this)
            },
            this.deleteRowButton,
            {
                iconCls: "opendxp_icon_empty",
                handler: function () {
                    this.tableOptions = {};
                    this.refreshStoreGrid([[" "]], [], []);
                }.bind(this)
            },
            this.rowOptionsButton,
            this.columnOptionsButton
        ];

        if (this.hasDefinitions(this.tableOptionDefinitions)) {
            tbar.push({
                iconCls: "opendxp_icon_settings",
                tooltip: this.createButtonTooltip("table_options"),
                handler: this.openTableOptions.bind(this)
            });
        }

        let gridConfig = array_merge(this.config, {
            name: this.id + "_editable",
            store: this.store,
            border: true,
            columns:columns,
            stripeRows: true,
            columnLines: true,
            hideHeaders: !this.hasDefinitions(this.columnOptionDefinitions),
            selModel: Ext.create('Ext.selection.CellModel', {
                listeners: {
                    select: this.onCellSelect.bind(this)
                }
            }),
            manageHeight: false,
            plugins: [
                this.cellEditing
            ],
            viewConfig: {
                getRowClass: this.getRowClass.bind(this)
            },
            listeners: {
                cellclick: this.onCellClick.bind(this),
                headerclick: this.onHeaderClick.bind(this),
                cellcontextmenu: this.onCellContextMenu.bind(this),
                headercontextmenu: this.onHeaderContextMenu.bind(this)
            },
            tbar: tbar
        });

        this.grid = Ext.create('Ext.grid.Panel', gridConfig);
        this.grid.render(this.id);
        this.grid.getView().getNavigationModel().on("navigate", this.onNavigate, this);

        // capture phase, so editables that stop the event still end the selection
        this.documentMouseDownListener = this.onDocumentMouseDown.bind(this);
        document.addEventListener("mousedown", this.documentMouseDownListener, true);
        this.grid.on("destroy", this.stopSelectionHandling, this);
    },

    renderRowHandle: function (value, metaData, record) {
        let tooltip = this.withOptionSummary(t("table_select_row"), this.rowOptionDefinitions, record.get("_options") || {});
        // encoded twice, as attribute and as the html content of the tooltip
        metaData.tdAttr = 'data-qtip="' + Ext.String.htmlEncode(Ext.String.htmlEncode(tooltip)) + '" data-qshowDelay="' + this.tooltipDelay + '"';

        return "";
    },

    updateColumnHandleTooltip: function (column) {
        if (!this.hasDefinitions(this.columnOptionDefinitions)) {
            return;
        }

        let options = this.columnOptions[this.getColumnIndex(column)];
        let tooltip = this.withOptionSummary(t("table_select_column"), this.columnOptionDefinitions, options);
        column.titleEl.dom.setAttribute("data-qtip", Ext.String.htmlEncode(tooltip));
        column.titleEl.dom.setAttribute("data-qshowDelay", this.tooltipDelay);
    },

    createButtonTooltip: function (translationKey) {
        return {
            text: t(translationKey),
            showDelay: this.tooltipDelay,
            autoHide: true
        };
    },

    withOptionSummary: function (text, definitions, options) {
        let summary = Object.keys(options).filter(function (key) {
            return definitions[key];
        }).map(function (key) {
            let definition = definitions[key];
            let label = t(definition.label);

            if (definition.type === "select") {
                let choice = this.getChoices(definition).find(function (item) {
                    return item[0] === options[key];
                });

                return label + ": " + (choice ? choice[1] : options[key]);
            }

            return definition.type === "input" ? label + ": " + options[key] : label;
        }.bind(this));

        return summary.length > 0 ? text + " (" + summary.join(", ") + ")" : text;
    },

    renderCell: function (columnIndex, value, metaData) {
        if (this.selectionMode === "column" && this.selectedColumn === columnIndex) {
            metaData.tdCls = "opendxp_editable_table_selected";
        }

        return Ext.String.htmlEncode(value);
    },

    getColumnHeaderClass: function (columnIndex) {
        return this.hasOfferedOptions(this.columnOptions[columnIndex], this.columnOptionDefinitions) ? "opendxp_editable_table_column_with_options" : "";
    },

    getColumnIndex: function (column) {
        let match = /^col_(\d+)$/.exec(column && column.dataIndex || "");

        return match ? parseInt(match[1], 10) : null;
    },

    onCellSelect: function (selectionModel, record, rowIndex, columnIndex) {
        let column = this.grid.getVisibleColumnManager().getHeaderAtIndex(columnIndex);
        let dataColumnIndex = this.getColumnIndex(column);

        if (dataColumnIndex === null) {
            return;
        }

        this.setSelection("cell", record, dataColumnIndex);
    },

    // editing moves to other cells by keyboard as well, without a selection event
    onBeforeEdit: function (editor, context) {
        this.setSelection("cell", context.record, this.getColumnIndex(context.column));
    },

    onNavigate: function (event) {
        let isKeyboard = event.keyEvent && event.keyEvent.type === "keydown";

        if (isKeyboard && event.record && this.getColumnIndex(event.column) === null) {
            this.setSelection("row", event.record, null);
        }
    },

    onCellClick: function (view, td, cellIndex, record, tr, rowIndex, event) {
        let columnIndex = this.getColumnIndex(view.getHeaderCt().getHeaderAtIndex(cellIndex));

        if (columnIndex === null) {
            if (this.isDoubleClick(event)) {
                this.selectRow(record);
                this.openRowOptions(record);
            } else if (this.selectionMode === "row" && this.selectedRecord === record) {
                this.clearSelectionUnlessDoubleClicked();
            } else {
                this.selectRow(record);
            }
        } else {
            this.setSelection("cell", record, columnIndex);
        }
    },

    stopSelectionHandling: function () {
        clearTimeout(this.pendingDeselection);
        document.removeEventListener("mousedown", this.documentMouseDownListener, true);
    },

    onDocumentMouseDown: function (event) {
        let gridElement = this.grid.getEl().dom;
        // removing a block or brick removes the element without destroying the grid
        if (!gridElement || !gridElement.isConnected) {
            this.stopSelectionHandling();
            return;
        }

        let floatingPart = event.target.closest("." + Ext.baseCSSPrefix + "window, ." + Ext.baseCSSPrefix + "menu");
        let isInOtherFloatingPart = floatingPart && !floatingPart.contains(gridElement);

        if (this.selectionMode && !gridElement.contains(event.target) && !isInOtherFloatingPart) {
            this.clearSelection();
        }
    },

    onHeaderClick: function (headerContainer, column, event) {
        let columnIndex = this.getColumnIndex(column);

        if (columnIndex === null || column.isAtStartEdge(event) || column.isAtEndEdge(event)) {
            return;
        }

        if (this.isDoubleClick(event)) {
            this.selectColumn(columnIndex);
            this.openColumnOptions(columnIndex);
        } else if (this.selectionMode === "column" && this.selectedColumn === columnIndex) {
            this.clearSelectionUnlessDoubleClicked();
        } else {
            this.selectColumn(columnIndex);
        }
    },

    // the second click of a double click, a dblclick listener would run after it has already ended the selection
    isDoubleClick: function (event) {
        return event.browserEvent.detail === 2;
    },

    selectColumn: function (columnIndex) {
        this.cellEditing.completeEdit();
        this.grid.getSelectionModel().deselectAll(true);
        this.setSelection("column", null, columnIndex);
    },

    selectRow: function (record) {
        this.cellEditing.completeEdit();
        this.grid.getSelectionModel().deselectAll(true);
        this.setSelection("row", record, null);
    },

    setSelection: function (mode, record, columnIndex) {
        clearTimeout(this.pendingDeselection);

        let highlightedModes = ["row", "column"];
        let highlightChanges = highlightedModes.includes(mode) || highlightedModes.includes(this.selectionMode);

        this.selectionMode = mode;
        this.selectedRecord = record;
        this.selectedColumn = columnIndex;

        if (highlightChanges) {
            if (mode === "cell") {
                // a view refresh would end the editing the click on the cell starts
                this.grid.getEl().select(".opendxp_editable_table_selected").removeCls("opendxp_editable_table_selected");
            } else {
                this.grid.getView().refresh();
            }
        }

        this.updateColumnHeaderSelection();
        this.updateToolbarState();
    },

    updateColumnHeaderSelection: function () {
        this.grid.getColumns().forEach(function (column) {
            let columnIndex = this.getColumnIndex(column);
            column.toggleCls("opendxp_editable_table_selected", columnIndex !== null && this.selectionMode === "column" && this.selectedColumn === columnIndex);
        }, this);
    },

    clearSelectionState: function () {
        this.selectionMode = null;
        this.selectedRecord = null;
        this.selectedColumn = null;
    },

    clearSelection: function () {
        this.cellEditing.completeEdit();
        this.grid.getSelectionModel().deselectAll(true);
        this.setSelection(null, null, null);
    },

    clearSelectionUnlessDoubleClicked: function () {
        clearTimeout(this.pendingDeselection);
        this.pendingDeselection = setTimeout(this.clearSelection.bind(this), this.doubleClickDelay);
    },

    updateToolbarState: function () {
        this.deleteRowButton.setDisabled(!this.selectedRecord);
        this.rowOptionsButton.setDisabled(this.selectionMode !== "row");
        this.columnOptionsButton.setDisabled(this.selectionMode !== "column");
        this.deleteColumnButton.setDisabled(this.selectedColumn === null);
    },

    initStore: function (rows, rowOptions, columnOptions) {
        this.columnCount = rows[0] ? rows[0].length : 0;
        this.columnOptions = [];
        for (let i = 0; i < this.columnCount; i++) {
            this.columnOptions.push(Object.assign({}, columnOptions[i]));
        }

        var storeFields = [{name: "_options"}];
        for (var i = 0; i < this.columnCount; i++) {
            storeFields.push({
                name: "col_" + i
            });
        }

        this.store = new Ext.data.Store({
            fields: storeFields
        });

        this.store.loadData(rows.map(function (row, index) {
            let record = {_options: Object.assign({}, rowOptions[index])};
            for (let i = 0; i < this.columnCount; i++) {
                record["col_" + i] = row[i];
            }

            return record;
        }.bind(this)));
    },

    addColumn : function  () {
        var currentRows = this.getRows();

        for (var i = 0; i < currentRows.length; i++) {
            currentRows[i].push(" ");
        }

        this.refreshStoreGrid(currentRows, this.getRowOptions(), this.columnOptions.concat([{}]));
    },

    addRow: function  () {
        var initData = {_options: {}};

        for (var o = 0; o < this.columnCount; o++) {
            initData["col_" + o] = " ";
        }

        this.store.add(initData);
    },

    deleteRow : function  () {
        if (this.selectedRecord) {
            this.cellEditing.completeEdit();
            this.store.remove(this.selectedRecord);
            this.clearSelection();
            this.grid.editingPlugin.view.refresh();  // Prevents the editor from being garbage collected
        }
    },

    deleteColumn: function () {
        if (this.selectedColumn !== null) {
            var column = this.selectedColumn;

            this.cellEditing.completeEdit();
            var currentRows = this.getRows();

            for (var i = 0; i < currentRows.length; i++) {
                currentRows[i].splice(column, 1);
            }

            let columnOptions = this.columnOptions.slice();
            columnOptions.splice(column, 1);

            this.refreshStoreGrid(currentRows, this.getRowOptions(), columnOptions);
        }
    },

    getRowClass: function (record) {
        let options = record.get("_options") || {};
        let classes = [];

        if (this.selectionMode === "row" && this.selectedRecord === record) {
            classes.push("opendxp_editable_table_selected");
        }
        if (this.hasOfferedOptions(options, this.rowOptionDefinitions)) {
            classes.push("opendxp_editable_table_row_with_options");
        }

        return classes.join(" ");
    },

    onCellContextMenu: function (view, td, cellIndex, record, tr, rowIndex, event) {
        if (this.getColumnIndex(view.getHeaderCt().getHeaderAtIndex(cellIndex)) === null) {
            this.selectRow(record);
            this.showOptionsMenu(event, "table_row_options", "opendxp_icon_table_row", this.openRowOptions.bind(this, record));
        }
    },

    onHeaderContextMenu: function (headerContainer, column, event) {
        let columnIndex = this.getColumnIndex(column);

        if (columnIndex !== null) {
            this.selectColumn(columnIndex);
            this.showOptionsMenu(event, "table_column_options", "opendxp_icon_table_col", this.openColumnOptions.bind(this, columnIndex));
        }
    },

    showOptionsMenu: function (event, translationKey, iconCls, handler) {
        event.stopEvent();

        new Ext.menu.Menu({
            items: [{
                text: t(translationKey),
                iconCls: iconCls + " opendxp_icon_overlay_edit",
                handler: handler
            }]
        }).showAt(event.getXY());
    },

    openRowOptions: function (record) {
        this.openOptionsWindow(t("table_row_options"), this.rowOptionDefinitions, record.get("_options") || {}, function (options) {
            record.set("_options", options);
            this.grid.getView().refreshNode(record);
        }.bind(this));
    },

    openColumnOptions: function (columnIndex) {
        this.openOptionsWindow(t("table_column_options"), this.columnOptionDefinitions, this.columnOptions[columnIndex], function (options) {
            this.columnOptions[columnIndex] = options;

            let column = this.grid.down("gridcolumn[dataIndex=col_" + columnIndex + "]");
            column.toggleCls("opendxp_editable_table_column_with_options", this.hasOfferedOptions(options, this.columnOptionDefinitions));
            this.updateColumnHandleTooltip(column);
        }.bind(this));
    },

    openTableOptions: function () {
        this.openOptionsWindow(t("table_options"), this.tableOptionDefinitions, this.tableOptions, function (options) {
            this.tableOptions = options;
        }.bind(this));
    },

    openOptionsWindow: function (title, definitions, values, applyOptions) {
        let form = Ext.create("Ext.form.Panel", {
            bodyStyle: "padding: 10px;",
            defaults: {
                labelWidth: 150,
                width: 380
            },
            items: Object.keys(definitions).map(function (name) {
                return this.createOptionField(name, definitions[name], values[name]);
            }.bind(this))
        });

        let optionsWindow = new Ext.Window({
            title: title,
            modal: true,
            width: 420,
            items: [form],
            buttons: [
                {
                    text: t("cancel"),
                    iconCls: "opendxp_icon_cancel",
                    handler: function () {
                        optionsWindow.close();
                    }
                },
                {
                    text: t("apply"),
                    iconCls: "opendxp_icon_apply",
                    handler: function () {
                        applyOptions(Object.assign(
                            this.getOptionsNotOffered(values, definitions),
                            this.withoutEmptyValues(form.getForm().getFieldValues())
                        ));
                        optionsWindow.close();
                    }.bind(this)
                }
            ]
        });

        optionsWindow.show();
    },

    createOptionField: function (name, definition, value) {
        if (definition.type === "select") {
            return Ext.create("Ext.form.ComboBox", {
                name: name,
                fieldLabel: t(definition.label),
                store: this.getChoices(definition),
                value: value ?? "",
                editable: false,
                queryMode: "local",
                triggerAction: "all"
            });
        }

        if (definition.type === "input") {
            return Ext.create("Ext.form.TextField", {
                name: name,
                fieldLabel: t(definition.label),
                value: value
            });
        }

        return Ext.create("Ext.form.Checkbox", {
            name: name,
            fieldLabel: t(definition.label),
            checked: !!value
        });
    },

    getChoices: function (definition) {
        return (definition.store || []).map(function (item) {
            return Array.isArray(item) ? [String(item[0]), t(item[1])] : [String(item), t(item)];
        });
    },

    withoutEmptyValues: function (options) {
        let result = {};
        Object.keys(options).forEach(function (key) {
            let value = options[key];
            if (value !== false && value !== "" && value !== null && value !== undefined) {
                result[key] = value;
            }
        });

        return result;
    },

    hasOfferedOptions: function (options, definitions) {
        return Object.keys(options).some(function (key) {
            return definitions[key];
        });
    },

    // stored options the template does not define at the moment
    getOptionsNotOffered: function (options, definitions) {
        return Object.fromEntries(Object.entries(options).filter(function ([key]) {
            return !definitions[key];
        }));
    },

    hasDefinitions: function (definitions) {
        return Object.keys(definitions).length > 0;
    },

    getRows: function () {
        var rows = [];
        this.store.each(function (record) {
            var row = [];
            for (var i = 0; i < this.columnCount; i++) {
                row.push(record.get("col_" + i));
            }
            rows.push(row);
        }, this);

        return rows;
    },

    getRowOptions: function () {
        var rowOptions = [];
        this.store.each(function (record) {
            rowOptions.push(Object.assign({}, record.get("_options")));
        });

        return rowOptions;
    },

    getValue: function () {
        let rows = this.getRows();
        let rowOptions = this.getRowOptions();
        let hasRowOptions = rowOptions.some(this.hasDefinitions);
        let hasColumnOptions = this.columnOptions.some(this.hasDefinitions);

        if (!hasRowOptions && !hasColumnOptions && !this.hasDefinitions(this.tableOptions)) {
            return rows;
        }

        return {
            data: rows,
            tableOptions: this.tableOptions,
            rowOptions: rowOptions,
            columnOptions: this.columnOptions
        };
    },

    getType: function () {
        return "table";
    }
});
