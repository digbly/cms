@props([
    'name',
    'label',
    'value' => null,
    'preview' => null,
    'key' => null,
])

@php
    $eventKey = $key ?? $name;
@endphp

<div
    x-data="{
        value: @js($value),
        preview: @js($preview),
        choose() {
            window.openMediaPicker((item) => {
                this.value = item.id;
                this.preview = item;
                this.$dispatch('media-field-change', { key: @js($eventKey), id: item.id, preview: item });
            });
        },
        remove() {
            this.value = null;
            this.preview = null;
            this.$dispatch('media-field-change', { key: @js($eventKey), id: null, preview: null });
        },
    }"
    {{ $attributes }}
>
    <p class="mb-1.5 text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400">{{ $label }}</p>

    <div class="flex items-center gap-3">
        <span class="flex h-16 w-24 items-center justify-center overflow-hidden rounded-lg border border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-800/60">
            <img
                :src="preview ? (preview.thumb_url || preview.url || '') : ''"
                alt="{{ $label }}"
                class="h-full w-full object-contain"
                x-show="preview && (preview.thumb_url || preview.url)"
                x-cloak
            />
            <span x-show="!preview || !(preview.thumb_url || preview.url)">
                <i data-lucide="image-plus" class="h-5 w-5 text-slate-400"></i>
            </span>
        </span>

        <div class="flex flex-col items-start gap-1">
            <input type="hidden" name="{{ $name }}" value="{{ $value }}" :value="value ?? ''" />

            <button
                type="button"
                @click="choose()"
                class="inline-flex select-none items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-slate-100 px-3 py-2 text-xs font-medium text-slate-800 transition hover:bg-slate-200 focus:outline-none dark:border-slate-700/60 dark:bg-slate-800/80 dark:text-slate-100 dark:hover:bg-slate-700/80"
                x-text="value ? @js(__('admin.settings.branding.change')) : @js(__('admin.settings.branding.choose'))"
            >{{ __('admin.settings.branding.choose') }}</button>

            <button
                type="button"
                @click="remove()"
                x-show="value"
                x-cloak
                class="inline-flex items-center gap-1 text-xs text-rose-500 hover:underline"
            >
                <i data-lucide="x" class="h-3 w-3"></i>
                {{ __('admin.settings.branding.remove') }}
            </button>
        </div>
    </div>
</div>
