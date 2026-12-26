@php
    $sortedPanels = collect($panels ?? [])
        ->sortBy(fn ($item) => $item['priority'] ?? 0)
        ->values();

    $settingsPayload = is_array($settings ?? null) ? $settings : [];
    $settingValues = is_array($settingsPayload['setting'] ?? null) ? $settingsPayload['setting'] : [];
    $themeSettingValues = is_array($settingsPayload['theme_setting'] ?? null) ? $settingsPayload['theme_setting'] : [];

    $mediaPreviews = is_array($media ?? null) ? $media : ['logo' => null, 'favicon' => null];
    $mediaControls = [
        'logo' => ['settings' => 'logo', 'isTheme' => false],
        'favicon' => ['settings' => 'favicon', 'isTheme' => false],
    ];
    $homePageKey = 'home_page';
    $homePageIsTheme = true;

    foreach ($sortedPanels as $panelItem) {
        $sectionsForBoot = isset($panelItem['childs'])
            ? collect($panelItem['childs'])
            : collect([$panelItem]);

        foreach ($sectionsForBoot as $sectionForBoot) {
            foreach (collect($sectionForBoot['controls'] ?? []) as $controlForBoot) {
                $bootType = $controlForBoot['type'] ?? 'text';
                $bootKey = (string) ($controlForBoot['key'] ?? '');
                $bootIsTheme = ! empty($controlForBoot['is_theme']);
                $bootSettingKey = (string) ($controlForBoot['settings'] ?? $bootKey);

                if ($bootType === 'image') {
                    $mediaControls[$bootKey] = ['settings' => $bootSettingKey, 'isTheme' => $bootIsTheme];
                }

                if ($bootType === 'homepage') {
                    $homePageKey = $bootSettingKey;
                    $homePageIsTheme = $bootIsTheme;
                }
            }
        }
    }

    $widgetDefinitions = collect($widgets ?? [])->values()->all();
    $sidebarDefinitions = collect($sidebars ?? [])->values()->all();

    $boot = [
        'locale' => $locale ?? app()->getLocale(),
        'panels' => $sortedPanels,
        'settings' => [
            'setting' => $settingValues,
            'theme_setting' => $themeSettingValues,
        ],
        'pages' => array_values(is_array($pages ?? null) ? $pages : []),
        'pageTemplates' => array_values(is_array($pageTemplates ?? null) ? $pageTemplates : []),
        'availableBlocks' => array_values(is_array($availableBlocks ?? null) ? $availableBlocks : []),
        'homePageBlocks' => (object) (is_array($homePageBlocks ?? null) ? $homePageBlocks : []),
        'sidebarWidgets' => (object) (is_array($sidebarWidgets ?? null) ? $sidebarWidgets : []),
        'widgetDefinitions' => $widgetDefinitions,
        'sidebarDefinitions' => $sidebarDefinitions,
        'previewUrl' => $previewUrl ?? null,
        'theme' => $theme ?? null,
        'routes' => [
            'update' => route('admin.customize.update'),
            'pageBlocks' => route('admin.customize.page-blocks', ['page' => '__PAGE__']),
        ],
        'homePageKey' => $homePageKey,
        'homePageIsTheme' => $homePageIsTheme,
        'mediaControls' => (object) $mediaControls,
        'csrfToken' => csrf_token(),
        'i18n' => [
            'saved' => trans_or('admin.customize.notices.saved', 'Customizer settings saved successfully.'),
            'saveFailed' => trans_or('admin.customize.errors.saveFailed', 'Failed to publish the customizer settings.'),
            'blocksLoadFailed' => trans_or('admin.customize.errors.blocksLoadFailed', 'Failed to load the homepage blocks. Please try again.'),
        ],
    ];

    $bootJson = json_encode(
        $boot,
        JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
    );

    $exitLabel = trans_or('admin.customize.exit', 'Exit customizer');
    $customizingLabel = trans_or('admin.customize.customizing', 'Customizing');
    $publishLabel = trans_or('admin.customize.publish', 'Publish');
    $backLabel = trans_or('admin.customize.back', 'Back');
    $panelLabel = trans_or('admin.customize.panel', 'Panel');
    $sectionLabel = trans_or('admin.customize.section', 'Section');
    $livePreviewLabel = trans_or('admin.customize.livePreview', 'Live Preview');
    $reloadLabel = trans_or('admin.customize.reload', 'Reload preview');
    $footerLabel = trans_or('admin.customize.footer', 'Changes are published together when you save.');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ $title }} · {{ config('app.name', 'Laravel') }}</title>

        <script>
            (function () {
                try {
                    var stored = localStorage.getItem('admin-theme') || 'system';
                    var dark = stored === 'dark' ||
                        (stored === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
                    var root = document.documentElement;
                    root.classList.toggle('dark', dark);
                    root.style.colorScheme = dark ? 'dark' : 'light';
                } catch (e) {}
            })();
        </script>

        @vite('resources/js/app.js')
    </head>
    <body class="font-sans antialiased">
        <div
            x-data="customizer"
            @media-field-change.window="onMediaChange($event.detail)"
            class="flex h-screen overflow-hidden bg-slate-100 text-slate-800 dark:bg-slate-950 dark:text-slate-100"
        >
            <aside class="flex h-full w-full flex-col border-r border-slate-200 bg-white dark:border-white/[0.08] dark:bg-slate-900 lg:w-[330px] lg:min-w-[300px]">
                <header class="flex items-center justify-between gap-3 border-b border-slate-200 px-4 py-3 dark:border-white/[0.08]">
                    <div class="flex min-w-0 items-center gap-2">
                        <a
                            href="{{ route('admin.dashboard') }}"
                            title="{{ $exitLabel }}"
                            aria-label="{{ $exitLabel }}"
                            class="rounded-lg p-1.5 text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-white/[0.06] dark:hover:text-slate-200"
                        >
                            <i data-lucide="x" class="h-5 w-5"></i>
                        </a>
                        <div class="min-w-0">
                            <span class="block text-[10px] font-bold uppercase tracking-wider text-indigo-500">{{ $customizingLabel }}</span>
                            <h1 class="truncate text-sm font-bold">{{ $title }}</h1>
                        </div>
                    </div>

                    <div class="flex shrink-0 items-center gap-2">
                        <x-ui.theme-toggle />
                        @if (! empty($abilities['update']))
                            <button
                                type="button"
                                @click="save()"
                                x-bind:disabled="isSaving || !blocksReady()"
                                class="inline-flex select-none items-center justify-center gap-1.5 rounded-xl border border-indigo-500/30 bg-indigo-600 px-3 py-2 text-xs font-medium text-white transition-all duration-200 hover:bg-indigo-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 active:scale-[0.98] disabled:pointer-events-none disabled:opacity-50"
                            >
                                <span x-show="isSaving" x-cloak><i data-lucide="loader-2" class="h-3.5 w-3.5 animate-spin"></i></span>
                                <span>{{ $publishLabel }}</span>
                            </button>
                        @endif
                    </div>
                </header>

                <div
                    x-show="view !== 'main'"
                    x-cloak
                    class="flex items-center gap-2 border-b border-slate-200 bg-slate-100/70 px-4 py-2 text-xs dark:border-white/[0.08] dark:bg-slate-800/40"
                >
                    <button
                        type="button"
                        @click="navigateBack()"
                        class="inline-flex items-center gap-1 font-semibold text-slate-500 transition-colors hover:text-slate-800 dark:hover:text-slate-200"
                    >
                        <i data-lucide="chevron-left" class="h-3.5 w-3.5"></i>
                        {{ $backLabel }}
                    </button>
                    <i data-lucide="chevron-right" class="h-3 w-3 text-slate-300"></i>
                    <span class="truncate font-bold text-slate-600 dark:text-slate-300" x-text="activeTitle()"></span>
                </div>

                <div class="relative flex-1 overflow-hidden">
                    {{-- Main navigation --}}
                    <div x-show="view === 'main'" class="absolute inset-0 overflow-y-auto p-3">
                        <div class="space-y-2">
                            @foreach ($sortedPanels as $panelItem)
                                @php
                                    $panelKey = (string) ($panelItem['key'] ?? '');
                                    $panelTitle = (string) ($panelItem['title'] ?? '');
                                    $panelIsPanel = isset($panelItem['childs']);
                                @endphp

                                <button
                                    type="button"
                                    @click="openItem(@js($panelKey), @js($panelIsPanel))"
                                    class="flex w-full items-center justify-between gap-3 rounded-xl border border-slate-200/70 p-3 text-left transition-colors hover:border-indigo-300 hover:bg-slate-50 dark:border-white/[0.08] dark:hover:bg-slate-800/40"
                                >
                                    <span class="flex min-w-0 items-center gap-3">
                                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-500 dark:bg-slate-800">
                                            <i data-lucide="layers" class="h-4 w-4"></i>
                                        </span>
                                        <span class="min-w-0">
                                            <span class="block truncate text-sm font-bold text-slate-800 dark:text-slate-200">{{ $panelTitle }}</span>
                                            <span class="text-[10px] uppercase tracking-widest text-slate-400">{{ $panelIsPanel ? $panelLabel : $sectionLabel }}</span>
                                        </span>
                                    </span>
                                    <i data-lucide="chevron-right" class="h-4 w-4 shrink-0 text-slate-400"></i>
                                </button>
                            @endforeach
                        </div>
                    </div>

                    {{-- Panel sections --}}
                    <div x-show="view === 'panel'" x-cloak class="absolute inset-0 overflow-y-auto p-3">
                        @foreach ($sortedPanels as $panelItem)
                            @if (isset($panelItem['childs']))
                                @php
                                    $panelKey = (string) ($panelItem['key'] ?? '');
                                    $panelSections = collect($panelItem['childs'])->sortBy(fn ($section) => $section['priority'] ?? 0);
                                @endphp

                                <div x-show="activePanelKey === @js($panelKey)" class="space-y-2">
                                    @foreach ($panelSections as $sectionItem)
                                        @php $sectionKey = (string) ($sectionItem['key'] ?? ''); @endphp
                                        <button
                                            type="button"
                                            @click="openSection(@js($panelKey), @js($sectionKey))"
                                            class="flex w-full items-center justify-between gap-3 rounded-xl border border-slate-200/70 p-3 text-left transition-colors hover:border-indigo-300 hover:bg-slate-50 dark:border-white/[0.08] dark:hover:bg-slate-800/40"
                                        >
                                            <span class="text-sm font-bold text-slate-800 dark:text-slate-200">{{ $sectionItem['title'] ?? $sectionKey }}</span>
                                            <i data-lucide="chevron-right" class="h-4 w-4 shrink-0 text-slate-400"></i>
                                        </button>
                                    @endforeach
                                </div>
                            @endif
                        @endforeach
                    </div>

                    {{-- Section controls --}}
                    <div x-show="view === 'section'" x-cloak class="absolute inset-0 overflow-y-auto p-3">
                        @foreach ($sortedPanels as $panelItem)
                            @if (isset($panelItem['childs']))
                                @php
                                    $panelKey = (string) ($panelItem['key'] ?? '');
                                    $panelSections = collect($panelItem['childs'])->sortBy(fn ($section) => $section['priority'] ?? 0);
                                @endphp

                                @foreach ($panelSections as $sectionItem)
                                    @php
                                        $sectionKey = (string) ($sectionItem['key'] ?? '');
                                        $sectionControls = collect($sectionItem['controls'] ?? []);
                                    @endphp

                                    <div
                                        x-show="activePanelKey === @js($panelKey) && activeSectionKey === @js($sectionKey)"
                                        class="space-y-5"
                                    >
                                        @foreach ($sectionControls as $control)
                                            @include('admin::customize.partials.control', ['control' => $control])
                                        @endforeach
                                    </div>
                                @endforeach
                            @else
                                @php
                                    $sectionKey = (string) ($panelItem['key'] ?? '');
                                    $sectionControls = collect($panelItem['controls'] ?? []);
                                @endphp

                                <div
                                    x-show="activePanelKey === null && activeSectionKey === @js($sectionKey)"
                                    class="space-y-5"
                                >
                                    @foreach ($sectionControls as $control)
                                        @include('admin::customize.partials.control', ['control' => $control])
                                    @endforeach
                                </div>
                            @endif
                        @endforeach
                    </div>
                </div>

                <footer class="border-t border-slate-200 px-4 py-2 text-center text-[10px] text-slate-400 dark:border-white/[0.08]">
                    {{ $footerLabel }}
                </footer>
            </aside>

            <section class="hidden h-full flex-1 flex-col lg:flex">
                <div class="flex items-center justify-between gap-2 border-b border-slate-200 bg-white px-4 py-2.5 dark:border-white/[0.08] dark:bg-slate-900">
                    <span class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ $livePreviewLabel }}</span>

                    <div class="flex items-center gap-1 rounded-xl bg-slate-100 p-1 dark:bg-slate-800">
                        <button
                            type="button"
                            @click="device = 'desktop'"
                            aria-label="desktop"
                            :aria-pressed="(device === 'desktop').toString()"
                            :class="device === 'desktop'
                                ? 'bg-white text-indigo-600 shadow-sm dark:bg-slate-700 dark:text-indigo-400'
                                : 'text-slate-400 hover:text-slate-600 dark:hover:text-slate-200'"
                            class="rounded-lg p-2 transition-all"
                        >
                            <i data-lucide="monitor" class="h-4 w-4"></i>
                        </button>
                        <button
                            type="button"
                            @click="device = 'tablet'"
                            aria-label="tablet"
                            :aria-pressed="(device === 'tablet').toString()"
                            :class="device === 'tablet'
                                ? 'bg-white text-indigo-600 shadow-sm dark:bg-slate-700 dark:text-indigo-400'
                                : 'text-slate-400 hover:text-slate-600 dark:hover:text-slate-200'"
                            class="rounded-lg p-2 transition-all"
                        >
                            <i data-lucide="tablet" class="h-4 w-4"></i>
                        </button>
                        <button
                            type="button"
                            @click="device = 'mobile'"
                            aria-label="mobile"
                            :aria-pressed="(device === 'mobile').toString()"
                            :class="device === 'mobile'
                                ? 'bg-white text-indigo-600 shadow-sm dark:bg-slate-700 dark:text-indigo-400'
                                : 'text-slate-400 hover:text-slate-600 dark:hover:text-slate-200'"
                            class="rounded-lg p-2 transition-all"
                        >
                            <i data-lucide="smartphone" class="h-4 w-4"></i>
                        </button>
                    </div>

                    <button
                        type="button"
                        @click="reloadPreview()"
                        aria-label="{{ $reloadLabel }}"
                        title="{{ $reloadLabel }}"
                        class="rounded-lg p-2 text-slate-400 transition-colors hover:bg-slate-50 hover:text-slate-600 dark:hover:bg-slate-800"
                    >
                        <i data-lucide="rotate-cw" class="h-4 w-4"></i>
                    </button>
                </div>

                <div class="flex flex-1 items-center justify-center bg-slate-100 p-4 dark:bg-slate-950">
                    <div
                        :class="device === 'mobile'
                            ? 'h-[640px] w-[375px]'
                            : device === 'tablet'
                                ? 'h-[820px] w-full max-w-[768px]'
                                : 'h-[640px] w-full'"
                        class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl transition-all duration-300 dark:border-white/[0.08]"
                    >
                        <iframe
                            x-ref="preview"
                            :src="previewSrc()"
                            title="{{ $livePreviewLabel }}"
                            class="h-full w-full border-none"
                        ></iframe>
                    </div>
                </div>
            </section>

            <div
                x-show="notice"
                x-cloak
                x-transition:enter="transition ease-out duration-150"
                x-transition:enter-start="translate-y-1 opacity-0"
                x-transition:enter-end="translate-y-0 opacity-100"
                role="status"
                aria-live="polite"
                :class="notice && notice.type === 'success'
                    ? 'border-emerald-500/20 bg-emerald-500/10 text-emerald-600 dark:text-emerald-400'
                    : 'border-rose-500/20 bg-rose-500/10 text-rose-600 dark:text-rose-400'"
                class="fixed right-4 top-4 z-50 flex max-w-sm items-center gap-2.5 rounded-xl border p-3 text-xs shadow-lg backdrop-blur"
            >
                <span x-show="notice && notice.type === 'success'" class="shrink-0"><i data-lucide="check-circle-2" class="h-4 w-4"></i></span>
                <span x-show="notice && notice.type !== 'success'" class="shrink-0"><i data-lucide="alert-circle" class="h-4 w-4"></i></span>
                <span x-text="notice ? notice.message : ''"></span>
            </div>
        </div>

        @include('admin::partials.media-picker')

        @include('admin::customize.partials.scripts', ['bootJson' => $bootJson])
    </body>
</html>
