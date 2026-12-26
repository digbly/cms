<?php

namespace Themes\Default\Http\Controllers;

use App\Support\SidebarRenderer;
use Illuminate\Contracts\View\View;
use Illuminate\Routing\Controller as BaseController;
use Themes\Default\Support\BrandData;
use Themes\Default\Support\NavigationData;

abstract class Controller extends BaseController
{
    /**
     * Render a theme Blade view with the data every theme page shares.
     *
     * @param  array<string, mixed>  $data
     */
    protected function render(string $view, array $data = []): View
    {
        return view($view, array_merge([
            'siteName' => app(BrandData::class)->name(),
            'siteLogo' => app(BrandData::class)->logoUrl(),
            'messages' => trans('default::messages'),
            'navMenu' => app(NavigationData::class)->menu('primary'),
            'sidebarWidgets' => app(SidebarRenderer::class)->payload('sidebar'),
        ], $data));
    }
}
