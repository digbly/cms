@props([
    'name',
    'label' => null,
    'value' => '1',
    'checked' => false,
    'error' => null,
    'useOld' => true,
])

@php
    $dotKey = rtrim(str_replace(['[', ']'], ['.', ''], $name), '.');
    $resolvedError = $error ?? ($errors->first($dotKey) ?: null);
    $checkboxId = $attributes->get('id') ?? 'check-'.trim(preg_replace('/[^a-zA-Z0-9_-]+/', '-', $dotKey).'-'.$value, '-');

    if ($useOld && session()->hasOldInput()) {
        $oldValues = array_map('strval', (array) old($dotKey, []));
        $isChecked = in_array((string) $value, $oldValues, true);
    } else {
        $isChecked = (bool) $checked;
    }
@endphp

<div>
    <label for="{{ $checkboxId }}" class="flex cursor-pointer items-center gap-3 text-sm text-slate-700 dark:text-slate-200">
        <input
            id="{{ $checkboxId }}"
            type="checkbox"
            name="{{ $name }}"
            value="{{ $value }}"
            @checked($isChecked)
            {{ $attributes->except(['id', 'class'])->merge(['class' => 'h-4.5 w-4.5 rounded-md border-slate-300 text-indigo-600 transition focus:ring-2 focus:ring-indigo-500/30 dark:border-white/15 dark:bg-slate-900 '.($attributes->get('class') ?? '')]) }}
        />
        @if ($label)
            <span>{{ $label }}</span>
        @endif
    </label>
    @if ($resolvedError)
        <p class="mt-1 text-xs text-rose-500">{{ $resolvedError }}</p>
    @endif
</div>
