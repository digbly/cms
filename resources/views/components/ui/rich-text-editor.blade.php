@props([
    'name',
    'value' => '',
    'placeholder' => '',
    'minHeight' => 280,
    'maxHeight' => 600,
    'media' => false,
    'mediaLabel' => null,
])

@php
    $dotKey = rtrim(str_replace(['[', ']'], ['.', ''], $name), '.');
    $resolvedValue = old($dotKey, $value);
@endphp

<div
    data-rich-editor-root
    data-placeholder="{{ $placeholder }}"
    style="--ckeditor-min-height: {{ (int) $minHeight }}px; --ckeditor-max-height: {{ (int) $maxHeight }}px;"
    {{ $attributes->merge(['class' => 'ckeditor-wrapper overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-white/[0.08]']) }}
>
    @if ($media)
        <div class="flex items-center gap-2 border-b border-slate-200 bg-slate-50/60 px-3 py-2 dark:border-white/[0.08] dark:bg-white/[0.02]">
            <button
                type="button"
                data-rich-editor-media
                class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-medium text-slate-600 transition-colors hover:bg-slate-100 hover:text-indigo-600 dark:text-slate-300 dark:hover:bg-white/[0.06] dark:hover:text-indigo-400"
            >
                <i data-lucide="image-plus" class="h-4 w-4"></i>
                {{ $mediaLabel ?? __('admin.media.insertImage') }}
            </button>
        </div>
    @endif

    <textarea name="{{ $name }}" data-rich-editor-source class="hidden">{{ $resolvedValue }}</textarea>
    <div data-rich-editor-target></div>
</div>
