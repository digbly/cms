# Themes — Asset Compilation

Theme assets are served from `public/themes/<alias>` (URL prefix configurable
via `themes.paths.assets_url`). The source of truth is
`themes/<theme>/resources/assets`; static assets can be copied with
`theme:publish <Name>` (use `--force` to clean the destination first).

A theme's Blade front end is built with its own Vite setup:

```bash
php artisan theme:build default        # build the theme front end (Vite)
php artisan theme:build default --dev  # run the theme's Vite dev server
```

The bundled `default` theme ships:

```
themes/default/
  vite.config.js                 # laravel + tailwind, buildDirectory themes/default
  package.json                   # vite / tailwindcss / alpinejs
  resources/
    assets/
      js/app.js                  # imports app.css and starts Alpine
      css/app.css                # Tailwind entry + .article-content styles
    views/
      theme.blade.php            # full HTML layout (header, flash, sidebar, footer)
      pages/                     # home, post, category, page, search
      components/                # post card, nav menu, comments, widgets, blocks
      errors/404.blade.php       # themed 404 page
```

The layout injects the theme bundle with
`@vite(['resources/assets/js/app.js'], 'themes/default')`, guarded by a check for
the theme's own hot file or `public/themes/<alias>/manifest.json`, so pages still
render before the theme has been built.

Assets land in `public/themes/default` from the theme's own Vite config.

Each theme dev server writes its own hot file to `public/themes/<alias>/hot`
(`hotFile` in the theme's `vite.config.js`) instead of the shared `public/hot`.
The theme layout always calls `Vite::useHotFile($theme->getHotFilePath())`
before emitting `@vite`, so Laravel never falls back to the application's
`public/hot`. The admin and theme bundles therefore stay independent: the admin
Vite server can run alongside a theme's dev server without either route loading
the other's assets. When the theme dev server is not running, its built manifest
is used, and when neither exists the tags are skipped entirely.

For one-off static files (images, fonts, downloads) that do not go through
Vite, place them under `resources/assets` and reference them with
`theme_asset('images/logo.svg')` after publishing, or serve them from
`public/themes/<alias>` directly.

## Production build

```bash
npm install                            # at the project root, covers all themes
php artisan theme:build default
```

Themes are npm workspaces (`themes/*` in the root `package.json`), so their
dependencies are installed into the root `node_modules`. Run `npm install` again
after adding or removing a theme. Each `package.json` `name` must be unique.

Run the theme build after changing theme Blade views or Tailwind classes so the
compiled CSS includes the new utilities.

## See also

- [Theme Commands](commands.md) · [Templates & Blocks](templates.md)
