@php
    $replies = $comment['replies'] ?? [];
    $authorName = (string) ($comment['author_name'] ?? '');
    $initial = $authorName !== '' ? mb_strtoupper(mb_substr($authorName, 0, 1)) : '?';
    $createdAt = ! empty($comment['created_at'])
        ? \Illuminate\Support\Carbon::parse($comment['created_at'])->format('M j, Y, h:i A')
        : '';
@endphp
<li class="space-y-3">
    <div class="flex gap-3">
        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-indigo-100 text-sm font-bold text-indigo-600">{{ $initial }}</span>
        <div class="min-w-0 flex-1">
            <div class="flex items-center gap-2">
                <span class="text-sm font-semibold text-slate-800">{{ $authorName }}</span>
                <span class="text-xs text-slate-400">{{ $createdAt }}</span>
            </div>
            <p class="mt-1 whitespace-pre-line text-sm leading-6 text-slate-600">{{ $comment['content'] ?? '' }}</p>

            <details class="mt-2">
                <summary class="cursor-pointer text-xs font-semibold text-indigo-600">Reply</summary>
                <div class="mt-3">
                    @include('frontend.components.comments.comment-form', [
                        'postId' => $postId,
                        'parentId' => $comment['id'] ?? null,
                        'compact' => true,
                        'submitLabel' => 'Reply',
                    ])
                </div>
            </details>
        </div>
    </div>

    @if (count($replies) > 0)
        <ul class="ml-12 space-y-4 border-l border-slate-200 pl-4">
            @foreach ($replies as $reply)
                @include('frontend.components.comments.comment-item', ['postId' => $postId, 'comment' => $reply])
            @endforeach
        </ul>
    @endif
</li>
