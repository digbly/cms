<script type="application/json" id="customizer-boot">{!! $bootJson !!}</script>
<script>
    document.addEventListener('alpine:init', () => {
        const boot = JSON.parse(document.getElementById('customizer-boot').textContent);

        const isPlainObject = (value) => value !== null && typeof value === 'object' && !Array.isArray(value);
        const toList = (value) => (value === null || value === undefined ? [] : Array.isArray(value) ? value : Object.values(value));
        const toMap = (value) => (isPlainObject(value) ? Object.assign({}, value) : {});
        const cloneData = (value) => (isPlainObject(value) ? Object.assign({}, value) : {});
        const genKey = () => Date.now().toString(36) + '-' + Math.random().toString(36).slice(2, 10);
        const normalizeKey = (value) => String(value === null || value === undefined ? '' : value).toLowerCase().replace(/[^a-z0-9]/g, '');

        const normalizeBlocks = (raw) => {
            const result = {};

            Object.entries(toMap(raw)).forEach(([containerKey, items]) => {
                result[containerKey] = toList(items).map((item) => ({
                    id: item.id === undefined ? null : item.id,
                    block: item.block,
                    label: item.label || '',
                    data: cloneData(item.data),
                    _key: item.id !== null && item.id !== undefined ? 'block-' + item.id : 'block-' + genKey(),
                }));
            });

            return result;
        };

        const normalizeWidgets = (raw) => {
            const result = {};

            Object.entries(toMap(raw)).forEach(([sidebarKey, items]) => {
                result[sidebarKey] = toList(items).map((item) => ({
                    id: item.id || '',
                    widget: item.widget,
                    label: item.label || '',
                    data: cloneData(item.data),
                    _tempKey: item.id ? 'widget-' + item.id : 'widget-' + genKey(),
                }));
            });

            return result;
        };

        const bootPanels = toList(boot.panels);
        const homePageKey = boot.homePageKey || 'home_page';
        const homePageIsTheme = boot.homePageIsTheme !== false;
        const hasChilds = (item) => !!item
            && Object.prototype.hasOwnProperty.call(item, 'childs')
            && item.childs !== null
            && item.childs !== undefined;

        const findSection = (panelKey, sectionKey) => {
            if (!sectionKey) {
                return null;
            }

            if (panelKey) {
                const panel = bootPanels.find((item) => item.key === panelKey);

                if (!panel) {
                    return null;
                }

                return toList(panel.childs).find((section) => section.key === sectionKey) || null;
            }

            return bootPanels.find((item) => item.key === sectionKey && !hasChilds(item)) || null;
        };

        window.Alpine.data('customizer', () => ({
            locale: boot.locale || 'en',
            pages: toList(boot.pages),
            pageTemplates: toList(boot.pageTemplates),
            availableBlocks: toList(boot.availableBlocks),
            widgetDefs: toList(boot.widgetDefinitions),
            sidebars: toList(boot.sidebarDefinitions),
            values: { setting: {}, theme_setting: {} },
            homeBlocks: {},
            homeBlocksPageId: '',
            homeBlocksLoading: false,
            homeBlocksError: '',
            homeBlocksRequestId: 0,
            widgetItems: {},
            expanded: {},
            view: 'main',
            activePanelKey: null,
            activeSectionKey: null,
            device: 'desktop',
            previewUrl: boot.previewUrl || 'about:blank',
            previewNonce: 0,
            notice: null,
            isSaving: false,

            init() {
                const settings = boot.settings || {};

                this.values = {
                    setting: toMap(settings.setting),
                    theme_setting: toMap(settings.theme_setting),
                };
                this.homeBlocks = normalizeBlocks(boot.homePageBlocks);
                this.homeBlocksPageId = this.homePageValue();
                this.widgetItems = normalizeWidgets(boot.sidebarWidgets);
            },

            /* Navigation -------------------------------------------------- */
            openItem(key, isPanel) {
                this.activePanelKey = isPanel ? key : null;
                this.activeSectionKey = isPanel ? null : key;
                this.view = isPanel ? 'panel' : 'section';
            },

            openSection(panelKey, sectionKey) {
                this.activePanelKey = panelKey;
                this.activeSectionKey = sectionKey;
                this.view = 'section';
            },

            navigateBack() {
                if (this.view === 'section' && this.activePanelKey) {
                    this.view = 'panel';
                    this.activeSectionKey = null;

                    return;
                }

                this.view = 'main';
                this.activePanelKey = null;
                this.activeSectionKey = null;
            },

            activeTitle() {
                if (this.view === 'section') {
                    const section = findSection(this.activePanelKey, this.activeSectionKey);

                    return section ? section.title : '';
                }

                if (this.view === 'panel') {
                    const panel = bootPanels.find((item) => item.key === this.activePanelKey);

                    return panel ? panel.title : '';
                }

                return '';
            },

            /* Settings ---------------------------------------------------- */
            setSetting(key, value, isTheme = false) {
                const group = isTheme ? 'theme_setting' : 'setting';

                this.values[group] = Object.assign({}, this.values[group], { [key]: value });
            },

            onMediaChange(detail) {
                if (!detail) {
                    return;
                }

                const target = (boot.mediaControls || {})[detail.key] || { settings: detail.key, isTheme: false };

                this.setSetting(target.settings, detail.id === undefined ? null : detail.id, !!target.isTheme);
            },

            /* Preview ----------------------------------------------------- */
            previewSrc() {
                const base = this.previewUrl || 'about:blank';

                if (this.previewNonce === 0 || base === 'about:blank') {
                    return base;
                }

                return base + (base.includes('?') ? '&' : '?') + '_customize_preview=' + this.previewNonce;
            },

            reloadPreview() {
                this.previewNonce += 1;
            },

            /* Homepage blocks --------------------------------------------- */
            homePageValue() {
                const group = homePageIsTheme ? this.values.theme_setting : this.values.setting;
                const value = group[homePageKey];

                return value === null || value === undefined ? '' : String(value);
            },

            async onHomePageChange(pageId) {
                const targetId = pageId === null || pageId === undefined ? '' : String(pageId);
                const requestId = ++this.homeBlocksRequestId;

                this.setSetting(homePageKey, targetId, homePageIsTheme);
                this.homeBlocks = {};
                this.homeBlocksPageId = '';
                this.homeBlocksError = '';
                this.homeBlocksLoading = false;

                if (!targetId) {
                    return;
                }

                this.homeBlocksLoading = true;

                try {
                    const url = String(boot.routes.pageBlocks).replace('__PAGE__', encodeURIComponent(targetId));
                    const response = await fetch(url, {
                        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        credentials: 'same-origin',
                    });

                    if (!response.ok) {
                        throw new Error('Request failed with status ' + response.status);
                    }

                    const payload = await response.json();

                    if (requestId !== this.homeBlocksRequestId) {
                        return;
                    }

                    this.homeBlocks = normalizeBlocks(payload && payload.blocks ? payload.blocks : {});
                    this.homeBlocksPageId = targetId;
                } catch (error) {
                    if (requestId !== this.homeBlocksRequestId) {
                        return;
                    }

                    // Leave homeBlocksPageId empty and the error visible so
                    // Publish stays disabled and the server never receives an
                    // empty block tree for the newly selected page.
                    this.homeBlocksError = boot.i18n.blocksLoadFailed;
                } finally {
                    if (requestId === this.homeBlocksRequestId) {
                        this.homeBlocksLoading = false;
                    }
                }
            },

            blocksReady() {
                const targetId = this.homePageValue();

                if (!targetId) {
                    return true;
                }

                return !this.homeBlocksLoading
                    && !this.homeBlocksError
                    && this.homeBlocksPageId === targetId;
            },

            selectedPage() {
                const value = this.homePageValue();

                if (!value) {
                    return null;
                }

                return this.pages.find((page) => String(page.id) === value) || null;
            },

            templateBlocks() {
                const page = this.selectedPage();

                if (!page) {
                    return null;
                }

                const template = this.pageTemplates.find((item) => item.key === page.template);

                if (!template || !template.blocks) {
                    return null;
                }

                return Object.keys(template.blocks).length > 0 ? template.blocks : null;
            },

            blocksFor(containerKey) {
                return toList(this.homeBlocks[containerKey]);
            },

            blockHasDescription(blockKey) {
                return normalizeKey(blockKey) !== 'posts';
            },

            blockHasLimit(blockKey) {
                return normalizeKey(blockKey) === 'posts';
            },

            blockLimitValue(item) {
                const parsed = Number(item && item.data ? item.data.limit : undefined);

                return Number.isFinite(parsed) && parsed > 0 ? parsed : 6;
            },

            pickBlock(containerKey, event) {
                const select = event.target;
                const value = select ? select.value : '';

                if (value) {
                    this.addBlock(containerKey, value);

                    if (select) {
                        select.value = '';
                    }
                }
            },

            addBlock(containerKey, blockKey) {
                const definition = this.availableBlocks.find((item) => item.key === blockKey);

                if (!definition) {
                    return;
                }

                const item = {
                    id: null,
                    block: definition.key,
                    label: definition.label || definition.key,
                    data: {},
                    _key: 'block-' + genKey(),
                };

                this.homeBlocks = Object.assign({}, this.homeBlocks, {
                    [containerKey]: [...this.blocksFor(containerKey), item],
                });
            },

            removeBlock(containerKey, index) {
                const list = this.blocksFor(containerKey).slice();

                if (index < 0 || index >= list.length) {
                    return;
                }

                list.splice(index, 1);
                this.homeBlocks = Object.assign({}, this.homeBlocks, { [containerKey]: list });
            },

            moveBlock(containerKey, index, direction) {
                const list = this.blocksFor(containerKey).slice();
                const target = direction === 'up' ? index - 1 : index + 1;

                if (target < 0 || target >= list.length || index < 0 || index >= list.length) {
                    return;
                }

                const moved = list[index];
                list[index] = list[target];
                list[target] = moved;
                this.homeBlocks = Object.assign({}, this.homeBlocks, { [containerKey]: list });
            },

            setBlockData(containerKey, index, field, value) {
                const list = this.blocksFor(containerKey);
                const item = list[index];

                if (!item) {
                    return;
                }

                item.data = Object.assign({}, item.data || {}, { [field]: value });
            },

            setBlockLimit(containerKey, index, raw) {
                const parsed = Number(raw);
                const limit = Number.isFinite(parsed) && parsed > 0 ? Math.floor(parsed) : 6;

                this.setBlockData(containerKey, index, 'limit', limit);
            },

            blocksPayload() {
                const result = {};

                Object.entries(this.homeBlocks || {}).forEach(([containerKey, items]) => {
                    result[containerKey] = toList(items).map((item) => ({
                        id: item.id === undefined ? null : item.id,
                        block: item.block,
                        label: item.label || '',
                        data: item.data || {},
                    }));
                });

                return result;
            },

            /* Widgets ----------------------------------------------------- */
            widgetsForSidebar(sidebarKey) {
                return toList(this.widgetItems[sidebarKey]);
            },

            availableWidgets(sidebar) {
                return this.widgetDefs.filter((widget) => {
                    const allowed = Array.isArray(widget.only) ? widget.only : [];

                    return allowed.length === 0 || allowed.includes(sidebar.key);
                });
            },

            widgetHasLimit(widgetKey) {
                return ['recentposts', 'popularposts'].includes(normalizeKey(widgetKey));
            },

            widgetLimitValue(item) {
                const parsed = Number(item && item.data ? item.data.limit : undefined);

                return Number.isFinite(parsed) && parsed > 0 ? parsed : 5;
            },

            expandedKey(sidebarKey, item) {
                return sidebarKey + ':' + (item && item._tempKey ? item._tempKey : '');
            },

            isWidgetExpanded(sidebarKey, item) {
                return !!this.expanded[this.expandedKey(sidebarKey, item)];
            },

            toggleWidget(sidebarKey, item) {
                const key = this.expandedKey(sidebarKey, item);

                this.expanded = Object.assign({}, this.expanded, { [key]: !this.expanded[key] });
            },

            pickWidget(sidebarKey, event) {
                const select = event.target;
                const value = select ? select.value : '';

                if (value) {
                    this.addWidget(sidebarKey, value);

                    if (select) {
                        select.value = '';
                    }
                }
            },

            addWidget(sidebarKey, widgetKey) {
                const definition = this.widgetDefs.find((item) => item.key === widgetKey);

                if (!definition) {
                    return;
                }

                const item = {
                    id: '',
                    widget: definition.key,
                    label: definition.label || definition.key,
                    data: {},
                    _tempKey: 'widget-' + genKey(),
                };

                this.widgetItems = Object.assign({}, this.widgetItems, {
                    [sidebarKey]: [...this.widgetsForSidebar(sidebarKey), item],
                });
            },

            removeWidget(sidebarKey, index) {
                const list = this.widgetsForSidebar(sidebarKey).slice();

                if (index < 0 || index >= list.length) {
                    return;
                }

                list.splice(index, 1);
                this.widgetItems = Object.assign({}, this.widgetItems, { [sidebarKey]: list });
            },

            moveWidget(sidebarKey, index, direction) {
                const list = this.widgetsForSidebar(sidebarKey).slice();
                const target = direction === 'up' ? index - 1 : index + 1;

                if (target < 0 || target >= list.length || index < 0 || index >= list.length) {
                    return;
                }

                const moved = list[index];
                list[index] = list[target];
                list[target] = moved;
                this.widgetItems = Object.assign({}, this.widgetItems, { [sidebarKey]: list });
            },

            setWidgetLabel(sidebarKey, index, value) {
                const list = this.widgetsForSidebar(sidebarKey);

                if (!list[index]) {
                    return;
                }

                list[index].label = value;
            },

            setWidgetLimit(sidebarKey, index, raw) {
                const list = this.widgetsForSidebar(sidebarKey);
                const item = list[index];

                if (!item) {
                    return;
                }

                const parsed = Number(raw);
                const limit = Number.isFinite(parsed) && parsed > 0 ? Math.floor(parsed) : 5;

                item.data = Object.assign({}, item.data || {}, { limit });
            },

            widgetsPayload() {
                const result = {};

                Object.entries(this.widgetItems || {}).forEach(([sidebarKey, items]) => {
                    result[sidebarKey] = toList(items).map((item) => ({
                        id: item.id || '',
                        widget: item.widget,
                        label: item.label || '',
                        data: item.data || {},
                    }));
                });

                return result;
            },

            /* Publishing -------------------------------------------------- */
            showNotice(type, message) {
                this.notice = { type, message };
            },

            async save() {
                if (this.isSaving) {
                    return;
                }

                if (!this.blocksReady()) {
                    this.showNotice('error', boot.i18n.blocksLoadFailed);

                    return;
                }

                this.isSaving = true;
                this.notice = null;

                try {
                    const response = await fetch(boot.routes.update, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'Content-Type': 'application/json',
                            Accept: 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': boot.csrfToken,
                        },
                        body: JSON.stringify({
                            locale: this.locale,
                            setting: this.values.setting,
                            theme_setting: this.values.theme_setting,
                            blocks: this.blocksPayload(),
                            blocks_page_id: this.homeBlocksPageId || null,
                            widgets: this.widgetsPayload(),
                        }),
                    });

                    if (!response.ok) {
                        this.showNotice('error', boot.i18n.saveFailed);

                        return;
                    }

                    this.showNotice('success', boot.i18n.saved);
                    this.reloadPreview();
                } catch (error) {
                    this.showNotice('error', boot.i18n.saveFailed);
                } finally {
                    this.isSaving = false;
                }
            },
        }));
    });
</script>
