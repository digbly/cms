<div class="lg:col-span-1">
    <h3 class="mb-3 text-sm font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400">
        {{ trans_or('admin.menus.addItems', 'Add menu items') }}
    </h3>

    @foreach ($boxes as $box)
        @php($boxKey = $box['key'])
        <div class="mb-4 overflow-hidden rounded-2xl border border-slate-200 bg-white dark:border-white/[0.07] dark:bg-slate-900">
            <button
                type="button"
                @click="toggleBox(@js($boxKey))"
                :aria-expanded="openBox === @js($boxKey) ? 'true' : 'false'"
                class="flex w-full items-center justify-between bg-slate-50/60 px-4 py-3 transition-colors hover:bg-slate-100 dark:bg-white/[0.02] dark:hover:bg-white/[0.04]"
            >
                <span class="font-medium text-slate-700 dark:text-slate-200">{{ $box['label'] }}</span>
                <span class="inline-flex transition-transform" :class="openBox === @js($boxKey) ? 'rotate-180' : ''">
                    <i data-lucide="chevron-down" class="h-5 w-5 text-slate-400"></i>
                </span>
            </button>

            <div x-show="openBox === @js($boxKey)" x-cloak class="border-t border-slate-100 p-4 dark:border-white/[0.06]">
                <div class="mb-4 flex gap-4 border-b border-slate-100 dark:border-white/[0.06]">
                    <button
                        type="button"
                        @click="switchBoxTab(@js($boxKey), 'latest')"
                        class="border-b-2 pb-2 text-sm font-medium transition-colors"
                        :class="boxTab === 'latest'
                            ? 'border-indigo-600 text-indigo-600 dark:border-indigo-400 dark:text-indigo-400'
                            : 'border-transparent text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200'"
                    >
                        {{ trans_or('admin.menus.boxes.latest', 'Latest') }}
                    </button>
                    <button
                        type="button"
                        @click="switchBoxTab(@js($boxKey), 'search')"
                        class="border-b-2 pb-2 text-sm font-medium transition-colors"
                        :class="boxTab === 'search'
                            ? 'border-indigo-600 text-indigo-600 dark:border-indigo-400 dark:text-indigo-400'
                            : 'border-transparent text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200'"
                    >
                        {{ trans_or('admin.menus.boxes.search', 'Search') }}
                    </button>
                </div>

                <div x-show="boxTab === 'search'" class="mb-4">
                    <div class="relative flex items-center">
                        <span class="pointer-events-none absolute left-3.5 flex items-center text-slate-400 dark:text-slate-500">
                            <i data-lucide="search" class="h-4 w-4"></i>
                        </span>
                        <input
                            id="menu-box-search-{{ $boxKey }}"
                            type="search"
                            x-model="boxSearchInput"
                            @input.debounce.400ms="applyBoxSearch(@js($boxKey))"
                            placeholder="{{ trans_or('admin.menus.boxes.searchPlaceholder', 'Search...') }}"
                            autocomplete="off"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50/80 py-2.5 pl-10 pr-3.5 text-sm text-slate-900 transition-all duration-150 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 dark:border-white/[0.08] dark:bg-slate-900/60 dark:text-white"
                        />
                    </div>
                </div>

                <div class="mb-4 max-h-60 space-y-2 overflow-y-auto">
                    <div x-show="boxLoading" class="flex items-center justify-center gap-2 py-4 text-sm text-slate-500 dark:text-slate-400">
                        <i data-lucide="loader-2" class="h-4 w-4 animate-spin"></i>
                        <span>{{ trans_or('admin.menus.boxes.loading', 'Loading...') }}</span>
                    </div>

                    <div
                        x-show="!boxLoading && boxItems.length === 0"
                        class="py-4 text-center text-sm text-slate-500 dark:text-slate-400"
                    >
                        {{ trans_or('admin.menus.boxes.empty', 'No items found.') }}
                    </div>

                    <template x-for="item in boxItems" :key="item.id">
                        <label class="flex cursor-pointer items-center gap-3 rounded-lg px-1 py-1.5 transition-colors hover:bg-slate-50 dark:hover:bg-white/[0.03]">
                            <input
                                type="checkbox"
                                :checked="boxSelected.includes(item.id)"
                                @change="toggleBoxItem(item.id, $event.target.checked)"
                                class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                            />
                            <span class="text-sm text-slate-700 dark:text-slate-200" x-text="item.text"></span>
                        </label>
                    </template>
                </div>

                <div class="flex items-center justify-between gap-3 border-t border-slate-100 pt-4 dark:border-white/[0.06]">
                    <label class="flex cursor-pointer items-center gap-2">
                        <input
                            type="checkbox"
                            :checked="boxItems.length > 0 && boxSelected.length === boxItems.length"
                            @change="toggleAllBoxItems($event.target.checked)"
                            class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                        />
                        <span class="text-sm text-slate-600 dark:text-slate-400">
                            {{ trans_or('admin.menus.boxes.selectAll', 'Select all') }}
                        </span>
                    </label>

                    <button
                        type="button"
                        @click="addBoxSelected(@js($boxKey))"
                        :disabled="boxSelected.length === 0"
                        class="inline-flex select-none items-center justify-center gap-1.5 rounded-xl border border-indigo-500/30 bg-indigo-600 px-3 py-2 text-xs font-medium text-white transition-all duration-200 hover:bg-indigo-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 active:scale-[0.98] disabled:pointer-events-none disabled:opacity-50"
                    >
                        <i data-lucide="plus" class="h-4 w-4"></i>
                        <span>{{ trans_or('admin.menus.boxes.addToMenu', 'Add to menu') }}</span>
                    </button>
                </div>
            </div>
        </div>
    @endforeach

    <div class="mb-4 overflow-hidden rounded-2xl border border-slate-200 bg-white dark:border-white/[0.07] dark:bg-slate-900">
        <button
            type="button"
            @click="customOpen = !customOpen"
            :aria-expanded="customOpen ? 'true' : 'false'"
            class="flex w-full items-center justify-between bg-slate-50/60 px-4 py-3 transition-colors hover:bg-slate-100 dark:bg-white/[0.02] dark:hover:bg-white/[0.04]"
        >
            <span class="font-medium text-slate-700 dark:text-slate-200">
                {{ trans_or('admin.menus.customLink.title', 'Custom link') }}
            </span>
            <span class="inline-flex transition-transform" :class="customOpen ? 'rotate-180' : ''">
                <i data-lucide="chevron-down" class="h-5 w-5 text-slate-400"></i>
            </span>
        </button>

        <form x-show="customOpen" x-cloak @submit.prevent="addCustomLink" class="space-y-4 border-t border-slate-100 p-4 dark:border-white/[0.06]">
            <div>
                <label for="menu-custom-link-url" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400">
                    {{ trans_or('admin.menus.customLink.url', 'URL') }}
                </label>
                <input
                    id="menu-custom-link-url"
                    type="text"
                    x-model="customLink"
                    placeholder="https://"
                    autocomplete="off"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3.5 py-2.5 text-sm text-slate-900 transition-all duration-150 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 dark:border-white/[0.08] dark:bg-slate-900/60 dark:text-white"
                />
            </div>

            <div>
                <label for="menu-custom-link-label" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400">
                    {{ trans_or('admin.menus.customLink.label', 'Link text') }}
                </label>
                <input
                    id="menu-custom-link-label"
                    type="text"
                    x-model="customLabel"
                    placeholder="{{ trans_or('admin.menus.customLink.labelPlaceholder', 'Link text') }}"
                    autocomplete="off"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3.5 py-2.5 text-sm text-slate-900 transition-all duration-150 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 dark:border-white/[0.08] dark:bg-slate-900/60 dark:text-white"
                />
            </div>

            <div class="flex justify-end">
                <button
                    type="submit"
                    :disabled="!customLabel.trim() || !customLink.trim()"
                    class="inline-flex select-none items-center justify-center gap-1.5 rounded-xl border border-indigo-500/30 bg-indigo-600 px-3 py-2 text-xs font-medium text-white transition-all duration-200 hover:bg-indigo-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 active:scale-[0.98] disabled:pointer-events-none disabled:opacity-50"
                >
                    <i data-lucide="plus" class="h-4 w-4"></i>
                    <span>{{ trans_or('admin.menus.customLink.addToMenu', 'Add to menu') }}</span>
                </button>
            </div>
        </form>
    </div>
</div>
