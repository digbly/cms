@props([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
    'href' => null,
    'icon' => null,
    'iconRight' => null,
])

@php
    $sizes = [
        'xs' => 'text-xs px-2.5 py-1.5 gap-1.5',
        'sm' => 'text-xs px-3 py-2 gap-1.5',
        'md' => 'text-sm px-4 py-2.5 gap-2',
        'lg' => 'text-base px-5 py-3 gap-2.5',
    ];
    $variants = [
        'primary' => 'bg-indigo-600 hover:bg-indigo-500 text-white border border-indigo-500/30 focus-visible:ring-indigo-500',
        'secondary' => 'bg-slate-100 hover:bg-slate-200 text-slate-800 border border-slate-200 dark:bg-slate-800/80 dark:hover:bg-slate-700/80 dark:text-slate-100 dark:border-slate-700/60 focus-visible:ring-slate-400',
        'outline' => 'bg-transparent hover:bg-slate-100 text-slate-700 border border-slate-300 dark:hover:bg-slate-800/60 dark:text-slate-300 dark:border-slate-700 focus-visible:ring-slate-400',
        'ghost' => 'bg-transparent hover:bg-slate-100 text-slate-600 hover:text-slate-900 dark:hover:bg-slate-800/60 dark:text-slate-400 dark:hover:text-slate-100 focus-visible:ring-slate-400',
        'danger' => 'bg-rose-600 hover:bg-rose-500 text-white border border-rose-500/30 focus-visible:ring-rose-500',
    ];
    $class = 'inline-flex select-none items-center justify-center rounded-xl font-medium transition-all duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 active:scale-[0.98] disabled:pointer-events-none disabled:opacity-50 '
        .($sizes[$size] ?? $sizes['md']).' '
        .($variants[$variant] ?? $variants['primary']).' '
        .($attributes->get('class') ?? '');
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->except('class')->merge(['class' => $class]) }}>
        @if ($icon)<i data-lucide="{{ $icon }}" class="h-4 w-4 shrink-0"></i>@endif
        <span>{{ $slot }}</span>
        @if ($iconRight)<i data-lucide="{{ $iconRight }}" class="h-4 w-4 shrink-0"></i>@endif
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->except('class')->merge(['class' => $class]) }}>
        @if ($icon)<i data-lucide="{{ $icon }}" class="h-4 w-4 shrink-0"></i>@endif
        <span>{{ $slot }}</span>
        @if ($iconRight)<i data-lucide="{{ $iconRight }}" class="h-4 w-4 shrink-0"></i>@endif
    </button>
@endif
