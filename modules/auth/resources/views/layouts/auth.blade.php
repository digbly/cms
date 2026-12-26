@php
    $title = $title ?? config('app.name');
    $flash = $flash ?? ['success' => null, 'error' => null, 'warning' => null];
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
        <div class="relative flex min-h-screen flex-col justify-center bg-slate-50 px-4 py-12 text-slate-800 dark:bg-slate-950 dark:text-slate-100">
            <div class="absolute right-4 top-4">
                <x-ui.theme-toggle />
            </div>

            <div class="mx-auto w-full max-w-md">
                <a href="{{ url('/') }}" class="mb-6 flex items-center justify-center gap-2">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-tr from-indigo-600 to-violet-500 text-white shadow-lg shadow-indigo-500/30">
                        <i data-lucide="sparkles" class="h-5 w-5"></i>
                    </span>
                    <span class="text-lg font-extrabold tracking-tight">Admin</span>
                </a>

                @if ($title)
                    <h1 class="mb-6 text-center text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">{{ $title }}</h1>
                @endif

                <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xl shadow-slate-900/5 dark:border-white/[0.08] dark:bg-slate-900 dark:shadow-black/20 sm:p-8">
                    @if (! empty($flash['success']))
                        <div class="mb-4 rounded-xl border border-emerald-500/20 bg-emerald-500/10 p-3 text-xs text-emerald-700 dark:text-emerald-400">
                            {{ $flash['success'] }}
                        </div>
                    @endif

                    @if (! empty($flash['error']))
                        <div class="mb-4 rounded-xl border border-rose-500/20 bg-rose-500/10 p-3 text-xs text-rose-600 dark:text-rose-400">
                            {{ $flash['error'] }}
                        </div>
                    @endif

                    @yield('content')
                </div>
            </div>
        </div>
    </body>
</html>
