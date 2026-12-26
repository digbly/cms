@extends('admin::layouts.app')

@section('content')
    @php
        $isEdit = $user !== null;
        $isSelf = $isEdit && isset($selfId) && (string) $user['id'] === (string) $selfId;
        $hasOldInput = session()->hasOldInput();

        $selectedRoles = $hasOldInput && ! $isSelf
            ? array_map('strval', (array) old('roles', []))
            : array_map('strval', $isEdit ? ($user['roles'] ?? []) : []);

        $selectedSuperAdmin = $hasOldInput
            ? (bool) old('is_super_admin', false)
            : ($isEdit ? (bool) ($user['is_super_admin'] ?? false) : false);
    @endphp

    <div class="mb-6 flex items-center gap-3">
        <a
            href="{{ route('admin.users.index') }}"
            aria-label="{{ trans_or('admin.users.form.back', 'Back to users') }}"
            class="rounded-xl border border-slate-200 p-2 text-slate-500 transition hover:bg-slate-100 hover:text-slate-800 dark:border-white/10 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-100"
        >
            <i data-lucide="arrow-left" class="h-5 w-5"></i>
        </a>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">{{ $title }}</h1>
    </div>

    <x-ui.card class="max-w-2xl p-6">
        <form
            x-data="{ submitting: false }"
            @submit="submitting = true"
            method="POST"
            action="{{ $isEdit ? route('admin.users.update', $user['id']) : route('admin.users.store') }}"
            class="space-y-4"
            novalidate
        >
            @csrf
            @if ($isEdit)
                @method('PUT')
                @if (! $isSelf)
                    {{-- Lets the controller tell an intentional "no roles" from an omitted field. --}}
                    <input type="hidden" name="roles_present" value="1" />
                @endif
            @endif

            <x-ui.input
                name="name"
                :label="trans_or('admin.users.form.name', 'Name')"
                :value="$isEdit ? $user['name'] : ''"
                autocomplete="name"
                minlength="2"
                maxlength="255"
                required
            />

            <x-ui.input
                name="email"
                type="email"
                :label="trans_or('admin.users.form.email', 'Email')"
                :value="$isEdit ? $user['email'] : ''"
                autocomplete="email"
                maxlength="255"
                required
            />

            @if (! $isEdit)
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.input
                        name="password"
                        type="password"
                        autocomplete="new-password"
                        :label="trans_or('admin.users.form.password', 'Password')"
                        minlength="8"
                        required
                    />
                    <x-ui.input
                        name="password_confirmation"
                        type="password"
                        autocomplete="new-password"
                        :label="trans_or('admin.users.form.confirmPassword', 'Confirm password')"
                        minlength="8"
                        required
                    />
                </div>
            @endif

            <div>
                <p class="mb-2 text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400">
                    {{ trans_or('admin.users.form.roles', 'Roles') }}
                </p>

                <div class="space-y-2">
                    @if (count($roles) === 0)
                        <p class="text-xs text-slate-500">{{ trans_or('admin.users.form.noRoles', 'No roles available.') }}</p>
                    @endif

                    @foreach ($roles as $role)
                        <x-ui.checkbox
                            name="roles[]"
                            :value="$role"
                            :label="$role"
                            :checked="in_array($role, $selectedRoles, true)"
                            :disabled="$isSelf"
                            :useOld="! $isSelf"
                            :error="false"
                        />
                    @endforeach
                </div>

                @if ($isSelf)
                    <p class="mt-2 text-xs text-slate-500 dark:text-slate-400">
                        {{ trans_or('admin.users.form.selfRolesHint', 'You cannot change your own roles.') }}
                    </p>
                @endif

                @if ($errors->first('roles'))
                    <p class="mt-1 text-xs text-rose-500">{{ $errors->first('roles') }}</p>
                @endif
            </div>

            <div>
                {{-- Unchecked checkboxes are not submitted by HTML; the hidden 0 preserves the boolean value. --}}
                <input type="hidden" name="is_super_admin" value="0" />

                <x-ui.checkbox
                    name="is_super_admin"
                    value="1"
                    :label="trans_or('admin.users.form.superAdmin', 'Super admin')"
                    :checked="$selectedSuperAdmin"
                    :disabled="! $canManageSuperAdmin"
                />
            </div>

            <div class="flex gap-3 pt-2">
                <x-ui.button type="submit" icon="save" x-bind:disabled="submitting">
                    {{ trans_or('admin.users.form.save', 'Save') }}
                </x-ui.button>
                <x-ui.button variant="secondary" :href="route('admin.users.index')">
                    {{ trans_or('admin.users.form.cancel', 'Cancel') }}
                </x-ui.button>
            </div>
        </form>
    </x-ui.card>
@endsection
