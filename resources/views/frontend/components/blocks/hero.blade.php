@php
    $title = $block['data']['title'] ?? $block['label'] ?? '';
    $description = $block['data']['description'] ?? '';
@endphp
<section class="overflow-hidden rounded-3xl bg-gradient-to-br from-indigo-600 to-violet-600 px-8 py-14 text-white">
    <h1 class="text-3xl font-black tracking-tight sm:text-4xl">{{ $title }}</h1>
    @if ($description !== '')
        <p class="mt-3 max-w-2xl text-base leading-7 text-indigo-100">{{ $description }}</p>
    @endif
</section>
