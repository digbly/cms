@php
    $categories = $widget['data']['categories'] ?? [];
@endphp
<section class="rounded-2xl border border-slate-200 bg-white p-5">
    <h3 class="mb-4 text-sm font-bold uppercase tracking-wider text-slate-900">{{ $widget['label'] ?? '' }}</h3>

    @if (count($categories) === 0)
        <p class="text-sm text-slate-500">No categories yet.</p>
    @else
        <ul class="space-y-1.5">
            @foreach ($categories as $category)
                <li>
                    <a href="{{ $category['url'] ?? '#' }}" class="flex items-center justify-between rounded-lg px-2 py-1.5 text-sm text-slate-600 transition-colors hover:bg-slate-50 hover:text-indigo-600">
                        <span>{{ $category['name'] }}</span>
                        @if (is_numeric($category['posts_count'] ?? null))
                            <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-500">{{ $category['posts_count'] }}</span>
                        @endif
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
</section>
