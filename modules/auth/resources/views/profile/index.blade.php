@extends('admin::layouts.app')

@section('content')
    <h1 class="mb-6 text-2xl font-bold">{{ $title }}</h1>

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="rounded-lg border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <h2 class="mb-4 text-sm font-semibold uppercase tracking-wide text-slate-500">
                {{ trans_or('admin_auth.profile.personal.title', 'Personal information') }}
            </h2>

            <form
                method="POST"
                action="{{ route('profile.update') }}"
                enctype="multipart/form-data"
                class="space-y-4"
                x-data="{
                    preview: null,
                    updatePreview(event) {
                        if (this.preview) URL.revokeObjectURL(this.preview);
                        const file = event.target.files?.[0] ?? null;
                        this.preview = file ? URL.createObjectURL(file) : null;
                    },
                }"
            >
                @csrf

                <div class="flex items-center gap-4">
                    <span class="flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-full bg-slate-100 text-lg font-bold text-slate-500 dark:bg-slate-800">
                        @if (! empty($profile['avatar']))
                            <img src="{{ $profile['avatar'] }}" alt="{{ $profile['name'] }}" class="h-full w-full object-cover" x-show="!preview">
                        @else
                            <span x-show="!preview">{{ mb_strtoupper(mb_substr((string) $profile['name'], 0, 1)) }}</span>
                        @endif
                        <img x-show="preview" x-cloak :src="preview" alt="{{ $profile['name'] }}" class="h-full w-full object-cover">
                    </span>

                    <label class="min-w-0 cursor-pointer text-xs text-slate-500 dark:text-slate-400">
                        <span class="mb-1 block font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400">
                            {{ trans_or('admin_auth.profile.personal.avatarLabel', 'Profile photo') }}
                        </span>
                        <input
                            type="file"
                            name="avatar"
                            accept="image/*"
                            @change="updatePreview($event)"
                            class="block w-full cursor-pointer text-xs text-slate-500 file:mr-3 file:cursor-pointer file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-slate-700 hover:file:bg-slate-200 dark:text-slate-400 dark:file:bg-slate-800 dark:file:text-slate-200 dark:hover:file:bg-slate-700"
                        />
                        @if ($errors->first('avatar'))
                            <span class="mt-1 block text-xs text-rose-500">{{ $errors->first('avatar') }}</span>
                        @endif
                    </label>
                </div>

                <x-ui.input
                    name="name"
                    :label="trans_or('admin_auth.profile.personal.nameLabel', 'Full name')"
                    :value="$profile['name']"
                    type="text"
                    autocomplete="name"
                    required
                />

                <div>
                    <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400">
                        {{ trans_or('admin_auth.profile.personal.emailLabel', 'Email address') }}
                    </label>
                    <div class="flex items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-500 dark:border-slate-800 dark:bg-slate-800/60">
                        <span class="truncate">{{ $profile['email'] }}</span>
                        @if ($profile['email_verified'])
                            <i data-lucide="badge-check" class="h-4 w-4 shrink-0 text-emerald-500" aria-label="Email verified"></i>
                        @else
                            <i data-lucide="shield-alert" class="h-4 w-4 shrink-0 text-amber-500" aria-label="Email not verified"></i>
                        @endif
                    </div>
                </div>

                <x-ui.button type="submit" icon="save">
                    {{ trans_or('admin_auth.profile.personal.submit', 'Save changes') }}
                </x-ui.button>
            </form>
        </section>

        <section class="rounded-lg border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <h2 class="mb-4 text-sm font-semibold uppercase tracking-wide text-slate-500">
                {{ trans_or('admin_auth.profile.password.title', 'Change password') }}
            </h2>

            <form method="POST" action="{{ route('profile.password') }}" class="space-y-4" novalidate>
                @csrf
                @method('PUT')

                <x-ui.input
                    name="current_password"
                    :label="trans_or('admin_auth.profile.password.currentLabel', 'Current password')"
                    type="password"
                    autocomplete="current-password"
                    required
                />

                <x-ui.input
                    name="password"
                    :label="trans_or('admin_auth.profile.password.newLabel', 'New password')"
                    type="password"
                    autocomplete="new-password"
                    required
                    minlength="8"
                />

                <x-ui.input
                    name="password_confirmation"
                    :label="trans_or('admin_auth.profile.password.confirmLabel', 'Confirm new password')"
                    type="password"
                    autocomplete="new-password"
                    required
                />

                <x-ui.button type="submit" icon="key-round">
                    {{ trans_or('admin_auth.profile.password.submit', 'Update password') }}
                </x-ui.button>
            </form>
        </section>
    </div>
@endsection
