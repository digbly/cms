# Themes — Widgets

A theme registers the sidebars widgets can be placed in and the widgets
themselves, then renders them.

## Register sidebars & widgets (backend)

Register a theme's sidebars and widgets from the theme service provider's
`boot()`:

```php
use App\Facades\Sidebar;
use App\Facades\Widget;
use App\Models\ThemeSidebar;

protected function registerSidebars(): void
{
    Sidebar::make('sidebar', fn () => [
        'label' => __('default::messages.sidebar_main'),
        'description' => __('default::messages.sidebar_main_description'),
    ]);
}

protected function registerWidgets(): void
{
    Widget::make('recent-posts', fn () => [
        'label' => __('default::messages.widget_recent_posts'),
        'view' => 'default::components.widgets.recent-posts',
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
Register them from the theme provider so an inactive theme contributes nothing.
The bundled `default` theme ships `categories`, `recent-posts` and
`popular-posts` this way. Its provider registers both a `view` partial and a
compatibility `component` key; the theme renderer prefers the view.

## Render widgets

`App\Support\SidebarRenderer::payload('sidebar')` returns the configured (or
default) widgets for the active theme, each with `key`, `label`, `view`,
`component` and resolved `data`. The default theme passes that array to the
layout as `$sidebarWidgets`, where `components/sidebar.blade.php` delegates each
item to `components/widget-renderer.blade.php`:

```blade
@foreach ($sidebarWidgets as $widget)
    @include('default::components.widget-renderer', ['widget' => $widget])
@endforeach
```

The renderer includes `$widget['view']` when it is set and exists, passing
`['widget' => $widget, 'data' => $widget['data'] ?? []]`; views usually read
`$widget['data']` (for example `posts` or `categories`). Widgets without a
`view` fall back to a switch on `key`/`component`, so older component-key
definitions keep working. `SidebarRenderer::render($sidebar)` remains available
for themes that prefer ready-made HTML: it calls `Widget::render()`, whose view
receives `$widget` (the entity), `$sidebar` and the raw `$data` settings.

The backend registries (`Widget`, `Sidebar`, `ThemeSidebar`) and the renderer
contract are documented in [Widgets & Sidebars](../the-basics/widgets.md).

## See also

- [Widgets & Sidebars](../the-basics/widgets.md)
- [Templates & Blocks](templates.md)
