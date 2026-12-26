@php
    $siteName = $siteName ?? app(\Themes\Default\Support\BrandData::class)->name();
    $siteLogo = $siteLogo ?? null;
    $messages = $messages ?? trans('default::messages');
    $navMenu = $navMenu ?? [];
    $sidebarWidgets = $sidebarWidgets ?? [];

    $flashData = $flash ?? [];
    $notice = $flashData['success'] ?? $flashData['error'] ?? $flashData['warning'] ?? null;

    // Themes run their own Vite server with a hot file inside the theme build
    // directory. Always point Vite at that file (even when it does not exist)
    // so a running application dev server cannot leak its client into theme
    // pages, and the built manifest is used whenever the theme server is off.
    $themeHotFile = theme()?->getHotFilePath() ?? public_path('themes/default/hot');
    $themeManifest = dirname($themeHotFile).'/manifest.json';
    $themeDev = is_file($themeHotFile);

    \Illuminate\Support\Facades\Vite::useHotFile($themeHotFile);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>@hasSection('title')@yield('title')@else{{ $siteName }}@endif</title>

        @if ($themeDev || is_file($themeManifest))
            @vite(['resources/assets/js/app.js'], 'themes/default')
        @endif

        @stack('head')
    </head>
    <body class="font-sans antialiased bg-slate-50 text-slate-800">
        <div class="flex min-h-screen flex-col">
            <header class="sticky top-0 z-40 border-b border-slate-200/70 bg-white/80 backdrop-blur">
                <div class="relative mx-auto flex max-w-6xl items-center justify-between gap-6 px-4 py-3.5">
                    <a href="{{ home_url() }}" class="flex items-center gap-2.5">
                        <span class="brand-mark flex h-9 w-9 items-center justify-center overflow-hidden rounded-xl bg-indigo-600 text-sm font-black text-white">
                            @if ($siteLogo)
                                <img src="{{ $siteLogo }}" alt="{{ $siteName }}" class="h-full w-full object-contain">
                            @else
                                {{ mb_strtoupper(mb_substr($siteName ?: 'L', 0, 1)) }}
                            @endif
                        </span>
                        <span class="text-base font-bold tracking-tight text-slate-900">{{ $siteName }}</span>
                    </a>

                    @include('default::components.nav-menu', ['items' => $navMenu])

                    <form action="{{ home_url('search') }}" method="get" class="hidden sm:block">
                        <div class="relative">
                            <input
                                type="search"
                                name="q"
                                placeholder="Search articles"
                                aria-label="{{ $messages['search'] ?? 'Search' }}"
                                class="w-44 rounded-xl border border-slate-200 bg-slate-50 py-2 pl-9 pr-3 text-sm text-slate-700 focus:border-indigo-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 lg:w-60"
                            >
                            <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <circle cx="11" cy="11" r="7" />
                                <path d="m20 20-3.5-3.5" />
                            </svg>
                        </div>
                    </form>
                </div>
            </header>

            @if ($notice)
                <div class="border-b border-emerald-200 bg-emerald-50" role="status">
                    <div class="mx-auto max-w-6xl px-4 py-2.5 text-sm text-emerald-800">{{ $notice }}</div>
                </div>
            @endif

            <div class="mx-auto grid w-full max-w-6xl flex-1 gap-10 px-4 py-10 lg:grid-cols-[minmax(0,1fr)_20rem]">
                <main class="min-w-0">
                    @yield('content')
                </main>

                @include('default::components.sidebar', ['widgets' => $sidebarWidgets])
            </div>

            <footer class="border-t border-slate-200 bg-white">
                <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-6 text-sm text-slate-500">
                    <span>&copy; {{ date('Y') }} {{ $siteName }}</span>
                    <a href="{{ home_url() }}" class="hover:text-slate-700">Back to home</a>
                </div>
            </footer>
        </div>

        @stack('scripts')
    </body>
</html>
