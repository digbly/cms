@php
    $brand = app(\Themes\Default\Support\BrandData::class);

    $siteName = $brand->name();
    $siteLogo = $brand->logoUrl();
    $messages = trans('default::messages');
    $navMenu = app(\Themes\Default\Support\NavigationData::class)->menu('primary');
    $sidebarWidgets = [];
@endphp
@extends('default::theme')

@section('title'){{ $messages['not_found'] ?? 'Page not found' }}@endsection

@section('content')
    <div class="rounded-3xl border border-slate-200 bg-white px-8 py-16 text-center">
        <p class="text-6xl font-black tracking-tight text-indigo-600">404</p>
        <h1 class="mt-4 text-2xl font-bold text-slate-900">{{ $messages['not_found'] ?? 'Page not found' }}</h1>
        <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-slate-500">{{ $messages['not_found_description'] ?? '' }}</p>
        <a href="{{ home_url() }}" class="mt-6 inline-flex rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500">{{ $messages['back_home'] ?? 'Back to home' }}</a>
    </div>
@endsection
