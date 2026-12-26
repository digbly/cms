<?php

namespace App\Http\Controllers\Frontend;

use App\Enums\PageStatus;
use App\Facades\PageTemplate;
use App\Models\Pages\Page;
use App\Support\HtmlSanitizer;
use App\Support\PageBlockRenderer;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;

class PageController extends FrontendController
{
    public function show(string $slug): View
    {
        $page = Page::query()
            ->where('status', PageStatus::Published)
            ->whereHas('translations', fn (Builder $query) => $query->where('slug', $slug))
            ->firstOrFail();

        $translation = $page->translate(app()->getLocale()) ?? $page->translations()->first();

        $template = $page->template !== null ? PageTemplate::get($page->template) : null;
        $blocks = $template !== null ? app(PageBlockRenderer::class)->payload($page) : [];

        return $this->render('frontend.pages.page', [
            'heading' => $translation?->title,
            'content' => $translation?->content === null
                ? null
                : app(HtmlSanitizer::class)->sanitize($translation->content),
            'template' => $template !== null ? [
                'key' => $template->key,
                'label' => $template->get('label'),
                'blocks' => $template->get('blocks') ?? [],
            ] : null,
            'blocks' => $blocks,
        ]);
    }
}
