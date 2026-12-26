@php
    $links = $paginator['links'] ?? [];
    $lastPage = $paginator['last_page'] ?? 1;
@endphp
@if ($lastPage > 1)
    <nav aria-label="Pagination" class="mt-10 flex flex-wrap items-center gap-1.5">
        @foreach ($links as $link)
            @if (! empty($link['url']))
                <a
                    href="{{ $link['url'] }}"
                    @if (! empty($link['active'])) aria-current="page" @endif
                    class="inline-flex min-w-9 items-center justify-center rounded-lg border px-3 py-2 text-sm font-medium transition-colors {{ ! empty($link['active']) ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-slate-200 bg-white text-slate-600 hover:border-indigo-300 hover:text-indigo-600' }}"
                >{{ strip_tags(html_entity_decode($link['label'] ?? '', ENT_QUOTES | ENT_HTML5)) }}</a>
            @else
                <span class="inline-flex min-w-9 items-center justify-center rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm font-medium text-slate-400">{{ strip_tags(html_entity_decode($link['label'] ?? '', ENT_QUOTES | ENT_HTML5)) }}</span>
            @endif
        @endforeach
    </nav>
@endif
