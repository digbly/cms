@extends('frontend.layout')

@section('title'){{ $heading ?? '' }}@endsection

@section('content')
    @php
        $messages = $messages ?? [];
        $template = $template ?? null;
        $blocks = $blocks ?? [];
        $heading = $heading ?? null;
        $content = $content ?? null;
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
        <article>
            @if (! empty($heading))
                <h1 class="mb-6 text-3xl font-bold tracking-tight text-slate-900">{{ $heading }}</h1>
            @endif

            @if (! empty($content))
                <div class="article-content">{!! $content !!}</div>
            @else
                <p class="text-sm text-slate-500">{{ $messages['no_content'] ?? 'This page has no content yet.' }}</p>
            @endif
        </article>
    @endif
@endsection
