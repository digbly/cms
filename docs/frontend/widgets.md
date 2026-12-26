# Frontend — Widgets

The front end registers the sidebars widgets can be placed in and the widgets
themselves, then renders them.

## Register sidebars & widgets (backend)

Register sidebars and widgets from `FrontendServiceProvider::boot()`:

```php
use Digbly\Core\Facades\Sidebar;
use Digbly\Core\Facades\Widget;
use Digbly\Core\Models\ThemeSidebar;

protected function registerSidebars(): void
{
    Sidebar::make('sidebar', fn () => [
        'label' => __('frontend.sidebar_main'),
        'description' => __('frontend.sidebar_main_description'),
    ]);
}

protected function registerWidgets(): void
{
    Widget::make('recent-posts', fn () => [
        'label' => __('frontend.widget_recent_posts'),
        'view' => 'frontend.components.widgets.recent-posts',
        'only' => ['sidebar'],
        'defaults' => ['limit' => 5],
        'data' => fn (ThemeSidebar $sidebar, array $data): array => [
            'posts' => $this->presentPosts(
                app(SidebarData::class)->recent((int) ($data['limit'] ?? 5))
            ),
        ],
    ]);
}
```

`only` constrains a widget to the sidebars where it makes sense (empty = any).
The front end ships `categories`, `recent-posts` and
`popular-posts` this way. Its provider registers both a `view` partial and a
compatibility `component` key; the renderer prefers the view.

## Render widgets

`Digbly\Core\Support\SidebarRenderer::payload('sidebar')` returns the configured (or
default) widgets, each with `key`, `label`, `view`,
`component` and resolved `data`. The front end controllers pass that array to the
layout as `$sidebarWidgets`, where `components/sidebar.blade.php` delegates each
item to `components/widget-renderer.blade.php`:

```blade
@foreach ($sidebarWidgets as $widget)
    @include('frontend.components.widget-renderer', ['widget' => $widget])
@endforeach
```

The renderer includes `$widget['view']` when it is set and exists, passing
`['widget' => $widget, 'data' => $widget['data'] ?? []]`; views usually read
`$widget['data']` (for example `posts` or `categories`). Widgets without a
`view` fall back to a switch on `key`/`component`, so older component-key
definitions keep working. `SidebarRenderer::render($sidebar)` remains available
for views that prefer ready-made HTML: it calls `Widget::render()`, whose view
receives `$widget` (the entity), `$sidebar` and the raw `$data` settings.

The backend registries (`Widget`, `Sidebar`, `ThemeSidebar`) and the renderer
contract are documented in [Widgets & Sidebars](../the-basics/widgets.md).

## See also

- [Widgets & Sidebars](../the-basics/widgets.md)
- [Templates & Blocks](templates.md)
