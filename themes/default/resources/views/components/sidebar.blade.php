@php
    $widgets = $widgets ?? [];
@endphp
@if (count($widgets) === 0)
    <aside class="hidden lg:block"></aside>
@else
    <aside class="space-y-6" aria-label="Sidebar">
        @foreach ($widgets as $widget)
            @include('default::components.widget-renderer', ['widget' => $widget])
        @endforeach
    </aside>
@endif
