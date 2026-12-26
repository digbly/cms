@extends('frontend.layout')

@section('title'){{ $post['title'] ?? '' }}@endsection

@section('content')
    @php
        $messages = $messages ?? [];
        $commentStatus = $commentStatus ?? null;
        $comments = $comments ?? ['data' => [], 'total' => 0];
        $formatDate = fn (?string $value): string => ! empty($value)
            ? \Illuminate\Support\Carbon::parse($value)->format('M j, Y')
            : '';
    @endphp

    <article>
        <div class="overflow-hidden rounded-3xl bg-gradient-to-br from-indigo-600 to-violet-600 px-8 py-12 text-white">
            @if (count($post['categories'] ?? []) > 0)
                <div class="mb-4 flex flex-wrap gap-2">
                    @foreach ($post['categories'] as $category)
                        <a href="{{ $category['url'] ?? '#' }}" class="rounded-full bg-white/15 px-3 py-1 text-xs font-semibold text-white hover:bg-white/25">{{ $category['name'] }}</a>
                    @endforeach
                </div>
            @endif

            <h1 class="text-3xl font-black leading-tight tracking-tight sm:text-4xl">{{ $post['title'] ?? '' }}</h1>

            @if (! empty($post['description']))
                <p class="mt-3 max-w-2xl text-base leading-7 text-indigo-100">{{ $post['description'] }}</p>
            @endif

            <div class="mt-5 flex flex-wrap items-center gap-3 text-xs text-indigo-100">
                <span>{{ $post['author_name'] ?? $siteName }}</span>
                <span aria-hidden="true">&bull;</span>
                <span>{{ $formatDate($post['created_at'] ?? null) }}</span>
                <span aria-hidden="true">&bull;</span>
                <span>{{ $post['views'] ?? 0 }} {{ $messages['views'] ?? 'views' }}</span>
            </div>
        </div>

        <div class="article-content mt-8">{!! $post['content'] ?? '' !!}</div>

        <section id="comments" class="mt-12 border-t border-slate-200 pt-8">
            <h2 class="text-lg font-bold text-slate-900">
                {{ $messages['comments'] ?? 'Comments' }} <span class="text-slate-400">({{ $comments['total'] ?? 0 }})</span>
            </h2>

            @if (! empty($commentStatus))
                <p class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-sm text-emerald-800" role="status">{{ $commentStatus }}</p>
            @endif

            <div class="mt-6">
                @include('frontend.components.comments.comment-list', ['postId' => $post['id'] ?? null, 'comments' => $comments['data'] ?? []])
            </div>

            @include('frontend.components.pagination', ['paginator' => $comments])

            <div class="mt-10 rounded-2xl border border-slate-200 bg-white p-5">
                <h3 class="mb-4 text-sm font-bold uppercase tracking-wider text-slate-900">{{ $messages['leave_comment'] ?? 'Leave a comment' }}</h3>
                @include('frontend.components.comments.comment-form', [
                    'postId' => $post['id'] ?? null,
                    'submitLabel' => $messages['submit_comment'] ?? 'Submit comment',
                ])
            </div>
        </section>
    </article>
@endsection
