@extends('auth::layouts.auth')

@section('content')
    <form
        method="POST"
        action="{{ route('login.attempt') }}"
        class="space-y-4"
        x-data="{ showPassword: false }"
        novalidate
    >
        @csrf

        <input type="hidden" name="redirect" value="{{ old('redirect', $redirect ?? '') }}">

        <x-ui.input
            name="email"
            :label="trans_or('admin_auth.login.emailLabel', 'Email address')"
            type="email"
            icon="mail"
            autocomplete="email"
            required
        />

        <div class="relative">
            <x-ui.input
                name="password"
                :label="trans_or('admin_auth.login.passwordLabel', 'Password')"
                type="password"
                icon="lock"
                autocomplete="current-password"
                required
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

        <div class="flex items-center justify-between">
            <div>
                <input type="hidden" name="remember" value="0">
                <x-ui.checkbox
                    name="remember"
                    value="1"
                    :checked="old('remember', true)"
                    :label="trans_or('admin_auth.login.rememberMe', 'Remember me')"
                />
            </div>

            <a
                href="{{ route('password.request') }}"
                class="text-xs font-medium text-indigo-600 hover:underline dark:text-indigo-400"
            >
                {{ trans_or('admin_auth.login.forgotPassword', 'Forgot password?') }}
            </a>
        </div>

        <x-ui.button type="submit" class="mt-2 w-full">
            {{ trans_or('admin_auth.login.submit', 'Sign in') }}
        </x-ui.button>
    </form>

    @if (! empty($providers))
        <div class="mt-6">
            <p class="mb-3 text-center text-xs uppercase tracking-wide text-slate-400">
                {{ trans_or('admin_auth.login.orContinueWith', 'Or continue with') }}
            </p>

            <div class="grid grid-cols-2 gap-3">
                @foreach ($providers as $provider)
                    @php
                        $providerParams = ['driver' => $provider['value']];

                        if (! empty($redirect)) {
                            $providerParams['redirect'] = $redirect;
                        }
                    @endphp

                    <a
                        href="{{ route('social.redirect', $providerParams) }}"
                        class="inline-flex justify-center rounded-xl border border-slate-300 px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
                    >
                        {{ $provider['label'] }}
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    <p class="pt-4 text-center text-xs text-slate-500 dark:text-slate-400">
        {{ trans_or('admin_auth.login.noAccount', "Don't have an account?") }}
        <a href="{{ route('register') }}" class="font-semibold text-indigo-600 hover:underline dark:text-indigo-400">
            {{ trans_or('admin_auth.login.createAccount', 'Create an account') }}
        </a>
    </p>
@endsection
