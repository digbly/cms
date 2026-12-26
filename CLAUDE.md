# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

@AGENTS.md

## Project

Modular CMS on Laravel 12 (PHP 8.2+). Both the admin panel and the public site are server-rendered Blade enhanced with Alpine.js, styled with Tailwind CSS 4 and built by Vite 7. There is no SPA, no client-side router and no JSON admin API: controllers return `view(...)` and redirects.

## Commands

```bash
composer setup                 # install, .env, key, migrate
php artisan migrate --seed     # seeds test@example.com / password plus demo site content
php artisan permission:generate
pnpm install && pnpm run build # public site assets (use pnpm, not npm); admin assets ship with packages/core
composer dev                   # serve + queue listener + Vite dev server

php artisan test                                        # all suites
php artisan test --testsuite=AdminModule                # Unit | Feature | AdminModule | BlogModule
php artisan test packages/core/tests/App/Admin/Feature/Admin/PagePageTest.php
php artisan test --filter=test_super_admin_can_view_pages

vendor/bin/pint {path}         # CI runs `vendor/bin/pint --test` on the whole repo
php artisan make:user --super-admin
php artisan module:make|module:enable|module:disable <Name>
```

A new module that ships tests needs its own `<testsuite>` in `phpunit.xml`, otherwise `php artisan test` skips them. CI (PHP 8.2, 8.3, 8.4) runs the tests, Pint and the asset build.

## Architecture

### Core package

Shared code lives in `packages/core` (`digbly/core`, namespace `Digbly\Core\`): module loader, registries, facades, shared models, core migrations and config, plus the built-in Admin, Auth and Blog features. It is a separate git repository that this one ignores, installed through a Composer path repository. `app/` only holds application wiring and the public site. Core code must not depend on `App\` or `Modules\` (built-in views still use the host's `<x-ui.*>` components and Vite entries). To override a core config file, run `php artisan vendor:publish --tag=core-config`.

### Built-in features

Admin, Auth and Blog are always on and live in the core package: code in `src/{Admin,Auth,Blog}` (`Digbly\Core\<Feature>\`), views and lang in `resources/{admin,auth,blog}`, routes in `routes/{admin,auth,blog}.php`, migrations in `database/migrations`. `CoreServiceProvider` registers their providers and permissions. View namespaces (`admin::`, `auth::`, `blog::`) and route names are unchanged. Their tests need the host app: they live in `packages/core/tests/App` and run with `php artisan test`; the other core tests run with `vendor/bin/phpunit` inside `packages/core`.

### Modules and boot order

Features are `nwidart/laravel-modules` packages in `modules/`; their `composer.json` files are merged into the root autoload by `wikimedia/composer-merge-plugin`.

- `CoreServiceProvider` is auto-discovered from the core package, so it registers before the application providers. `bootstrap/providers.php` order still matters. Modules are booted by `Digbly\Core\Modules\ModulesServiceProvider` (which replaces the package's discovered provider) according to the activator.
- The default activator is `Digbly\Core\Modules\DatabaseActivator` (statuses stored in settings). Tests use `TestingActivator` (`MODULES_ACTIVATOR=testing`), which treats every module as enabled.
- Migrations of **all** modules run regardless of activation. Activation only gates providers, routes and translations. `Auth` owns the `users` table and `User` model.
- `FrontendServiceProvider` is registered last and loads `routes/frontend.php` in `booted()`, because that file ends with a catch-all `/{slug}`. Public routes belong there, above the catch-all. Locale-prefixed routes are registered before the unprefixed ones.

### Registries

Core exposes registries that modules fill from their provider's `boot()`: `Menu` (admin sidebar), `MenuBox` and `NavMenu` (editable site menus), `Widget`, `Sidebar`, `PageTemplate`, `PageBlock`, `ThemeSetting`, `Customize`, `Setting`, `Sitemap`, `AdminTranslation`. Each is a facade in `packages/core/src/Facades` over a contract in `Contracts`, bound in `CoreServiceProvider` to a repository in `Support`. Extend the system by registering with these, not by editing shared views. `packages/core/src/Blog/Providers/BlogServiceProvider.php` is the reference example; the public-site widgets and templates are registered in `FrontendServiceProvider`.

### Admin requests

- Admin routes (`packages/core/routes/*.php`, `modules/<name>/routes/web.php`) sit under `auth:web` and `config('app.admin_prefix')`, are named `admin.<module>.<resource>.<action>` or `admin.<resource>.<action>`, and each action is guarded by `RequireAdminPermission::class.':'.<Permission>->value`.
- A permission is an enum case, spread into `PermissionRegistry` (built-in ones in `CoreServiceProvider`, module ones in the module provider), then synced with `php artisan permission:generate`. The same string is used on the route and the sidebar item. `users.is_super_admin` bypasses all checks.
- Controllers use the `AuthorizesAdmin` trait to pass per-action `abilities` to views. Multi-step writes live in `app/Actions/`.
- `ShareAdminViewData` (appended to the `web` group) shares `$authUser` (a lazy closure), `$flash`, the permission-filtered `$adminMenu`, `$adminPrefix` and `$locale`.
- Views use module namespaces (`admin::`, `auth::`, `blog::`), extend `admin::layouts.app`, and reuse the `<x-ui.*>` components in `packages/core/resources/shared/views/components/ui` (a file with the same name in `resources/views/components/ui` overrides them).

### Content translation and languages

Translatable models use `astrotomic/laravel-translatable` with separate `*Translation` models; sitemaps are registered against the translation models. UI strings go through `__()` or `trans_or(key, fallback)`. `TranslationCoverageTest` fails unless every literal `trans_or()` key exists in both `en` and `vi`.

### Front end assets

- Only the Lucide icons imported in `packages/core/resources/assets/js/icons.js` are bundled; add new ones there.
- `resources/css/frontend.css` only scans `resources/views/frontend` and `resources/views/errors` for Tailwind classes; add an `@source` line for classes used elsewhere.
- Admin assets are built by `packages/core` itself (`cd packages/core && pnpm install && pnpm run build`), committed in `packages/core/public` and published to `public/vendor/core` with `php artisan vendor:publish --tag=core-assets --force` (also run on `composer dump-autoload`). Rebuild and republish after changing core views or assets. Only classes and icons known to the core build are available to module views. The root Vite build covers the public site only (`resources/js/frontend.js`). Use `window.openMediaPicker(callback)` and `<x-ui.rich-text-editor>` for media and rich text.

## Docs

`docs/the-basics/` (settings, permissions, menus, widgets, pages, sitemap, translation), `docs/modules/` (CRUD walkthrough, routing, helpers, commands) and `docs/frontend/`. Read the relevant file before adding a module or registry entry.
