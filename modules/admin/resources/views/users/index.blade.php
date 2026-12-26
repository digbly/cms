@extends('admin::layouts.app')

@section('content')
    @php
        $rows = $users->items();
        $initialResetTarget = null;

        // When the inline reset-password form fails validation the redirect
        // comes back here; reopen the modal for the user that was submitted.
        if ($errors->has('password') || $errors->has('password_confirmation')) {
            $resetUserId = (string) old('reset_user_id', '');

            if ($resetUserId !== '') {
                foreach ($rows as $row) {
                    if ((string) $row['id'] === $resetUserId) {
                        $initialResetTarget = $row;
                        break;
                    }
                }
            }
        }

        $actionButton = 'rounded-lg p-2 text-slate-500 transition hover:bg-slate-100 dark:text-slate-400 dark:hover:bg-slate-800';
        $deleteMessage = trans_or(
            'admin.users.deleteDialog.description',
            'Are you sure you want to delete this user? The account will be moved to the deleted list and can be restored later.'
        );
        $resetSubtitle = trans_or('admin.users.resetPassword.subtitle', 'Set a new password for {{name}}.');
    @endphp

    <div
        x-data="{
            deleteTarget: null,
            resetTarget: @js($initialResetTarget),
            deleteUrlTemplate: @js(route('admin.users.destroy', ['user' => '__USER__'])),
            resetUrlTemplate: @js(route('admin.users.password', ['user' => '__USER__'])),
            deleteMessage: @js($deleteMessage),
            resetSubtitle: @js($resetSubtitle),
            urlFor(template, id) {
                return template.replace('__USER__', encodeURIComponent(id));
            },
            openDelete(user) {
                this.deleteTarget = user;
            },
            closeDelete() {
                this.deleteTarget = null;
            },
            openReset(user) {
                this.resetTarget = user;
            },
            closeReset() {
                this.resetTarget = null;
            },
        }"
        @keydown.escape.window="if (deleteTarget) closeDelete(); if (resetTarget) closeReset();"
    >
        <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0">
                <h1 class="truncate text-2xl font-bold tracking-tight text-slate-900 dark:text-white">{{ $title }}</h1>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ trans_or('admin.users.subtitle', 'Manage accounts, roles and access.') }}</p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <x-ui.button :href="route('admin.users.create')" icon="plus">
                    {{ trans_or('admin.users.addUser', 'Add user') }}
                </x-ui.button>
            </div>
        </div>

        <form method="GET" action="{{ route('admin.users.index') }}" class="mb-4 flex flex-wrap items-center gap-3">
            <div class="min-w-[200px] flex-1">
                <x-ui.input
                    name="search"
                    :value="$filters['search'] ?? ''"
                    :placeholder="trans_or('admin.users.searchPlaceholder', 'Search users...')"
                />
            </div>

            <div class="w-full sm:w-48">
                <x-ui.select name="role" onchange="this.form.requestSubmit()">
                    <option value="">{{ trans_or('admin.users.filters.allRoles', 'All roles') }}</option>
                    @foreach ($roles as $role)
                        <option value="{{ $role }}" @selected(($filters['role'] ?? null) === $role)>{{ $role }}</option>
                    @endforeach
                </x-ui.select>
            </div>

            <div class="w-full sm:w-48">
                <x-ui.select name="trashed" onchange="this.form.requestSubmit()">
                    <option value="">{{ trans_or('admin.users.filters.active', 'Active') }}</option>
                    <option value="with" @selected(($filters['trashed'] ?? null) === 'with')>{{ trans_or('admin.users.filters.withTrashed', 'With trashed') }}</option>
                    <option value="only" @selected(($filters['trashed'] ?? null) === 'only')>{{ trans_or('admin.users.filters.onlyTrashed', 'Trashed only') }}</option>
                </x-ui.select>
            </div>

            <x-ui.button type="submit" variant="secondary">
                {{ trans_or('admin.users.filters.search', 'Search') }}
            </x-ui.button>
        </form>

        <x-ui.card class="overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200/80 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10 dark:bg-slate-900/40 dark:text-slate-400">
                        <tr>
                            <th class="px-4 py-3">{{ trans_or('admin.users.table.name', 'Name') }}</th>
                            <th class="px-4 py-3">{{ trans_or('admin.users.table.roles', 'Roles') }}</th>
                            <th class="px-4 py-3">{{ trans_or('admin.users.table.status', 'Status') }}</th>
                            <th class="px-4 py-3 text-right">{{ trans_or('admin.users.table.actions', 'Actions') }}</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                        @forelse ($rows as $user)
                            @php
                                $initials = collect(preg_split('/\s+/', trim((string) $user['name'])))
                                    ->filter()
                                    ->take(2)
                                    ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                                    ->implode('');
                            @endphp

                            <tr class="transition hover:bg-slate-50/70 dark:hover:bg-white/[0.03]">
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        <span class="flex h-9 w-9 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-gradient-to-tr from-indigo-600 to-violet-500 text-xs font-semibold text-white">
                                            @if (! empty($user['avatar']))
                                                <img src="{{ $user['avatar'] }}" alt="" class="h-full w-full object-cover">
                                            @else
                                                {{ $initials ?: '?' }}
                                            @endif
                                        </span>
                                        <div class="min-w-0">
                                            <div class="font-medium text-slate-800 dark:text-slate-100">{{ $user['name'] }}</div>
                                            <div class="text-xs text-slate-500 dark:text-slate-400">{{ $user['email'] }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap gap-1.5">
                                        @if ($user['is_super_admin'])
                                            <x-ui.badge variant="violet" size="sm">
                                                {{ trans_or('admin.users.table.superAdmin', 'Super admin') }}
                                            </x-ui.badge>
                                        @endif
                                        @foreach ($user['roles'] as $role)
                                            <x-ui.badge variant="slate" size="sm">{{ $role }}</x-ui.badge>
                                        @endforeach
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    @if ($user['deleted_at'])
                                        <x-ui.badge variant="rose" dot size="sm">
                                            {{ trans_or('admin.users.status.deleted', 'Deleted') }}
                                        </x-ui.badge>
                                    @elseif ($user['email_verified_at'])
                                        <x-ui.badge variant="emerald" dot size="sm">
                                            {{ trans_or('admin.users.status.verified', 'Verified') }}
                                        </x-ui.badge>
                                    @else
                                        <x-ui.badge variant="amber" dot size="sm">
                                            {{ trans_or('admin.users.status.unverified', 'Unverified') }}
                                        </x-ui.badge>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex justify-end gap-0.5">
                                        @if ($user['deleted_at'])
                                            <form method="POST" action="{{ route('admin.users.restore', $user['id']) }}" class="inline-flex">
                                                @csrf
                                                <button
                                                    type="submit"
                                                    title="{{ trans_or('admin.users.actions.restore', 'Restore') }}"
                                                    aria-label="{{ trans_or('admin.users.actions.restore', 'Restore') }}"
                                                    class="{{ $actionButton }}"
                                                >
                                                    <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                                                </button>
                                            </form>
                                        @else
                                            <a
                                                href="{{ route('admin.users.edit', $user['id']) }}"
                                                title="{{ trans_or('admin.users.actions.edit', 'Edit') }}"
                                                aria-label="{{ trans_or('admin.users.actions.edit', 'Edit') }}"
                                                class="{{ $actionButton }}"
                                            >
                                                <i data-lucide="pencil" class="h-4 w-4"></i>
                                            </a>

                                            <button
                                                type="button"
                                                title="{{ trans_or('admin.users.actions.resetPassword', 'Reset password') }}"
                                                aria-label="{{ trans_or('admin.users.actions.resetPassword', 'Reset password') }}"
                                                @click="openReset(@js($user))"
                                                class="{{ $actionButton }}"
                                            >
                                                <i data-lucide="key-round" class="h-4 w-4"></i>
                                            </button>

                                            @if (! $user['email_verified_at'])
                                                <form method="POST" action="{{ route('admin.users.resend-verification', $user['id']) }}" class="inline-flex">
                                                    @csrf
                                                    <button
                                                        type="submit"
                                                        title="{{ trans_or('admin.users.actions.resendVerification', 'Resend verification') }}"
                                                        aria-label="{{ trans_or('admin.users.actions.resendVerification', 'Resend verification') }}"
                                                        class="{{ $actionButton }}"
                                                    >
                                                        <i data-lucide="send" class="h-4 w-4"></i>
                                                    </button>
                                                </form>
                                            @endif

                                            <button
                                                type="button"
                                                title="{{ trans_or('admin.users.actions.delete', 'Delete') }}"
                                                aria-label="{{ trans_or('admin.users.actions.delete', 'Delete') }}"
                                                @click="openDelete(@js($user))"
                                                class="rounded-lg p-2 text-rose-500 transition hover:bg-rose-50 dark:hover:bg-rose-500/10"
                                            >
                                                <i data-lucide="trash-2" class="h-4 w-4"></i>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4">
                                    <div class="flex flex-col items-center justify-center px-6 py-14 text-center">
                                        <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400 dark:bg-slate-800 dark:text-slate-500">
                                            <i data-lucide="users" class="h-6 w-6"></i>
                                        </span>
                                        <p class="mt-4 text-sm font-semibold text-slate-800 dark:text-slate-100">{{ trans_or('admin.users.empty', 'No users found.') }}</p>
                                        <p class="mt-1 max-w-sm text-sm text-slate-500 dark:text-slate-400">{{ trans_or('admin.users.emptyHint', 'Try adjusting your search or filters.') }}</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <x-ui.pagination :paginator="$users" class="border-t border-slate-100 dark:border-white/[0.06]" />
        </x-ui.card>

        {{-- Delete confirmation --}}
        <div
            x-show="deleteTarget !== null"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center p-4"
            @keydown.escape.window="closeDelete()"
        >
            <div class="absolute inset-0 bg-slate-950/50 backdrop-blur-sm" @click="closeDelete()"></div>

            <div
                role="dialog"
                aria-modal="true"
                aria-labelledby="delete-user-title"
                class="relative max-h-[90vh] w-full max-w-md overflow-y-auto rounded-2xl border border-slate-200/80 bg-white p-6 shadow-2xl shadow-slate-900/20 dark:border-white/10 dark:bg-slate-900 dark:shadow-black/50"
            >
                <div class="mb-4 flex items-center justify-between">
                    <h2 id="delete-user-title" class="text-lg font-semibold tracking-tight text-slate-900 dark:text-white">{{ trans_or('admin.users.deleteDialog.title', 'Delete user') }}</h2>
                    <button type="button" @click="closeDelete()" aria-label="Close" class="rounded-lg p-1 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800">
                        <i data-lucide="x" class="h-5 w-5"></i>
                    </button>
                </div>

                <p class="mb-5 text-sm text-slate-600 dark:text-slate-300" x-text="deleteMessage.replace(/\{\{name\}\}/g, deleteTarget?.name ?? '')"></p>

                <div class="flex justify-end gap-2">
                    <x-ui.button variant="secondary" @click="closeDelete()">
                        {{ trans_or('admin.users.form.cancel', 'Cancel') }}
                    </x-ui.button>
                    <form method="POST" :action="deleteTarget ? urlFor(deleteUrlTemplate, deleteTarget.id) : '#'">
                        @csrf
                        @method('DELETE')
                        <x-ui.button type="submit" variant="danger">
                            {{ trans_or('admin.users.actions.delete', 'Delete') }}
                        </x-ui.button>
                    </form>
                </div>
            </div>
        </div>

        {{-- Reset password --}}
        <div
            x-show="resetTarget !== null"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center p-4"
            @keydown.escape.window="closeReset()"
        >
            <div class="absolute inset-0 bg-slate-950/50 backdrop-blur-sm" @click="closeReset()"></div>

            <div
                role="dialog"
                aria-modal="true"
                aria-labelledby="reset-password-title"
                class="relative max-h-[90vh] w-full max-w-md overflow-y-auto rounded-2xl border border-slate-200/80 bg-white p-6 shadow-2xl shadow-slate-900/20 dark:border-white/10 dark:bg-slate-900 dark:shadow-black/50"
            >
                <div class="mb-4 flex items-center justify-between">
                    <h2 id="reset-password-title" class="text-lg font-semibold tracking-tight text-slate-900 dark:text-white">{{ trans_or('admin.users.resetPassword.title', 'Reset password') }}</h2>
                    <button type="button" @click="closeReset()" aria-label="Close" class="rounded-lg p-1 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800">
                        <i data-lucide="x" class="h-5 w-5"></i>
                    </button>
                </div>

                <p
                    class="mb-4 text-sm text-slate-500 dark:text-slate-400"
                    x-text="resetTarget ? resetSubtitle.replace(/\{\{name\}\}/g, resetTarget.name) : ''"
                ></p>

                <form method="POST" :action="resetTarget ? urlFor(resetUrlTemplate, resetTarget.id) : '#'" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="reset_user_id" :value="resetTarget ? resetTarget.id : ''" />

                    <x-ui.input
                        name="password"
                        type="password"
                        autocomplete="new-password"
                        :label="trans_or('admin.users.form.password', 'Password')"
                        :error="$errors->first('password')"
                    />
                    <x-ui.input
                        name="password_confirmation"
                        type="password"
                        autocomplete="new-password"
                        :label="trans_or('admin.users.form.confirmPassword', 'Confirm password')"
                        :error="$errors->first('password_confirmation')"
                    />

                    <div class="flex justify-end gap-2">
                        <x-ui.button variant="secondary" @click="closeReset()">
                            {{ trans_or('admin.users.form.cancel', 'Cancel') }}
                        </x-ui.button>
                        <x-ui.button type="submit">
                            {{ trans_or('admin.users.resetPassword.submit', 'Reset password') }}
                        </x-ui.button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
