@extends('frontend.layout')

@section('title'){{ $heading }}@endsection

@section('content')
    @php
        $messages = $messages ?? [];
        $template = $template ?? null;
        $blocks = $blocks ?? [];
        $posts = $posts ?? null;
        $hasBlocks = $template !== null && count($blocks) > 0;
    @endphp

    @if ($hasBlocks)
        <div class="space-y-10">
            @foreach ($template['blocks'] ?? [] as $container => $containerLabel)
                <div class="space-y-6">
                    @foreach ($blocks[$container] ?? [] as $block)
                        @include('frontend.components.block-renderer', ['block' => $block])
                    @endforeach
                </div>
            @endforeach
        </div>
    @else
        <header class="mb-6">
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $heading }}</h1>
            @if (! empty($subheading))
                <p class="mt-1 text-sm text-slate-500">{{ $subheading }}</p>
            @endif
        </header>

        @if (! $posts || count($posts['data'] ?? []) === 0)
            <p class="text-sm text-slate-500">{{ $messages['no_posts'] ?? 'No posts found.' }}</p>
        @else
            <div class="grid gap-6 sm:grid-cols-2">
                @foreach ($posts['data'] as $post)
                    @include('frontend.components.post-card', ['post' => $post])
                @endforeach
            </div>
        @endif

        @if ($posts)
            @include('frontend.components.pagination', ['paginator' => $posts])
        @endif
    @endif
@endsection
