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

opendxp.registerNS("opendxp.element.helpers.gridColumnConfig");
/**
 * @private
 */
opendxp.element.helpers.gridColumnConfig = {

    batchJobDelay: 50,

    getSaveAsDialog: function () {
        var defaultName = new Date();

        var nameField = new Ext.form.TextField({
            fieldLabel: t('name'),
            length: 50,
            allowBlank: false,
            value: this.settings.gridConfigName ? this.settings.gridConfigName : defaultName,
            renderer: Ext.util.Format.htmlEncode
        });

        var descriptionField = new Ext.form.TextArea({
            fieldLabel: t('description'),
            // height: 200,
            value: this.settings.gridConfigDescription
        });

        var configPanel = new Ext.Panel({
            layout: "form",
            bodyStyle: "padding: 10px;",
            items: [nameField, descriptionField],
            buttons: [{
                text: t("save"),
                iconCls: "opendxp_icon_apply",
                handler: function () {
                    this.settings.gridConfigId = null;
                    this.settings.gridConfigName = nameField.getValue();
                    this.settings.gridConfigDescription = descriptionField.getValue();

                    opendxp.helpers.saveColumnConfig(this.object.id, this.classId, this.getGridConfig(), this.searchType, this.saveColumnConfigButton,
                        this.columnConfigurationSavedHandler.bind(this), this.settings, this.gridType);
                    this.saveWindow.close();
                }.bind(this)
            }]
        });

        this.saveWindow = new Ext.Window({
            width: 600,
            height: 300,
            modal: true,
            title: t('save_as_copy'),
            layout: "fit",
            items: [configPanel]
        });

        this.saveWindow.show();
        nameField.focus();
        nameField.selectText();
        return this.window;
    },

    deleteGridConfig: function () {

        Ext.MessageBox.show({
            title: t('delete'),
            msg: t('delete_message'),
            buttons: Ext.Msg.OKCANCEL,
            icon: Ext.MessageBox.INFO,
            fn: this.deleteGridConfigConfirmed.bind(this)
        });
    },

    deleteGridConfigConfirmed: function (btn) {
        var route = null;

        if (this.gridType === 'asset') {
            route = 'opendxp_admin_asset_assethelper_griddeletecolumnconfig';
        } else if(this.gridType === 'object') {
            route = 'opendxp_admin_dataobject_dataobjecthelper_griddeletecolumnconfig';
        } else {
            throw new Error('Type unknown');
        }

        if (btn === 'ok') {
            Ext.Ajax.request({
                url: Routing.generate(route),
                method: "DELETE",
                params: {
                    id: this.classId,
                    objectId: this.object.id,
                    gridtype: "grid",
                    gridConfigId: this.settings.gridConfigId,
                    searchType: this.searchType
                },
                success: function (response) {

                    const decodedResponse = Ext.decode(response.responseText);

                    if (!decodedResponse.deleteSuccess) {
                        opendxp.helpers.showNotification(t("error"), t("error_deleting_item"), "error");
                    }

                    this.createGrid(false, response);
                }.bind(this)
            });
        }
    },

    switchToGridConfig: function (menuItem) {
        var gridConfig = menuItem.gridConfig;
        this.settings.gridConfigId = gridConfig.id;
        this.getTableDescription();
    },

    addGridConfigMenuItems: function(menu, list, onlyConfigs) {
        for (var i = 0; i < list.length; i++) {
            var disabled = false;
            var config = list[i];
            let text = `<span>${Ext.util.Format.htmlEncode(config["name"])}</span>`;
            if (config.id == this.settings.gridConfigId) {
                text = Ext.util.Format.htmlEncode(this.settings.gridConfigName);
                if (!onlyConfigs) {
                    text = "<b>" + text + "</b>";
                    disabled = true;
                }
            }
            var menuConfig = {
                text: text,
                disabled: disabled,
                iconCls: 'opendxp_icon_gridcolumnconfig',
                gridConfig: config,
                handler: this.switchToGridConfig.bind(this)
            };
            menu.add(menuConfig);
        }
    },

    buildColumnConfigMenu: function (onlyConfigs) {
        var menu = this.columnConfigButton.getMenu();
        menu.removeAll();

        if (!onlyConfigs) {
            menu.add({
                text: t('save_as_copy'),
                iconCls: "opendxp_icon_save",
                handler: this.saveConfig.bind(this, true)
            });

            menu.add({
                text: t('set_as_favourite'),
                iconCls: "opendxp_icon_favourite",
                handler: function () {
                    opendxp.helpers.markColumnConfigAsFavourite(this.object.id, this.classId, this.settings.gridConfigId, this.searchType, true, this.gridType);
                }.bind(this)
            });

            menu.add({
                text: t('delete'),
                iconCls: "opendxp_icon_delete",
                disabled: !this.settings.gridConfigId || this.settings.isShared,
                handler: this.deleteGridConfig.bind(this)
            });

            menu.add('-');
        }

        var disabled = false;
        var text = t('predefined');
        if (!this.settings.gridConfigId && !onlyConfigs) {
            text = "<b>" + text + "</b>";
            disabled = true;

        }

        menu.add({
            text: text,
            iconCls: "opendxp_icon_gridcolumnconfig",
            disabled: disabled,
            gridConfig: {
                id: 0
            },
            handler: this.switchToGridConfig.bind(this)
        });

        if (this.availableConfigs && this.availableConfigs.length > 0) {
            this.addGridConfigMenuItems(menu, this.availableConfigs, onlyConfigs);
        }

        if (this.sharedConfigs && this.sharedConfigs.length > 0) {
            menu.add('-');
            this.addGridConfigMenuItems(menu, this.sharedConfigs, onlyConfigs);
        }
    },

    saveConfig: function (asCopy, context) {
        if (asCopy) {
            this.getSaveAsDialog();
        } else {
            opendxp.helpers.saveColumnConfig(this.object.id, this.classId, this.getGridConfig(), this.searchType, this.saveColumnConfigButton,
                this.columnConfigurationSavedHandler.bind(this), this.settings, this.gridType, this.context, this.filter);
        }
    },

    filterUpdateFunction: function (grid, toolbarFilterInfo, clearFilterButton) {
        var filterStringConfig = [];
        var filterData = grid.getStore().getFilters().items;
        var searchQuery = this.searchField ? this.searchField.getValue() : "";
        var isFiltered = filterData.length > 0 || searchQuery !== "";

        // reset
        toolbarFilterInfo.setTooltip(" ");

        if (isFiltered) {
            if (searchQuery !== "") {
                filterStringConfig.push(t("search") + ": " + Ext.util.Format.htmlEncode(searchQuery));
            }

            for (var i = 0; i < filterData.length; i++) {

                var operator = filterData[i].getOperator();
                if (operator == 'lt') {
                    operator = "&lt;";
                } else if (operator == 'gt') {
                    operator = "&gt;";
                } else if (operator == 'eq') {
                    operator = "=";
                }

                var value = filterData[i].getValue();

                if (value instanceof Date) {
                    value = Ext.Date.format(value, opendxp.globalmanager.get('localeDateTime').getShortDateFormat());
                }

                if (value && typeof value == "object") {
                    filterStringConfig.push(filterData[i].getProperty() + " " + operator + " ("
                        + value.join(" OR ") + ")");
                } else if (value) {
                    filterStringConfig.push(filterData[i].getProperty() + " " + operator + " " + value);
                } else {
                    filterStringConfig.push(filterData[i].getProperty() + " " + " IS (NULL OR '')");
                }
            }

            var filterCondition = filterStringConfig.join(" AND ") + "</b>";
            toolbarFilterInfo.setTooltip("<b>" + t("filter_condition") + ": " + filterCondition);
            toolbarFilterInfo.opendxp_filter_condition = filterCondition;
            toolbarFilterInfo.setHidden(false);
        }
        toolbarFilterInfo.setHidden(!isFiltered);
        clearFilterButton.setHidden(!isFiltered);
    },

    updateGridHeaderContextMenu: function (grid) {
        var columnConfig = new Ext.menu.Item({
            text: t("grid_options"),
            iconCls: "opendxp_icon_table_col opendxp_icon_overlay_edit",
            handler: this.openColumnConfig.bind(this)
        });
        var menu = grid.headerCt.getMenu();
        menu.add(columnConfig);
        //

        var batchAllMenu = new Ext.menu.Item({
            text: t("batch_change"),
            iconCls: "opendxp_icon_table opendxp_icon_overlay_go",
            handler: function (grid) {
                var menu = grid.headerCt.getMenu();
                var column = menu.activeHeader;
                this.batchPrepare(column, false, false, false);
            }.bind(this, grid)
        });
        menu.add(batchAllMenu);

        var batchSelectedMenu = new Ext.menu.Item({
            text: t("batch_change_selected"),
            iconCls: "opendxp_icon_structuredTable opendxp_icon_overlay_go",
            handler: function (grid) {
                var menu = grid.headerCt.getMenu();
                var column = menu.activeHeader;
                this.batchPrepare(column, true, false, false);
            }.bind(this, grid)
        });
        menu.add(batchSelectedMenu);

        var batchAppendAllMenu = new Ext.menu.Item({
            text: t("batch_append_all"),
            iconCls: "opendxp_icon_table opendxp_icon_overlay_go",
            handler: function (grid) {
                var menu = grid.headerCt.getMenu();
                var column = menu.activeHeader;
                this.batchPrepare(column, false, true, false);
            }.bind(this, grid)
        });
        menu.add(batchAppendAllMenu);

        var batchAppendSelectedMenu = new Ext.menu.Item({
            text: t("batch_append_selected"),
            iconCls: "opendxp_icon_structuredTable opendxp_icon_overlay_go",
            handler: function (grid) {
                var menu = grid.headerCt.getMenu();
                var column = menu.activeHeader;
                this.batchPrepare(column, true, true, false);
            }.bind(this, grid)
        });
        menu.add(batchAppendSelectedMenu);


        var batchRemoveAllMenu = new Ext.menu.Item({
            text: t("batch_remove_all"),
            iconCls: "opendxp_icon_table opendxp_icon_overlay_go",
            handler: function (grid) {
                var menu = grid.headerCt.getMenu();
                var column = menu.activeHeader;
                this.batchPrepare(column, false, false, true);
            }.bind(this, grid)
        });
        menu.add(batchRemoveAllMenu);

        var batchRemoveSelectedMenu = new Ext.menu.Item({
            text: t("batch_remove_selected"),
            iconCls: "opendxp_icon_structuredTable opendxp_icon_overlay_go",
            handler: function (grid) {
                var menu = grid.headerCt.getMenu();
                var column = menu.activeHeader;
                this.batchPrepare(column, true, false, true);
            }.bind(this, grid)
        });
        menu.add(batchRemoveSelectedMenu);

        var filterByRelationMenu = new Ext.menu.Item({
            text: t("filter_by_relation"),
            iconCls: "opendxp_icon_filter opendxp_icon_overlay_add",
            handler: function (grid) {
                var menu = grid.headerCt.getMenu();
                var column = menu.activeHeader;
                this.filterPrepare(column);
            }.bind(this, grid)
        });
        menu.add(filterByRelationMenu);

        //
        menu.on('beforeshow', function (batchAllMenu, batchSelectedMenu, grid) {
            var menu = grid.headerCt.getMenu();
            var columnDataIndex = menu.activeHeader.dataIndex;

            if (menu.activeHeader.config && typeof menu.activeHeader.config.getRelationFilter === "function") {
                filterByRelationMenu.show();
            } else {
                filterByRelationMenu.hide();
            }

            // no batch for system properties
            if (Ext.Array.contains(this.systemColumns, columnDataIndex) || Ext.Array.contains(this.noBatchColumns, columnDataIndex)) {
                batchAllMenu.hide();
                batchSelectedMenu.hide();
            } else {
                batchAllMenu.show();
                batchSelectedMenu.show();
            }

            if (!Ext.Array.contains(this.systemColumns, columnDataIndex) && Ext.Array.contains(this.batchAppendColumns ? this.batchAppendColumns : [], columnDataIndex)) {
                batchAppendAllMenu.show();
                batchAppendSelectedMenu.show();
            } else {
                batchAppendAllMenu.hide();
                batchAppendSelectedMenu.hide();
            }

            if (!Ext.Array.contains(this.systemColumns,columnDataIndex) && Ext.Array.contains(this.batchRemoveColumns ? this.batchRemoveColumns : [], columnDataIndex)) {
                batchRemoveAllMenu.show();
                batchRemoveSelectedMenu.show();
            } else {
                batchRemoveAllMenu.hide();
                batchRemoveSelectedMenu.hide();
            }
        }.bind(this, batchAllMenu, batchSelectedMenu, grid));
    },

    filterPrepare: function (column) {
        const dataIndexName = column.dataIndex
        const gridColumns = this.grid.getColumns();
        let columnIndex = -1;
        for (let i = 0; i < gridColumns.length; i++) {
            let dataIndex = gridColumns[i].dataIndex;
            if (dataIndex == dataIndexName) {
                columnIndex = i;
                break;
            }
        }
        if (columnIndex < 0) {
            return;
        }

        if (this.systemColumns.indexOf(gridColumns[columnIndex].dataIndex) > -1) {
            return;
        }

        const fieldInfo = this.grid.getColumns()[columnIndex].config;

        if (this.objecttype === "object" || this.objecttype === "variant") {
            if (!fieldInfo.layout || !fieldInfo.layout.layout) {
                return;
            }

            const tagType = fieldInfo.layout.type;
            const editor = new opendxp.object.tags[tagType](null, fieldInfo.layout.layout);
            editor.setObject(this.object);
            editor.updateContext({
                containerType: "filterByRelationWindow"
            });

            const activeFilter = this.grid.getStore().getFilters().items;

            for (let filter of activeFilter) {
                if (filter.dataIndex !== fieldInfo.dataIndex) {
                    continue;
                }
                editor.data = filter.getValue()
                    .split(",")
                    .map(v => ({ id: Number.parseInt(v.trim()) }))
                    .filter(v => !Number.isNaN(v.id));
                editor.store.loadData(items, false);
                break;
            }

            const formPanel = Ext.create('Ext.form.Panel', {
                xtype: "form",
                border: false,
                items: [editor.getLayoutEdit()],
                bodyStyle: "padding: 10px;",
                buttons: [
                    {
                        text: t("clear_relation_filter"),
                        iconCls: "opendxp_icon_filter_condition opendxp_icon_overlay_delete",
                        handler: function () {
                            this.filterByRelationWindow.close();
                            this.grid.store.filters.removeByKey("x-gridfilter-"+fieldInfo.dataIndex);
                        }.bind(this)
                    },
                    {
                        text: t("apply_filter"),
                        iconCls: "opendxp_icon_filter opendxp_icon_overlay_add",
                        handler: function () {
                            if (formPanel.isValid() && typeof fieldInfo.getRelationFilter === "function") {
                                try {
                                    // Sync editor store with its current value (if applicable)
                                    const value = editor.getValue();
                                    let items = [];
                                    if (Array.isArray(value)) {
                                        items = value;
                                    } else if (value) {
                                        items = [value];
                                    }
                                    editor.store.loadData(items, false);

                                    this.grid.filters.getStore().addFilter(
                                        fieldInfo.getRelationFilter(fieldInfo.dataIndex, editor)
                                    );
                                    this.filterByRelationWindow.close();
                                } catch (e) {
                                    console.error("Error applying relation filter:", e);
                                    opendxp.helpers.showNotification(t("error"), e.message || e, "error");
                                }
                            }
                        }.bind(this)
                    }
                ]
            });

            const title = t("filter_by_relation_field") + " " + fieldInfo.text;
            let width = 700;

            if (tagType === 'manyToOneRelation') {
                width = sumWidths(
                    formPanel.config.items[0].items.items[0].width,
                    formPanel.config.items[0].labelWidth + 140
                );
            } else if (
                tagType === 'manyToManyObjectRelation' &&
                fieldInfo.layout?.layout.width &&
                fieldInfo.layout?.layout.width !== '100%'
            ) {
                width = sumWidths(fieldInfo.layout.layout.width, 25);
            }

            this.filterByRelationWindow = new Ext.Window({
                autoScroll: true,
                modal: false,
                title: title,
                items: [formPanel],
                bodyStyle: "background: #fff;",
                width: width,
                maxHeight: 650
            });
            this.filterByRelationWindow.show();
            this.filterByRelationWindow.updateLayout();
        }
    },

    batchPrepare: function (column, onlySelected, append, remove) {
        var dataIndexName = column.dataIndex
        var gridColumns = this.grid.getColumns();
        var columnIndex = -1;
        for (let i = 0; i < gridColumns.length; i++) {
            let dataIndex = gridColumns[i].dataIndex;
            if (dataIndex == dataIndexName) {
                columnIndex = i;
                break;
            }
        }
        if (columnIndex < 0) {
            return;
        }

        // no batch for system properties

        if (this.systemColumns.indexOf(gridColumns[columnIndex].dataIndex) > -1) {
            return;
        }

        var jobs = [];
        if (onlySelected) {
            var selectedRows = this.grid.getSelectionModel().getSelection();
            for (var i = 0; i < selectedRows.length; i++) {
                jobs.push(selectedRows[i].get("id"));
            }
            this.batchOpen(columnIndex, jobs, append, remove, onlySelected);

        } else {
            let params = this.getGridParams(onlySelected);
            Ext.Ajax.request({
                url: this.batchPrepareUrl,
                params: params,
                method: 'POST',
                success: function (columnIndex, response) {
                    var rdata = Ext.decode(response.responseText);
                    if (rdata.success && rdata.jobs) {
                        this.batchOpen(columnIndex, rdata.jobs, append, remove, onlySelected);
                    }

                }.bind(this, columnIndex)
            });
        }

    },

    batchOpen: function (columnIndex, jobs, append, remove, onlySelected) {

        columnIndex = columnIndex - 1;

        var fieldInfo = this.grid.getColumns()[columnIndex + 1].config;

        // HACK: typemapping for published (systemfields) because they have no edit masks, so we use them from the
        // data-types
        if (fieldInfo.dataIndex == "published") {
            fieldInfo.layout = {
                layout: {
                    title: t("published"),
                    name: "published",
                    hideEmptyButton: true
                },
                type: "checkbox"
            };
        }
        // HACK END

        if((this.objecttype === "object") || (this.objecttype === "variant")) {
            if (!fieldInfo.layout || !fieldInfo.layout.layout) {
                return;
            }

            if (fieldInfo.layout.layout.noteditable) {
                Ext.MessageBox.alert(t('error'), t('this_element_cannot_be_edited'));
                return;
            }

            var tagType = fieldInfo.layout.type;
            var editor = new opendxp.object.tags[tagType](null, fieldInfo.layout.layout);
            editor.setObject(this.object);
            editor.updateContext({
                fieldname: fieldInfo.dataIndex
            });
        } else {
            let layoutInfo = this.fieldObject[fieldInfo.dataIndex].layout;
            const tagType = this.fieldObject[fieldInfo.dataIndex].type ?? layout.fieldtype;
            try {
                if (typeof opendxp.asset.metadata.tags[tagType].prototype.prepareBatchEditLayout == "function") {
                    layoutInfo = opendxp.asset.metadata.tags[tagType].prototype.prepareBatchEditLayout(layoutInfo);
                }
            } catch (e) {
                console.log(e);
            }

            var editor = new opendxp.asset.metadata.tags[tagType](null, layoutInfo);
            editor.setAsset(this.asset);
        }

        editor.updateContext({
            containerType: "batch"
        });

        var formPanel = Ext.create('Ext.form.Panel', {
            xtype: "form",
            border: false,
            items: [editor.getLayoutEdit()],
            bodyStyle: "padding: 10px;",
            buttons: [
                {
                    text: t("save"),
                    handler: function () {
                        if (formPanel.isValid()) {
                            if (jobs.length > 25) {
                                Ext.Msg.confirm("Confirmation", sprintf(t('batch_confirmation'), `<b>${new Intl.NumberFormat(navigator.language).format(jobs.length)}</b>`),
                                    (btn) => {
                                        if (btn === "yes") {
                                            this.batchProcess(jobs, append, remove, editor, fieldInfo, true, onlySelected);
                                        } else {
                                            this.batchWin.close()
                                            return;
                                        }
                                    });
                            } else {
                                this.batchProcess(jobs, append, remove, editor, fieldInfo, true, onlySelected);
                            }
                        }
                    }.bind(this)
                }
            ]
        });
        var batchTitle = onlySelected ? "batch_edit_field_selected" : "batch_edit_field";
        var appendTitle = onlySelected ? "batch_append_selected_to" : "batch_append_to";
        var removeTitle = onlySelected ? "batch_remove_selected_from" : "batch_remove_from";
        var title = remove ? t(removeTitle) + " " + fieldInfo.text : (append ? t(appendTitle) + " " + fieldInfo.text : t(batchTitle) + " " + fieldInfo.text);
        this.batchWin = new Ext.Window({
            autoScroll: true,
            modal: false,
            title: title,
            items: [formPanel],
            bodyStyle: "background: #fff;",
            width: 700,
            maxHeight: 600
        });
        this.batchWin.show();
        this.batchWin.updateLayout();
    },

    batchProcess: function (jobs, append, remove, editor, fieldInfo, initial, onlySelected) {
        var newValue = editor.getValue();

        var valueType = "primitive";
        if (newValue && typeof newValue == "object") {
            newValue = Ext.encode(newValue);
            valueType = "object";
        }

        var batchParameters = {
            batchId: this.generateBatchId(),
            name: fieldInfo.dataIndex,
            value: newValue,
            valueType: valueType,
            language: this.gridLanguage
        };
        if (append) {
            batchParameters.append = 1;
        }
        if (remove) {
            batchParameters.remove = 1;
        }

        this.batchOnlySelected = onlySelected;
        this.batchWin.close();

        this.runBatchJobs(jobs, function (job, callback) {
            Ext.Ajax.request({
                url: this.batchProcessUrl,
                method: 'PUT',
                params: {
                    data: Ext.encode(Ext.apply({job: job}, batchParameters))
                },
                success: callback,
                failure: callback
            });
        }.bind(this), function (succeededJobs) {
            if (succeededJobs.length > 0) {
                this.offerBatchUndo(batchParameters.batchId, succeededJobs);
            }
        }.bind(this));
    },

    /**
     * Sends one request per job, one after the other, and shows the progress. A job that fails does not stop the
     * remaining jobs. onComplete gets the jobs that succeeded.
     */
    runBatchJobs: function (jobs, sendJob, onComplete) {
        var errors = [];
        var succeededJobs = [];
        var currentJobIndex = 0;
        var isCancelled = false;

        var progressBar = new Ext.ProgressBar({
            text: t('initializing'),
            style: "margin-top: 0px;",
            width: 500
        });

        var progressWindow = new Ext.Window({
            title: t('batch_operation'),
            items: [Ext.create('Ext.panel.Panel', {
                layout: {
                    type: 'hbox',
                },
                items: [
                    progressBar,
                    Ext.create('Ext.Button', {
                        scale: 'small',
                        text: t('cancel'),
                        tooltip: t('cancel'),
                        icon: '/bundles/opendxpadmin/img/flat-color-icons/cancel.svg',
                        style: 'margin-left:5px;height:30px',
                        handler: function () {
                            isCancelled = true;
                        }
                    })
                ],
            })],
            layout: 'fit',
            width: 650,
            bodyStyle: "padding: 10px;",
            closable: false,
            plain: true,
            modal: true
        });
        progressWindow.show();

        var processNextJob = function () {
            if (isCancelled || currentJobIndex >= jobs.length) {
                progressWindow.close();
                this.reloadAfterBatch();
                onComplete(succeededJobs);

                if (errors.length > 0) {
                    Ext.Msg.alert(t("error"), t("error_jobs") + ":<br>" + errors.join("<br>"));
                }

                // Due to some ExtJS bug, when using a lock, the selection is visually cleared after batch operation
                // To avoid confusion and disalignment on what we see from what is actually selected, everything is unselected
                if (this.grid.hasOwnProperty('enableLocking') && this.grid.enableLocking) {
                    this.grid.getSelectionModel().deselectAll();
                }

                return;
            }

            var status = currentJobIndex / jobs.length;
            progressBar.updateProgress(status, Math.ceil(status * 100) + "%");

            var job = jobs[currentJobIndex];
            sendJob(job, function (response) {
                var errorMessage = this.getBatchJobErrorMessage(response);
                if (errorMessage === null) {
                    succeededJobs.push(job);
                } else {
                    errors.push(Ext.util.Format.htmlEncode(job + ' - ' + errorMessage));
                }

                currentJobIndex++;
                window.setTimeout(processNextJob, this.batchJobDelay);
            }.bind(this));
        }.bind(this);

        processNextJob();
    },

    getBatchJobErrorMessage: function (response) {
        var responseData = null;
        try {
            responseData = Ext.decode(response.responseText);
        } catch (e) {
            return 'Not Successful';
        }

        if (!responseData || responseData.success) {
            return null;
        }

        return responseData.message ? responseData.message : 'Not Successful';
    },

    reloadAfterBatch: function () {
        if (this.batchOnlySelected) {
            const store = this.pagingtoolbar.getStore();
            store.loadPage(store.currentPage, {
                callback: () => {
                    if (store.getCount() === 0 && store.currentPage > 1) {
                        this.pagingtoolbar.moveFirst();
                    }
                }
            });
        } else {
            this.pagingtoolbar.moveFirst();
        }
        try {
            var tree = opendxp.globalmanager.get("layout_object_tree").tree;
            tree.getStore().load({
                node: tree.getRootNode()
            });
        } catch (e) {
            console.log(e);
        }
    },

    generateBatchId: function () {
        if (window.crypto && typeof window.crypto.randomUUID === 'function') {
            return window.crypto.randomUUID();
        }

        // crypto.randomUUID() needs a secure context, crypto.getRandomValues() does not
        return ([1e7] + -1e3 + -4e3 + -8e3 + -1e11).replace(/[018]/g, function (digit) {
            return (digit ^ window.crypto.getRandomValues(new Uint8Array(1))[0] & 15 >> digit / 4).toString(16);
        });
    },

    /**
     * Shows an undo button in the paging toolbar for the last batch edit of this grid.
     */
    offerBatchUndo: function (batchId, jobs) {
        this.lastBatchEdit = {
            batchId: batchId,
            jobs: jobs
        };

        var batchUndoButton = this.getBatchUndoButton();
        batchUndoButton.setTooltip(sprintf(t('batch_undo_tooltip'), jobs.length));
        batchUndoButton.show();

        opendxp.helpers.showNotification(t('batch_applied'), t('batch_undo_available'), 'success');
    },

    /**
     * The undo button of the current paging toolbar. A grid that is built again gets a new paging toolbar.
     */
    getBatchUndoButton: function () {
        if (!this.batchUndoButton || this.batchUndoButton.destroyed || !this.pagingtoolbar.contains(this.batchUndoButton)) {
            this.batchUndoButton = Ext.create('Ext.Button', {
                text: t('batch_undo'),
                iconCls: 'opendxp_icon_revert',
                hidden: true,
                handler: this.confirmBatchUndo.bind(this)
            });
            this.pagingtoolbar.add(this.batchUndoButton);
        }

        return this.batchUndoButton;
    },

    confirmBatchUndo: function () {
        if (!this.lastBatchEdit) {
            return;
        }

        Ext.Msg.confirm(
            t('batch_undo'),
            sprintf(t('batch_undo_confirmation'), `<b>${new Intl.NumberFormat(navigator.language).format(this.lastBatchEdit.jobs.length)}</b>`),
            function (button) {
                if (button === 'yes') {
                    this.undoLastBatchEdit();
                }
            }.bind(this)
        );
    },

    undoLastBatchEdit: function () {
        var batchEdit = this.lastBatchEdit;

        this.undoBatchEdit(
            batchEdit.batchId,
            this.objecttype === 'asset' ? 'asset' : 'object',
            batchEdit.jobs,
            function () {}
        );
    },

    /**
     * Restores the version before the batch edit, element by element. onComplete gets the element ids that were
     * restored.
     */
    undoBatchEdit: function (batchId, elementType, elementIds, onComplete) {
        var undoUrl = Routing.generate('opendxp_admin_element_undobatchedit');

        if (this.lastBatchEdit && this.lastBatchEdit.batchId === batchId) {
            this.lastBatchEdit = null;
            this.getBatchUndoButton().hide();
        }

        this.runBatchJobs(elementIds, function (elementId, callback) {
            Ext.Ajax.request({
                url: undoUrl,
                method: 'PUT',
                params: {
                    batchId: batchId,
                    elementType: elementType,
                    elementId: elementId
                },
                success: callback,
                failure: callback
            });
        }, onComplete);
    },

    /**
     * Adds the buttons for the batch edits of the user to the paging toolbar of the grid.
     */
    addBatchEditButtons: function () {
        this.pagingtoolbar.add('-');
        this.pagingtoolbar.add(Ext.create('Ext.Button', {
            text: t('batch_edits'),
            iconCls: 'opendxp_icon_versions',
            handler: this.openBatchEditList.bind(this)
        }));
        this.getBatchUndoButton();
    },

    /**
     * Lists the batch edits of the user that can still be undone, from any grid.
     */
    openBatchEditList: function () {
        var numberFormat = new Intl.NumberFormat(navigator.language);

        var store = Ext.create('Ext.data.Store', {
            fields: ['batchId', 'elementType', 'className', 'fieldName', 'language', 'operation', 'createdAt', 'elementCount', 'pendingElementIds'],
            proxy: {
                type: 'ajax',
                url: Routing.generate('opendxp_admin_element_batchedits'),
                reader: {
                    type: 'json',
                    rootProperty: 'data'
                }
            },
            autoLoad: true
        });

        var batchEditGrid = Ext.create('Ext.grid.Panel', {
            store: store,
            viewConfig: {
                emptyText: t('batch_edits_empty'),
                deferEmptyText: false
            },
            columns: [{
                text: t('date'),
                dataIndex: 'createdAt',
                width: 170,
                renderer: function (createdAt) {
                    return Ext.Date.format(new Date(createdAt * 1000), opendxp.globalmanager.get('localeDateTime').getDateTimeFormat());
                }
            }, {
                text: t('type'),
                dataIndex: 'elementType',
                width: 160,
                renderer: function (elementType, metaData, record) {
                    var className = record.get('className');

                    return Ext.util.Format.htmlEncode(t(elementType) + (className ? ' (' + className + ')' : ''));
                }
            }, {
                text: t('field'),
                dataIndex: 'fieldName',
                flex: 1,
                renderer: function (fieldName, metaData, record) {
                    var language = record.get('language');

                    return Ext.util.Format.htmlEncode(fieldName + (language ? ' (' + language + ')' : ''));
                }
            }, {
                text: t('batch_edits_operation'),
                dataIndex: 'operation',
                width: 110,
                renderer: function (operation) {
                    return Ext.util.Format.htmlEncode(t('batch_edits_operation_' + operation));
                }
            }, {
                text: t('batch_edits_elements'),
                dataIndex: 'pendingElementIds',
                width: 150,
                align: 'right',
                renderer: function (pendingElementIds, metaData, record) {
                    return numberFormat.format(pendingElementIds.length) + ' / ' + numberFormat.format(record.get('elementCount'));
                }
            }, {
                xtype: 'actioncolumn',
                menuText: t('batch_edits_undo'),
                width: 40,
                items: [{
                    tooltip: t('batch_edits_undo'),
                    iconCls: 'opendxp_icon_revert',
                    handler: function (grid, rowIndex) {
                        var batchEdit = grid.getStore().getAt(rowIndex);
                        var pendingElementIds = batchEdit.get('pendingElementIds');

                        Ext.Msg.confirm(
                            t('batch_edits_undo'),
                            sprintf(t('batch_undo_confirmation'), `<b>${numberFormat.format(pendingElementIds.length)}</b>`),
                            function (button) {
                                if (button === 'yes') {
                                    this.undoBatchEdit(batchEdit.get('batchId'), batchEdit.get('elementType'), pendingElementIds, function () {
                                        store.reload();
                                    });
                                }
                            }.bind(this)
                        );
                    }.bind(this)
                }]
            }]
        });

        var batchEditWindow = Ext.create('Ext.window.Window', {
            title: t('batch_edits'),
            iconCls: 'opendxp_icon_versions',
            width: 800,
            height: 400,
            modal: true,
            layout: 'fit',
            items: [batchEditGrid],
            tbar: [{
                xtype: 'tbtext',
                text: t('batch_edits_info')
            }, '->', {
                text: t('refresh'),
                iconCls: 'opendxp_icon_reload',
                handler: function () {
                    store.reload();
                }
            }],
            buttons: [{
                text: t('close'),
                iconCls: 'opendxp_icon_cancel',
                handler: function () {
                    batchEditWindow.close();
                }
            }]
        });
        batchEditWindow.show();
    },

    startExport: function () {
        new opendxp.element.gridexport.runner({
            source: this.exportSource,
            warnings: this.exportWarnings,
            settings: this.getExportSettings(),
            getParameters: this.getExportParameters.bind(this),
            filters: {
                filter: "",
                query: "",
                tagIds: [],
                only_direct_children: false,
                filter_by_object_type: "all_objects",
                only_unreferenced: false
            },
            getSelectedIds: function () {
                return this.grid.getSelectionModel().getSelection().map(function (record) {
                    return record.get("id");
                });
            }.bind(this)
        }).start();
    },

    getExportParameters: function () {
        var gridParameters = this.getGridParams(false);
        var columns = this.getGridConfig().columns;
        var parameters = {};

        // A form request needs brackets in the name of a list. The export sends its parameters as JSON.
        Ext.Object.each(gridParameters, function (name, value) {
            parameters[name.replace(/\[\]$/, "")] = value;
        });

        parameters.columns = Object.keys(columns).map(function (key) {
            return {
                key: key,
                label: columns[key].fieldConfig && columns[key].fieldConfig.label || key
            };
        });

        if (this.store.getSorters().getCount() > 0) {
            parameters.sort = this.store.getProxy().encodeSorters(this.store.getSorters().getRange());
        }

        if (this.context) {
            parameters.context = this.context;
        }

        return parameters;
    },

    columnConfigurationSavedHandler: function (rdata) {
        this.settings = rdata.settings;
        this.availableConfigs = rdata.availableConfigs;
        this.buildColumnConfigMenu();
    },

    getGridParams: function (onlySelected) {
        var filters = "";
        var condition = "";
        var searchQuery = this.searchField ? this.searchField.getValue() : "";

        var filterData = this.store.getFilters().items;
        if (filterData.length > 0) {
            filters = this.store.getProxy().encodeFilters(filterData);
        }

        var params = {
            filter: filters,
            condition: condition,
            classId: this.classId,
            folderId: this.element.id,
            objecttype: this.objecttype,
            language: this.gridLanguage,
            batch: true, // to avoid limit for export
        };

        if (searchQuery) {
            params["query"] = searchQuery;
        }

        if (onlySelected !== false) {
            //create the ids array which contains chosen rows to export
            ids = [];
            var selectedRows = this.grid.getSelectionModel().getSelection();
            for (var i = 0; i < selectedRows.length; i++) {
                ids.push(selectedRows[i].data.id);
            }

            if (ids.length > 0) {
                params["ids[]"] = ids;
            }
        }

        //tags filter
        if(this.tagsTree) {
            params["tagIds[]"] = this.tagsTree.getCheckedTagIds();

            if(this.tagsPanel) {
                params["considerChildTags"] = this.tagsPanel.considerChildTags;
            }
        }

        //only direct children filter
        if (this.checkboxOnlyDirectChildren) {
            params["only_direct_children"] = this.checkboxOnlyDirectChildren.getValue();
        }

        if (typeof this.selectObjectType !=='undefined') {
            params['filter_by_object_type'] = this.selectObjectType.getValue();
        }

        //only unreferenced filter
        if (this.checkboxOnlyUnreferenced) {
            params["only_unreferenced"] = this.checkboxOnlyUnreferenced.getValue();
        }

        var fields = this.getGridConfig().columns;
        var fieldKeys = Object.keys(fields);
        params["fields[]"] = fieldKeys;

        return params;

    }
};
