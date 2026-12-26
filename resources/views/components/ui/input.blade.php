@props([
    'name',
    'label' => null,
    'type' => 'text',
    'value' => null,
    'error' => null,
    'hint' => null,
    'icon' => null,
    'iconRight' => null,
])

@php
    $dotKey = rtrim(str_replace(['[', ']'], ['.', ''], $name), '.');
    $resolvedValue = old($dotKey, old($name, $value));
    $resolvedError = $error ?? ($errors->first($dotKey) ?: null);
    $inputId = $attributes->get('id') ?? 'field-'.trim(preg_replace('/[^a-zA-Z0-9_-]+/', '-', $dotKey), '-');
@endphp

<div class="w-full">
    @if ($label)
        <label for="{{ $inputId }}" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400">
            {{ $label }}
        </label>
    @endif

    <div class="relative flex items-center">
        @if ($icon)
            <div class="pointer-events-none absolute left-3.5 flex items-center text-slate-400 dark:text-slate-500">
                <i data-lucide="{{ $icon }}" class="h-4 w-4"></i>
            </div>
        @endif

        <input
            id="{{ $inputId }}"
            name="{{ $name }}"
            type="{{ $type }}"
            value="{{ $resolvedValue }}"
            {{ $attributes->except(['id', 'class'])->merge(['class' => 'w-full rounded-xl border bg-slate-50/80 px-3.5 py-2.5 text-sm text-slate-900 transition-all duration-150 focus:outline-none focus:ring-2 dark:bg-slate-900/60 dark:text-white '
                .($resolvedError
                    ? 'border-rose-500 focus:ring-rose-500'
                    : 'border-slate-200 focus:border-indigo-500 focus:ring-indigo-500/20 dark:border-white/[0.08]')
                .($icon ? ' pl-10' : '')
                .($iconRight ? ' pr-10' : '')
                .' '.($attributes->get('class') ?? '')]) }}
        />

        @if ($iconRight)
            <div class="pointer-events-none absolute right-3.5 flex items-center text-slate-400 dark:text-slate-500">
                <i data-lucide="{{ $iconRight }}" class="h-4 w-4"></i>
            </div>
        @endif
    </div>

    @if ($resolvedError)
        <p class="mt-1 text-xs text-rose-500">{{ $resolvedError }}</p>
    @elseif ($hint)
        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ $hint }}</p>
    @endif
</div>
