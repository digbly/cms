@php
    $items = $items ?? [];
    $linkClass = 'rounded-lg px-3 py-2 text-sm font-medium text-slate-600 transition-colors hover:bg-slate-100 hover:text-slate-900';
    $dropdownLinkClass = 'block rounded-lg px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-900';
@endphp

<nav class="hidden items-center gap-1 md:flex" aria-label="Primary">
    <a href="{{ home_url() }}" class="{{ $linkClass }}">All posts</a>

    @foreach ($items as $item)
        @if (! empty($item['children']))
            <div
                class="relative"
                x-data="{ open: false }"
                @mouseenter="open = true"
                @mouseleave="open = false"
                @keydown.escape.window="open = false"
                @click.outside="open = false"
            >
                <div class="{{ $linkClass }} inline-flex items-center gap-1">
                    @include('default::components.nav-link', ['item' => $item, 'class' => 'inline-flex items-center'])
                    <button
                        type="button"
                        class="inline-flex items-center"
                        @click="open = !open"
                        :aria-expanded="open"
                        aria-label="Toggle {{ $item['label'] ?? '' }} submenu"
                    >
                        <svg class="h-3.5 w-3.5 transition-transform" :class="{ 'rotate-180': open }" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="m6 9 6 6 6-6" />
                        </svg>
                    </button>
                </div>

                <div
                    x-show="open"
                    x-cloak
                    class="absolute left-0 top-full z-50 min-w-48 rounded-xl border border-slate-200 bg-white p-1.5 shadow-lg shadow-slate-900/5"
                >
                    @include('default::components.nav-dropdown-items', ['items' => $item['children'], 'class' => $dropdownLinkClass])
                </div>
            </div>
        @else
            @include('default::components.nav-link', ['item' => $item, 'class' => $linkClass])
        @endif
    @endforeach
</nav>

<div class="md:hidden" x-data="{ open: false }" @keydown.escape.window="open = false">
    <button
        type="button"
        class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-600 transition-colors hover:bg-slate-100 hover:text-slate-900"
        @click="open = !open"
        :aria-expanded="open"
        aria-controls="mobile-menu"
        aria-label="Toggle navigation"
    >
        <svg x-show="!open" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path d="M4 6h16M4 12h16M4 18h16" />
        </svg>
        <svg x-show="open" x-cloak class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path d="M6 6l12 12M18 6 6 18" />
        </svg>
    </button>

    <nav id="mobile-menu" x-show="open" x-cloak class="absolute inset-x-0 top-full z-40 border-b border-slate-200 bg-white px-4 py-4 shadow-lg" aria-label="Mobile">
        <div class="flex flex-col gap-1">
            <a href="{{ home_url() }}" class="{{ $linkClass }}">All posts</a>

            @foreach ($items as $item)
                @if (! empty($item['children']))
                    <div x-data="{ expanded: false }">
                        <div class="flex items-center gap-1">
                            @include('default::components.nav-link', ['item' => $item, 'class' => $linkClass.' flex-1'])
                            <button
                                type="button"
                                class="{{ $linkClass }}"
                                @click="expanded = !expanded"
                                :aria-expanded="expanded"
                                aria-label="Toggle {{ $item['label'] ?? '' }} submenu"
                            >
                                <svg class="h-3.5 w-3.5 transition-transform" :class="{ 'rotate-180': expanded }" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path d="m6 9 6 6 6-6" />
                                </svg>
                            </button>
                        </div>

                        <div x-show="expanded" x-cloak class="pl-3">
                            @include('default::components.nav-dropdown-items', ['items' => $item['children'], 'class' => $dropdownLinkClass])
                        </div>
                    </div>
                @else
                    @include('default::components.nav-link', ['item' => $item, 'class' => $linkClass])
                @endif
            @endforeach
        </div>
    </nav>
</div>
