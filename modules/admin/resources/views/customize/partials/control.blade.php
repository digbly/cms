@php
    $controlType = $control['type'] ?? 'text';
    $controlKey = (string) ($control['key'] ?? '');
    $controlLabel = (string) ($control['label'] ?? '');
    $settingsKey = (string) ($control['settings'] ?? $controlKey);
    $isTheme = ! empty($control['is_theme']);
    $group = $isTheme ? 'theme_setting' : 'setting';
    $groupValues = $isTheme ? $themeSettingValues : $settingValues;

    $fieldClass = 'w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3.5 py-2.5 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 dark:border-white/[0.08] dark:bg-slate-900/60 dark:text-white';
    $labelClass = 'mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400';
@endphp

@if ($controlType === 'site_identity')
    @php
        $logoLabel = trans_or('admin.settings.fields.logo', 'Logo');
        $faviconLabel = trans_or('admin.settings.fields.favicon', 'Favicon');
    @endphp

    <div class="space-y-4">
        <div>
            <label for="customize-site-title" class="{{ $labelClass }}">{{ trans_or('admin.customize.site.title', 'Site title') }}</label>
            <input
                id="customize-site-title"
                type="text"
                x-model="values['setting']['title']"
                value="{{ (string) ($settingValues['title'] ?? '') }}"
                class="{{ $fieldClass }}"
            />
        </div>

        <div>
            <label for="customize-site-description" class="{{ $labelClass }}">{{ trans_or('admin.customize.site.description', 'Site description') }}</label>
            <textarea
                id="customize-site-description"
                rows="3"
                x-model="values['setting']['description']"
                class="{{ $fieldClass }}"
            >{{ (string) ($settingValues['description'] ?? '') }}</textarea>
        </div>

        <x-admin::media-field
            name="setting[logo]"
            key="logo"
            :label="$logoLabel"
            :value="$settingValues['logo'] ?? null"
            :preview="$mediaPreviews['logo'] ?? null"
        />

        <x-admin::media-field
            name="setting[favicon]"
            key="favicon"
            :label="$faviconLabel"
            :value="$settingValues['favicon'] ?? null"
            :preview="$mediaPreviews['favicon'] ?? null"
        />
    </div>
@elseif ($controlType === 'textarea')
    <div>
        <label for="customize-{{ $controlKey }}" class="{{ $labelClass }}">{{ $controlLabel }}</label>
        <textarea
            id="customize-{{ $controlKey }}"
            rows="4"
            x-model="values[@js($group)][@js($settingsKey)]"
            class="{{ $fieldClass }}"
        >{{ (string) ($groupValues[$settingsKey] ?? '') }}</textarea>
    </div>
@elseif ($controlType === 'select')
    <div>
        <label for="customize-{{ $controlKey }}" class="{{ $labelClass }}">{{ $controlLabel }}</label>
        <select
            id="customize-{{ $controlKey }}"
            x-model="values[@js($group)][@js($settingsKey)]"
            class="{{ $fieldClass }}"
        >
            @foreach (($control['options'] ?? []) as $optionKey => $optionLabel)
                <option value="{{ $optionKey }}" @selected((string) ($groupValues[$settingsKey] ?? '') === (string) $optionKey)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </div>
@elseif ($controlType === 'image')
    <x-admin::media-field
        :name="$group.'['.$settingsKey.']'"
        :key="$controlKey"
        :label="$controlLabel"
        :value="$groupValues[$settingsKey] ?? null"
        :preview="null"
    />
@elseif ($controlType === 'homepage')
    @include('admin::customize.partials.homepage-control', ['control' => $control, 'group' => $group, 'settingsKey' => $settingsKey])
@elseif ($controlType === 'widgets')
    @include('admin::customize.partials.widgets-control', ['control' => $control])
@else
    <div>
        <label for="customize-{{ $controlKey }}" class="{{ $labelClass }}">{{ $controlLabel }}</label>
        <input
            id="customize-{{ $controlKey }}"
            type="text"
            x-model="values[@js($group)][@js($settingsKey)]"
            value="{{ (string) ($groupValues[$settingsKey] ?? '') }}"
            class="{{ $fieldClass }}"
        />
    </div>
@endif
