@php
    $basePath = rtrim((string) parse_url(url($base), PHP_URL_PATH), '/') ?: '/';
    $currentPath = '/'.ltrim(request()->path(), '/');
    $currentPath = $currentPath === '/' ? '/' : rtrim($currentPath, '/');

    $resolvePath = function (?string $to) use ($base): ?string {
        if ($to === null) {
            return null;
        }

        return rtrim((string) parse_url(admin_url(ltrim($to, '/')), PHP_URL_PATH), '/') ?: '/';
    };

    $isActive = function (?string $to) use ($resolvePath, $currentPath, $basePath): bool {
        $path = $resolvePath($to);

        if ($path === null) {
            return false;
        }

        if ($path === $basePath) {
            return $currentPath === $basePath;
        }

        return $currentPath === $path || str_starts_with($currentPath, $path.'/');
    };
@endphp

<nav class="flex-1 overflow-y-auto px-3 py-4" aria-label="{{ __('admin.nav.menuLabel') }}">
    <ul class="space-y-1">
        @foreach ($menu as $item)
            @php
                $hasChildren = count($item['children'] ?? []) > 0;
                $active = $isActive($item['to'] ?? null);
                $childActive = collect($item['children'] ?? [])->contains(fn ($child) => $isActive($child['to'] ?? null));
                $groupActive = $active || $childActive;
            @endphp

            <li x-data="{ open: @js($groupActive) }">
                <div class="group relative flex items-center gap-1 rounded-xl text-sm font-medium transition {{ $groupActive ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-400 dark:hover:bg-slate-800/70 dark:hover:text-slate-100' }}">
                    @if ($groupActive)
                        <span class="absolute left-0 top-1/2 h-5 w-1 -translate-y-1/2 rounded-r-full bg-indigo-600 dark:bg-indigo-400"></span>
                    @endif

                    @if (! empty($item['to']))
                        <a
                            href="{{ admin_url(ltrim($item['to'], '/')) }}"
                            :title="collapsed ? @js($item['label']) : null"
                            :aria-label="collapsed ? @js($item['label']) : null"
                            class="flex flex-1 items-center gap-3 rounded-xl px-3 py-2"
                            :class="collapsed ? 'justify-center px-0' : ''"
                        >
                            <i data-lucide="{{ $item['icon'] ?? 'circle' }}" class="h-4.5 w-4.5 shrink-0"></i>
                            <span class="truncate" x-show="!collapsed">{{ $item['label'] }}</span>
                        </a>
                    @else
                        <button
                            type="button"
                            @click="if (collapsed) { $dispatch('expand-sidebar'); open = true; } else { open = !open; }"
                            class="flex flex-1 items-center gap-3 rounded-xl px-3 py-2 text-left"
                            :class="collapsed ? 'justify-center px-0' : ''"
                        >
                            <i data-lucide="{{ $item['icon'] ?? 'circle' }}" class="h-4.5 w-4.5 shrink-0"></i>
                            <span class="truncate" x-show="!collapsed">{{ $item['label'] }}</span>
                        </button>
                    @endif

                    @if ($hasChildren)
                        <button
                            type="button"
                            @click="open = !open"
                            aria-label="Toggle group"
                            :aria-expanded="open.toString()"
                            class="mr-1 rounded-lg p-1 text-slate-400 hover:text-slate-700 dark:hover:text-slate-200"
                            x-show="!collapsed"
                        >
                            <span class="inline-flex transition" :class="open ? 'rotate-180' : ''">
                                <i data-lucide="chevron-down" class="h-4 w-4"></i>
                            </span>
                        </button>
                    @endif
                </div>

                @if ($hasChildren)
                    <ul x-show="open && !collapsed" x-cloak class="mt-1 ml-4 space-y-0.5 border-l border-slate-200 pl-3 dark:border-white/10">
                        @foreach ($item['children'] as $child)
                            @php $isChildActive = $isActive($child['to'] ?? null); @endphp
                            <li>
                                <a
                                    href="{{ admin_url(ltrim($child['to'] ?? '', '/')) }}"
                                    class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm transition {{ $isChildActive ? 'font-medium text-indigo-600 dark:text-indigo-400' : 'text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-100' }}"
                                >
                                    <i data-lucide="{{ $child['icon'] ?? 'circle' }}" class="h-4 w-4 shrink-0"></i>
                                    <span class="truncate">{{ $child['label'] }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </li>
        @endforeach
    </ul>
</nav>
