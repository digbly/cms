<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Frontend\Concerns\ListsPosts;
use App\Support\Frontend\PostPresenter;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Modules\Blog\Models\Category;

class CategoryController extends FrontendController
{
    use ListsPosts;

    public function show(string $slug): View
    {
        $category = Category::query()
            ->with('translations')
            ->whereHas('translations', fn (Builder $query) => $query->where('slug', $slug))
            ->firstOrFail();

        $posts = $category->posts()
            ->published()
            ->with($this->postRelations())
            ->latest()
            ->paginate((int) config('frontend.per_page', 9))
            ->through(fn ($post) => PostPresenter::post($post))
            ->toArray();

        $translation = $category->resolvedTranslation();

        return $this->render('frontend.pages.category', [
            'category' => PostPresenter::category($category),
            'posts' => $posts,
            'heading' => $translation?->name ?? $category->getKey(),
            'subheading' => $translation?->description,
        ]);
    }
}
