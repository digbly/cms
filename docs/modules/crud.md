# Modules — Make CRUD

End-to-end walkthrough of adding a feature module. The example module is
`reports`. Cross-cutting pieces (sidebar, permissions, translations) live in
[The Basics](../the-basics/menus.md); this page covers the module itself.

## 1. Scaffold and wire the module

```bash
php artisan module:make Reports
```

The module gets a service provider (extending
`Nwidart\Modules\Support\ModuleServiceProvider`) and a `RouteServiceProvider`
that maps `routes/web.php`. Add the module to the activator (or enable it) so
`Digbly\Core\Modules\ModulesServiceProvider` boots it. Admin, Auth and Blog are not
modules: they are part of `digbly/core` and always loaded by its `CoreServiceProvider`.

## 2. Add the routes

See [Routing](routing.md) for the full route file. At minimum, register the
admin routes under the admin prefix and guard each action with
`RequireAdminPermission`.

## 3. Return a Blade view from the controller

```php
use Illuminate\Contracts\View\View;

public function index(Request $request): View
{
    $reports = Report::query()
        ->with('author')
        ->paginate(15)
        ->withQueryString();

    return view('reports::reports.index', [
        'title' => __('reports.title'),
        'reports' => $reports->through(fn (Report $report) => [
            'id' => $report->getKey(),
            'title' => $report->title,
            'author' => $report->author?->name,
            'created_at' => $report->created_at?->toIso8601String(),
        ]),
    ]);
}
```

Validate writes with a `FormRequest` and keep redirects + flash messages exactly
like the other modules:

```php
return redirect()
    ->route('admin.reports.index')
    ->with('success', __('reports.notices.created'));
```

## 4. Add the Blade view

`modules/reports/resources/views/reports/index.blade.php`:

```blade
@extends('admin::layouts.app')

@section('content')
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">{{ $title }}</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ __('reports.subtitle') }}</p>
        </div>

        <x-ui.button :href="route('admin.reports.create')" icon="plus">
            {{ __('reports.add') }}
        </x-ui.button>
    </div>

    <x-ui.card class="overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200/80 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10 dark:bg-slate-900/40 dark:text-slate-400">
                    <tr>
                        <th class="px-4 py-3">{{ __('reports.table.title') }}</th>
                        <th class="px-4 py-3">{{ __('reports.table.author') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                    @forelse ($reports as $report)
                        <tr>
                            <td class="px-4 py-3 font-medium">{{ $report['title'] }}</td>
                            <td class="px-4 py-3">{{ $report['author'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="2" class="px-4 py-10 text-center text-sm text-slate-500">
                                {{ __('reports.empty') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-ui.pagination :paginator="$reports" />
    </x-ui.card>
@endsection
```

Views receive the data passed by the controller plus the
[shared view data](information.md#shared-view-data). Use the shared Blade
components (`<x-ui.input>`, `<x-ui.select>`, `<x-ui.checkbox>`, `<x-ui.modal>`,
`<x-ui.alert>`, `<x-ui.badge>`, `<x-ui.button>`, `<x-ui.card>`) so styling, old
input and validation errors stay consistent.

Add client-side interactivity with Alpine.js directly in the Blade markup
(`x-data`, `x-show`, `x-model`, `@click`). Use `window.openMediaPicker(callback)`
for media selection and `<x-ui.rich-text-editor name="content" :value="..." media />`
for rich text. Reusable JS belongs in `resources/js/`.

Name list views `<area>/index.blade.php` and create/edit views
`<area>/form.blade.php` (or a modal inside the index) for consistency with the
existing admin and blog modules.

## 5. Finish the cross-cutting wiring

- **Sidebar entry** — register it from the module provider's `boot()`; see
  [Admin Menus](../the-basics/menus.md).
- **Translations** — add `resources/lang/{en,vi}/<group>.php`; see
  [Translation](../the-basics/translation.md).
- **Permissions** — declare the enum, register it from the
  module provider's `boot()`, and run `permission:generate`; see
  [Permissions](../the-basics/permissions.md).

## 6. Styles and icons

Admin pages load the CSS and JS built by `digbly/core`, so there is no build step
for a module. That build only contains the Tailwind classes and Lucide icons used
inside `digbly/core`: stick to the `<x-ui.*>` components, or add the missing
class or icon to the core and rebuild it (see
[Assets](../frontend/structure.md#assets)).

## Verify

```bash
php artisan test       # add a testsuite for the module in phpunit.xml
vendor/bin/pint        # PHP code style
```

## Checklist

- [ ] Module scaffolded and enabled so its service provider boots
- [ ] `routes/web.php` maps the module's admin routes under the admin prefix
- [ ] Controller returns `view('<module>::<area>.index', [...])`
- [ ] `FormRequest` used for validation and models mapped to plain arrays/resources
- [ ] Blade view added under `modules/<name>/resources/views/<area>/` extending `admin::layouts.app`
- [ ] Sidebar item registered via `Menu::make()` with `to`, `icon`, `permission` and `priority`
- [ ] Translation group added under `resources/lang/{en,vi}/<group>.php`
- [ ] New permission (if any) added to a permission enum and registered from the module provider's `boot()`, then `php artisan permission:generate`
- [ ] `php artisan test` passes

## See also

- [Information](information.md) · [Routing](routing.md)
