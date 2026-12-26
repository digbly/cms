<?php

namespace App\Http\Controllers\Frontend;

use App\Support\Frontend\BrandData;
use App\Support\Frontend\NavigationData;
use Digbly\Core\Http\Controllers\Controller;
use Digbly\Core\Support\SidebarRenderer;
use Illuminate\Contracts\View\View;

abstract class FrontendController extends Controller
{
    /**
     * Render a public Blade view with the data every public page shares.
     *
     * @param  array<string, mixed>  $data
     */
    protected function render(string $view, array $data = []): View
    {
        return view($view, array_merge([
            'siteName' => app(BrandData::class)->name(),
            'siteLogo' => app(BrandData::class)->logoUrl(),
            'messages' => trans('frontend'),
            'navMenu' => app(NavigationData::class)->menu('primary'),
            'sidebarWidgets' => app(SidebarRenderer::class)->payload('sidebar'),
        ], $data));
    }
}
