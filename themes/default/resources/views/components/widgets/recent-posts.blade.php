@php
    $posts = $widget['data']['posts'] ?? [];
@endphp
<section class="rounded-2xl border border-slate-200 bg-white p-5">
    <h3 class="mb-4 text-sm font-bold uppercase tracking-wider text-slate-900">{{ $widget['label'] ?? '' }}</h3>

    @if (count($posts) === 0)
        <p class="text-sm text-slate-500">No posts yet.</p>
    @else
        <ul class="space-y-3">
            @foreach ($posts as $post)
                <li>
                    <a href="{{ $post['url'] ?? '#' }}" class="block text-sm font-medium text-slate-700 transition-colors hover:text-indigo-600">{{ $post['title'] }}</a>
                    <span class="text-xs text-slate-400">{{ ! empty($post['created_at']) ? \Illuminate\Support\Carbon::parse($post['created_at'])->format('M j, Y') : '' }}</span>
                </li>
            @endforeach
        </ul>
    @endif
</section>
