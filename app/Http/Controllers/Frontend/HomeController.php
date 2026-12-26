<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Frontend\Concerns\ListsPosts;
use App\Support\Frontend\PostPresenter;
use Digbly\Core\Facades\PageTemplate;
use Digbly\Core\Models\Pages\Page;
use Digbly\Core\Support\PageBlockRenderer;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class HomeController extends FrontendController
{
    use ListsPosts;

    public function index(): View
    {
        $home = Page::home();

        if ($home !== null && $home->template !== null) {
            $template = PageTemplate::get($home->template);
            $blocks = app(PageBlockRenderer::class)->payload($home);

            if ($template !== null && $blocks !== []) {
                return $this->render('frontend.pages.home', [
                    'heading' => __('frontend.latest_posts'),
                    'subheading' => __('frontend.latest_posts_subtitle'),
                    'template' => [
                        'key' => $template->key,
                        'label' => $template->get('label'),
                        'blocks' => $template->get('blocks') ?? [],
                    ],
                    'blocks' => $blocks,
                ]);
            }
        }

        $posts = $this->publishedPostsQuery()
            ->latest()
            ->paginate((int) config('frontend.per_page', 9))
            ->through(fn ($post) => PostPresenter::post($post))
            ->toArray();

        return $this->render('frontend.pages.home', [
            'heading' => __('frontend.latest_posts'),
            'subheading' => __('frontend.latest_posts_subtitle'),
            'posts' => $posts,
            'template' => null,
            'blocks' => [],
        ]);
    }

    public function search(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $posts = $this->publishedPostsQuery()
            ->when($search !== '', fn (Builder $query) => $query->whereHas(
                'translations',
                fn (Builder $query) => $query->where('title', 'like', "%{$search}%")
            ))
            ->latest()
            ->paginate((int) config('frontend.per_page', 9))
            ->withQueryString()
            ->through(fn ($post) => PostPresenter::post($post))
            ->toArray();

        return $this->render('frontend.pages.search', [
            'search' => $search,
            'posts' => $posts,
        ]);
    }
}
