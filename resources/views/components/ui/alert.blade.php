@props(['variant' => 'info', 'title' => null, 'dismissible' => false])

@php
    $styles = [
        'success' => 'border-emerald-500/25 bg-emerald-50 text-emerald-800 dark:bg-emerald-500/10 dark:text-emerald-300',
        'error' => 'border-rose-500/25 bg-rose-50 text-rose-800 dark:bg-rose-500/10 dark:text-rose-300',
        'warning' => 'border-amber-500/25 bg-amber-50 text-amber-800 dark:bg-amber-500/10 dark:text-amber-300',
        'info' => 'border-indigo-500/25 bg-indigo-50 text-indigo-800 dark:bg-indigo-500/10 dark:text-indigo-300',
    ];
    $iconStyles = [
        'success' => 'text-emerald-500',
        'error' => 'text-rose-500',
        'warning' => 'text-amber-500',
        'info' => 'text-indigo-500',
    ];
    $icons = [
        'success' => 'check-circle-2',
        'error' => 'x-circle',
        'warning' => 'alert-triangle',
        'info' => 'info',
    ];
    $variant = array_key_exists($variant, $styles) ? $variant : 'info';
@endphp

<div
    role="alert"
    @if ($dismissible) x-data="{ show: true }" x-show="show" @endif
    {{ $attributes->merge(['class' => 'flex items-start gap-3 rounded-xl border px-4 py-3 text-sm '.$styles[$variant]]) }}
>
    <i data-lucide="{{ $icons[$variant] }}" class="mt-0.5 h-4.5 w-4.5 shrink-0 {{ $iconStyles[$variant] }}"></i>

    <div class="flex-1">
        @if ($title)
            <p class="font-semibold">{{ $title }}</p>
        @endif
        <div class="{{ $title ? 'mt-0.5 opacity-90' : '' }}">{{ $slot }}</div>
    </div>

    @if ($dismissible)
        <button type="button" @click="show = false" aria-label="Dismiss" class="rounded-md p-0.5 opacity-60 transition hover:opacity-100">
            <i data-lucide="x" class="h-4 w-4"></i>
        </button>
    @endif
</div>
