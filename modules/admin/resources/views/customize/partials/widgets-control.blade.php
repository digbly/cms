@php
    $emptyLabel = trans_or('admin.customize.widgets.empty', 'No sidebars are registered for the active theme.');
    $addLabel = trans_or('admin.customize.widgets.add', 'Add widget');
    $emptySidebarLabel = trans_or('admin.customize.widgets.emptySidebar', 'No widgets in this sidebar yet.');
    $toggleLabel = trans_or('admin.widgets.toggle', 'Toggle settings');
    $removeLabel = trans_or('admin.widgets.remove', 'Remove');
    $titleLabel = trans_or('admin.widgets.form.title', 'Title');
    $limitLabel = trans_or('admin.widgets.form.limit', 'Number of items');

    $fieldClass = 'w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3.5 py-2.5 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 dark:border-white/[0.08] dark:bg-slate-900/60 dark:text-white';
    $labelClass = 'mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400';
    $iconButtonClass = 'p-1.5 text-slate-400 transition-colors hover:text-slate-600 disabled:opacity-30 dark:hover:text-slate-200';
@endphp

@if (count($sidebarDefinitions) === 0)
    <p class="text-sm text-slate-500 dark:text-slate-400">{{ $emptyLabel }}</p>
@else
    <div class="space-y-5">
        <template x-for="sidebar in sidebars" :key="'sidebar-' + sidebar.key">
            <div class="space-y-3">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <h4 class="text-sm font-semibold text-slate-800 dark:text-slate-200" x-text="sidebar.label"></h4>
                        <p class="text-xs text-slate-500 dark:text-slate-400" x-show="sidebar.description" x-text="sidebar.description"></p>
                    </div>

                    <select
                        @change="pickWidget(sidebar.key, $event)"
                        aria-label="{{ $addLabel }}"
                        class="max-w-[10rem] shrink-0 rounded-lg border border-indigo-200 bg-white px-2 py-1 text-xs text-indigo-600 dark:border-indigo-500/30 dark:bg-slate-900 dark:text-indigo-400"
                    >
                        <option value="" disabled selected>+ {{ $addLabel }}</option>
                        <template x-for="widget in availableWidgets(sidebar)" :key="sidebar.key + '-' + widget.key">
                            <option :value="widget.key" x-text="widget.label"></option>
                        </template>
                    </select>
                </div>

                <div class="space-y-2 rounded-xl border border-dashed border-slate-300 p-3 dark:border-white/[0.1]">
                    <p x-show="widgetsForSidebar(sidebar.key).length === 0" class="py-3 text-center text-xs text-slate-400">
                        {{ $emptySidebarLabel }}
                    </p>

                    <template x-for="(item, index) in widgetsForSidebar(sidebar.key)" :key="item._tempKey">
                        <div class="rounded-xl border border-slate-200 bg-white dark:border-white/[0.08] dark:bg-slate-900">
                            <div class="flex items-center justify-between gap-2 p-3">
                                <div class="flex min-w-0 flex-1 items-center gap-2">
                                    <i data-lucide="grip-vertical" class="h-4 w-4 shrink-0 text-slate-400"></i>
                                    <span class="truncate text-sm font-medium text-slate-900 dark:text-slate-100" x-text="item.label || item.widget"></span>
                                </div>

                                <div class="flex shrink-0 items-center gap-0.5">
                                    <button
                                        type="button"
                                        @click="moveWidget(sidebar.key, index, 'up')"
                                        :disabled="index === 0"
                                        aria-label="Move widget up"
                                        class="{{ $iconButtonClass }}"
                                    >
                                        <i data-lucide="arrow-up" class="h-3.5 w-3.5"></i>
                                    </button>
                                    <button
                                        type="button"
                                        @click="moveWidget(sidebar.key, index, 'down')"
                                        :disabled="index === widgetsForSidebar(sidebar.key).length - 1"
                                        aria-label="Move widget down"
                                        class="{{ $iconButtonClass }}"
                                    >
                                        <i data-lucide="arrow-down" class="h-3.5 w-3.5"></i>
                                    </button>
                                    <button
                                        type="button"
                                        @click="toggleWidget(sidebar.key, item)"
                                        aria-label="{{ $toggleLabel }}"
                                        :aria-expanded="isWidgetExpanded(sidebar.key, item).toString()"
                                        class="p-1.5 text-slate-400 transition-colors hover:text-indigo-600"
                                    >
                                        <span class="inline-flex transition-transform" :class="isWidgetExpanded(sidebar.key, item) ? 'rotate-180' : ''">
                                            <i data-lucide="chevron-down" class="h-4 w-4"></i>
                                        </span>
                                    </button>
                                    <button
                                        type="button"
                                        @click="removeWidget(sidebar.key, index)"
                                        aria-label="{{ $removeLabel }}"
                                        title="{{ $removeLabel }}"
                                        class="p-1.5 text-rose-400 transition-colors hover:text-rose-600"
                                    >
                                        <i data-lucide="trash-2" class="h-4 w-4"></i>
                                    </button>
                                </div>
                            </div>

                            <div x-show="isWidgetExpanded(sidebar.key, item)" x-cloak class="space-y-4 border-t border-slate-200 p-4 dark:border-white/[0.08]">
                                <div>
                                    <label class="{{ $labelClass }}">{{ $titleLabel }}</label>
                                    <input
                                        type="text"
                                        :value="item.label"
                                        @input="setWidgetLabel(sidebar.key, index, $event.target.value)"
                                        class="{{ $fieldClass }}"
                                    />
                                </div>

                                <div x-show="widgetHasLimit(item.widget)">
                                    <label class="{{ $labelClass }}">{{ $limitLabel }}</label>
                                    <input
                                        type="number"
                                        min="1"
                                        :value="widgetLimitValue(item)"
                                        @input="setWidgetLimit(sidebar.key, index, $event.target.value)"
                                        class="{{ $fieldClass }}"
                                    />
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </template>
    </div>
@endif
