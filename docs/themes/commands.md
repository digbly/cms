# Themes — Theme Commands

```bash
php artisan theme:list                 # all themes + status
php artisan theme:list --only=enabled  # filter by status
php artisan theme:make blog            # scaffold themes/Blog + enable it
php artisan theme:make blog --disabled # scaffold without enabling
php artisan theme:make blog --force    # overwrite an existing theme
php artisan theme:make blog --no-dump  # skip composer dump-autoload
php artisan theme:enable Blog
php artisan theme:disable Blog
php artisan theme:publish              # copy every theme's resources/assets
php artisan theme:publish Blog --force # clean + republish one theme
php artisan theme:build default        # build a theme's Blade front end (Vite)
php artisan theme:build default --dev  # run the theme's Vite dev server
```

`theme:make` scaffolds a Blade + Alpine.js front end: `theme.json`,
`composer.json`, `package.json`, `vite.config.js`,
`app/Providers/ThemeServiceProvider.php`, `resources/views/theme.blade.php` (the
HTML layout), `resources/views/pages/home.blade.php` (the home page extending it),
`resources/assets/js/app.js`, `resources/assets/css/app.css`,
`config/config.php` and `routes/web.php`. It then runs `composer dump-autoload` so
the new theme's PSR-4 mapping is registered. Stubs live in
`resources/stubs/themes`.

## See also

- [Asset Compilation](assets.md) · [Information](information.md)
- [Modules — Commands](../modules/commands.md)
