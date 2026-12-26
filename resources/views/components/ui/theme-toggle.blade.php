@props(['align' => 'right'])

<div {{ $attributes->merge(['class' => 'relative']) }} x-data="themeToggle" @click.outside="open = false" @keydown.escape.window="open = false">
    <button
        type="button"
        @click="open = !open"
        aria-label="{{ __('common.theme.toggle') }}"
        aria-haspopup="menu"
        :aria-expanded="open.toString()"
        class="flex h-9 w-9 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 transition hover:bg-slate-100 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500/40 dark:border-white/10 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-white"
    >
        <span x-show="resolved === 'dark'" x-cloak>
            <i data-lucide="moon" class="h-4.5 w-4.5"></i>
        </span>
        <span x-show="resolved !== 'dark'">
            <i data-lucide="sun" class="h-4.5 w-4.5"></i>
        </span>
    </button>

    <div
        x-show="open"
        x-cloak
        x-transition:enter="transition ease-out duration-100"
        x-transition:enter-start="opacity-0 scale-95"
        x-transition:enter-end="opacity-100 scale-100"
        role="menu"
        class="absolute {{ $align === 'left' ? 'left-0' : 'right-0' }} z-50 mt-2 w-40 overflow-hidden rounded-2xl border border-slate-200 bg-white p-1.5 shadow-xl shadow-slate-900/10 dark:border-white/10 dark:bg-slate-900 dark:shadow-black/40"
    >
        @foreach ([
            ['value' => 'light', 'label' => __('common.theme.light'), 'icon' => 'sun'],
            ['value' => 'dark', 'label' => __('common.theme.dark'), 'icon' => 'moon'],
            ['value' => 'system', 'label' => __('common.theme.system'), 'icon' => 'monitor'],
        ] as $option)
            <button
                type="button"
                role="menuitemradio"
                @click="setTheme('{{ $option['value'] }}')"
                :aria-checked="(theme === '{{ $option['value'] }}').toString()"
                :class="theme === '{{ $option['value'] }}'
                    ? 'bg-indigo-50 font-medium text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300'
                    : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800'"
                class="flex w-full items-center gap-2.5 rounded-xl px-2.5 py-2 text-sm transition"
            >
                <i data-lucide="{{ $option['icon'] }}" class="h-4 w-4 shrink-0"></i>
                <span class="flex-1 text-left">{{ $option['label'] }}</span>
                <span x-show="theme === '{{ $option['value'] }}'">
                    <i data-lucide="check" class="h-3.5 w-3.5 shrink-0"></i>
                </span>
            </button>
        @endforeach
    </div>
</div>
