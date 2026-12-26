@props([
    'name',
    'title' => null,
    'maxWidth' => 'max-w-md',
])

{{-- Controlled with window events: window.dispatchEvent(new CustomEvent('open-modal-{{ $name }}')). --}}
<div
    x-data="{ open: false }"
    x-on:open-modal-{{ $name }}.window="open = true"
    x-on:close-modal-{{ $name }}.window="open = false"
    x-on:keydown.escape.window="if (open) open = false"
    x-show="open"
    x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center p-4"
    {{ $attributes }}
>
    <div class="absolute inset-0 bg-slate-950/50 backdrop-blur-sm" @click="open = false"></div>

    <div
        role="dialog"
        aria-modal="true"
        aria-label="{{ $title }}"
        class="relative max-h-[90vh] w-full {{ $maxWidth }} overflow-y-auto rounded-2xl border border-slate-200/80 bg-white p-6 shadow-2xl shadow-slate-900/20 dark:border-white/10 dark:bg-slate-900 dark:shadow-black/50"
    >
        <div class="mb-4 flex items-center justify-between">
            <h2 class="text-lg font-semibold tracking-tight text-slate-900 dark:text-white">{{ $title }}</h2>
            <button type="button" @click="open = false" aria-label="Close" class="rounded-lg p-1 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800">
                <i data-lucide="x" class="h-5 w-5"></i>
            </button>
        </div>

        {{ $slot }}
    </div>
</div>
