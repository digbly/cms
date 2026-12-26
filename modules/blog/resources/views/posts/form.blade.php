@extends('admin::layouts.app')

@section('content')
    @php
        $locales = array_values($locales ?? ['en', 'vi']) ?: ['en', 'vi'];
        $isEdit = ! empty($post['id']);

        $translationsByLocale = collect($post['translations'] ?? [])->keyBy('locale');
        $initialTranslations = [];

        foreach ($locales as $locale) {
            $existing = $translationsByLocale->get($locale, []);

            $initialTranslations[$locale] = [
                'title' => (string) old("translations.$locale.title", $existing['title'] ?? ''),
                'slug' => (string) old("translations.$locale.slug", $existing['slug'] ?? ''),
                'description' => (string) old("translations.$locale.description", $existing['description'] ?? ''),
                'content' => (string) old("translations.$locale.content", $existing['content'] ?? ''),
            ];
        }

        $errorLocales = [];
        foreach ($locales as $locale) {
            foreach (['title', 'slug', 'description', 'content'] as $field) {
                if ($errors->has("translations.$locale.$field")) {
                    $errorLocales[] = $locale;
                    break;
                }
            }
        }
        $activeLocale = $errorLocales[0] ?? $locales[0];

        $existingCategoryIds = array_values(array_map(
            static fn ($category) => is_array($category) ? ($category['id'] ?? '') : (string) $category,
            $post['categories'] ?? []
        ));
        $selectedCategoryIds = old('categories_present')
            ? array_values(array_filter((array) old('categories', []), 'is_string'))
            : $existingCategoryIds;
        $initialStatus = old('status', $post['status'] ?? 'draft');

        $initialThumbId = old('thumb_id', $post['thumb_id'] ?? null);
        $initialRemoveThumb = (bool) old('remove_thumb', false);
        $thumbUrl = null;

        if (! $initialRemoveThumb) {
            if (! empty($initialThumbId)) {
                $thumbUrl = \Digbly\Core\Models\MediaItem::query()->find($initialThumbId)?->getFirstMedia()?->getUrl();
            } else {
                $thumbUrl = $post['thumb_url'] ?? null;
            }
        }

        $thumbPreview = $thumbUrl ? ['url' => $thumbUrl, 'thumb_url' => $thumbUrl] : null;

        $requiredMessage = str_replace(
            '{{locale}}',
            strtoupper($locales[0]),
            trans_or('blog.posts.form.titleRequired', 'A title is required for {{locale}}.')
        );

        $formConfig = [
            'locales' => $locales,
            'activeLocale' => $activeLocale,
            'requiredMessage' => $requiredMessage,
            'thumbId' => $initialThumbId ?: null,
            'preview' => $thumbPreview,
            'removeThumb' => $initialRemoveThumb,
        ];
    @endphp

    <div class="mb-6 flex flex-col gap-3">
        <a href="{{ route('admin.blog.posts.index') }}" class="w-fit">
            <x-ui.button variant="ghost" size="sm" icon="arrow-left" class="-ml-2">
                {{ trans_or('blog.posts.form.back', 'Back to posts') }}
            </x-ui.button>
        </a>

        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">{{ $title }}</h1>
            <p class="mt-0.5 text-sm text-slate-500 dark:text-slate-400">{{ trans_or('blog.posts.form.subtitle', 'Fill in the post details below.') }}</p>
        </div>
    </div>

    <x-ui.card class="p-5">
        <form
            method="POST"
            action="{{ $isEdit ? route('admin.blog.posts.update', ['post' => $post['id']]) : route('admin.blog.posts.store') }}"
            x-data="blogPostForm(@js($formConfig))"
            x-on:submit="handleSubmit($event)"
            class="space-y-5"
            novalidate
        >
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <input type="hidden" name="categories_present" value="1" />
            <input type="hidden" name="thumb_id" value="{{ $initialThumbId }}" :value="thumbId ?? ''" />
            <input type="hidden" name="remove_thumb" value="{{ $initialRemoveThumb ? '1' : '0' }}" :value="removeThumb ? '1' : '0'" />

            <div x-show="localError" x-cloak>
                <x-ui.alert variant="error">
                    <span x-text="localError"></span>
                </x-ui.alert>
            </div>

            <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
                <div class="space-y-5">
                    <div>
                        <span class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400">
                            {{ trans_or('blog.posts.form.locale', 'Language') }}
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
                            @include('blog::posts.partials.locale-panel', [
                                'locale' => $locale,
                                'draft' => $initialTranslations[$locale],
                            ])
                        </div>
                    @endforeach
                </div>

                <aside class="space-y-5">
                    <div class="rounded-xl border border-slate-200/70 bg-slate-50/40 p-4 dark:border-white/[0.06] dark:bg-white/[0.02]">
                        <p class="mb-1.5 text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400">
                            {{ trans_or('blog.posts.form.thumb', 'Thumbnail') }}
                        </p>

                        <div class="flex items-center gap-3">
                            <span class="flex h-16 w-24 items-center justify-center overflow-hidden rounded-lg border border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-800/60">
                                <img
                                    x-show="preview && (preview.thumb_url || preview.url)"
                                    :src="preview ? (preview.thumb_url || preview.url || '') : ''"
                                    alt="{{ trans_or('blog.posts.form.thumb', 'Thumbnail') }}"
                                    class="h-full w-full object-contain"
                                    x-cloak
                                />
                                <span x-show="!preview || !(preview.thumb_url || preview.url)">
                                    <i data-lucide="image-plus" class="h-5 w-5 text-slate-400"></i>
                                </span>
                            </span>

                            <div class="flex flex-col items-start gap-1">
                                <button
                                    type="button"
                                    x-on:click="chooseThumb()"
                                    class="inline-flex select-none items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-slate-100 px-3 py-2 text-xs font-medium text-slate-800 transition hover:bg-slate-200 focus:outline-none dark:border-slate-700/60 dark:bg-slate-800/80 dark:text-slate-100 dark:hover:bg-slate-700/80"
                                    x-text="(preview || thumbId) ? @js(trans_or('admin.settings.branding.change', 'Change image')) : @js(trans_or('admin.settings.branding.choose', 'Choose image'))"
                                >{{ trans_or('admin.settings.branding.choose', 'Choose image') }}</button>

                                <button
                                    type="button"
                                    x-show="preview || thumbId"
                                    x-cloak
                                    x-on:click="removeThumbnail()"
                                    class="inline-flex items-center gap-1 text-xs text-rose-500 hover:underline"
                                >
                                    <i data-lucide="x" class="h-3 w-3"></i>
                                    {{ trans_or('admin.settings.branding.remove', 'Remove') }}
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-xl border border-slate-200/70 bg-slate-50/40 p-4 dark:border-white/[0.06] dark:bg-white/[0.02]">
                        <label for="post-status" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400">
                            {{ trans_or('blog.posts.form.status', 'Status') }}
                        </label>
                        <select
                            id="post-status"
                            name="status"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 dark:border-white/[0.08] dark:bg-slate-900/60 dark:text-white"
                        >
                            <option value="draft" @selected($initialStatus === 'draft')>{{ trans_or('blog.posts.filters.draft', 'Draft') }}</option>
                            <option value="published" @selected($initialStatus === 'published')>{{ trans_or('blog.posts.filters.published', 'Published') }}</option>
                        </select>
                        @error('status')
                            <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="rounded-xl border border-slate-200/70 bg-slate-50/40 p-4 dark:border-white/[0.06] dark:bg-white/[0.02]">
                        <span class="mb-2 block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400">
                            {{ trans_or('blog.posts.form.categories', 'Categories') }}
                        </span>

                        @if (count($categories) === 0)
                            <p class="text-xs text-slate-400 dark:text-slate-500">{{ trans_or('blog.posts.form.noCategories', 'No categories yet.') }}</p>
                        @else
                            <div class="flex flex-wrap gap-2">
                                @foreach ($categories as $category)
                                    <label class="inline-flex cursor-pointer items-center gap-2 rounded-xl border border-slate-200 bg-slate-50/80 px-3 py-1.5 text-xs font-medium text-slate-600 transition-colors has-[:checked]:border-indigo-500/30 has-[:checked]:bg-indigo-500/10 has-[:checked]:text-indigo-600 dark:border-white/[0.08] dark:bg-slate-900/60 dark:text-slate-400 dark:has-[:checked]:text-indigo-400">
                                        <input
                                            type="checkbox"
                                            name="categories[]"
                                            value="{{ $category['id'] }}"
                                            class="sr-only"
                                            @checked(in_array($category['id'], $selectedCategoryIds, true))
                                        />
                                        {{ $category['name'] ?? '—' }}
                                    </label>
                                @endforeach
                            </div>
                        @endif

                        @if ($errors->has('categories') || $errors->has('categories.*'))
                            <p class="mt-2 text-xs text-rose-500">{{ $errors->first('categories') ?: $errors->first('categories.*') }}</p>
                        @endif
                    </div>
                </aside>
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <x-ui.button variant="outline" :href="route('admin.blog.posts.index')">
                    {{ trans_or('blog.posts.form.cancel', 'Cancel') }}
                </x-ui.button>
                <x-ui.button type="submit" x-bind:disabled="submitting">
                    {{ $isEdit ? trans_or('blog.posts.form.save', 'Save changes') : trans_or('blog.posts.form.create', 'Create post') }}
                </x-ui.button>
            </div>
        </form>
    </x-ui.card>

    <script>
        window.blogPostForm = function (config) {
            var baseConfig = config || {};
            var locales = Array.isArray(baseConfig.locales) && baseConfig.locales.length > 0 ? baseConfig.locales : ['en', 'vi'];
            var defaultLocale = locales[0];

            return {
                locales: locales,
                activeLocale: locales.indexOf(baseConfig.activeLocale) !== -1 ? baseConfig.activeLocale : defaultLocale,
                requiredMessage: baseConfig.requiredMessage || '',
                submitting: false,
                localError: null,
                thumbId: baseConfig.thumbId || null,
                preview: baseConfig.preview || null,
                removeThumb: Boolean(baseConfig.removeThumb),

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

                chooseThumb: function () {
                    var component = this;

                    window.openMediaPicker(function (item) {
                        component.thumbId = item && item.id ? item.id : null;
                        component.preview = item || null;
                        component.removeThumb = false;
                    });
                },

                removeThumbnail: function () {
                    this.thumbId = null;
                    this.preview = null;
                    this.removeThumb = true;
                },

                handleSubmit: function (event) {
                    if (this.submitting) {
                        event.preventDefault();

                        return;
                    }

                    this.localError = null;

                    var panels = Array.prototype.slice.call(this.$el.querySelectorAll('[data-locale-panel]'));
                    var entries = [];
                    var hasTitle = false;

                    panels.forEach(function (panel) {
                        var titleField = panel.querySelector('[data-field="title"]');
                        var slugField = panel.querySelector('[data-field="slug"]');
                        var descriptionField = panel.querySelector('[data-field="description"]');
                        var contentField = panel.querySelector('[data-rich-editor-source]');

                        var title = titleField ? titleField.value.trim() : '';
                        var slug = slugField ? slugField.value.trim() : '';
                        var description = descriptionField ? descriptionField.value.trim() : '';
                        var content = contentField ? contentField.value.trim() : '';

                        if (title !== '' && slug === '') {
                            slug = String(title)
                                .toLowerCase()
                                .trim()
                                .replace(/[^a-z0-9]+/g, '-')
                                .replace(/(^-|-$)/g, '');
                        }

                        if (titleField) {
                            titleField.value = title;
                        }

                        if (slugField) {
                            slugField.value = slug;
                        }

                        if (descriptionField) {
                            descriptionField.value = description;
                        }

                        if (contentField) {
                            contentField.value = content;
                        }

                        if (title !== '') {
                            hasTitle = true;
                        }

                        entries.push({ panel: panel, filled: title !== '' });
                    });

                    if (!hasTitle) {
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
