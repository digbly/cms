@extends('admin::layouts.app')

@section('content')
    @php
        $abilities = $abilities ?? [];
        $filters = $filters ?? ['search' => null, 'status' => null];
        $deleteTitle = trans_or('blog.comments.deleteDialog.title', 'Delete comment');
        $deleteDescription = trans_or('blog.comments.deleteDialog.description', 'Are you sure you want to delete this comment? This cannot be undone.');
        $statusVariant = static fn (?string $status): string => match ($status) {
            'approved' => 'emerald',
            'pending' => 'amber',
            'spam' => 'rose',
            default => 'slate',
        };
    @endphp

    <div x-data="{ deleteTarget: null, deleteAction: '' }">
        <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0">
                <h1 class="truncate text-2xl font-bold tracking-tight text-slate-900 dark:text-white">{{ $title }}</h1>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ trans_or('blog.comments.subtitle', 'Moderate the conversation on your posts.') }}</p>
            </div>
        </div>

        <form method="GET" action="{{ route('admin.blog.comments.index') }}" class="mb-4 flex flex-wrap items-center gap-3">
            <div class="min-w-[200px] flex-1">
                <x-ui.input
                    name="search"
                    :value="$filters['search'] ?? ''"
                    :placeholder="trans_or('blog.comments.searchPlaceholder', 'Search comments')"
                    icon="search"
                    autocomplete="off"
                />
            </div>

            <div class="w-full sm:w-48">
                <x-ui.select name="status" onchange="this.form.submit()">
                    <option value="">{{ trans_or('blog.comments.filters.allStatuses', 'All statuses') }}</option>
                    <option value="pending" @selected(($filters['status'] ?? null) === 'pending')>{{ trans_or('blog.comments.filters.pending', 'Pending') }}</option>
                    <option value="approved" @selected(($filters['status'] ?? null) === 'approved')>{{ trans_or('blog.comments.filters.approved', 'Approved') }}</option>
                    <option value="spam" @selected(($filters['status'] ?? null) === 'spam')>{{ trans_or('blog.comments.filters.spam', 'Spam') }}</option>
                    <option value="rejected" @selected(($filters['status'] ?? null) === 'rejected')>{{ trans_or('blog.comments.filters.rejected', 'Rejected') }}</option>
                </x-ui.select>
            </div>

            <x-ui.button type="submit" variant="secondary">
                {{ trans_or('blog.comments.filters.search', 'Search') }}
            </x-ui.button>
        </form>

        <x-ui.card class="overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200/80 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10 dark:bg-slate-900/40 dark:text-slate-400">
                        <tr>
                            <th class="px-6 py-3 font-semibold">{{ trans_or('blog.comments.table.author', 'Author') }}</th>
                            <th class="px-6 py-3 font-semibold">{{ trans_or('blog.comments.table.comment', 'Comment') }}</th>
                            <th class="px-6 py-3 font-semibold">{{ trans_or('blog.comments.table.status', 'Status') }}</th>
                            <th class="px-6 py-3 font-semibold">{{ trans_or('blog.comments.table.created', 'Created') }}</th>
                            <th class="px-6 py-3 text-right font-semibold">{{ trans_or('blog.comments.table.actions', 'Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                        @if ($comments->isEmpty())
                            <tr>
                                <td colspan="5">
                                    <div class="flex flex-col items-center justify-center px-6 py-14 text-center">
                                        <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400 dark:bg-slate-800 dark:text-slate-500">
                                            <i data-lucide="message-square" class="h-6 w-6"></i>
                                        </span>
                                        <p class="mt-4 text-sm font-semibold text-slate-800 dark:text-slate-100">{{ trans_or('blog.comments.empty', 'No comments match your filters.') }}</p>
                                        <p class="mt-1 max-w-sm text-sm text-slate-500 dark:text-slate-400">{{ trans_or('blog.comments.emptyHint', 'New comments will appear here for moderation.') }}</p>
                                    </div>
                                </td>
                            </tr>
                        @endif

                        @foreach ($comments as $comment)
                            @php
                                $createdAt = $comment['created_at'] ?? null;
                                $createdLabel = $createdAt ? \Illuminate\Support\Carbon::parse($createdAt)->translatedFormat('M j, Y') : '—';
                                $status = $comment['status'] ?? null;
                                $updateUrl = route('admin.blog.comments.update', ['comment' => $comment['id']]);
                            @endphp

                            <tr class="transition-colors hover:bg-slate-50/70 dark:hover:bg-white/[0.02]">
                                <td class="whitespace-nowrap px-6 py-4 text-sm font-medium text-slate-900 dark:text-white">
                                    {{ ($comment['name'] ?? null) ?: '—' }}
                                </td>
                                <td class="px-6 py-4">
                                    <p class="line-clamp-2 max-w-md text-sm text-slate-600 dark:text-slate-300">{{ $comment['content'] ?? '' }}</p>
                                </td>
                                <td class="px-6 py-4">
                                    <x-ui.badge :variant="$statusVariant($status)" size="sm" dot>
                                        {{ $comment['status_label'] ?? '—' }}
                                    </x-ui.badge>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-xs text-slate-500 dark:text-slate-400">
                                    {{ $createdLabel }}
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center justify-end gap-1">
                                        @if (! empty($abilities['update']))
                                            @if ($status !== 'approved')
                                                <form method="POST" action="{{ $updateUrl }}" class="inline-flex">
                                                    @csrf
                                                    @method('PUT')
                                                    <input type="hidden" name="status" value="approved" />
                                                    <button
                                                        type="submit"
                                                        title="{{ trans_or('blog.comments.actions.approve', 'Approve') }}"
                                                        aria-label="{{ trans_or('blog.comments.actions.approve', 'Approve') }}"
                                                        class="rounded-lg p-2 text-emerald-500 transition-colors hover:bg-emerald-500/10 hover:text-emerald-600 dark:text-emerald-400"
                                                    >
                                                        <i data-lucide="check" class="h-4 w-4"></i>
                                                    </button>
                                                </form>
                                            @endif

                                            @if ($status !== 'rejected')
                                                <form method="POST" action="{{ $updateUrl }}" class="inline-flex">
                                                    @csrf
                                                    @method('PUT')
                                                    <input type="hidden" name="status" value="rejected" />
                                                    <button
                                                        type="submit"
                                                        title="{{ trans_or('blog.comments.actions.reject', 'Reject') }}"
                                                        aria-label="{{ trans_or('blog.comments.actions.reject', 'Reject') }}"
                                                        class="rounded-lg p-2 text-slate-500 transition-colors hover:bg-slate-500/10 hover:text-slate-700 dark:text-slate-400"
                                                    >
                                                        <i data-lucide="x" class="h-4 w-4"></i>
                                                    </button>
                                                </form>
                                            @endif

                                            @if ($status !== 'spam')
                                                <form method="POST" action="{{ $updateUrl }}" class="inline-flex">
                                                    @csrf
                                                    @method('PUT')
                                                    <input type="hidden" name="status" value="spam" />
                                                    <button
                                                        type="submit"
                                                        title="{{ trans_or('blog.comments.actions.spam', 'Mark as spam') }}"
                                                        aria-label="{{ trans_or('blog.comments.actions.spam', 'Mark as spam') }}"
                                                        class="rounded-lg p-2 text-amber-500 transition-colors hover:bg-amber-500/10 hover:text-amber-600 dark:text-amber-400"
                                                    >
                                                        <i data-lucide="shield-alert" class="h-4 w-4"></i>
                                                    </button>
                                                </form>
                                            @endif
                                        @endif

                                        @if (! empty($abilities['delete']))
                                            <button
                                                type="button"
                                                title="{{ trans_or('blog.comments.actions.delete', 'Delete comment') }}"
                                                aria-label="{{ trans_or('blog.comments.actions.delete', 'Delete comment') }}"
                                                data-comment-id="{{ $comment['id'] }}"
                                                data-delete-url="{{ route('admin.blog.comments.destroy', ['comment' => $comment['id']]) }}"
                                                x-on:click="deleteTarget = { id: $el.dataset.commentId }; deleteAction = $el.dataset.deleteUrl; $dispatch('open-modal-delete-comment')"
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

            @if ($comments->lastPage() > 1)
                <div class="border-t border-slate-100 dark:border-white/[0.06]">
                    <x-ui.pagination :paginator="$comments" />
                </div>
            @endif
        </x-ui.card>

        <x-ui.modal name="delete-comment" :title="$deleteTitle">
            <p class="text-sm leading-relaxed text-slate-600 dark:text-slate-300">{{ $deleteDescription }}</p>

            <div class="mt-6 flex justify-end gap-3">
                <x-ui.button variant="outline" x-on:click="$dispatch('close-modal-delete-comment')">
                    {{ trans_or('blog.comments.deleteDialog.cancel', 'Cancel') }}
                </x-ui.button>

                <form method="POST" :action="deleteAction" x-on:submit="$dispatch('close-modal-delete-comment')">
                    @csrf
                    @method('DELETE')
                    <x-ui.button type="submit" variant="danger">
                        {{ trans_or('blog.comments.deleteDialog.confirm', 'Delete') }}
                    </x-ui.button>
                </form>
            </div>
        </x-ui.modal>
    </div>
@endsection
