# Widgets & Sidebars

Widgets are reusable frontend fragments the site can place into named
containers. A **sidebar** is such a container (registered in code); a
**widget** is the fragment. The admin lets editors attach, order and configure
widgets per sidebar, and the front end renders them with Blade.

## Register a sidebar

```php
use Digbly\Core\Facades\Sidebar;

Sidebar::make('sidebar', fn () => [
    'label' => __('frontend.sidebar_main'),
    'description' => __('frontend.sidebar_main_description'),
]);
```

`Digbly\Core\Support\SidebarRepository` returns `Digbly\Core\Support\Entities\Sidebar` objects
(`getKey()`, `label`, `description`).

## Register a widget

```php
use Digbly\Core\Facades\Widget;
use Digbly\Core\Models\ThemeSidebar;

Widget::make('recent-posts', fn () => [
    'label' => __('frontend.widget_recent_posts'),
    'description' => __('frontend.widget_recent_posts_description'),
    'view' => 'frontend.components.widgets.recent-posts',   // Blade view for the widget
    'only' => ['sidebar'],                                  // allowed sidebar keys ([] = any)
    'defaults' => ['limit' => 5],
    'data' => fn (ThemeSidebar $sidebar, array $data): array => [
        'posts' => $this->presentPosts(
            app(SidebarData::class)->recent((int) ($data['limit'] ?? 5))
        ),
    ],
]);
```

`Digbly\Core\Support\Entities\Widget` options:

| Option | Description |
| --- | --- |
| `label` / `description` | Shown in the admin. |
| `view` | Blade view rendered for the widget. |
| `component` | Optional component key kept for backwards compatibility. |
| `only` | Sidebar keys the widget may attach to (empty = all). |
| `defaults` | Default settings merged before stored data. |
| `data` | Resolver `(ThemeSidebar $sidebar, array $data) => array` merged into the payload. |

## Storage

Configured widgets live in `theme_sidebars` (`Digbly\Core\Models\ThemeSidebar`): one row
per placed widget with `widget`, `sidebar`, `data` (cast to array),
`display_order` and translatable `label`/`fields`. This is why `ThemeSidebar`
requires the matching `ThemeSidebarTranslation` model.

## Rendering

`Digbly\Core\Support\SidebarRenderer` resolves a sidebar. When nothing is configured yet
it falls back to every widget registered for that sidebar so a fresh install
still renders.

- `render($sidebar)` returns `[{ key, label, html }, ...]`, calling
  `Widget::render()` for widgets that ship a `view`:

```php
$blocks = app(SidebarRenderer::class)->render('sidebar');
```

- `payload($sidebar)` returns `[{ key, label, view, component, data }, ...]`; the
  `data` resolver merges the stored settings over `defaults`. The `default`
  frontend controller passes this payload to its layout as `$sidebarWidgets` and
  delegates each widget to `components/widget-renderer.blade.php`:

```blade
@foreach ($sidebarWidgets as $widget)
    @include('frontend.components.widget-renderer', ['widget' => $widget])
@endforeach
```

The renderer includes `$widget['view']` when set (passing
`['widget' => $widget, 'data' => $widget['data'] ?? []]`), otherwise it falls
back to a switch on `key`/`component`. Widget resolution order is: stored config
configured widgets → registered defaults → widgets registered for the sidebar with
their `defaults`.

## Admin integration

`Digbly\Core\Admin\Http\Controllers\Admin\WidgetController` renders
`admin::widgets.index` from `Digbly\Core\Admin\Support\WidgetCatalog` (sidebars,
widgets and the current assignments). The view submits the assigned widgets as
`content` to `admin.widgets.update`; `Digbly\Core\Admin\Actions\Widget\UpdateSidebarWidgets`
writes the `theme_sidebars` rows for the sidebar.

## Conventions

- Register sidebars and widgets from `FrontendServiceProvider`.
- Use `only` to constrain a widget to the sidebars where it makes sense.
- Put query/DTO logic in the `data` resolver, not in the Blade view, so the
  payload stays simple and reusable.
- Keep the widget key and its Blade partial name in sync.
