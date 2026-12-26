<?php

namespace App\Http\Controllers\Frontend;

use Digbly\Core\Enums\PageStatus;
use Digbly\Core\Facades\PageTemplate;
use Digbly\Core\Models\Pages\Page;
use Digbly\Core\Support\HtmlSanitizer;
use Digbly\Core\Support\PageBlockRenderer;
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
