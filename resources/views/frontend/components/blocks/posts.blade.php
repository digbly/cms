@php
    $posts = $block['data']['posts'] ?? [];
    $title = $block['data']['title'] ?? null;
@endphp
<section class="space-y-6">
    @if (! empty($title))
        <h2 class="text-xl font-bold tracking-tight text-slate-900">{{ $title }}</h2>
    @endif

    @if (count($posts) === 0)
        <p class="text-sm text-slate-500">No posts yet.</p>
    @else
        <div class="grid gap-6 sm:grid-cols-2">
            @foreach ($posts as $post)
                @include('frontend.components.post-card', ['post' => $post])
            @endforeach
        </div>
    @endif
</section>
