@php
    $homePageTitle = trans_or('admin.customize.homePage.title', 'Home page');
    $selectPlaceholder = trans_or('admin.customize.homePage.select', '-- Select a page --');
    $templateBlocksLabel = trans_or('admin.customize.homePage.templateBlocks', 'Template blocks');
    $addBlockLabel = trans_or('admin.customize.homePage.addBlock', 'Add block');
    $noBlocksLabel = trans_or('admin.customize.homePage.noBlocks', 'No blocks added yet.');
    $blockTitleLabel = trans_or('admin.customize.homePage.blockTitle', 'Title');
    $blockDescriptionLabel = trans_or('admin.customize.homePage.blockDescription', 'Description');
    $limitLabel = trans_or('admin.widgets.form.limit', 'Number of items');
    $loadingBlocksLabel = trans_or('admin.customize.homePage.loading', 'Loading blocks...');

    $selectClass = 'w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3.5 py-2.5 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 dark:border-white/[0.08] dark:bg-slate-900/60 dark:text-white';
    $labelClass = 'mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400';
    $smallInputClass = 'w-full rounded-lg border border-slate-200 bg-white px-2 py-1 text-xs text-slate-900 dark:border-white/[0.08] dark:bg-slate-900 dark:text-white';

    $groupValues = $group === 'theme_setting' ? $themeSettingValues : $settingValues;
    $selectedPageId = (string) ($groupValues[$settingsKey] ?? '');
@endphp

<div class="space-y-4">
    <div>
        <label for="customize-home-page" class="{{ $labelClass }}">{{ $homePageTitle }}</label>
        <select
            id="customize-home-page"
            :value="values[@js($group)][@js($settingsKey)] ?? ''"
            @change="onHomePageChange($event.target.value)"
            class="{{ $selectClass }}"
        >
            <option value="">{{ $selectPlaceholder }}</option>
            @foreach (($pages ?? []) as $pageOption)
                <option value="{{ $pageOption['id'] }}" @selected($selectedPageId === (string) $pageOption['id'])>{{ $pageOption['title'] }}</option>
            @endforeach
        </select>

        <p x-show="homeBlocksLoading" x-cloak class="mt-2 text-xs text-slate-400">{{ $loadingBlocksLabel }}</p>
        <p x-show="homeBlocksError" x-cloak class="mt-2 text-xs text-rose-500" x-text="homeBlocksError"></p>
    </div>

    <div x-show="templateBlocks()" x-cloak class="space-y-4 border-t border-slate-100 pt-3 dark:border-white/[0.06]">
        <h5 class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ $templateBlocksLabel }}</h5>

        <template x-for="(containerLabel, containerKey) in (templateBlocks() || {})" :key="'container-' + containerKey">
            <div class="space-y-3 rounded-xl border border-slate-200 bg-slate-50/60 p-3 dark:border-white/[0.08] dark:bg-slate-900/40">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold text-slate-700 dark:text-slate-300" x-text="containerLabel"></span>

                    <select
                        @change="pickBlock(containerKey, $event)"
                        aria-label="{{ $addBlockLabel }}"
                        class="max-w-[10rem] rounded-lg border border-indigo-200 bg-white px-2 py-1 text-xs text-indigo-600 dark:border-indigo-500/30 dark:bg-slate-900 dark:text-indigo-400"
                    >
                        <option value="" disabled selected>+ {{ $addBlockLabel }}</option>
                        <template x-for="block in availableBlocks" :key="containerKey + '-' + block.key">
                            <option :value="block.key" x-text="block.label"></option>
                        </template>
                    </select>
                </div>

                <p x-show="blocksFor(containerKey).length === 0" class="py-2 text-center text-xs italic text-slate-400">
                    {{ $noBlocksLabel }}
                </p>

                <div class="space-y-2" x-show="blocksFor(containerKey).length > 0">
                    <template x-for="(item, index) in blocksFor(containerKey)" :key="item._key">
                        <details class="group rounded-lg border border-slate-200 bg-white dark:border-white/[0.08] dark:bg-slate-900">
                            <summary class="flex cursor-pointer items-center justify-between gap-2 p-2.5 text-xs">
                                <span class="flex min-w-0 items-center gap-1.5 truncate">
                                    <i data-lucide="chevron-down" class="h-3.5 w-3.5 shrink-0 text-slate-400 transition-transform group-open:rotate-180"></i>
                                    <span class="rounded bg-indigo-50 px-1.5 py-0.5 font-semibold text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-400" x-text="item.block"></span>
                                    <span class="truncate font-medium text-slate-700 dark:text-slate-200" x-text="item.label || item.block"></span>
                                </span>

                                <span class="flex shrink-0 items-center gap-0.5" @click.prevent>
                                    <button
                                        type="button"
                                        @click="moveBlock(containerKey, index, 'up')"
                                        :disabled="index === 0"
                                        aria-label="Move block up"
                                        class="p-1 text-slate-400 hover:text-slate-600 disabled:opacity-30 dark:hover:text-slate-200"
                                    >
                                        <i data-lucide="arrow-up" class="h-3.5 w-3.5"></i>
                                    </button>
                                    <button
                                        type="button"
                                        @click="moveBlock(containerKey, index, 'down')"
                                        :disabled="index === blocksFor(containerKey).length - 1"
                                        aria-label="Move block down"
                                        class="p-1 text-slate-400 hover:text-slate-600 disabled:opacity-30 dark:hover:text-slate-200"
                                    >
                                        <i data-lucide="arrow-down" class="h-3.5 w-3.5"></i>
                                    </button>
                                    <button
                                        type="button"
                                        @click="removeBlock(containerKey, index)"
                                        aria-label="Remove block"
                                        class="p-1 text-rose-400 hover:text-rose-600"
                                    >
                                        <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                                    </button>
                                </span>
                            </summary>

                            <div class="space-y-2 border-t border-slate-100 p-3 dark:border-white/[0.06]">
                                <div>
                                    <label class="mb-1 block text-[10px] font-medium text-slate-500">{{ $blockTitleLabel }}</label>
                                    <input
                                        type="text"
                                        :value="item.data.title ?? ''"
                                        @input="setBlockData(containerKey, index, 'title', $event.target.value)"
                                        class="{{ $smallInputClass }}"
                                    />
                                </div>

                                <div x-show="blockHasDescription(item.block)">
                                    <label class="mb-1 block text-[10px] font-medium text-slate-500">{{ $blockDescriptionLabel }}</label>
                                    <input
                                        type="text"
                                        :value="item.data.description ?? ''"
                                        @input="setBlockData(containerKey, index, 'description', $event.target.value)"
                                        class="{{ $smallInputClass }}"
                                    />
                                </div>

                                <div x-show="blockHasLimit(item.block)">
                                    <label class="mb-1 block text-[10px] font-medium text-slate-500">{{ $limitLabel }}</label>
                                    <input
                                        type="number"
                                        min="1"
                                        :value="blockLimitValue(item)"
                                        @input="setBlockLimit(containerKey, index, $event.target.value)"
                                        class="{{ $smallInputClass }}"
                                    />
                                </div>
                            </div>
                        </details>
                    </template>
                </div>
            </div>
        </template>
    </div>
</div>
