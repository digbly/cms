# Modules — Information

The admin is a **server-rendered Blade application** enhanced with Alpine.js.
Every module contributes its own backend routes, Blade views, navigation entries
and translations, and the shared admin layout composes them into one shell.
There is no client-side SPA router and no JSON page protocol. Features are
`nwidart/laravel-modules` packages living in `modules/`.

## How the admin is assembled

- The admin assets belong to `digbly/core`: its own Vite config builds
  `resources/assets/js/admin.js` (Alpine.js, SortableJS, Lucide icons, the shared
  media picker and the CKEditor helper) into the core's `public/` directory, which is
  published to `public/vendor/core`. The root `vite.config.js` only builds the
  public site.
- Shared Blade components live in
  `vendor/digbly/core/resources/shared/views/components/ui/*` (alerts, badges,
  buttons, cards, inputs, selects, checkboxes, modals, pagination, rich text
  editor, theme toggle). A file with the same name in
  `resources/views/components/ui` overrides the core one. The admin layout and
  sidebar live in `vendor/digbly/core/resources/admin/views/layouts/app.blade.php` and
  `vendor/digbly/core/resources/admin/views/partials/`.
- Module views live in `modules/<name>/resources/views` (the built-in features use
  `vendor/digbly/core/resources/<name>/views`) and are loaded under their view
  namespace, for example `view('admin::users.index')`,
  `view('auth::auth.login')` and `view('blog::posts.index')`.
- Views extend the shared layouts: `admin::layouts.app` for admin pages and
  `auth::layouts.auth` for guest auth pages.
- Icons use Lucide placeholders — `<i data-lucide="pencil" class="h-4 w-4"></i>`
  — which are rendered to inline SVG automatically.
- The core build only contains the Tailwind classes and icons used inside
  `digbly/core`, so module views are limited to those.

## Directory layout

```
vendor/digbly/core/
  resources/
    assets/css/admin.css      # Tailwind entry + shared small styles
    assets/js/                # admin.js, media-picker.js, ckeditor.js, icons.js
    shared/views/components/ui/  # Shared Blade UI components
    shared/lang/{en,vi}/      # common.php (admin shell strings)
    admin/views/
      layouts/app.blade.php   # Admin shell
      partials/sidebar.blade.php  # Permission-filtered navigation tree
      partials/media-picker.blade.php
  public/                     # Built admin.css and admin.js (committed)
modules/<name>/resources/
  views/
    <area>/index.blade.php    # List pages
    <area>/form.blade.php     # Create/edit pages
  lang/{en,vi}/               # Backend + view translations
```

## Module registration

Every feature is an `nwidart/laravel-modules` package with its own service
provider, routes (`routes/web.php`), migrations, language files, tests and Blade
views under `resources/views`. Modules are registered through their `module.json`
manifest and are loaded by `Digbly\Core\Modules\ModulesServiceProvider` from the
activator settings. Admin, Auth and Blog are not modules: they live in
`digbly/core` and are always loaded by its `CoreServiceProvider`.

See [Make CRUD](crud.md) for the end-to-end walkthrough of adding a module.

## Shared view data

`Digbly\Core\Http\Middleware\ShareAdminViewData` shares the following with every Blade
view (see `bootstrap/app.php`):

| Variable | Description |
| --- | --- |
| `$authUser` | Lazy closure resolving to the current user array (`id`, `name`, `email`, `avatar_url`, `is_super_admin`, `permissions`) or `null`; resolve with `value($authUser)` in views |
| `$flash` | `success`, `error`, `warning` from the session |
| `$adminMenu` | Permission-filtered sidebar tree |
| `$adminPrefix` | Value of `ADMIN_PREFIX` (default `admin`) |
| `$locale` | Current application locale |
| `$errors` | Laravel's default `ViewErrorBag` |

Controllers pass page data directly to `view(...)`, including `'title'` for the
document title and page heading.

## Conventions and gotchas

- There is no `admin/` SPA and no `/api` admin layer. Pages come from
  `modules/*/resources/views`; controllers return `view(...)` and redirects, not
  JSON resources.
- Admin pages use Blade layout inheritance: `@extends('admin::layouts.app')` plus
  `@section('content')`.
- Admin route names are prefixed `admin.` and grouped under
  `config('app.admin_prefix')`; build URLs with `route()` in Blade, never by
  hand.
- Keep module views free of cross-module PHP imports and reuse the shared
  `<x-ui.*>` components and `admin::` partials.
- Strings live in the backend language files: the shared shell in
  `vendor/digbly/core/resources/shared/lang/{en,vi}/common.php` (the application can
  override keys in `resources/lang`), and each module's own strings in that
  module's `resources/lang/` directory. Use `__('admin.key')` or
  `trans_or('admin.key', 'Fallback')`.
- Icons use Lucide placeholders such as `<i data-lucide="pencil">`. Only the
  curated set imported in `vendor/digbly/core/resources/assets/js/icons.js` is bundled; add a new import
  and map entry there when a view needs another icon (unknown names render as a
  plain circle instead of breaking).
- Use `<x-ui.input>`, `<x-ui.select>`, `<x-ui.checkbox>` etc. so old input,
  validation errors and dark mode stay consistent.
- Use the shared media picker (`window.openMediaPicker(callback)`), media field
  component (`<x-admin::media-field>`) and rich text editor
  (`<x-ui.rich-text-editor>`) instead of rebuilding those widgets.

## See also

- [Make CRUD](crud.md) · [Routing](routing.md)
- [Helpers](helpers.md) · [Commands](commands.md)
- [Admin Menus](../the-basics/menus.md) · [Permissions](../the-basics/permissions.md) · [Translation](../the-basics/translation.md)
