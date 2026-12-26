# Frontend — Nav Menus

Navigation menus are edited in the admin and assigned to **locations** the application
defines (for example `primary`, `footer`). The active assignment is stored in the
application setting `nav_location` (`location => menu id`).

## Register locations (backend)

Register the locations a menu can be assigned to from
`FrontendServiceProvider::boot()`. The `Admin` module registers `primary` and `footer` as
defaults; the front end may add its own through the same facade:

```php
use Digbly\Core\Facades\NavMenu;

protected function registerMenuLocations(): void
{
    NavMenu::make('primary', fn () => [
        'label' => __('frontend.nav_primary'),
    ]);

    NavMenu::make('footer', fn () => [
        'label' => __('frontend.nav_footer'),
    ]);
}
```

Locations are read back by `Digbly\Core\Support\NavMenuRepository`. 

## Render the assigned menu

The front end reads the assigned menu and renders its resolved tree. Fetch the menu
with its nested, translated, linkable items:

```php
use Digbly\Core\Models\Menus\Menu;
use Digbly\Core\Facades\Setting;

$menuId = Setting::get('nav_location')['primary'] ?? null;
$menu = $menuId ? Menu::withDataItems()->find($menuId) : null;
```

`MenuItem::getUrl()` resolves the destination for custom links and model-backed
items alike; linkable models expose a `getUrl()` method for this purpose.

The full model — locations (`NavMenu`), content sources (`MenuBox`), menu items
and the admin builder — is documented in
[Navigation Menus](../the-basics/navigation-menus.md).

## See also

- [Navigation Menus](../the-basics/navigation-menus.md)
- [Templates & Blocks](templates.md) · [Structure](structure.md)
