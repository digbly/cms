<div
    x-data="mediaPicker"
    data-list-url="{{ route('admin.media.list') }}"
    @open-media-picker.window="openPicker($event.detail)"
    @keydown.escape.window="if (open) close()"
    x-show="open"
    x-cloak
    class="fixed inset-0 z-[70] flex items-center justify-center p-4"
>
    <div class="absolute inset-0 bg-slate-950/50 backdrop-blur-sm" @click="close()"></div>

    <div
        role="dialog"
        aria-modal="true"
        aria-label="Insert media"
        class="relative flex max-h-[90vh] w-full max-w-md flex-col overflow-hidden rounded-2xl border border-slate-200/80 bg-white p-6 shadow-2xl shadow-slate-900/20 dark:border-white/10 dark:bg-slate-900 dark:shadow-black/50"
    >
        <div class="mb-4 flex items-center justify-between">
            <h2 class="text-lg font-semibold tracking-tight text-slate-900 dark:text-white">{{ __('admin.media.picker.title') }}</h2>
            <button type="button" @click="close()" aria-label="Close" class="rounded-lg p-1 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800">
                <i data-lucide="x" class="h-5 w-5"></i>
            </button>
        </div>

        <div class="space-y-4">
            <div class="relative flex items-center">
                <div class="pointer-events-none absolute left-3.5 flex items-center text-slate-400">
                    <i data-lucide="search" class="h-4 w-4"></i>
                </div>
                <input
                    type="search"
                    x-model="search"
                    @input.debounce.300ms="searchNow()"
                    placeholder="{{ __('admin.media.filters.searchPlaceholder') }}"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3.5 py-2.5 pl-10 text-sm text-slate-900 transition focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 dark:border-white/[0.08] dark:bg-slate-900/60 dark:text-white"
                />
            </div>

            <div class="max-h-80 overflow-y-auto">
                <div x-show="loading" class="flex items-center justify-center py-12 text-slate-400">
                    <i data-lucide="loader-2" class="h-5 w-5 animate-spin"></i>
                </div>

                <div x-show="!loading && error" class="flex flex-col items-center gap-2 py-12 text-rose-500">
                    <i data-lucide="alert-circle" class="h-6 w-6"></i>
                    <p class="text-sm" x-text="error"></p>
                </div>

                <div x-show="!loading && !error && items.length === 0" class="flex flex-col items-center gap-2 py-12 text-slate-400">
                    <i data-lucide="image-off" class="h-6 w-6"></i>
                    <p class="text-sm">{{ __('admin.media.picker.empty') }}</p>
                </div>

                <div x-show="!loading && !error && items.length > 0" class="grid grid-cols-3 gap-3 sm:grid-cols-4">
                    <template x-for="item in items" :key="item.id">
                        <button
                            type="button"
                            @click="select(item)"
                            class="overflow-hidden rounded-lg border border-slate-200 text-left transition hover:border-indigo-500 dark:border-slate-700"
                        >
                            <span class="flex h-20 items-center justify-center bg-slate-50 dark:bg-slate-800/60">
                                <template x-if="item.is_image && item.url">
                                    <img :src="item.thumb_url || item.url" :alt="item.title || item.file_name || ''" class="h-full w-full object-cover" />
                                </template>
                                <template x-if="!(item.is_image && item.url)">
                                    <span class="inline-flex">
                                        <i data-lucide="image-off" class="h-5 w-5 text-slate-400"></i>
                                    </span>
                                </template>
                            </span>
                            <span class="block truncate px-2 py-1 text-[10px] text-slate-500" x-text="item.title || item.file_name"></span>
                        </button>
                    </template>
                </div>
            </div>

            <div x-show="meta && meta.last_page > 1" class="flex items-center justify-between text-xs text-slate-500">
                <button type="button" @click="go(page - 1)" :disabled="page <= 1" class="rounded px-2 py-1 hover:bg-slate-100 disabled:opacity-40 dark:hover:bg-slate-800">
                    {{ __('admin.media.pagination.previous') }}
                </button>
                <span x-text="meta ? `${meta.current_page} / ${meta.last_page}` : ''"></span>
                <button type="button" @click="go(page + 1)" :disabled="!meta || page >= meta.last_page" class="rounded px-2 py-1 hover:bg-slate-100 disabled:opacity-40 dark:hover:bg-slate-800">
                    {{ __('admin.media.pagination.next') }}
                </button>
            </div>
        </div>
    </div>
</div>
