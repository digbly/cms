@extends('auth::layouts.auth')

@if (session('success'))
    @php
        $title = trans_or('admin_auth.forgotPassword.success.title', 'Check your email');
    @endphp
@endif

@section('content')
    @if (session('success'))
        <div class="space-y-6 text-center">
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl border border-emerald-500/20 bg-emerald-500/10 text-emerald-500">
                <i data-lucide="check-circle-2" class="h-8 w-8"></i>
            </div>

            <x-ui.button variant="secondary" :href="route('password.request')" class="w-full">
                {{ trans_or('admin_auth.forgotPassword.success.sendAnother', 'Send another link') }}
            </x-ui.button>

            <a
                href="{{ route('login') }}"
                class="inline-flex items-center justify-center gap-2 text-xs font-medium text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white"
            >
                <i data-lucide="arrow-left" class="h-3.5 w-3.5"></i>
                {{ trans_or('admin_auth.forgotPassword.backToLogin', 'Back to sign in') }}
            </a>
        </div>
    @else
        <p class="mb-5 text-center text-xs text-slate-500 dark:text-slate-400">
            {{ trans_or('admin_auth.forgotPassword.subtitle', "Enter the email associated with your account and we'll send you a recovery link.") }}
        </p>

        <form method="POST" action="{{ route('password.email') }}" class="space-y-4" novalidate>
            @csrf

            <x-ui.input
                name="email"
                :label="trans_or('admin_auth.forgotPassword.emailLabel', 'Email address')"
                type="email"
                icon="mail"
                autocomplete="email"
                required
            />

            <x-ui.button type="submit" class="mt-2 w-full" icon="send">
                {{ trans_or('admin_auth.forgotPassword.submit', 'Send reset instructions') }}
            </x-ui.button>
        </form>

        <div class="pt-4 text-center">
            <a
                href="{{ route('login') }}"
                class="inline-flex items-center justify-center gap-2 text-xs font-semibold text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white"
            >
                <i data-lucide="arrow-left" class="h-3.5 w-3.5"></i>
                {{ trans_or('admin_auth.forgotPassword.backToLogin', 'Back to sign in') }}
            </a>
        </div>
    @endif
@endsection
