@php
    $menu = value($adminMenu ?? []);
    $prefix = $adminPrefix ?? config('app.admin_prefix', 'admin');
    $base = '/'.trim($prefix, '/');
    $user = value($authUser ?? null);
    $flash = $flash ?? ['success' => null, 'error' => null, 'warning' => null];
    $title = $title ?? config('app.name');
    $initials = collect(preg_split('/\s+/', trim((string) ($user['name'] ?? 'Account'))))
        ->filter()
        ->take(2)
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ $title }} · {{ config('app.name', 'Laravel') }}</title>

        <script>
            (function () {
                try {
                    var stored = localStorage.getItem('admin-theme') || 'system';
                    var dark = stored === 'dark' ||
                        (stored === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
                    var root = document.documentElement;
                    root.classList.toggle('dark', dark);
                    root.style.colorScheme = dark ? 'dark' : 'light';
                } catch (e) {}
            })();
        </script>

        @vite('resources/js/app.js')
    </head>
    <body class="font-sans antialiased">
        <div
            x-data="adminShell"
            @expand-sidebar.window="collapsed = false"
            class="min-h-screen bg-slate-50 text-slate-800 dark:bg-slate-950 dark:text-slate-100"
        >
            <aside
                class="fixed inset-y-0 left-0 z-40 hidden flex-col border-r border-slate-200/70 bg-white/80 backdrop-blur-xl transition-[width] duration-200 dark:border-white/10 dark:bg-slate-950/80 lg:flex"
                :class="collapsed ? 'lg:w-20' : 'lg:w-64'"
            >
                <a href="{{ admin_url() }}" class="flex h-16 items-center gap-3 px-4" :class="collapsed ? 'justify-center px-0' : ''">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-gradient-to-tr from-indigo-600 to-violet-500 text-white shadow-lg shadow-indigo-500/30">
                        <i data-lucide="sparkles" class="h-5 w-5"></i>
                    </span>
                    <span class="min-w-0" x-show="!collapsed">
                        <span class="block truncate text-sm font-bold tracking-tight text-slate-900 dark:text-white">{{ __('common.layout.brand') }}</span>
                        <span class="block truncate text-[11px] font-medium text-slate-400">{{ __('common.brandDesc') }}</span>
                    </span>
                </a>

                @include('admin::partials.sidebar', ['menu' => $menu, 'base' => $base])
            </aside>

            <div class="transition-[padding] duration-200" :class="collapsed ? 'lg:pl-20' : 'lg:pl-64'">
                <header class="sticky top-0 z-30 flex h-16 items-center justify-between gap-3 border-b border-slate-200/70 bg-white/80 px-4 backdrop-blur-xl dark:border-white/10 dark:bg-slate-950/70 sm:px-6">
                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            class="rounded-xl p-2 text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800 lg:hidden"
                            @click="mobileOpen = true"
                            aria-label="{{ __('common.topbar.openMenu') }}"
                        >
                            <i data-lucide="menu" class="h-5 w-5"></i>
                        </button>

                        <button
                            type="button"
                            class="hidden rounded-xl p-2 text-slate-500 hover:bg-slate-100 hover:text-slate-800 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-100 lg:inline-flex"
                            @click="toggleCollapsed()"
                            aria-label="{{ __('common.shell.toggleSidebar') }}"
                        >
                            <span x-show="collapsed"><i data-lucide="chevrons-right" class="h-5 w-5"></i></span>
                            <span x-show="!collapsed"><i data-lucide="panel-left" class="h-5 w-5"></i></span>
                        </button>
                    </div>

                    <div class="flex items-center gap-2 sm:gap-3">
                        <a
                            href="{{ url('/') }}"
                            target="_blank"
                            class="hidden items-center gap-2 rounded-xl px-3 py-2 text-sm text-slate-500 transition hover:bg-slate-100 hover:text-slate-800 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-100 sm:inline-flex"
                        >
                            <i data-lucide="external-link" class="h-4 w-4"></i>
                            {{ __('common.shell.viewSite') }}
                        </a>

                        <x-ui.theme-toggle />

                        <div class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
                            <button
                                type="button"
                                @click="open = !open"
                                aria-haspopup="menu"
                                :aria-expanded="open.toString()"
                                class="flex items-center gap-2 rounded-xl border border-slate-200 bg-white py-1.5 pl-1.5 pr-3 text-sm transition hover:bg-slate-100 dark:border-white/10 dark:bg-slate-900 dark:hover:bg-slate-800"
                            >
                                <span class="flex h-7 w-7 items-center justify-center overflow-hidden rounded-lg bg-gradient-to-tr from-indigo-600 to-violet-500 text-xs font-semibold text-white">
                                    @if (! empty($user['avatar_url']))
                                        <img src="{{ $user['avatar_url'] }}" alt="" class="h-full w-full object-cover">
                                    @else
                                        {{ $initials ?: 'A' }}
                                    @endif
                                </span>
                                <span class="hidden max-w-[10rem] truncate font-medium text-slate-700 dark:text-slate-200 sm:inline">
                                    {{ $user['name'] ?? __('common.userMenu.fallbackName') }}
                                </span>
                                <span class="inline-flex transition" :class="open ? 'rotate-180' : ''">
                                    <i data-lucide="chevron-down" class="h-4 w-4 text-slate-400"></i>
                                </span>
                            </button>

                            <div
                                x-show="open"
                                x-cloak
                                role="menu"
                                class="absolute right-0 z-50 mt-2 w-56 overflow-hidden rounded-2xl border border-slate-200 bg-white p-1.5 shadow-xl shadow-slate-900/10 dark:border-white/10 dark:bg-slate-900 dark:shadow-black/40"
                            >
                                <div class="px-3 py-2.5">
                                    <p class="truncate text-sm font-semibold text-slate-800 dark:text-slate-100">{{ $user['name'] ?? __('common.userMenu.fallbackName') }}</p>
                                    <p class="truncate text-xs text-slate-500 dark:text-slate-400">{{ $user['email'] ?? __('common.userMenu.noEmail') }}</p>
                                </div>

                                <div class="my-1 h-px bg-slate-100 dark:bg-white/10"></div>

                                <a
                                    href="{{ url('/profile') }}"
                                    role="menuitem"
                                    class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-sm text-slate-600 transition hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800"
                                >
                                    <i data-lucide="user-round" class="h-4 w-4"></i>
                                    {{ __('common.userMenu.profile') }}
                                </a>

                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button
                                        type="submit"
                                        role="menuitem"
                                        class="flex w-full items-center gap-2.5 rounded-xl px-3 py-2 text-sm text-rose-600 transition hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-500/10"
                                    >
                                        <i data-lucide="log-out" class="h-4 w-4"></i>
                                        {{ __('common.userMenu.logout') }}
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </header>

                <main class="mx-auto min-h-[calc(100vh-4rem)] w-full max-w-7xl p-4 sm:p-6 lg:p-8">
                    @if (! empty($flash['success']) || ! empty($flash['error']) || ! empty($flash['warning']))
                        <div class="mb-6 space-y-2">
                            @if (! empty($flash['success']))
                                <x-ui.alert variant="success" dismissible>{{ $flash['success'] }}</x-ui.alert>
                            @endif
                            @if (! empty($flash['error']))
                                <x-ui.alert variant="error" dismissible>{{ $flash['error'] }}</x-ui.alert>
                            @endif
                            @if (! empty($flash['warning']))
                                <x-ui.alert variant="warning" dismissible>{{ $flash['warning'] }}</x-ui.alert>
                            @endif
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="mb-6">
                            <x-ui.alert variant="error" dismissible>
                                <ul class="list-inside list-disc space-y-0.5">
                                    @foreach ($errors->all() as $message)
                                        <li>{{ $message }}</li>
                                    @endforeach
                                </ul>
                            </x-ui.alert>
                        </div>
                    @endif

                    @yield('content')
                </main>
            </div>

            <div x-show="mobileOpen" x-cloak class="fixed inset-0 z-50 flex lg:hidden">
                <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm" @click="mobileOpen = false"></div>

                <aside
                    role="dialog"
                    aria-modal="true"
                    aria-label="{{ __('common.topbar.openMenu') }}"
                    class="relative flex w-72 flex-col bg-white dark:bg-slate-950"
                    @keydown.escape.window="mobileOpen = false"
                >
                    <div class="flex h-16 items-center justify-between px-4">
                        <span class="flex items-center gap-2 text-sm font-bold tracking-tight">
                            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-gradient-to-tr from-indigo-600 to-violet-500 text-white">
                                <i data-lucide="sparkles" class="h-4 w-4"></i>
                            </span>
                            {{ __('common.layout.brand') }}
                        </span>
                        <button
                            type="button"
                            @click="mobileOpen = false"
                            aria-label="{{ __('common.topbar.closeMenu') }}"
                            class="rounded-xl p-2 text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800"
                        >
                            <i data-lucide="x" class="h-5 w-5"></i>
                        </button>
                    </div>

                    <div x-data="{ collapsed: false }" class="flex flex-1 flex-col overflow-hidden" @click="if ($event.target.closest('a')) mobileOpen = false">
                        @include('admin::partials.sidebar', ['menu' => $menu, 'base' => $base])
                    </div>
                </aside>
            </div>
        </div>

        @include('admin::partials.media-picker')
    </body>
</html>
