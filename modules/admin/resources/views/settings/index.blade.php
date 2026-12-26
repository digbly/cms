@extends('admin::layouts.app')

@section('content')
    @php
        $localeList = array_values($locales ?? []);
        $activeLocale = $localeList[0] ?? 'en';

        foreach ($localeList as $locale) {
            if ($errors->has('title.'.$locale) || $errors->has('description.'.$locale)) {
                $activeLocale = $locale;
                break;
            }
        }

        $titleValues = [];
        $descriptionValues = [];

        foreach ($localeList as $locale) {
            $titleValues[$locale] = old('title.'.$locale, $settings['title'][$locale] ?? '');
            $descriptionValues[$locale] = old('description.'.$locale, $settings['description'][$locale] ?? '');
        }

        $languageOptions = $languages ?? [];
        $selectedLanguage = old('language', $settings['language'] ?? ($languageOptions[0]['code'] ?? 'en'));

        $languageModes = [
            ['value' => 'none', 'label' => trans_or('admin.settings.modes.none', 'Single language')],
            ['value' => 'session', 'label' => trans_or('admin.settings.modes.session', 'Session')],
            ['value' => 'prefix', 'label' => trans_or('admin.settings.modes.prefix', 'URL prefix')],
            ['value' => 'subdomain', 'label' => trans_or('admin.settings.modes.subdomain', 'Subdomain')],
        ];
        $selectedMultipleLanguage = old('multiple_language', $settings['multiple_language'] ?? 'none');

        $branding = [
            ['key' => 'logo', 'label' => trans_or('admin.settings.fields.logo', 'Logo')],
            ['key' => 'favicon', 'label' => trans_or('admin.settings.fields.favicon', 'Favicon')],
            ['key' => 'banner', 'label' => trans_or('admin.settings.fields.banner', 'Banner')],
        ];

        $socialProviders = $socialProviders ?? [];
    @endphp

    <div class="mb-6">
        <h1 class="truncate text-2xl font-bold tracking-tight text-slate-900 dark:text-white">{{ $title }}</h1>
        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
            {{ trans_or('admin.settings.subtitle', 'Configure your site identity, branding and account options.') }}
        </p>
    </div>

    <form
        method="POST"
        action="{{ route('admin.settings.update') }}"
        class="max-w-3xl space-y-6"
        x-data="{ activeLocale: @js($activeLocale) }"
    >
        @csrf
        @method('PUT')

        {{-- General --}}
        <x-ui.card class="p-6">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="flex items-center gap-2 text-sm font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                    <i data-lucide="globe" class="h-4 w-4"></i>
                    {{ trans_or('admin.settings.general.title', 'General') }}
                </h2>

                <div class="flex gap-1 rounded-xl border border-slate-200 p-1 dark:border-white/10">
                    @foreach ($localeList as $locale)
                        <button
                            type="button"
                            @click="activeLocale = @js($locale)"
                            class="rounded-lg px-3 py-1 text-xs font-medium uppercase transition"
                            :class="activeLocale === @js($locale)
                                ? 'bg-indigo-600 text-white shadow-sm shadow-indigo-600/30'
                                : 'text-slate-500 hover:bg-slate-100 dark:text-slate-400 dark:hover:bg-slate-800'"
                        >
                            {{ $locale }}
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="space-y-4">
                @foreach ($localeList as $locale)
                    <div x-show="activeLocale === @js($locale)" class="space-y-4">
                        <x-ui.input
                            name="title[{{ $locale }}]"
                            :value="$titleValues[$locale]"
                            :label="trans_or('admin.settings.fields.title', 'Title')"
                            maxlength="255"
                        />

                        <div>
                            <label
                                for="field-description-{{ $locale }}"
                                class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400"
                            >
                                {{ trans_or('admin.settings.fields.description', 'Description') }}
                            </label>
                            <textarea
                                id="field-description-{{ $locale }}"
                                name="description[{{ $locale }}]"
                                rows="3"
                                maxlength="500"
                                class="w-full rounded-xl border bg-slate-50/80 px-3.5 py-2.5 text-sm text-slate-900 transition-all duration-150 focus:outline-none focus:ring-2 dark:bg-slate-900/60 dark:text-white {{ $errors->has('description.'.$locale) ? 'border-rose-500 focus:ring-rose-500' : 'border-slate-200 focus:border-indigo-500 focus:ring-indigo-500/20 dark:border-white/[0.08]' }}"
                            >{{ $descriptionValues[$locale] }}</textarea>
                            @if ($errors->has('description.'.$locale))
                                <p class="mt-1 text-xs text-rose-500">{{ $errors->first('description.'.$locale) }}</p>
                            @endif
                        </div>
                    </div>
                @endforeach

                <x-ui.input
                    name="sitename"
                    :value="$settings['sitename'] ?? ''"
                    :label="trans_or('admin.settings.fields.sitename', 'Site name')"
                    maxlength="120"
                />
            </div>
        </x-ui.card>

        {{-- Languages --}}
        <x-ui.card class="p-6">
            <h2 class="mb-1 flex items-center gap-2 text-sm font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                <i data-lucide="languages" class="h-4 w-4"></i>
                {{ trans_or('admin.settings.languages.title', 'Languages') }}
            </h2>
            <p class="mb-5 text-xs text-slate-500 dark:text-slate-400">
                {{ trans_or('admin.settings.languages.subtitle', 'Control how multiple languages are exposed on the front end.') }}
            </p>

            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.select
                    name="language"
                    :label="trans_or('admin.settings.fields.defaultLanguage', 'Default language')"
                >
                    @foreach ($languageOptions as $language)
                        <option value="{{ $language['code'] }}" @selected($selectedLanguage === $language['code'])>
                            {{ $language['name'] }}
                        </option>
                    @endforeach
                </x-ui.select>

                <x-ui.select
                    name="multiple_language"
                    :label="trans_or('admin.settings.fields.multipleLanguage', 'Multiple language mode')"
                >
                    @foreach ($languageModes as $mode)
                        <option value="{{ $mode['value'] }}" @selected($selectedMultipleLanguage === $mode['value'])>
                            {{ $mode['label'] }}
                        </option>
                    @endforeach
                </x-ui.select>
            </div>

            <p class="mt-2 text-xs text-slate-500 dark:text-slate-400">
                {{ trans_or('admin.settings.fields.multipleLanguageHint', 'URL prefix adds a locale segment, e.g. /vi/posts/hello. The default language stays unprefixed.') }}
            </p>
        </x-ui.card>

        {{-- Branding --}}
        <x-ui.card class="p-6">
            <h2 class="mb-4 text-sm font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                {{ trans_or('admin.settings.branding.title', 'Branding') }}
            </h2>

            <div class="grid gap-6 sm:grid-cols-3">
                @foreach ($branding as $field)
                    <x-admin::media-field
                        :name="$field['key']"
                        :label="$field['label']"
                        :value="old($field['key'], $settings[$field['key']] ?? null)"
                        :preview="$media[$field['key']] ?? null"
                    />
                @endforeach
            </div>
        </x-ui.card>

        {{-- Users --}}
        <x-ui.card class="p-6">
            <h2 class="mb-4 text-sm font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                {{ trans_or('admin.settings.users.title', 'Users') }}
            </h2>

            <div class="space-y-3">
                <div>
                    <input type="hidden" name="user_registration" value="0" />
                    <x-ui.checkbox
                        name="user_registration"
                        value="1"
                        :checked="(bool) ($settings['user_registration'] ?? false)"
                        :label="trans_or('admin.settings.fields.userRegistration', 'Allow user registration')"
                    />
                </div>

                <div>
                    <input type="hidden" name="user_verification" value="0" />
                    <x-ui.checkbox
                        name="user_verification"
                        value="1"
                        :checked="(bool) ($settings['user_verification'] ?? false)"
                        :label="trans_or('admin.settings.fields.userVerification', 'Require email verification')"
                    />
                </div>
            </div>
        </x-ui.card>

        {{-- Social login --}}
        <x-ui.card class="p-6">
            <h2 class="mb-1 flex items-center gap-2 text-sm font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                <i data-lucide="share-2" class="h-4 w-4"></i>
                {{ trans_or('admin.settings.social.title', 'Social login') }}
            </h2>
            <p class="mb-5 text-xs text-slate-500 dark:text-slate-400">
                {{ trans_or('admin.settings.social.subtitle', 'Allow visitors to sign in with an external provider. Credentials left blank fall back to the environment configuration.') }}
            </p>

            <div class="space-y-6">
                @foreach ($socialProviders as $provider)
                    @php
                        $providerValue = $provider['value'];
                        $enabledKey = 'social_login_'.$providerValue.'_enabled';
                        $clientIdKey = 'social_login_'.$providerValue.'_client_id';
                        $clientSecretKey = 'social_login_'.$providerValue.'_client_secret';
                    @endphp

                    <div class="rounded-xl border border-slate-200 p-4 dark:border-white/[0.08]">
                        <div>
                            <input type="hidden" name="{{ $enabledKey }}" value="0" />
                            <x-ui.checkbox
                                :name="$enabledKey"
                                value="1"
                                :checked="(bool) ($settings[$enabledKey] ?? false)"
                                :label="$provider['label']"
                            />
                        </div>

                        <div class="mt-4 grid gap-4 sm:grid-cols-2">
                            <x-ui.input
                                :name="$clientIdKey"
                                :value="(string) ($settings[$clientIdKey] ?? '')"
                                :label="trans_or('admin.settings.social.clientId', 'Client ID')"
                                maxlength="255"
                            />

                            <x-ui.input
                                :name="$clientSecretKey"
                                type="password"
                                autocomplete="off"
                                :value="(string) ($settings[$clientSecretKey] ?? '')"
                                :label="trans_or('admin.settings.social.clientSecret', 'Client secret')"
                                maxlength="255"
                            />
                        </div>
                    </div>
                @endforeach
            </div>
        </x-ui.card>

        <div>
            <x-ui.button type="submit" icon="save">
                {{ trans_or('admin.settings.save', 'Save settings') }}
            </x-ui.button>
        </div>
    </form>
@endsection
