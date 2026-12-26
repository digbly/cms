@extends('auth::layouts.auth')

@if (empty($token))
    @php
        $title = trans_or('admin_auth.resetPassword.invalidLink', 'Invalid reset link');
    @endphp
@endif

@section('content')
    @if (empty($token))
        <p class="text-center text-xs leading-relaxed text-slate-500 dark:text-slate-400">
            {{ trans_or('admin_auth.resetPassword.invalidLinkDesc', 'This password reset link is invalid or has expired. Please request a new one.') }}
        </p>

        <div class="pt-4 text-center">
            <a
                href="{{ route('password.request') }}"
                class="text-xs font-semibold text-indigo-600 hover:underline dark:text-indigo-400"
            >
                {{ trans_or('admin_auth.resetPassword.requestNew', 'Request a new reset link') }}
            </a>
        </div>
    @else
        <form
            method="POST"
            action="{{ route('password.update') }}"
            class="space-y-4"
            x-data="{ showPassword: false }"
            novalidate
        >
            @csrf

            <input type="hidden" name="token" value="{{ old('token', $token) }}">

            <x-ui.input
                name="email"
                :label="trans_or('admin_auth.resetPassword.emailLabel', 'Email address')"
                type="email"
                autocomplete="email"
                :value="$email ?? ''"
                required
            />

            <div class="relative">
                <x-ui.input
                    name="password"
                    :label="trans_or('admin_auth.resetPassword.newPasswordLabel', 'New password')"
                    type="password"
                    icon="lock"
                    autocomplete="new-password"
                    :hint="null"
                    required
                    minlength="8"
                    class="pr-10"
                    x-bind:type="showPassword ? 'text' : 'password'"
                />

                <button
                    type="button"
                    tabindex="-1"
                    @click="showPassword = !showPassword"
                    :aria-label="showPassword ? 'Hide password' : 'Show password'"
                    :aria-pressed="showPassword.toString()"
                    class="absolute right-3.5 top-[2.6875rem] -translate-y-1/2 cursor-pointer text-slate-400 transition-colors hover:text-slate-600 dark:hover:text-slate-200"
                >
                    <span x-show="!showPassword"><i data-lucide="eye" class="h-4 w-4"></i></span>
                    <span x-show="showPassword" x-cloak><i data-lucide="eye-off" class="h-4 w-4"></i></span>
                </button>
            </div>

            <div class="relative">
                <x-ui.input
                    name="password_confirmation"
                    :label="trans_or('admin_auth.resetPassword.confirmPasswordLabel', 'Confirm new password')"
                    type="password"
                    icon="lock"
                    autocomplete="new-password"
                    required
                    class="pr-10"
                    x-bind:type="showPassword ? 'text' : 'password'"
                />
            </div>

            <x-ui.button type="submit" class="mt-2 w-full" icon="key-round">
                {{ trans_or('admin_auth.resetPassword.submit', 'Reset password') }}
            </x-ui.button>
        </form>

        <div class="pt-4 text-center">
            <a
                href="{{ route('login') }}"
                class="text-xs font-semibold text-slate-600 hover:text-slate-900 hover:underline dark:text-slate-400 dark:hover:text-white"
            >
                {{ trans_or('admin_auth.resetPassword.cancelAndReturn', 'Cancel and return to sign in') }}
            </a>
        </div>
    @endif
@endsection
