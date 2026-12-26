@extends('admin::layouts.app')

@section('content')
    <div class="mb-6">
        <h1 class="truncate text-2xl font-bold tracking-tight text-slate-900 dark:text-white">{{ $title }}</h1>
        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ __('admin.dashboard.subtitle') }}</p>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($stats as $stat)
            <div class="group relative overflow-hidden rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm shadow-slate-900/5 transition hover:shadow-md hover:shadow-indigo-500/5 dark:border-white/10 dark:bg-slate-900/60 dark:shadow-black/20">
                <div class="pointer-events-none absolute -right-8 -top-8 h-24 w-24 rounded-full bg-indigo-500/5 transition group-hover:bg-indigo-500/10"></div>

                <div class="flex items-center justify-between">
                    <p class="text-sm font-medium text-slate-500 dark:text-slate-400">{{ $stat['label'] }}</p>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-400">
                        <i data-lucide="activity" class="h-4.5 w-4.5"></i>
                    </span>
                </div>

                <p class="mt-4 text-3xl font-bold tracking-tight text-slate-900 dark:text-white">{{ $stat['value'] }}</p>
            </div>
        @endforeach
    </div>
@endsection
