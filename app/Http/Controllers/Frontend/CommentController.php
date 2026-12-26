<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Requests\StoreCommentRequest;
use Illuminate\Http\RedirectResponse;
use Modules\Blog\Enums\CommentStatus;
use Modules\Blog\Enums\PostStatus;
use Modules\Blog\Models\Comment;
use Modules\Blog\Models\Post;

class CommentController extends FrontendController
{
    public function store(StoreCommentRequest $request, Post $post): RedirectResponse
    {
        abort_unless($post->status === PostStatus::Published, 404);

        $data = $request->validated();
        $user = $request->user();

        Comment::create([
            'post_id' => $post->getKey(),
            'parent_id' => $data['parent_id'] ?? null,
            'user_id' => $user?->getKey(),
            'name' => $data['name'] ?? $user?->name,
            'email' => $data['email'] ?? $user?->email,
            'content' => $data['content'],
            'status' => CommentStatus::Pending,
        ]);

        return redirect()
            ->to(home_url("posts/{$post->resolvedTranslation()?->slug}", app()->getLocale()))
            ->with('comment_status', __('frontend.comment_pending'));
    }
}
