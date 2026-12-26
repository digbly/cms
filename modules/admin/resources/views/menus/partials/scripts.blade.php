{{--
    Alpine component for the menu manager. Registered on `window` before Alpine
    boots (this classic script runs while the page is parsed, while the Vite
    module that calls Alpine.start() is deferred).
--}}
<script>
    window.adminMenuManager = function () {
        const config = @js($menuPageConfig);
        const MAX_DEPTH = 2;
        const INDENT_STEP = 24;
        const isTempId = (id) => String(id ?? '').startsWith('new-');
        let tempCounter = 0;
        let sortableInstance = null;

        const makeTempId = (suffix) => 'new-' + Date.now() + '-' + suffix + '-' + (++tempCounter);
        const clone = (value) => JSON.parse(JSON.stringify(value ?? null));
        // Built by concatenation so Blade never treats the placeholders as echo tags.
        const NAME_PLACEHOLDER = '{' + '{name}}';
        const LEVEL_PLACEHOLDER = '{' + '{level}}';
        const LEVEL_FALLBACK = 'Lvl ' + LEVEL_PLACEHOLDER;

        return {
            menus: config.menus ?? [],
            boxes: config.boxes ?? [],
            locations: config.locations ?? { data: [], selected: {} },
            abilities: config.abilities ?? { create: false, update: false, delete: false },
            locale: config.locale ?? 'en',
            boxItemsUrl: config.boxItemsUrl ?? '',
            deleteDescriptionTemplate: config.deleteDescriptionTemplate ?? '',
            csrfToken: config.csrfToken ?? '',
            hasErrors: !!config.hasErrors,
            messages: config.messages ?? {},

            activeMenuId: null,
            isCreating: false,
            name: '',
            flatItems: [],
            selectedLocations: [],
            saving: false,
            errorMessage: '',

            openBox: null,
            boxTab: 'latest',
            boxSearchInput: '',
            boxSearch: '',
            boxItems: [],
            boxSelected: [],
            boxLoading: false,
            boxRequestId: 0,

            customOpen: false,
            customLabel: '',
            customLink: '',

            get activeMenu() {
                return this.menus.find((menu) => String(menu.id) === String(this.activeMenuId)) ?? null;
            },

            get treeItems() {
                return this.buildTree(this.normalizeFlat(this.flatItems));
            },

            get contentJson() {
                return JSON.stringify(this.serializeItems(this.treeItems));
            },

            get deleteDescription() {
                return this.deleteDescriptionTemplate.replace(NAME_PLACEHOLDER, this.name || '');
            },

            init() {
                const requested = config.selectedMenuId;
                const fallback = this.menus[0]?.id ?? null;

                this.activeMenuId =
                    requested && this.menus.some((menu) => String(menu.id) === String(requested))
                        ? requested
                        : fallback;
                this.isCreating = this.hasErrors && !!this.abilities.create;

                // Drop a stale ?menu value (e.g. the requested menu was deleted).
                try {
                    const url = new URL(window.location.href);
                    const queryMenu = url.searchParams.get('menu');

                    if (queryMenu !== null && String(queryMenu) !== String(this.activeMenuId)) {
                        if (this.activeMenuId) {
                            url.searchParams.set('menu', this.activeMenuId);
                        } else {
                            url.searchParams.delete('menu');
                        }

                        window.history.replaceState({}, '', url.toString());
                    }
                } catch (error) {
                    // History updates are a convenience only.
                }

                this.loadActiveMenu();
                this.$nextTick(() => this.setupSortable());
            },

            /* ------------------------------------------------------------------
             * Menu selection / loading
             * ------------------------------------------------------------------ */

            loadActiveMenu() {
                const menu = this.activeMenu;

                if (!menu) {
                    this.name = '';
                    this.flatItems = [];
                    this.selectedLocations = [];

                    return;
                }

                this.name = menu.name ?? '';
                this.flatItems = this.flattenTree(clone(menu.items ?? []));
                this.selectedLocations = Object.entries(this.locations.selected ?? {})
                    .filter(([key, menuId]) => key !== '' && String(menuId) === String(menu.id))
                    .map(([key]) => key);

                // Browsers may restore form control state on reload; make sure the
                // checkboxes mirror the server state again after that happens.
                this.$nextTick(() => this.syncLocationCheckboxes());
                window.setTimeout(() => this.syncLocationCheckboxes(), 150);
            },

            syncLocationCheckboxes() {
                (this.locations.data ?? []).forEach((location) => {
                    const input = document.getElementById('menu-location-' + location.key);

                    if (input) {
                        input.checked = this.selectedLocations.includes(location.key);
                    }
                });
            },

            selectMenu(id) {
                if (String(id) === String(this.activeMenuId)) {
                    return;
                }

                this.activeMenuId = id;
                this.errorMessage = '';
                this.openBox = null;
                this.loadActiveMenu();
                this.rememberSelectionInUrl();
                this.$nextTick(() => this.setupSortable());
            },

            /**
             * Keep the active menu in the query string so reloads and the
             * server's `back()` redirect after saving/deleting land on it.
             */
            rememberSelectionInUrl() {
                if (!this.activeMenuId) {
                    return;
                }

                try {
                    const url = new URL(window.location.href);

                    if (url.searchParams.get('menu') !== String(this.activeMenuId)) {
                        url.searchParams.set('menu', this.activeMenuId);
                        window.history.replaceState({}, '', url.toString());
                    }
                } catch (error) {
                    // History updates are a convenience only.
                }
            },

            /* ------------------------------------------------------------------
             * Tree <-> flat list helpers (mirrors the former React MenuBuilder)
             * ------------------------------------------------------------------ */

            flattenTree(items, depth = 0) {
                let result = [];

                (items ?? []).forEach((item) => {
                    const { children, ...rest } = item;
                    const itemDepth = Math.min(depth, MAX_DEPTH);

                    result.push({
                        ...rest,
                        label: rest.label ?? '',
                        link: rest.link ?? '',
                        target: rest.target || '_self',
                        is_custom: !!rest.is_custom,
                        is_home: !!rest.is_home,
                        box_key: rest.box_key ?? null,
                        menuable_id: rest.menuable_id ?? null,
                        menuable_type: rest.menuable_type ?? null,
                        menuable_class_name: rest.menuable_class_name ?? null,
                        children: [],
                        depth: itemDepth,
                        expanded: false,
                    });

                    if (Array.isArray(children) && children.length > 0) {
                        result = result.concat(this.flattenTree(children, itemDepth + 1));
                    }
                });

                return result;
            },

            normalizeFlat(list) {
                let previousDepth = -1;

                return list.map((item, index) => {
                    let depth = Math.max(0, Math.min(MAX_DEPTH, item.depth ?? 0));

                    if (index === 0) {
                        depth = 0;
                    } else if (depth > previousDepth + 1) {
                        depth = previousDepth + 1;
                    }

                    previousDepth = depth;

                    return { ...item, depth };
                });
            },

            buildTree(flatItems) {
                const root = [];
                const lastActiveAtDepth = {};

                flatItems.forEach((item) => {
                    const node = {
                        id: item.id,
                        label: item.label ?? '',
                        link: item.link ?? null,
                        target: item.target || '_self',
                        is_custom: !!item.is_custom,
                        is_home: !!item.is_home,
                        box_key: item.box_key ?? null,
                        menuable_id: item.menuable_id ?? null,
                        menuable_type: item.menuable_type ?? null,
                        menuable_class_name: item.menuable_class_name ?? null,
                        children: [],
                    };

                    if (item.depth === 0) {
                        root.push(node);
                        lastActiveAtDepth[0] = node;
                    } else {
                        const parent = lastActiveAtDepth[item.depth - 1];

                        if (parent) {
                            parent.children.push(node);
                        } else {
                            root.push(node);
                        }

                        lastActiveAtDepth[item.depth] = node;
                    }
                });

                return root;
            },

            /**
             * Build the payload expected by SyncMenuItems:
             *  - existing items keep their id,
             *  - box items send `key` + `menuable_id` (the box resolves the class),
             *  - custom links send `is_custom`, `link` and the optional `is_home` flag.
             */
            serializeItems(items) {
                return items.map((item) => {
                    const payload = {
                        label: item.label ?? '',
                        target: item.target || '_self',
                        children: this.serializeItems(item.children ?? []),
                    };

                    if (!isTempId(item.id)) {
                        payload.id = item.id;
                    }

                    if (item.is_custom) {
                        payload.is_custom = 1;
                        payload.link = item.link ?? '';
                        payload.is_home = item.is_home ? 1 : 0;
                    } else {
                        payload.key = item.box_key;
                        payload.menuable_id = item.menuable_id;
                    }

                    return payload;
                });
            },

            /* ------------------------------------------------------------------
             * Builder actions
             * ------------------------------------------------------------------ */

            commitFlat(list) {
                this.flatItems = this.normalizeFlat(list);
            },

            levelBorder(depth) {
                return [
                    'border-l-4 border-l-indigo-500',
                    'border-l-4 border-l-emerald-500',
                    'border-l-4 border-l-amber-500',
                ][depth] ?? 'border-l-4 border-l-slate-200';
            },

            levelBadge(depth) {
                return [
                    'bg-indigo-500/10 text-indigo-600 dark:text-indigo-400',
                    'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400',
                    'bg-amber-500/10 text-amber-600 dark:text-amber-400',
                ][depth] ?? 'bg-slate-500/10 text-slate-500';
            },

            levelLabel(depth) {
                return (this.messages.level ?? LEVEL_FALLBACK).replace(LEVEL_PLACEHOLDER, String(depth + 1));
            },

            toggleExpanded(id) {
                const item = this.flatItems.find((entry) => entry.id === id);

                if (item) {
                    item.expanded = !item.expanded;
                }
            },

            removeItem(id) {
                this.commitFlat(this.flatItems.filter((item) => item.id !== id));
            },

            canIndent(item, index) {
                const previousDepth = index > 0 ? this.flatItems[index - 1].depth : -1;

                return item.depth < MAX_DEPTH && item.depth <= previousDepth;
            },

            canOutdent(item) {
                return item.depth > 0;
            },

            indentItem(index) {
                if (index < 0 || index >= this.flatItems.length) {
                    return;
                }

                this.commitFlat(
                    this.flatItems.map((item, position) =>
                        position === index ? { ...item, depth: item.depth + 1 } : item
                    )
                );
            },

            outdentItem(index) {
                if (index < 0 || index >= this.flatItems.length) {
                    return;
                }

                this.commitFlat(
                    this.flatItems.map((item, position) =>
                        position === index ? { ...item, depth: item.depth - 1 } : item
                    )
                );
            },

            moveItem(index, offset) {
                const target = index + offset;

                if (index < 0 || index >= this.flatItems.length || target < 0 || target >= this.flatItems.length) {
                    return;
                }

                const next = [...this.flatItems];
                const [moved] = next.splice(index, 1);
                next.splice(target, 0, moved);
                this.commitFlat(next);
            },

            setupSortable() {
                if (sortableInstance || !window.Sortable) {
                    return;
                }

                const list = this.$refs.builderList;

                if (!list) {
                    return;
                }

                sortableInstance = window.Sortable.create(list, {
                    animation: 150,
                    handle: '[data-drag-handle]',
                    draggable: '[data-menu-item]',
                    ghostClass: 'opacity-40',
                    onEnd: () => {
                        const order = Array.from(list.querySelectorAll('[data-menu-item]')).map((node) =>
                            node.getAttribute('data-id')
                        );

                        if (order.length !== this.flatItems.length) {
                            return;
                        }

                        const byId = new Map(this.flatItems.map((item) => [item.id, item]));
                        this.flatItems = order.map((id) => byId.get(id)).filter(Boolean);
                    },
                });
            },

            /* ------------------------------------------------------------------
             * Add items: content boxes
             * ------------------------------------------------------------------ */

            toggleBox(key) {
                if (this.openBox === key) {
                    this.openBox = null;

                    return;
                }

                this.openBox = key;
                this.boxTab = 'latest';
                this.boxSearchInput = '';
                this.boxSearch = '';
                this.boxSelected = [];
                this.boxItems = [];
                this.loadBoxItems(key);
            },

            switchBoxTab(key, tab) {
                if (this.boxTab === tab) {
                    return;
                }

                this.boxTab = tab;
                this.boxSelected = [];

                if (tab === 'search') {
                    this.boxSearch = this.boxSearchInput.trim();
                }

                this.loadBoxItems(key);
            },

            applyBoxSearch(key) {
                this.boxSearch = this.boxSearchInput.trim();

                if (this.boxTab === 'search') {
                    this.loadBoxItems(key);
                }
            },

            async loadBoxItems(key) {
                if (!this.boxItemsUrl || this.openBox !== key) {
                    return;
                }

                this.boxRequestId += 1;
                const requestId = this.boxRequestId;

                this.boxLoading = true;
                this.boxSelected = [];
                this.boxItems = [];

                let url = this.boxItemsUrl.replace('__BOX__', encodeURIComponent(key));

                if (this.boxTab === 'search' && this.boxSearch !== '') {
                    url += (url.includes('?') ? '&' : '?') + 'q=' + encodeURIComponent(this.boxSearch);
                }

                try {
                    const response = await fetch(url, {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        credentials: 'same-origin',
                    });

                    if (!response.ok) {
                        throw new Error('Request failed with status ' + response.status);
                    }

                    const data = await response.json();

                    if (requestId !== this.boxRequestId) {
                        return;
                    }

                    this.boxItems = (data.results ?? []).map((item) => ({
                        ...item,
                        id: String(item.id),
                    }));
                } catch (error) {
                    if (requestId === this.boxRequestId) {
                        this.boxItems = [];
                    }
                } finally {
                    if (requestId === this.boxRequestId) {
                        this.boxLoading = false;
                    }
                }
            },

            toggleBoxItem(id, checked) {
                const value = String(id);

                if (checked) {
                    if (!this.boxSelected.includes(value)) {
                        this.boxSelected = [...this.boxSelected, value];
                    }
                } else {
                    this.boxSelected = this.boxSelected.filter((entry) => entry !== value);
                }
            },

            toggleAllBoxItems(checked) {
                this.boxSelected = checked ? this.boxItems.map((item) => String(item.id)) : [];
            },

            addBoxSelected(key) {
                const selected = this.boxItems.filter((item) => this.boxSelected.includes(String(item.id)));

                if (selected.length === 0) {
                    return;
                }

                const additions = selected.map((item) => ({
                    id: makeTempId('box'),
                    label: item.text ?? '',
                    link: '',
                    target: '_self',
                    is_custom: false,
                    is_home: false,
                    box_key: key,
                    menuable_id: String(item.id),
                    menuable_type: item.menuable_class ?? null,
                    menuable_class_name: item.menuable_class_name ?? null,
                    children: [],
                    depth: 0,
                    expanded: false,
                }));

                this.flatItems = this.normalizeFlat([...this.flatItems, ...additions]);
                this.boxSelected = [];
            },

            /* ------------------------------------------------------------------
             * Add items: custom link
             * ------------------------------------------------------------------ */

            addCustomLink() {
                const label = this.customLabel.trim();
                const link = this.customLink.trim();

                if (!label || !link) {
                    return;
                }

                this.flatItems = this.normalizeFlat([
                    ...this.flatItems,
                    {
                        id: makeTempId('custom'),
                        label,
                        link,
                        target: '_self',
                        is_custom: true,
                        is_home: false,
                        box_key: 'custom',
                        menuable_id: null,
                        menuable_type: null,
                        menuable_class_name: null,
                        children: [],
                        depth: 0,
                        expanded: false,
                    },
                ]);

                this.customLabel = '';
                this.customLink = '';
            },

            /* ------------------------------------------------------------------
             * Save
             * ------------------------------------------------------------------ */

            async saveMenu() {
                if (!this.activeMenu || this.saving || !this.abilities.update) {
                    return;
                }

                this.saving = true;
                this.errorMessage = '';
                this.rememberSelectionInUrl();

                const locationKeys = (this.locations.data ?? []).map((location) => location.key);

                try {
                    const response = await fetch(this.activeMenu.updateUrl, {
                        method: 'PUT',
                        credentials: 'same-origin',
                        // Do not follow the redirect: let the browser reload the current URL so the
                        // flashed success notice set by the server is still available to render.
                        redirect: 'manual',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': this.csrfToken,
                        },
                        body: JSON.stringify({
                            name: this.name,
                            content: this.contentJson,
                            locale: this.locale,
                            location: this.selectedLocations.filter((key) => locationKeys.includes(key)),
                        }),
                    });

                    if (response.type === 'opaqueredirect' || response.status === 0) {
                        window.location.reload();

                        return;
                    }

                    if (response.status === 422) {
                        const payload = await response.json().catch(() => ({}));
                        const messages = Object.values(payload.errors ?? {}).flat();

                        this.errorMessage = messages.length
                            ? messages.join(' ')
                            : this.messages.saveFailed ?? 'Failed to save the menu.';

                        return;
                    }

                    if (response.ok) {
                        window.location.reload();

                        return;
                    }

                    this.errorMessage = this.messages.saveFailed ?? 'Failed to save the menu.';
                } catch (error) {
                    this.errorMessage = this.messages.saveFailed ?? 'Failed to save the menu.';
                } finally {
                    this.saving = false;
                }
            },
        };
    };
</script>
