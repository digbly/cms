@props([
    'name',
    'label' => null,
    'error' => null,
    'hint' => null,
])

@php
    $dotKey = rtrim(str_replace(['[', ']'], ['.', ''], $name), '.');
    $resolvedError = $error ?? ($errors->first($dotKey) ?: null);
    $selectId = $attributes->get('id') ?? 'field-'.trim(preg_replace('/[^a-zA-Z0-9_-]+/', '-', $dotKey), '-');
@endphp

<div class="w-full">
    @if ($label)
        <label for="{{ $selectId }}" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400">
            {{ $label }}
        </label>
    @endif

    <select
        id="{{ $selectId }}"
        name="{{ $name }}"
        {{ $attributes->except(['id', 'class'])->merge(['class' => 'w-full rounded-xl border bg-slate-50/80 px-3.5 py-2.5 text-sm text-slate-900 transition-all duration-150 focus:outline-none focus:ring-2 dark:bg-slate-900/60 dark:text-white '
            .($resolvedError
                ? 'border-rose-500 focus:ring-rose-500'
                : 'border-slate-200 focus:border-indigo-500 focus:ring-indigo-500/20 dark:border-white/[0.08]')
            .' '.($attributes->get('class') ?? '')]) }}
    >
        {{ $slot }}
    </select>

    @if ($resolvedError)
        <p class="mt-1 text-xs text-rose-500">{{ $resolvedError }}</p>
    @elseif ($hint)
        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ $hint }}</p>
    @endif
</div>
