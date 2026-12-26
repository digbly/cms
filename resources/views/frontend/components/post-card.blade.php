@php
    $categories = $post['categories'] ?? [];
    $date = ! empty($post['created_at'])
        ? \Illuminate\Support\Carbon::parse($post['created_at'])->format('M j, Y')
        : '';
@endphp
<article class="group flex h-full flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white transition-transform duration-200 hover:-translate-y-0.5 hover:shadow-lg hover:shadow-slate-200/60">
    <div class="flex flex-1 flex-col p-5">
        @if (count($categories) > 0)
            <div class="mb-3 flex flex-wrap gap-1.5">
                @foreach ($categories as $category)
                    <a href="{{ $category['url'] ?? '#' }}" class="rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-600 hover:bg-indigo-100">{{ $category['name'] }}</a>
                @endforeach
            </div>
        @endif

        <h2 class="text-lg font-bold leading-snug tracking-tight text-slate-900">
            <a href="{{ $post['url'] ?? '#' }}" class="hover:text-indigo-600">{{ $post['title'] }}</a>
        </h2>

        @if (! empty($post['description']))
            <p class="mt-2 line-clamp-3 flex-1 text-sm leading-6 text-slate-500">{{ $post['description'] }}</p>
        @endif

        <div class="mt-4 flex items-center justify-between text-xs text-slate-400">
            <span>{{ $post['author_name'] ?? '' }}</span>
            <span>{{ $date }}</span>
        </div>
    </div>
</article>
