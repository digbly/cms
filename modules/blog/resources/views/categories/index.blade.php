@extends('admin::layouts.app')

@section('content')
    @php
        $abilities = $abilities ?? [];
        $filters = $filters ?? ['search' => null];
        $deleteTitle = trans_or('blog.categories.deleteDialog.title', 'Delete category');
        $deleteDescription = trans_or('blog.categories.deleteDialog.description', 'Are you sure you want to delete "{{name}}"? Posts will not be deleted.');
        [$deleteBefore, $deleteAfter] = array_pad(explode('{{name}}', $deleteDescription, 2), 2, '');
    @endphp

    <div x-data="{ deleteTarget: null, deleteAction: '' }">
        <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0">
                <h1 class="truncate text-2xl font-bold tracking-tight text-slate-900 dark:text-white">{{ $title }}</h1>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ trans_or('blog.categories.subtitle', 'Group your posts into navigable categories.') }}</p>
            </div>

            @if (! empty($abilities['create']))
                <div class="flex flex-wrap items-center gap-2">
                    <x-ui.button :href="route('admin.blog.categories.create')" icon="plus">
                        {{ trans_or('blog.categories.add', 'Add category') }}
                    </x-ui.button>
                </div>
            @endif
        </div>

        <form method="GET" action="{{ route('admin.blog.categories.index') }}" class="mb-4 flex flex-wrap items-center gap-3">
            <div class="min-w-[200px] flex-1">
                <x-ui.input
                    name="search"
                    :value="$filters['search'] ?? ''"
                    :placeholder="trans_or('blog.categories.searchPlaceholder', 'Search categories')"
                    icon="search"
                    autocomplete="off"
                />
            </div>

            <x-ui.button type="submit" variant="secondary">
                {{ trans_or('blog.categories.filters.search', 'Search') }}
            </x-ui.button>
        </form>

        <x-ui.card class="overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200/80 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10 dark:bg-slate-900/40 dark:text-slate-400">
                        <tr>
                            <th class="px-6 py-3 font-semibold">{{ trans_or('blog.categories.table.name', 'Name') }}</th>
                            <th class="px-6 py-3 font-semibold">{{ trans_or('blog.categories.table.slug', 'Slug') }}</th>
                            <th class="px-6 py-3 font-semibold">{{ trans_or('blog.categories.table.posts', 'Posts') }}</th>
                            <th class="px-6 py-3 font-semibold">{{ trans_or('blog.categories.table.home', 'Home') }}</th>
                            <th class="px-6 py-3 text-right font-semibold">{{ trans_or('blog.categories.table.actions', 'Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                        @if ($categories->isEmpty())
                            <tr>
                                <td colspan="5">
                                    <div class="flex flex-col items-center justify-center px-6 py-14 text-center">
                                        <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400 dark:bg-slate-800 dark:text-slate-500">
                                            <i data-lucide="folder-tree" class="h-6 w-6"></i>
                                        </span>
                                        <p class="mt-4 text-sm font-semibold text-slate-800 dark:text-slate-100">{{ trans_or('blog.categories.empty', 'No categories yet.') }}</p>
                                        <p class="mt-1 max-w-sm text-sm text-slate-500 dark:text-slate-400">{{ trans_or('blog.categories.emptyHint', 'Create your first category to organise posts.') }}</p>
                                    </div>
                                </td>
                            </tr>
                        @endif

                        @foreach ($categories as $category)
                            <tr class="transition-colors hover:bg-slate-50/70 dark:hover:bg-white/[0.02]">
                                <td class="px-6 py-4 text-sm font-medium text-slate-900 dark:text-white">
                                    {{ $category['name'] ?? '—' }}
                                </td>
                                <td class="px-6 py-4 text-xs text-slate-500 dark:text-slate-400">
                                    {{ $category['slug'] ?? '—' }}
                                </td>
                                <td class="px-6 py-4 text-sm text-slate-600 dark:text-slate-300">
                                    {{ $category['posts_count'] ?? 0 }}
                                </td>
                                <td class="px-6 py-4">
                                    <x-ui.badge :variant="! empty($category['is_home']) ? 'emerald' : 'slate'" size="sm">
                                        {{ ! empty($category['is_home']) ? trans_or('blog.categories.homeYes', 'Yes') : trans_or('blog.categories.homeNo', 'No') }}
                                    </x-ui.badge>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center justify-end gap-1">
                                        @if (! empty($abilities['update']))
                                            <a
                                                href="{{ route('admin.blog.categories.edit', ['category' => $category['id']]) }}"
                                                title="{{ trans_or('blog.categories.actions.edit', 'Edit category') }}"
                                                aria-label="{{ trans_or('blog.categories.actions.edit', 'Edit category') }}"
                                                class="rounded-lg p-2 text-indigo-500 transition-colors hover:bg-indigo-500/10 hover:text-indigo-600 dark:text-indigo-400"
                                            >
                                                <i data-lucide="pencil" class="h-4 w-4"></i>
                                            </a>
                                        @endif

                                        @if (! empty($abilities['delete']))
                                            <button
                                                type="button"
                                                title="{{ trans_or('blog.categories.actions.delete', 'Delete category') }}"
                                                aria-label="{{ trans_or('blog.categories.actions.delete', 'Delete category') }}"
                                                data-category-id="{{ $category['id'] }}"
                                                data-category-name="{{ $category['name'] ?? '' }}"
                                                data-delete-url="{{ route('admin.blog.categories.destroy', ['category' => $category['id']]) }}"
                                                x-on:click="deleteTarget = { id: $el.dataset.categoryId, name: $el.dataset.categoryName }; deleteAction = $el.dataset.deleteUrl; $dispatch('open-modal-delete-category')"
                                                class="rounded-lg p-2 text-rose-500 transition-colors hover:bg-rose-500/10 hover:text-rose-600 dark:text-rose-400"
                                            >
                                                <i data-lucide="trash-2" class="h-4 w-4"></i>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($categories->lastPage() > 1)
                <div class="border-t border-slate-100 dark:border-white/[0.06]">
                    <x-ui.pagination :paginator="$categories" />
                </div>
            @endif
        </x-ui.card>

        <x-ui.modal name="delete-category" :title="$deleteTitle">
            <p class="text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                {{ $deleteBefore }}<span x-text="deleteTarget ? deleteTarget.name : ''"></span>{{ $deleteAfter }}
            </p>

            <div class="mt-6 flex justify-end gap-3">
                <x-ui.button variant="outline" x-on:click="$dispatch('close-modal-delete-category')">
                    {{ trans_or('blog.categories.deleteDialog.cancel', 'Cancel') }}
                </x-ui.button>

                <form method="POST" :action="deleteAction" x-on:submit="$dispatch('close-modal-delete-category')">
                    @csrf
                    @method('DELETE')
                    <x-ui.button type="submit" variant="danger">
                        {{ trans_or('blog.categories.deleteDialog.confirm', 'Delete') }}
                    </x-ui.button>
                </form>
            </div>
        </x-ui.modal>
    </div>
@endsection
