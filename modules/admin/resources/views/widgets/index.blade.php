@extends('admin::layouts.app')

@section('content')
    @php
        $widgets = $widgets ?? [];
        $sidebars = $sidebars ?? [];
        $sidebarWidgets = $sidebar_widgets ?? [];
        $canUpdate = (bool) ($abilities['update'] ?? false);

        $widgetEditorConfig = [
            'widgets' => $widgets,
            'sidebars' => $sidebars,
            'sidebarWidgets' => $sidebarWidgets,
            'theme' => $theme ?? null,
            'locale' => $locale ?? app()->getLocale(),
            'canUpdate' => $canUpdate,
            'updateUrls' => collect($sidebars)
                ->mapWithKeys(fn (array $sidebar): array => [
                    $sidebar['key'] => route('admin.widgets.update', ['sidebar' => $sidebar['key']]),
                ])
                ->all(),
            'messages' => [
                'saveFailed' => trans_or('admin.widgets.errors.saveFailed', 'Failed to save the sidebar.'),
            ],
        ];
    @endphp

    <div class="mb-6">
        <h1 class="truncate text-2xl font-bold tracking-tight text-slate-900 dark:text-white">{{ $title }}</h1>
        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
            {{ trans_or('admin.widgets.subtitle', 'Manage the widgets displayed in your theme sidebars.') }}
        </p>
    </div>

    <div
        id="widgets-editor"
        class="grid grid-cols-1 gap-6 lg:grid-cols-3"
        x-data="(() => {
            const config = @js($widgetEditorConfig);
            const generateTempKey = () => Date.now().toString(36) + '-' + Math.random().toString(36).slice(2, 10);
            const normalize = (value) => String(value ?? '').toLowerCase().replace(/[^a-z0-9]/g, '');
            const limitForms = ['default::recentposts', 'default::popularposts'];
            const toNumber = (value, fallback) => {
                const parsed = Number(value);

                return Number.isFinite(parsed) && parsed > 0 ? parsed : fallback;
            };
            const buildItem = (item) => ({
                id: item.id ?? '',
                widget: item.widget,
                label: item.label ?? '',
                data: item.data ?? {},
                _tempKey: generateTempKey(),
            });
            const buildItems = (source) => {
                const result = {};

                (config.sidebars ?? []).forEach((sidebar) => {
                    result[sidebar.key] = (source?.[sidebar.key] ?? []).map(buildItem);
                });

                Object.entries(source ?? {}).forEach(([key, list]) => {
                    if (result[key] === undefined) {
                        result[key] = (list ?? []).map(buildItem);
                    }
                });

                return result;
            };

            return {
                widgets: config.widgets ?? [],
                sidebars: config.sidebars ?? [],
                theme: config.theme ?? null,
                locale: config.locale ?? 'en',
                canUpdate: !!config.canUpdate,
                updateUrls: config.updateUrls ?? {},
                messages: config.messages ?? {},
                items: buildItems(config.sidebarWidgets),
                openWidget: null,
                expanded: {},
                processing: null,
                error: null,

                addWidget(widgetKey, sidebarKey) {
                    const widget = this.widgets.find((entry) => entry.key === widgetKey);

                    if (!widget) {
                        return;
                    }

                    if (!Array.isArray(this.items[sidebarKey])) {
                        this.items[sidebarKey] = [];
                    }

                    this.items[sidebarKey].push({
                        id: '',
                        widget: widget.key,
                        label: widget.label,
                        data: {},
                        _tempKey: generateTempKey(),
                    });
                    this.openWidget = null;
                },

                removeItem(sidebarKey, tempKey) {
                    this.items[sidebarKey] = (this.items[sidebarKey] ?? []).filter(
                        (item) => item._tempKey !== tempKey
                    );
                },

                moveItem(sidebarKey, fromIndex, toIndex) {
                    const current = this.items[sidebarKey] ?? [];

                    if (
                        fromIndex === toIndex ||
                        fromIndex < 0 ||
                        toIndex < 0 ||
                        fromIndex >= current.length ||
                        toIndex >= current.length
                    ) {
                        return;
                    }

                    const next = [...current];
                    const [moved] = next.splice(fromIndex, 1);
                    next.splice(toIndex, 0, moved);
                    this.items[sidebarKey] = next;
                },

                toggleExpanded(tempKey) {
                    this.expanded[tempKey] = !this.expanded[tempKey];
                },

                isExpanded(tempKey) {
                    return !!this.expanded[tempKey];
                },

                hasLimit(item) {
                    const key = normalize(this.theme ?? '') + '::' + normalize(item.widget);

                    return limitForms.includes(key);
                },

                limitValue(item) {
                    return toNumber(item.data?.limit, 5);
                },

                setLimit(item, rawValue) {
                    if (!item.data) {
                        item.data = {};
                    }

                    item.data.limit = toNumber(rawValue, 5);
                },

                initSortable(el, sidebarKey) {
                    if (!window.Sortable) {
                        return;
                    }

                    window.Sortable.create(el, {
                        handle: '.widget-drag-handle',
                        draggable: '[data-widget-item]',
                        animation: 150,
                        onEnd: (event) => {
                            const oldIndex = event.oldIndex;
                            const newIndex = event.newIndex;

                            if (oldIndex === undefined || newIndex === undefined || oldIndex === newIndex) {
                                return;
                            }

                            // Let Alpine own the DOM: restore the pre-drag order, then reorder state.
                            const reference = event.from.children[oldIndex] ?? null;
                            event.from.insertBefore(event.item, reference);
                            this.moveItem(sidebarKey, oldIndex, newIndex);
                        },
                    });
                },

                async save(sidebarKey) {
                    if (this.processing) {
                        return;
                    }

                    this.processing = sidebarKey;
                    this.error = null;

                    const content = (this.items[sidebarKey] ?? []).map((item) => {
                        const entry = { widget: item.widget, label: item.label, data: item.data ?? {} };

                        if (item.id) {
                            entry.id = item.id;
                        }

                        return entry;
                    });

                    const token = document.querySelector('meta[name=csrf-token]')?.getAttribute('content') ?? '';

                    try {
                        const response = await fetch(this.updateUrls[sidebarKey], {
                            method: 'PUT',
                            // Do not follow the redirect: the browser reload below
                            // renders the page so the flashed success notice set by
                            // the controller is still available to the view.
                            redirect: 'manual',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': token,
                            },
                            credentials: 'same-origin',
                            body: JSON.stringify({ locale: this.locale, content }),
                        });

                        if (response.type === 'opaqueredirect' || response.status === 0) {
                            window.location.reload();

                            return;
                        }

                        if (response.status === 422) {
                            const payload = await response.json().catch(() => ({}));
                            const messages = Object.values(payload.errors ?? {}).flat();
                            this.error = messages[0] ?? this.messages.saveFailed ?? 'Failed to save the sidebar.';

                            return;
                        }

                        if (!response.ok) {
                            throw new Error('Request failed with status ' + response.status);
                        }

                        window.location.reload();
                    } catch (error) {
                        console.error('Failed to save the sidebar.', error);
                        this.error = this.messages.saveFailed ?? 'Failed to save the sidebar.';
                    } finally {
                        this.processing = null;
                    }
                },
            };
        })()"
    >
        {{-- Available widgets --}}
        <div class="lg:col-span-1">
            <div class="rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-white/10 dark:bg-slate-900">
                <div class="border-b border-slate-200 px-4 py-3 text-sm font-semibold dark:border-white/10">
                    {{ trans_or('admin.widgets.availableWidgets', 'Available widgets') }}
                </div>

                <div class="space-y-3 p-4">
                    @if (count($widgets) === 0)
                        <p class="text-sm text-slate-500 dark:text-slate-400">
                            {{ trans_or('admin.widgets.noWidgets', 'No widgets are registered for the active theme.') }}
                        </p>
                    @endif

                    @foreach ($widgets as $widget)
                        @php
                            $availableSidebars = collect($sidebars)
                                ->filter(fn (array $sidebar): bool => empty($widget['only']) || in_array($sidebar['key'], $widget['only'], true))
                                ->values();
                        @endphp

                        <div class="overflow-hidden rounded-xl border border-slate-200 dark:border-white/[0.08]">
                            <div class="flex items-center justify-between gap-2 bg-slate-50 p-3 dark:bg-white/[0.02]">
                                <div class="min-w-0">
                                    <h4 class="truncate font-medium text-slate-900 dark:text-slate-100">
                                        {{ $widget['label'] }}
                                    </h4>
                                    @if (! empty($widget['description']))
                                        <p class="text-xs text-slate-500 dark:text-slate-400">
                                            {{ $widget['description'] }}
                                        </p>
                                    @endif
                                </div>
                                <button
                                    type="button"
                                    aria-label="{{ trans_or('admin.widgets.addToSidebar', 'Add to sidebar') }}"
                                    @click="openWidget = openWidget === @js($widget['key']) ? null : @js($widget['key'])"
                                    class="p-1.5 text-slate-400 transition-colors hover:text-indigo-600"
                                >
                                    <span
                                        class="inline-flex transition-transform"
                                        :class="openWidget === @js($widget['key']) ? 'rotate-180' : ''"
                                    >
                                        <i data-lucide="chevron-down" class="h-4 w-4"></i>
                                    </span>
                                </button>
                            </div>

                            <div
                                x-show="openWidget === @js($widget['key'])"
                                x-cloak
                                class="space-y-2 border-t border-slate-200 p-3 dark:border-white/[0.08]"
                            >
                                <p class="text-xs text-slate-500 dark:text-slate-400">
                                    {{ trans_or('admin.widgets.addToSidebar', 'Add to sidebar') }}
                                </p>

                                @foreach ($availableSidebars as $availableSidebar)
                                    <button
                                        type="button"
                                        @click="addWidget(@js($widget['key']), @js($availableSidebar['key']))"
                                        class="w-full rounded-lg border border-indigo-100 px-3 py-2 text-left text-sm text-indigo-600 transition-colors hover:bg-indigo-50 dark:border-indigo-500/30 dark:text-indigo-400 dark:hover:bg-indigo-500/10"
                                    >
                                        {{ $availableSidebar['label'] }}
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Sidebars --}}
        <div class="space-y-6 lg:col-span-2">
            @foreach ($sidebars as $sidebar)
                @php
                    $sidebarKey = $sidebar['key'];
                @endphp

                <div class="rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-white/10 dark:bg-slate-900">
                    <div class="border-b border-slate-200 px-4 py-3 dark:border-white/10">
                        <div class="text-sm font-semibold">{{ $sidebar['label'] }}</div>
                        @if (! empty($sidebar['description']))
                            <div class="text-xs text-slate-500 dark:text-slate-400">
                                {{ $sidebar['description'] }}
                            </div>
                        @endif
                    </div>

                    <div class="p-4">
                        <form
                            method="POST"
                            action="{{ route('admin.widgets.update', ['sidebar' => $sidebarKey]) }}"
                            @submit.prevent="save(@js($sidebarKey))"
                        >
                            @csrf
                            @method('PUT')

                            <div class="mb-4 min-h-[64px] space-y-3 rounded-xl border border-dashed border-slate-300 p-3 dark:border-white/[0.1]">
                                <p
                                    x-show="(items[@js($sidebarKey)] ?? []).length === 0"
                                    x-cloak
                                    class="py-4 text-center text-sm text-slate-500 dark:text-slate-400"
                                >
                                    {{ trans_or('admin.widgets.noWidgetsInSidebar', 'No widgets in this sidebar yet.') }}
                                </p>

                                <div
                                    class="space-y-3"
                                    x-ref="sortableList"
                                    x-init="initSortable($el, @js($sidebarKey))"
                                >
                                    <template x-for="(item, index) in (items[@js($sidebarKey)] ?? [])" :key="item._tempKey">
                                        <div
                                            data-widget-item
                                            class="rounded-xl border border-slate-200 bg-white dark:border-white/[0.08] dark:bg-slate-900"
                                        >
                                            <div class="flex items-center justify-between gap-2 p-3">
                                                <button
                                                    type="button"
                                                    class="widget-drag-handle flex flex-1 cursor-grab select-none items-center gap-2 truncate text-left"
                                                    aria-label="Drag to reorder"
                                                >
                                                    <i data-lucide="grip-vertical" class="h-4 w-4 shrink-0 text-slate-400"></i>
                                                    <span
                                                        class="truncate font-medium text-slate-900 dark:text-slate-100"
                                                        x-text="item.label"
                                                    ></span>
                                                </button>

                                                <div class="flex items-center gap-1">
                                                    <button
                                                        type="button"
                                                        @click="moveItem(@js($sidebarKey), index, index - 1)"
                                                        :disabled="index === 0"
                                                        aria-label="Move up"
                                                        class="p-1.5 text-slate-400 transition-colors hover:text-indigo-600 disabled:pointer-events-none disabled:opacity-30"
                                                    >
                                                        <i data-lucide="chevron-up" class="h-4 w-4"></i>
                                                    </button>

                                                    <button
                                                        type="button"
                                                        @click="moveItem(@js($sidebarKey), index, index + 1)"
                                                        :disabled="index === (items[@js($sidebarKey)] ?? []).length - 1"
                                                        aria-label="Move down"
                                                        class="p-1.5 text-slate-400 transition-colors hover:text-indigo-600 disabled:pointer-events-none disabled:opacity-30"
                                                    >
                                                        <i data-lucide="chevron-down" class="h-4 w-4"></i>
                                                    </button>

                                                    <button
                                                        type="button"
                                                        @click="toggleExpanded(item._tempKey)"
                                                        aria-label="{{ trans_or('admin.widgets.toggle', 'Toggle settings') }}"
                                                        :aria-expanded="isExpanded(item._tempKey).toString()"
                                                        class="p-1.5 text-slate-400 transition-colors hover:text-indigo-600"
                                                    >
                                                        <span
                                                            class="inline-flex transition-transform"
                                                            :class="isExpanded(item._tempKey) ? 'rotate-180' : ''"
                                                        >
                                                            <i data-lucide="chevron-down" class="h-4 w-4"></i>
                                                        </span>
                                                    </button>
                                                </div>
                                            </div>

                                            <div
                                                x-show="isExpanded(item._tempKey)"
                                                x-cloak
                                                class="space-y-4 border-t border-slate-200 p-4 dark:border-white/[0.08]"
                                            >
                                                <div class="space-y-4">
                                                    <div>
                                                        <label
                                                            class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400"
                                                        >
                                                            {{ trans_or('admin.widgets.form.title', 'Title') }}
                                                        </label>
                                                        <input
                                                            type="text"
                                                            x-model="item.label"
                                                            class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3.5 py-2.5 text-sm text-slate-900 transition-all duration-150 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 dark:border-white/[0.08] dark:bg-slate-900/60 dark:text-white"
                                                        />
                                                    </div>

                                                    <template x-if="hasLimit(item)">
                                                        <div>
                                                            <label
                                                                class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400"
                                                            >
                                                                {{ trans_or('admin.widgets.form.limit', 'Number of items') }}
                                                            </label>
                                                            <input
                                                                type="number"
                                                                min="1"
                                                                :value="limitValue(item)"
                                                                @input="setLimit(item, $event.target.value)"
                                                                @blur="$event.target.value = limitValue(item)"
                                                                class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3.5 py-2.5 text-sm text-slate-900 transition-all duration-150 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 dark:border-white/[0.08] dark:bg-slate-900/60 dark:text-white"
                                                            />
                                                        </div>
                                                    </template>
                                                </div>

                                                <div class="flex justify-end border-t border-slate-100 pt-3 dark:border-white/[0.06]">
                                                    <button
                                                        type="button"
                                                        @click="removeItem(@js($sidebarKey), item._tempKey)"
                                                        class="inline-flex items-center gap-1 text-sm font-medium text-rose-600 transition-colors hover:text-rose-500"
                                                    >
                                                        <i data-lucide="x" class="h-4 w-4"></i>
                                                        {{ trans_or('admin.widgets.remove', 'Remove') }}
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>

                            <div
                                x-show="error"
                                x-cloak
                                role="alert"
                                class="mb-3 flex items-start gap-3 rounded-xl border border-rose-500/25 bg-rose-50 px-4 py-3 text-sm text-rose-800 dark:bg-rose-500/10 dark:text-rose-300"
                            >
                                <i data-lucide="x-circle" class="mt-0.5 h-4.5 w-4.5 shrink-0 text-rose-500"></i>
                                <p x-text="error"></p>
                            </div>

                            @if ($canUpdate)
                                <div class="flex justify-end">
                                    <button
                                        type="submit"
                                :disabled="processing !== null"
                                        class="inline-flex select-none items-center justify-center gap-2 rounded-xl border border-indigo-500/30 bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white transition-all duration-200 hover:bg-indigo-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 active:scale-[0.98] disabled:pointer-events-none disabled:opacity-50"
                                    >
                                        <span x-show="processing === @js($sidebarKey)" x-cloak>
                                            <i data-lucide="loader-2" class="h-4 w-4 animate-spin"></i>
                                        </span>
                                        <span x-show="processing !== @js($sidebarKey)">
                                            <i data-lucide="save" class="h-4 w-4"></i>
                                        </span>
                                        <span>{{ trans_or('admin.widgets.save', 'Save sidebar') }}</span>
                                    </button>
                                </div>
                            @endif
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endsection
