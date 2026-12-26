<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Frontend\Concerns\ListsPosts;
use App\Support\Frontend\PostPresenter;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Modules\Blog\Jobs\IncrementPostViews;

class PostController extends FrontendController
{
    use ListsPosts;

    public function show(string $slug): View
    {
        $post = $this->publishedPostsQuery()
            ->whereHas('translations', fn (Builder $query) => $query->where('slug', $slug))
            ->firstOrFail();

        IncrementPostViews::dispatch($post->getKey());

        $post->views++;

        $comments = $post->comments()
            ->approved()
            ->whereNull('parent_id')
            ->with(['replies' => fn ($query) => $query->approved()->with('author')])
            ->with('author')
            ->latest()
            ->paginate((int) config('frontend.per_page', 20))
            ->withQueryString()
            ->through(fn ($comment) => PostPresenter::comment($comment))
            ->toArray();

        return $this->render('frontend.pages.post', [
            'post' => PostPresenter::post($post, true),
            'comments' => $comments,
            'commentStatus' => session('comment_status'),
        ]);
    }
}
