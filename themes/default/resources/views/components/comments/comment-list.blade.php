@php
    $comments = $comments ?? [];
    $postId = $postId ?? null;
@endphp
@if (count($comments) === 0)
    <p class="text-sm text-slate-500">No comments yet.</p>
@else
    <ul class="space-y-6">
        @foreach ($comments as $comment)
            @include('default::components.comments.comment-item', ['postId' => $postId, 'comment' => $comment])
        @endforeach
    </ul>
@endif
