@php
    $canUpdate = (bool) ($abilities['update'] ?? false);
    $canDelete = (bool) ($abilities['delete'] ?? false);
    $locationData = $locations['data'] ?? [];
@endphp

<div class="lg:col-span-2">
    <x-ui.card>
        <form
            id="menu-editor-form"
            method="POST"
            :action="activeMenu ? activeMenu.updateUrl : ''"
            @submit.prevent="saveMenu"
        >
            @csrf
            @method('PUT')

            <input type="hidden" name="locale" value="{{ $locale }}" />
            <input type="hidden" name="content" :value="contentJson" />

            <div class="flex flex-wrap items-end gap-4 p-4">
                <div class="min-w-[220px] flex-1">
                    <label for="menu-editor-name" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400">
                        {{ trans_or('admin.menus.name', 'Menu name') }}
                    </label>
                    <input
                        id="menu-editor-name"
                        name="name"
                        type="text"
                        x-model="name"
                        maxlength="100"
                        autocomplete="off"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3.5 py-2.5 text-sm text-slate-900 transition-all duration-150 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 dark:border-white/[0.08] dark:bg-slate-900/60 dark:text-white"
                    />
                </div>

                @if ($canUpdate)
                    <button
                        type="submit"
                        :disabled="saving"
                        class="inline-flex select-none items-center justify-center gap-2 rounded-xl border border-indigo-500/30 bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white transition-all duration-200 hover:bg-indigo-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 active:scale-[0.98] disabled:pointer-events-none disabled:opacity-50"
                    >
                        <span x-show="!saving" class="inline-flex"><i data-lucide="save" class="h-4 w-4"></i></span>
                        <span x-show="saving" x-cloak class="inline-flex"><i data-lucide="loader-2" class="h-4 w-4 animate-spin"></i></span>
                        <span>{{ trans_or('admin.menus.save', 'Save menu') }}</span>
                    </button>
                @endif
            </div>

            <div x-show="errorMessage" x-cloak class="px-4 pb-4">
                <x-ui.alert variant="error">
                    <span x-text="errorMessage"></span>
                </x-ui.alert>
            </div>

            <div class="border-t border-slate-200 px-4 py-3 text-sm font-semibold dark:border-white/10">
                {{ trans_or('admin.menus.structure', 'Menu structure') }}
            </div>

            <div class="border-t border-slate-100 bg-slate-50/50 p-4 dark:border-white/10 dark:bg-white/[0.01]">
                <div x-ref="builderList" class="space-y-2">
                    <template x-for="(item, index) in flatItems" :key="item.id">
                        <div
                            data-menu-item
                            :data-id="item.id"
                            class="mb-2 rounded-xl border border-slate-200 bg-white shadow-sm transition-all duration-200 dark:border-white/[0.07] dark:bg-slate-900"
                            :class="levelBorder(item.depth)"
                            :style="'margin-left: ' + (item.depth * 24) + 'px'"
                        >
                            <div class="flex items-center justify-between gap-2 p-3">
                                <div class="flex min-w-0 flex-1 items-center gap-2 sm:gap-3">
                                    <button
                                        type="button"
                                        data-drag-handle
                                        class="cursor-grab touch-none rounded p-1 text-slate-400 transition-colors hover:text-slate-600 active:cursor-grabbing dark:hover:text-slate-200"
                                        aria-label="{{ trans_or('admin.menus.builder.reorder', 'Drag to reorder') }}"
                                        title="{{ trans_or('admin.menus.builder.reorder', 'Drag to reorder') }}"
                                    >
                                        <i data-lucide="grip-vertical" class="h-4 w-4"></i>
                                    </button>

                                    <span class="truncate font-medium text-slate-700 dark:text-slate-200" x-text="item.label || '—'"></span>

                                    <span
                                        class="shrink-0 rounded-full px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wider"
                                        :class="levelBadge(item.depth)"
                                        x-text="levelLabel(item.depth)"
                                    ></span>
                                </div>

                                <div class="flex shrink-0 items-center gap-0.5">
                                    <button
                                        type="button"
                                        @click="moveItem(index, -1)"
                                        :disabled="index === 0"
                                        title="{{ trans_or('admin.menus.builder.moveUp', 'Move up') }}"
                                        aria-label="{{ trans_or('admin.menus.builder.moveUp', 'Move up') }}"
                                        class="rounded p-1.5 text-slate-500 transition-colors hover:text-indigo-600 disabled:opacity-30 disabled:hover:text-slate-500"
                                    >
                                        <i data-lucide="arrow-up" class="h-4 w-4"></i>
                                    </button>

                                    <button
                                        type="button"
                                        @click="moveItem(index, 1)"
                                        :disabled="index === flatItems.length - 1"
                                        title="{{ trans_or('admin.menus.builder.moveDown', 'Move down') }}"
                                        aria-label="{{ trans_or('admin.menus.builder.moveDown', 'Move down') }}"
                                        class="rounded p-1.5 text-slate-500 transition-colors hover:text-indigo-600 disabled:opacity-30 disabled:hover:text-slate-500"
                                    >
                                        <i data-lucide="arrow-down" class="h-4 w-4"></i>
                                    </button>

                                    <button
                                        type="button"
                                        @click="outdentItem(index)"
                                        :disabled="!canOutdent(item)"
                                        title="{{ trans_or('admin.menus.builder.outdent', 'Outdent') }}"
                                        aria-label="{{ trans_or('admin.menus.builder.outdent', 'Outdent') }}"
                                        class="rounded p-1.5 text-slate-500 transition-colors hover:text-indigo-600 disabled:opacity-30 disabled:hover:text-slate-500"
                                    >
                                        <i data-lucide="chevron-left" class="h-4 w-4"></i>
                                    </button>

                                    <button
                                        type="button"
                                        @click="indentItem(index)"
                                        :disabled="!canIndent(item, index)"
                                        title="{{ trans_or('admin.menus.builder.indent', 'Indent') }}"
                                        aria-label="{{ trans_or('admin.menus.builder.indent', 'Indent') }}"
                                        class="rounded p-1.5 text-slate-500 transition-colors hover:text-indigo-600 disabled:opacity-30 disabled:hover:text-slate-500"
                                    >
                                        <i data-lucide="chevron-right" class="h-4 w-4"></i>
                                    </button>

                                    <span class="mx-1 h-4 w-px bg-slate-200 dark:bg-white/10"></span>

                                    <button
                                        type="button"
                                        @click="toggleExpanded(item.id)"
                                        aria-label="{{ trans_or('admin.menus.builder.toggle', 'Toggle details') }}"
                                        :aria-expanded="item.expanded ? 'true' : 'false'"
                                        title="{{ trans_or('admin.menus.builder.toggle', 'Toggle details') }}"
                                        class="rounded p-1.5 text-slate-500 transition-colors hover:text-indigo-600"
                                    >
                                        <span class="inline-flex transition-transform duration-150" :class="item.expanded ? 'rotate-180' : ''">
                                            <i data-lucide="chevron-down" class="h-4 w-4"></i>
                                        </span>
                                    </button>

                                    <button
                                        type="button"
                                        @click="removeItem(item.id)"
                                        aria-label="{{ trans_or('admin.menus.builder.remove', 'Remove item') }}"
                                        title="{{ trans_or('admin.menus.builder.remove', 'Remove item') }}"
                                        class="rounded p-1.5 text-slate-500 transition-colors hover:text-rose-600"
                                    >
                                        <i data-lucide="trash-2" class="h-4 w-4"></i>
                                    </button>
                                </div>
                            </div>

                            <div x-show="item.expanded" x-cloak class="space-y-4 border-t border-slate-100 p-4 dark:border-white/[0.06]">
                                <div>
                                    <label
                                        class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400"
                                        :for="'menu-item-label-' + item.id"
                                    >
                                        {{ trans_or('admin.menus.builder.navigationLabel', 'Navigation label') }}
                                    </label>
                                    <input
                                        type="text"
                                        :id="'menu-item-label-' + item.id"
                                        x-model="item.label"
                                        autocomplete="off"
                                        class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3 py-2 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 dark:border-white/[0.08] dark:bg-slate-900/60 dark:text-white"
                                    />
                                </div>

                                <div x-show="item.is_custom">
                                    <label
                                        class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400"
                                        :for="'menu-item-link-' + item.id"
                                    >
                                        {{ trans_or('admin.menus.builder.url', 'URL') }}
                                    </label>
                                    <input
                                        type="text"
                                        :id="'menu-item-link-' + item.id"
                                        x-model="item.link"
                                        autocomplete="off"
                                        class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3 py-2 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 dark:border-white/[0.08] dark:bg-slate-900/60 dark:text-white"
                                    />
                                </div>

                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div>
                                        <label
                                            class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400"
                                            :for="'menu-item-target-' + item.id"
                                        >
                                            {{ trans_or('admin.menus.builder.target', 'Target') }}
                                        </label>
                                        <select
                                            :id="'menu-item-target-' + item.id"
                                            x-model="item.target"
                                            class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3 py-2 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 dark:border-white/[0.08] dark:bg-slate-900/60 dark:text-white"
                                        >
                                            <option value="_self">{{ trans_or('admin.menus.builder.sameWindow', 'Same window (_self)') }}</option>
                                            <option value="_blank">{{ trans_or('admin.menus.builder.newWindow', 'New window (_blank)') }}</option>
                                        </select>
                                    </div>

                                    <div x-show="item.is_custom" class="flex items-end">
                                        <label class="flex cursor-pointer items-center gap-2.5 pb-2 text-sm text-slate-700 dark:text-slate-200">
                                            <input
                                                type="checkbox"
                                                x-model="item.is_home"
                                                class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                                            />
                                            <span>{{ trans_or('admin.menus.builder.home', 'Home item') }}</span>
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                <div
                    x-show="flatItems.length === 0"
                    class="rounded-2xl border-2 border-dashed border-slate-200 p-8 text-center text-sm text-slate-500 dark:border-white/[0.08] dark:text-slate-400"
                >
                    {{ trans_or('admin.menus.builder.empty', 'Select items from the left to add them to the menu.') }}
                </div>
            </div>

            @if (count($locationData) > 0)
                <div class="border-t border-slate-200 px-4 py-3 text-sm font-semibold dark:border-white/10">
                    {{ trans_or('admin.menus.settings', 'Menu settings') }}
                </div>

                <div class="space-y-2 border-t border-slate-100 p-4 dark:border-white/10">
                    @foreach ($locationData as $location)
                        <label
                            for="menu-location-{{ $location['key'] }}"
                            class="flex cursor-pointer items-center gap-3 text-sm text-slate-700 dark:text-slate-200"
                        >
                            <input
                                id="menu-location-{{ $location['key'] }}"
                                type="checkbox"
                                name="location[]"
                                value="{{ $location['key'] }}"
                                x-model="selectedLocations"
                                class="h-4.5 w-4.5 rounded-md border-slate-300 text-indigo-600 transition focus:ring-2 focus:ring-indigo-500/30 dark:border-white/15 dark:bg-slate-900"
                            />
                            <span>{{ $location['label'] }}</span>
                        </label>
                    @endforeach
                </div>
            @endif

            <div class="flex items-center justify-between gap-4 border-t border-slate-200 p-4 dark:border-white/10">
                @if ($canDelete)
                    <button
                        type="button"
                        @click="$dispatch('open-modal-delete-menu')"
                        class="inline-flex select-none items-center justify-center gap-2 rounded-xl bg-transparent px-4 py-2.5 text-sm font-medium text-rose-600 transition-all duration-200 hover:bg-rose-500/10 hover:text-rose-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500 active:scale-[0.98]"
                    >
                        <i data-lucide="trash-2" class="h-4 w-4"></i>
                        <span>{{ trans_or('admin.menus.delete', 'Delete menu') }}</span>
                    </button>
                @else
                    <span></span>
                @endif

                @if ($canUpdate)
                    <button
                        type="submit"
                        :disabled="saving"
                        class="inline-flex select-none items-center justify-center gap-2 rounded-xl border border-indigo-500/30 bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white transition-all duration-200 hover:bg-indigo-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 active:scale-[0.98] disabled:pointer-events-none disabled:opacity-50"
                    >
                        <span x-show="!saving" class="inline-flex"><i data-lucide="save" class="h-4 w-4"></i></span>
                        <span x-show="saving" x-cloak class="inline-flex"><i data-lucide="loader-2" class="h-4 w-4 animate-spin"></i></span>
                        <span>{{ trans_or('admin.menus.save', 'Save menu') }}</span>
                    </button>
                @endif
            </div>
        </form>
    </x-ui.card>
</div>
