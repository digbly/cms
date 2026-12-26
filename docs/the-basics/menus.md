# Admin Menus

The admin sidebar tree is built on the **backend**, filtered by the current
user's permissions, and shared with the Blade layout. A sidebar entry is
registered from the owning module's service provider `boot()`, so a disabled
module contributes nothing.

## Register a sidebar entry

```php
use Digbly\Core\Facades\Menu;
use Digbly\Core\Support\MenuRepository;
use Modules\Reports\Enums\Permission;

Menu::make('reports', fn () => [
    'label' => __('reports.nav.reports'),
    'to' => '/reports',                    // path relative to the admin prefix
    'icon' => 'file-text',                 // lucide icon name (kebab-case)
    'permission' => Permission::View->value,
    'position' => MenuRepository::POSITION_ADMIN,
    'priority' => 70,
]);
```

- `to` is a path inside the admin area (without `ADMIN_PREFIX`); the sidebar
  partial joins it with `admin_url()`.
- An item with a `parent` key becomes a child of that parent (collapsible
  group); the parent usually has no `to`.
- `priority` controls ordering.
- `icon` is a [Lucide](https://lucide.dev/icons/) icon name; the sidebar renders
  it as `<i data-lucide="file-text">`. The admin bundles a curated icon set in
  `vendor/digbly/core/resources/assets/js/icons.js`; add the icon there (in the `digbly/cms-core` repository) if it is not already included.
  Unknown icons fall back to a plain circle.

The registry is `Digbly\Core\Support\MenuRepository`, exposed through the
`Digbly\Core\Facades\Menu` facade (`make()`, `get()`, `getByPosition()`, `tree()`,
`all()`).

## Navigation contract

The sidebar tree is built server-side by `Menu::tree('admin')` and filtered in
`Digbly\Core\Http\Middleware\ShareAdminViewData::adminMenu()` against the user's
permissions (super admins see everything). Each item has the shape:

```php
[
    'key' => 'reports',
    'label' => 'Reports',              // already translated for the request
    'to' => '/reports',                // admin-relative path, null for groups
    'icon' => 'file-text',             // lucide icon name
    'permission' => 'reports.view',    // or null
    'children' => [ /* nested items */ ],
]
```

`vendor/digbly/core/resources/admin/views/partials/sidebar.blade.php` renders this tree for
both the desktop rail and the mobile drawer, highlighting the active item from
the current request path. Collapsing/expanding groups and the desktop rail is
handled by Alpine.js (`adminShell` in `vendor/digbly/core/resources/assets/js/admin.js`).

## See also

- [Navigation Menus](navigation-menus.md) — the editable content menus shown on
  the frontend (Header, Footer, ...), a different system.
- [Permissions](permissions.md)
- [Modules — Information](../modules/information.md)
