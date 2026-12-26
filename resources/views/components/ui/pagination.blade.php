@props(['paginator' => null])

@php
    if ($paginator === null || $paginator->lastPage() <= 1) {
        return;
    }

    $current = $paginator->currentPage();
    $last = $paginator->lastPage();
    $total = $paginator->total();
    $from = $paginator->firstItem() ?? 0;
    $to = $paginator->lastItem() ?? 0;

    $pages = [];
    if ($last <= 7) {
        $pages = range(1, $last);
    } else {
        $candidates = array_values(array_unique(array_filter(
            [1, $current - 1, $current, $current + 1, $last],
            fn ($page) => $page >= 1 && $page <= $last
        )));
        sort($candidates);
        $previous = 0;
        foreach ($candidates as $page) {
            if ($previous !== 0 && $page - $previous > 1) {
                $pages[] = 'gap';
            }
            $pages[] = $page;
            $previous = $page;
        }
    }

    $control = 'flex h-8 min-w-8 items-center justify-center rounded-lg px-2 text-xs font-medium transition disabled:pointer-events-none disabled:opacity-40';
    $idle = 'border border-slate-200 text-slate-600 hover:bg-slate-100 dark:border-white/10 dark:text-slate-300 dark:hover:bg-slate-800';
    $active = 'bg-indigo-600 text-white shadow-sm shadow-indigo-600/30';

    $summary = preg_replace_callback(
        '/\{\{(\w+)\}\}/',
        fn (array $matches): string => match ($matches[1]) {
            'from' => (string) $from,
            'to' => (string) $to,
            'total' => (string) $total,
            default => $matches[0],
        },
        (string) __('common.pagination.summary')
    );
@endphp

<nav aria-label="Pagination" {{ $attributes->merge(['class' => 'flex flex-col gap-3 px-4 py-3 sm:flex-row sm:items-center sm:justify-between sm:px-6']) }}>
    <p class="text-xs text-slate-500 dark:text-slate-400">
        {{ $summary }}
    </p>

    <div class="flex items-center gap-1">
        @if ($current > 1)
            <a href="{{ $paginator->url($current - 1) }}" aria-label="{{ __('common.pagination.previous') }}" class="{{ $control }} {{ $idle }}">
                <i data-lucide="chevron-left" class="h-4 w-4"></i>
            </a>
        @else
            <span aria-disabled="true" class="{{ $control }} {{ $idle }} opacity-40">
                <i data-lucide="chevron-left" class="h-4 w-4"></i>
            </span>
        @endif

        @foreach ($pages as $index => $page)
            @if ($page === 'gap')
                <span class="flex h-8 min-w-8 items-center justify-center px-1 text-xs text-slate-400">&hellip;</span>
            @elseif ($page === $current)
                <span aria-current="page" class="{{ $control }} {{ $active }}">{{ $page }}</span>
            @else
                <a href="{{ $paginator->url($page) }}" class="{{ $control }} {{ $idle }}">{{ $page }}</a>
            @endif
        @endforeach

        @if ($current < $last)
            <a href="{{ $paginator->url($current + 1) }}" aria-label="{{ __('common.pagination.next') }}" class="{{ $control }} {{ $idle }}">
                <i data-lucide="chevron-right" class="h-4 w-4"></i>
            </a>
        @else
            <span aria-disabled="true" class="{{ $control }} {{ $idle }} opacity-40">
                <i data-lucide="chevron-right" class="h-4 w-4"></i>
            </span>
        @endif
    </div>
</nav>
