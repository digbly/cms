# Laravel CMS

**A modular CMS platform for Laravel 12 — build once, extend forever.**

Ship a full admin panel, a public website, and any feature you can imagine without
forking a monolith. Features are pluggable modules, and every screen is a server-rendered Blade view enhanced with Alpine.js
— all wired together by their own auto-discovering registries.

> Laravel 12 · PHP 8.2+ · Blade + Alpine.js · Tailwind CSS 4 · Vite 7

---

## Why Laravel CMS?

Most CMSes make you choose between a rigid plugin system or bending a monolith to
your will. This one gives you both an opinionated foundation **and** clean seams:

- **Drop-in modules** — add a capability as a self-contained package in `modules/`;
  it registers its own routes, migrations, views, translations and admin pages.
- **Blade front end** — the public site (views, routes, widgets, page blocks)
  lives in the application and is ready to customize.
- **One Blade shell, many contributors** — the admin is a single server-rendered
  layout where each enabled module contributes its own Blade views and sidebar
  entries. No client-side SPA router or JSON page protocol.
- **Server-rendered by default** — every page is plain HTML rendered by Laravel,
  which keeps first paint fast and SEO-friendly without a separate rendering
  server.
- **Battle-tested internals** — Spatie permissions, media library, activity log,
  translatable models and OpenAPI annotations come pre-wired.

Turn features on and off from a single registry:

```json
// modules/statuses.json
{
  "Reports": true
}
```

---

## Features

### Core platform
- **Admin dashboard** — manage users, roles and permissions from one polished UI.
- **Authentication & identity** — session login, registration, email verification,
  password reset and profile management, plus Google / Facebook / GitHub social
  login via Socialite and Passport for OAuth2 / token infrastructure.
- **Front end** — a Blade + Alpine.js public site with widgets, menus, page
  templates and a customizer.
- **Blog module** — posts, categories and comments with fully translatable content.
- **Appearance tools** — pages and page blocks, navigation menus, widgets,
  sidebars and a live customizer. Drag-and-drop powered by SortableJS.
- **Settings & localization** — global settings, languages and editable
  translations out of the box.
- **Media library** — powered by `spatie/laravel-medialibrary`.
- **Permissions** — granular RBAC via `spatie/laravel-permission`.
- **Audit log** — every meaningful change tracked with `spatie/laravel-activitylog`.
- **SEO ready** — sitemap generation with `spatie/laravel-sitemap` and
  server-rendered public pages.

### Developer experience
- **OpenAPI schema annotations** — API resources and form requests annotated for
  `darkaonline/l5-swagger`.
- **Codegen scaffolding** — module generators to skip the boilerplate.
- **Helper functions** — `theme_setting()`, `home_url()`,
  `admin_url()` and friends to keep module code terse.

---

## Requirements

- PHP 8.2 or newer with the usual Laravel extensions
- Composer 2
- Node.js 22+ and pnpm (`corepack enable` or `npm install -g pnpm`)
- A database — SQLite works out of the box; MySQL / PostgreSQL are supported

---

## Installation

### Create a new project with Composer

The quickest way to start is with Composer's `create-project`:

```bash
composer create-project --prefer-dist digbly/cms my-cms
cd my-cms
```

The `post-create-project-cmd` hook automatically copies `.env.example` to `.env`,
generates the application key, creates the SQLite database, runs migrations and
generates the Passport keys. Then finish the setup:

```bash
# 1. Seed the database (demo user and site content)
php artisan db:seed

# 2. Generate the permissions registry
php artisan permission:generate

# 3. Install front-end dependencies and build the admin and public
#    assets (CSS + Alpine.js)
pnpm install
pnpm run build
```

Then start the application:

```bash
php artisan serve
```

### From source

Use this when you already have a checkout of the repository:

```bash
# 1. Install PHP dependencies
composer install

# 2. Create the environment file and application key
cp .env.example .env
php artisan key:generate

# 3. Run migrations (module migrations are auto-discovered) and seed
php artisan migrate --seed

# 4. Generate the permissions registry
php artisan permission:generate

# 5. Install front-end dependencies and build the admin and public
#    assets (CSS + Alpine.js)
pnpm install
pnpm run build
```

Then start the application:

```bash
php artisan serve
```

The seeded test user is `test@example.com` (password `password`). Create a super
admin with:

```bash
php artisan make:user --super-admin
```

### Local development

Run the server, queue listener and Vite dev server together:

```bash
composer dev
```

---

## Project structure

```
app/            Core application code and support helpers
modules/        Pluggable features (Admin, Auth and Blog ship in digbly/core)
docs/           In-depth guides for the basics, modules and the front end
```

---

## Documentation

**The Basics**
- [Settings](docs/the-basics/settings.md)
- [Theme Settings](docs/the-basics/theme-settings.md)
- [Translation](docs/the-basics/translation.md)
- [Permissions](docs/the-basics/permissions.md)
- [Admin Menus](docs/the-basics/menus.md)
- [Navigation Menus](docs/the-basics/navigation-menus.md)
- [Widgets & Sidebars](docs/the-basics/widgets.md)
- [Pages, Templates & Blocks](docs/the-basics/pages.md)
- [Sitemap](docs/the-basics/sitemap.md)
- [Hooks](docs/the-basics/hooks.md)

**Modules**
- [Information](docs/modules/information.md)
- [Make CRUD](docs/modules/crud.md)
- [Routing](docs/modules/routing.md)
- [Helpers](docs/modules/helpers.md)
- [Commands](docs/modules/commands.md)

**Frontend**
- [Structure](docs/frontend/structure.md)
- [Nav Menus](docs/frontend/menus.md)
- [Templates & Blocks](docs/frontend/templates.md)
- [Widgets](docs/frontend/widgets.md)

---

## License

Digbly CMS is open-sourced software licensed under the
[Common Public Attribution License 1.0 (CPAL-1.0)](LICENSE).
