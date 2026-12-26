# Frontend — Structure

The CMS ships a single public front end, built with Blade, Tailwind CSS and
Alpine.js. It lives inside the application like any other code.

| Path | Content |
| --- | --- |
| `routes/frontend.php` | Public routes, named `frontend.*` and `frontend.locale.*`. |
| `app/Providers/FrontendServiceProvider.php` | Sidebars, widgets, page templates/blocks, theme settings, customizer panels and route loading. |
| `app/Http/Controllers/` | Public controllers. |
| `app/Support/` | Presenters and view data (brand, menu, sidebar, posts). |
| `resources/views/frontend/` | `layout.blade.php`, `pages/` and `components/`. |
| `resources/views/errors/404.blade.php` | The 404 page. |
| `resources/css/frontend.css`, `resources/js/frontend.js` | Front end Vite entries. |
| `resources/lang/en/frontend.php` | Front end strings (`__('frontend.*')`). |
| `config/frontend.php` | Listing and sidebar sizes. |
| `database/seeders/SiteDemoSeeder.php` | Demo content. |

## Routes

`routes/frontend.php` ends with a catch-all `/{slug}` page route, so
`FrontendServiceProvider` loads it after every other provider has registered its
routes. Put public routes in that file, above the catch-all, not in
`routes/web.php`.

## Assets

The root `vite.config.js` builds the public site:

```bash
pnpm run dev     # dev server with hot reload
pnpm run build   # production build into public/build
```

The admin assets are built and shipped by `digbly/core`. Change them in the
[digbly/cms-core](https://github.com/digbly/cms-core) repository, run
`pnpm install && pnpm run build` there and commit the result in `public/`. Then
pull it into the application:

```bash
composer update digbly/core   # also republishes public/vendor/core
```

`resources/css/frontend.css` only scans `resources/views/frontend` and
`resources/views/errors` for Tailwind classes. Add an `@source` line when
classes are used elsewhere.
