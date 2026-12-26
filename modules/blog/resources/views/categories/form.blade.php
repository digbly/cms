@extends('admin::layouts.app')

@section('content')
    @php
        $locales = array_values($locales ?? ['en', 'vi']) ?: ['en', 'vi'];
        $isEdit = ! empty($category['id']);
        $currentId = $category['id'] ?? null;

        $translationsByLocale = collect($category['translations'] ?? [])->keyBy('locale');
        $initialTranslations = [];

        foreach ($locales as $locale) {
            $existing = $translationsByLocale->get($locale, []);

            $initialTranslations[$locale] = [
                'name' => (string) old("translations.$locale.name", $existing['name'] ?? ''),
                'slug' => (string) old("translations.$locale.slug", $existing['slug'] ?? ''),
                'description' => (string) old("translations.$locale.description", $existing['description'] ?? ''),
            ];
        }

        $errorLocales = [];
        foreach ($locales as $locale) {
            foreach (['name', 'slug', 'description'] as $field) {
                if ($errors->has("translations.$locale.$field")) {
                    $errorLocales[] = $locale;
                    break;
                }
            }
        }
        $activeLocale = $errorLocales[0] ?? $locales[0];

        $parentOptions = array_values(array_filter(
            $categories ?? [],
            static fn ($option) => ($option['id'] ?? null) !== $currentId
        ));
        $selectedParent = (string) old('parent_id', $category['parent_id'] ?? '');
        $isHome = (bool) old('is_home', $category['is_home'] ?? false);

        $requiredMessage = str_replace(
            '{{locale}}',
            strtoupper($locales[0]),
            trans_or('blog.categories.form.nameRequired', 'A name is required for {{locale}}.')
        );

        $formConfig = [
            'locales' => $locales,
            'activeLocale' => $activeLocale,
            'requiredMessage' => $requiredMessage,
        ];
    @endphp

    <div class="mb-6 flex flex-col gap-3">
        <a href="{{ route('admin.blog.categories.index') }}" class="w-fit">
            <x-ui.button variant="ghost" size="sm" icon="arrow-left" class="-ml-2">
                {{ trans_or('blog.categories.form.back', 'Back to categories') }}
            </x-ui.button>
        </a>

        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">{{ $title }}</h1>
            <p class="mt-0.5 text-sm text-slate-500 dark:text-slate-400">{{ trans_or('blog.categories.form.subtitle', 'Fill in the category details below.') }}</p>
        </div>
    </div>

    <x-ui.card class="p-5">
        <form
            method="POST"
            action="{{ $isEdit ? route('admin.blog.categories.update', ['category' => $category['id']]) : route('admin.blog.categories.store') }}"
            x-data="blogCategoryForm(@js($formConfig))"
            x-on:submit="handleSubmit($event)"
            class="space-y-5"
            novalidate
        >
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <div x-show="localError" x-cloak>
                <x-ui.alert variant="error">
                    <span x-text="localError"></span>
                </x-ui.alert>
            </div>

            <x-ui.select name="parent_id" :label="trans_or('blog.categories.form.parent', 'Parent category')">
                <option value="">{{ trans_or('blog.categories.form.noParent', 'No parent') }}</option>
                @foreach ($parentOptions as $option)
                    <option value="{{ $option['id'] }}" @selected($selectedParent === (string) $option['id'])>{{ $option['name'] ?? '—' }}</option>
                @endforeach
            </x-ui.select>

            <div>
                <input type="hidden" name="is_home" value="0" />
                <x-ui.checkbox
                    name="is_home"
                    value="1"
                    :checked="$isHome"
                    :label="trans_or('blog.categories.form.isHome', 'Show on homepage')"
                />
            </div>

            <div>
                <span class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400">
                    {{ trans_or('blog.categories.form.locale', 'Language') }}
                </span>
                <div class="flex w-fit gap-1 rounded-xl border border-slate-200/70 bg-slate-100/80 p-1 dark:border-white/[0.06] dark:bg-white/[0.04]">
                    @foreach ($locales as $locale)
                        <button
                            type="button"
                            x-on:click="selectLocale(@js($locale))"
                            class="rounded-lg px-3.5 py-1.5 text-xs font-medium uppercase transition-colors"
                            :class="{
                                'bg-white text-indigo-600 shadow-sm dark:bg-[#0F1626] dark:text-indigo-400': activeLocale === @js($locale),
                                'text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200': activeLocale !== @js($locale),
                            }"
                        >
                            {{ strtoupper($locale) }}
                        </button>
                    @endforeach
                </div>
            </div>

            @foreach ($locales as $locale)
                <div
                    data-locale-panel="{{ $locale }}"
                    x-show="activeLocale === @js($locale)"
                    @if ($activeLocale !== $locale) x-cloak @endif
                    class="space-y-5"
                >
                    @include('blog::categories.partials.locale-panel', [
                        'locale' => $locale,
                        'draft' => $initialTranslations[$locale],
                    ])
                </div>
            @endforeach

            <div class="flex justify-end gap-3 pt-2">
                <x-ui.button variant="outline" :href="route('admin.blog.categories.index')">
                    {{ trans_or('blog.categories.form.cancel', 'Cancel') }}
                </x-ui.button>
                <x-ui.button type="submit" x-bind:disabled="submitting">
                    {{ $isEdit ? trans_or('blog.categories.form.save', 'Save changes') : trans_or('blog.categories.form.create', 'Create category') }}
                </x-ui.button>
            </div>
        </form>
    </x-ui.card>

    <script>
        window.blogCategoryForm = function (config) {
            var baseConfig = config || {};
            var locales = Array.isArray(baseConfig.locales) && baseConfig.locales.length > 0 ? baseConfig.locales : ['en', 'vi'];
            var defaultLocale = locales[0];

            return {
                locales: locales,
                activeLocale: locales.indexOf(baseConfig.activeLocale) !== -1 ? baseConfig.activeLocale : defaultLocale,
                requiredMessage: baseConfig.requiredMessage || '',
                submitting: false,
                localError: null,

                selectLocale: function (locale) {
                    if (this.locales.indexOf(locale) !== -1) {
                        this.activeLocale = locale;
                    }
                },

                slugify: function (value) {
                    return String(value || '')
                        .toLowerCase()
                        .trim()
                        .replace(/[^a-z0-9]+/g, '-')
                        .replace(/(^-|-$)/g, '');
                },

                handleSubmit: function (event) {
                    if (this.submitting) {
                        event.preventDefault();

                        return;
                    }

                    this.localError = null;

                    var panels = Array.prototype.slice.call(this.$el.querySelectorAll('[data-locale-panel]'));
                    var entries = [];
                    var hasName = false;

                    panels.forEach(function (panel) {
                        var nameField = panel.querySelector('[data-field="name"]');
                        var slugField = panel.querySelector('[data-field="slug"]');
                        var descriptionField = panel.querySelector('[data-field="description"]');

                        var name = nameField ? nameField.value.trim() : '';
                        var slug = slugField ? slugField.value.trim() : '';
                        var description = descriptionField ? descriptionField.value.trim() : '';

                        if (name !== '' && slug === '') {
                            slug = String(name)
                                .toLowerCase()
                                .trim()
                                .replace(/[^a-z0-9]+/g, '-')
                                .replace(/(^-|-$)/g, '');
                        }

                        if (nameField) {
                            nameField.value = name;
                        }

                        if (slugField) {
                            slugField.value = slug;
                        }

                        if (descriptionField) {
                            descriptionField.value = description;
                        }

                        if (name !== '') {
                            hasName = true;
                        }

                        entries.push({ panel: panel, filled: name !== '' });
                    });

                    if (!hasName) {
                        event.preventDefault();
                        this.submitting = false;
                        this.localError = this.requiredMessage;

                        return;
                    }

                    entries.forEach(function (entry) {
                        entry.panel.querySelectorAll('input, textarea, select').forEach(function (field) {
                            field.disabled = !entry.filled;
                        });
                    });

                    this.submitting = true;
                },
            };
        };
    </script>
@endsection
