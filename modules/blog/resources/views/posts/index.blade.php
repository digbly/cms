@extends('admin::layouts.app')

@section('content')
    @php
        $abilities = $abilities ?? [];
        $filters = $filters ?? ['search' => null, 'status' => null];
        $deleteTitle = trans_or('blog.posts.deleteDialog.title', 'Delete post');
        $deleteDescription = trans_or('blog.posts.deleteDialog.description', 'Are you sure you want to delete "{{title}}"? This cannot be undone.');
        [$deleteBefore, $deleteAfter] = array_pad(explode('{{title}}', $deleteDescription, 2), 2, '');
    @endphp

    <div x-data="{ deleteTarget: null, deleteAction: '' }">
        <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0">
                <h1 class="truncate text-2xl font-bold tracking-tight text-slate-900 dark:text-white">{{ $title }}</h1>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ trans_or('blog.posts.subtitle', 'Write, publish and organise your articles.') }}</p>
            </div>

            @if (! empty($abilities['create']))
                <div class="flex flex-wrap items-center gap-2">
                    <x-ui.button :href="route('admin.blog.posts.create')" icon="plus">
                        {{ trans_or('blog.posts.add', 'Add post') }}
                    </x-ui.button>
                </div>
            @endif
        </div>

        <form method="GET" action="{{ route('admin.blog.posts.index') }}" class="mb-4 flex flex-wrap items-center gap-3">
            <div class="min-w-[200px] flex-1">
                <x-ui.input
                    name="search"
                    :value="$filters['search'] ?? ''"
                    :placeholder="trans_or('blog.posts.searchPlaceholder', 'Search posts')"
                    icon="search"
                    autocomplete="off"
                />
            </div>

            <div class="w-full sm:w-48">
                <x-ui.select name="status" onchange="this.form.submit()">
                    <option value="">{{ trans_or('blog.posts.filters.allStatuses', 'All statuses') }}</option>
                    <option value="draft" @selected(($filters['status'] ?? null) === 'draft')>{{ trans_or('blog.posts.filters.draft', 'Draft') }}</option>
                    <option value="published" @selected(($filters['status'] ?? null) === 'published')>{{ trans_or('blog.posts.filters.published', 'Published') }}</option>
                </x-ui.select>
            </div>

            <x-ui.button type="submit" variant="secondary">
                {{ trans_or('blog.posts.filters.search', 'Search') }}
            </x-ui.button>
        </form>

        <x-ui.card class="overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200/80 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10 dark:bg-slate-900/40 dark:text-slate-400">
                        <tr>
                            <th class="px-6 py-3 font-semibold">{{ trans_or('blog.posts.table.post', 'Post') }}</th>
                            <th class="px-6 py-3 font-semibold">{{ trans_or('blog.posts.table.author', 'Author') }}</th>
                            <th class="px-6 py-3 font-semibold">{{ trans_or('blog.posts.table.status', 'Status') }}</th>
                            <th class="px-6 py-3 font-semibold">{{ trans_or('blog.posts.table.categories', 'Categories') }}</th>
                            <th class="px-6 py-3 font-semibold">{{ trans_or('blog.posts.table.views', 'Views') }}</th>
                            <th class="px-6 py-3 font-semibold">{{ trans_or('blog.posts.table.created', 'Created') }}</th>
                            <th class="px-6 py-3 text-right font-semibold">{{ trans_or('blog.posts.table.actions', 'Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                        @if ($posts->isEmpty())
                            <tr>
                                <td colspan="7">
                                    <div class="flex flex-col items-center justify-center px-6 py-14 text-center">
                                        <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400 dark:bg-slate-800 dark:text-slate-500">
                                            <i data-lucide="newspaper" class="h-6 w-6"></i>
                                        </span>
                                        <p class="mt-4 text-sm font-semibold text-slate-800 dark:text-slate-100">{{ trans_or('blog.posts.empty', 'No posts match your filters.') }}</p>
                                        <p class="mt-1 max-w-sm text-sm text-slate-500 dark:text-slate-400">{{ trans_or('blog.posts.emptyHint', 'Try a different search or status filter.') }}</p>
                                    </div>
                                </td>
                            </tr>
                        @endif

                        @foreach ($posts as $post)
                            @php
                                $createdAt = $post['created_at'] ?? null;
                                $createdLabel = $createdAt ? \Illuminate\Support\Carbon::parse($createdAt)->translatedFormat('M j, Y') : '—';
                            @endphp

                            <tr class="transition-colors hover:bg-slate-50/70 dark:hover:bg-white/[0.02]">
                                <td class="px-6 py-4">
                                    <p class="max-w-xs truncate text-sm font-medium text-slate-900 dark:text-white">{{ $post['title'] ?? '—' }}</p>
                                    <p class="max-w-xs truncate text-xs text-slate-500 dark:text-slate-400">/{{ $post['slug'] ?? '' }}</p>
                                </td>

                                <td class="whitespace-nowrap px-6 py-4 text-sm text-slate-600 dark:text-slate-300">
                                    {{ $post['author']['name'] ?? '—' }}
                                </td>

                                <td class="px-6 py-4">
                                    <x-ui.badge :variant="($post['status'] ?? null) === 'published' ? 'emerald' : 'amber'" size="sm" dot>
                                        {{ $post['status_label'] ?? '—' }}
                                    </x-ui.badge>
                                </td>

                                <td class="px-6 py-4">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        @forelse ($post['categories'] ?? [] as $category)
                                            <x-ui.badge variant="slate" size="sm">{{ $category['name'] ?? '—' }}</x-ui.badge>
                                        @empty
                                            <span class="text-xs text-slate-400 dark:text-slate-500">—</span>
                                        @endforelse
                                    </div>
                                </td>

                                <td class="whitespace-nowrap px-6 py-4 text-sm text-slate-600 dark:text-slate-300">
                                    {{ number_format((int) ($post['views'] ?? 0)) }}
                                </td>

                                <td class="whitespace-nowrap px-6 py-4 text-xs text-slate-500 dark:text-slate-400">
                                    {{ $createdLabel }}
                                </td>

                                <td class="px-6 py-4">
                                    <div class="flex items-center justify-end gap-1">
                                        @if (! empty($abilities['update']))
                                            <a
                                                href="{{ route('admin.blog.posts.edit', ['post' => $post['id']]) }}"
                                                title="{{ trans_or('blog.posts.actions.edit', 'Edit post') }}"
                                                aria-label="{{ trans_or('blog.posts.actions.edit', 'Edit post') }}"
                                                class="rounded-lg p-2 text-indigo-500 transition-colors hover:bg-indigo-500/10 hover:text-indigo-600 dark:text-indigo-400"
                                            >
                                                <i data-lucide="pencil" class="h-4 w-4"></i>
                                            </a>
                                        @endif

                                        @if (! empty($abilities['delete']))
                                            <button
                                                type="button"
                                                title="{{ trans_or('blog.posts.actions.delete', 'Delete post') }}"
                                                aria-label="{{ trans_or('blog.posts.actions.delete', 'Delete post') }}"
                                                data-post-id="{{ $post['id'] }}"
                                                data-post-title="{{ $post['title'] ?? '' }}"
                                                data-delete-url="{{ route('admin.blog.posts.destroy', ['post' => $post['id']]) }}"
                                                x-on:click="deleteTarget = { id: $el.dataset.postId, title: $el.dataset.postTitle }; deleteAction = $el.dataset.deleteUrl; $dispatch('open-modal-delete-post')"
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

            @if ($posts->lastPage() > 1)
                <div class="border-t border-slate-100 dark:border-white/[0.06]">
                    <x-ui.pagination :paginator="$posts" />
                </div>
            @endif
        </x-ui.card>

        <x-ui.modal name="delete-post" :title="$deleteTitle">
            <p class="text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                {{ $deleteBefore }}<span x-text="deleteTarget ? deleteTarget.title : ''"></span>{{ $deleteAfter }}
            </p>

            <div class="mt-6 flex justify-end gap-3">
                <x-ui.button variant="outline" x-on:click="$dispatch('close-modal-delete-post')">
                    {{ trans_or('blog.posts.deleteDialog.cancel', 'Cancel') }}
                </x-ui.button>

                <form method="POST" :action="deleteAction" x-on:submit="$dispatch('close-modal-delete-post')">
                    @csrf
                    @method('DELETE')
                    <x-ui.button type="submit" variant="danger">
                        {{ trans_or('blog.posts.deleteDialog.confirm', 'Delete') }}
                    </x-ui.button>
                </form>
            </div>
        </x-ui.modal>
    </div>
@endsection
