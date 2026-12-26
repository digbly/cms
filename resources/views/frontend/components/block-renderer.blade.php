@if (! empty($block['view']) && view()->exists($block['view']))
    @include($block['view'], ['block' => $block, 'data' => $block['data'] ?? []])
@else
    @php
        $type = $block['key'] ?? null;

        if (! in_array($type, ['hero', 'posts'], true)) {
            $type = match ($block['component'] ?? null) {
                'Blocks/Hero' => 'hero',
                'Blocks/Posts' => 'posts',
                default => null,
            };
        }
    @endphp
    @switch($type)
        @case('hero')
            @include('frontend.components.blocks.hero', ['block' => $block])
            @break

        @case('posts')
            @include('frontend.components.blocks.posts', ['block' => $block])
            @break
    @endswitch
@endif
