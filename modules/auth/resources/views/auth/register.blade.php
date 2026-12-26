@extends('auth::layouts.auth')

@section('content')
    <form
        method="POST"
        action="{{ route('register') }}"
        class="space-y-4"
        x-data="{ showPassword: false }"
        novalidate
    >
        @csrf

        <x-ui.input
            name="name"
            :label="trans_or('admin_auth.register.nameLabel', 'Full name')"
            type="text"
            icon="user"
            autocomplete="name"
            required
        />

        <x-ui.input
            name="email"
            :label="trans_or('admin_auth.register.emailLabel', 'Email address')"
            type="email"
            icon="mail"
            autocomplete="email"
            required
        />

        <div class="relative">
            <x-ui.input
                name="password"
                :label="trans_or('admin_auth.register.passwordLabel', 'Password')"
                type="password"
                icon="lock"
                autocomplete="new-password"
                :hint="trans_or('admin_auth.register.passwordPlaceholder', 'Min. 8 characters')"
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
                :label="trans_or('admin_auth.register.confirmPasswordLabel', 'Confirm password')"
                type="password"
                icon="lock"
                autocomplete="new-password"
                required
                class="pr-10"
                x-bind:type="showPassword ? 'text' : 'password'"
            />
        </div>

        <x-ui.button type="submit" class="mt-2 w-full" icon="user-plus">
            {{ trans_or('admin_auth.register.submit', 'Create account') }}
        </x-ui.button>
    </form>

    <p class="pt-4 text-center text-xs text-slate-500 dark:text-slate-400">
        {{ trans_or('admin_auth.register.hasAccount', 'Already have an account?') }}
        <a href="{{ route('login') }}" class="font-semibold text-indigo-600 hover:underline dark:text-indigo-400">
            {{ trans_or('admin_auth.register.signIn', 'Sign in') }}
        </a>
    </p>
@endsection
