@extends('frontend.layout')

@section('title'){{ $messages['search'] ?? 'Search' }}@endsection

@section('content')
    @php
        $messages = $messages ?? [];
        $search = $search ?? '';
        $posts = $posts ?? ['data' => []];
        $resultsTitle = str_replace(
            ':query',
            $search,
            $messages['search_results'] ?? 'Search results for ":query"'
        );
    @endphp

    <header class="mb-8 space-y-4">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $resultsTitle }}</h1>

        <form action="{{ home_url('search') }}" method="get" class="flex gap-2">
            <input
                type="search"
                name="q"
                value="{{ $search }}"
                placeholder="{{ $messages['search_placeholder'] ?? 'Search' }}"
                aria-label="{{ $messages['search'] ?? 'Search' }}"
                class="w-full max-w-md rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm focus:border-indigo-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
            >
            <button type="submit" class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">
                {{ $messages['search'] ?? 'Search' }}
            </button>
        </form>
    </header>

    @if (count($posts['data'] ?? []) === 0)
        <p class="text-sm text-slate-500">{{ $messages['no_search_results'] ?? 'No articles matched your search.' }}</p>
    @else
        <div class="grid gap-6 sm:grid-cols-2">
            @foreach ($posts['data'] as $post)
                @include('frontend.components.post-card', ['post' => $post])
            @endforeach
        </div>
    @endif

    @include('frontend.components.pagination', ['paginator' => $posts])
@endsection
