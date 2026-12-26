@extends('admin::layouts.app')

@section('content')
    @php
        $menusState = collect($menus ?? [])
            ->map(fn (array $menu): array => [
                'id' => (string) $menu['id'],
                'name' => $menu['name'],
                'items' => $menu['items'] ?? [],
                'updateUrl' => route('admin.menus.update', ['menu' => $menu['id']]),
                'destroyUrl' => route('admin.menus.destroy', ['menu' => $menu['id']]),
            ])
            ->values()
            ->all();

        $requestedMenuId = is_scalar($selectedMenuId) && (string) $selectedMenuId !== ''
            ? (string) $selectedMenuId
            : null;

        if ($requestedMenuId !== null && ! collect($menusState)->contains('id', $requestedMenuId)) {
            $requestedMenuId = null;
        }

        $menuPageConfig = [
            'menus' => $menusState,
            'boxes' => array_values($boxes ?? []),
            'locations' => [
                'data' => array_values($locations['data'] ?? []),
                'selected' => (object) ($locations['selected'] ?? []),
            ],
            'selectedMenuId' => $requestedMenuId,
            'abilities' => $abilities ?? ['create' => false, 'update' => false, 'delete' => false],
            'locale' => $locale ?? app()->getLocale(),
            'boxItemsUrl' => route('admin.menus.box-items', ['box' => '__BOX__']),
            'csrfToken' => csrf_token(),
            'hasErrors' => $errors->any(),
            'deleteDescriptionTemplate' => trans_or(
                'admin.menus.deleteDialog.description',
                'Are you sure you want to delete "{{name}}"? This cannot be undone.'
            ),
            'messages' => [
                'level' => trans_or('admin.menus.builder.level', 'Lvl {{level}}'),
                'saveFailed' => trans_or('admin.menus.errors.saveFailed', 'Failed to save the menu.'),
            ],
        ];

        $canCreate = (bool) ($abilities['create'] ?? false);
        $locationData = $locations['data'] ?? [];
    @endphp

    @include('admin::menus.partials.scripts')

    <div id="menu-manager" x-data="adminMenuManager()">
        <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="truncate text-2xl font-bold tracking-tight text-slate-900 dark:text-white">{{ $title }}</h1>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    {{ trans_or('admin.menus.subtitle', 'Build the navigation menus used across your website.') }}
                </p>
            </div>

            @if ($canCreate)
                <button
                    type="button"
                    @click="isCreating = !isCreating"
                    class="inline-flex select-none items-center justify-center gap-2 rounded-xl border border-indigo-500/30 bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white transition-all duration-200 hover:bg-indigo-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 active:scale-[0.98]"
                >
                    <i data-lucide="plus" class="h-4 w-4"></i>
                    <span>{{ trans_or('admin.menus.createNew', 'Create new menu') }}</span>
                </button>
            @endif
        </div>

        <x-ui.card class="mb-6">
            <div class="flex flex-wrap items-center gap-4 p-4">
                @if (count($menusState) > 0)
                    <span class="text-sm font-medium text-slate-700 dark:text-slate-300">
                        {{ trans_or('admin.menus.selectMenu', 'Select a menu to edit:') }}
                    </span>

                    <div class="min-w-[200px] max-w-sm flex-1">
                        <select
                            id="menu-switcher"
                            :value="activeMenuId"
                            @change="selectMenu($event.target.value)"
                            aria-label="{{ trans_or('admin.menus.selectMenu', 'Select a menu to edit:') }}"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3.5 py-2.5 text-sm text-slate-900 transition-all duration-150 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 dark:border-white/[0.08] dark:bg-slate-900/60 dark:text-white"
                        >
                            @foreach ($menusState as $menu)
                                <option value="{{ $menu['id'] }}">{{ $menu['name'] }}</option>
                            @endforeach
                        </select>
                    </div>

                    <span class="text-sm text-slate-500">{{ trans_or('admin.menus.or', 'or') }}</span>

                    @if ($canCreate)
                        <button
                            type="button"
                            @click="isCreating = !isCreating"
                            class="text-sm font-medium text-indigo-600 transition-colors hover:text-indigo-500"
                        >
                            {{ trans_or('admin.menus.createNew', 'Create new menu') }}
                        </button>
                    @endif
                @else
                    <div class="flex items-center gap-2 text-sm text-slate-500 dark:text-slate-400">
                        <i data-lucide="menu" class="h-4 w-4"></i>
                        <span>{{ trans_or('admin.menus.empty', 'No menus yet. Create your first menu to get started.') }}</span>
                    </div>
                @endif
            </div>
        </x-ui.card>

        @if ($canCreate)
            <div x-show="isCreating" x-cloak class="mb-6">
                <x-ui.card>
                    <form method="POST" action="{{ route('admin.menus.store') }}" class="flex flex-wrap items-end gap-4 p-4">
                        @csrf

                        <div class="min-w-[220px] flex-1">
                            <x-ui.input
                                id="menu-create-name"
                                name="name"
                                :label="trans_or('admin.menus.name', 'Menu name')"
                                :value="old('name', '')"
                                :placeholder="trans_or('admin.menus.namePlaceholder', 'Main menu')"
                                maxlength="100"
                                autocomplete="off"
                            />
                        </div>

                        <x-ui.button type="submit" icon="plus">
                            {{ trans_or('admin.menus.addMenu', 'Add menu') }}
                        </x-ui.button>
                    </form>
                </x-ui.card>
            </div>
        @endif

        <div x-show="activeMenu" x-cloak class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            @include('admin::menus.partials.add-items', ['boxes' => $boxes ?? []])

            @include('admin::menus.partials.builder', ['locations' => $locations ?? ['data' => [], 'selected' => []], 'abilities' => $abilities ?? []])
        </div>

        <x-ui.modal name="delete-menu" :title="trans_or('admin.menus.deleteDialog.title', 'Delete menu')">
            <p class="mb-6 text-sm text-slate-600 dark:text-slate-400" x-text="deleteDescription"></p>

            <div class="flex justify-end gap-3">
                <button
                    type="button"
                    @click="open = false"
                    class="inline-flex select-none items-center justify-center gap-2 rounded-xl border border-slate-200 bg-slate-100 px-4 py-2.5 text-sm font-medium text-slate-800 transition-all duration-200 hover:bg-slate-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-400 focus-visible:ring-offset-2 active:scale-[0.98] dark:border-slate-700/60 dark:bg-slate-800/80 dark:text-slate-100 dark:hover:bg-slate-700/80"
                >
                    {{ trans_or('admin.menus.deleteDialog.cancel', 'Cancel') }}
                </button>

                <form method="POST" :action="activeMenu ? activeMenu.destroyUrl : ''">
                    @csrf
                    @method('DELETE')
                    <button
                        type="submit"
                        class="inline-flex select-none items-center justify-center gap-2 rounded-xl border border-rose-500/30 bg-rose-600 px-4 py-2.5 text-sm font-medium text-white transition-all duration-200 hover:bg-rose-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500 focus-visible:ring-offset-2 active:scale-[0.98]"
                    >
                        {{ trans_or('admin.menus.deleteDialog.confirm', 'Delete') }}
                    </button>
                </form>
            </div>
        </x-ui.modal>
    </div>
@endsection
