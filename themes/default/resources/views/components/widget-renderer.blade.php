@php
    $type = $widget['key'] ?? null;

    if (! in_array($type, ['categories', 'recent-posts', 'popular-posts'], true)) {
        $type = match ($widget['component'] ?? null) {
            'Widgets/Categories' => 'categories',
            'Widgets/RecentPosts' => 'recent-posts',
            'Widgets/PopularPosts' => 'popular-posts',
            default => null,
        };
    }
@endphp
@switch($type)
    @case('categories')
        @include('default::components.widgets.categories', ['widget' => $widget])
        @break

    @case('recent-posts')
        @include('default::components.widgets.recent-posts', ['widget' => $widget])
        @break

    @case('popular-posts')
        @include('default::components.widgets.popular-posts', ['widget' => $widget])
        @break
@endswitch
