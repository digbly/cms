<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCommentRequest;
use Digbly\Core\Blog\Enums\CommentStatus;
use Digbly\Core\Blog\Enums\PostStatus;
use Digbly\Core\Blog\Models\Comment;
use Digbly\Core\Blog\Models\Post;
use Illuminate\Http\RedirectResponse;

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
