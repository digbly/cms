@extends('auth::layouts.auth')

@section('content')
    @php
        $message = trans_or('admin_auth.verifyEmail.message', 'We sent a verification link to your email address{{emailSuffix}}. Please check your inbox and spam folder to activate your account.');
        $message = str_replace('{{emailSuffix}}', ' ('.$email.')', $message);
    @endphp

    <div class="space-y-6 text-center">
        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl border border-indigo-500/20 bg-indigo-500/10 text-indigo-600 dark:text-indigo-400">
            <i data-lucide="mail-check" class="h-8 w-8"></i>
        </div>

        <p class="text-xs leading-relaxed text-slate-500 dark:text-slate-400">
            {{ $message }}
        </p>

        <div class="space-y-3 pt-2">
            <x-ui.button :href="admin_url()" class="w-full" icon-right="arrow-right">
                {{ trans_or('admin_auth.verifyEmail.continue', 'Continue') }}
            </x-ui.button>

            <form method="POST" action="{{ route('verification.send') }}">
                @csrf
                <x-ui.button type="submit" variant="secondary" class="w-full" icon="refresh-cw">
                    {{ trans_or('admin_auth.verifyEmail.resend', 'Resend verification email') }}
                </x-ui.button>
            </form>
        </div>
    </div>
@endsection
