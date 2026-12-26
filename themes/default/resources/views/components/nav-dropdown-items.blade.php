@foreach ($items as $child)
    <div>
        @include('default::components.nav-link', ['item' => $child, 'class' => $class])
        @if (! empty($child['children']))
            <div class="pl-3">
                @include('default::components.nav-dropdown-items', ['items' => $child['children'], 'class' => $class])
            </div>
        @endif
    </div>
@endforeach
