@extends('frontend.layout')

@section('title'){{ $heading }}@endsection

@section('content')
    @php
        $messages = $messages ?? [];
        $posts = $posts ?? ['data' => []];
    @endphp

    <header class="mb-8">
        <span class="text-xs font-bold uppercase tracking-widest text-indigo-500">Categories</span>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900">{{ $heading }}</h1>
        @if (! empty($subheading))
            <p class="mt-1 text-sm text-slate-500">{{ $subheading }}</p>
        @endif
    </header>

    @if (count($posts['data'] ?? []) === 0)
        <p class="text-sm text-slate-500">{{ $messages['no_posts'] ?? 'No posts found.' }}</p>
    @else
        <div class="grid gap-6 sm:grid-cols-2">
            @foreach ($posts['data'] as $post)
                @include('frontend.components.post-card', ['post' => $post])
            @endforeach
        </div>
    @endif

    @include('frontend.components.pagination', ['paginator' => $posts])
@endsection
