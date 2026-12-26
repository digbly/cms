# Translation

Translation has two sides: **content models** (translatable database records)
and the **admin UI strings** rendered server-side in Blade.

## Content models

Models that store per-locale content use `astrotomic/laravel-translatable`:

```php
use Astrotomic\Translatable\Contracts\Translatable as TranslatableContract;
use Astrotomic\Translatable\Translatable;

class Post extends Model implements TranslatableContract
{
    use Translatable;

    public array $translatedAttributes = ['title', 'description', 'content', 'slug'];
}
```

Rules:

- Every translatable model **must** have a matching translation model
  (`Post` → `PostTranslation`), whose table holds the translated columns plus a
  `locale`.
- Persist a locale's values with `translateOrNew($locale)` (see
  `Page::fillTranslation()`).
- `resolvedTranslation($locale)` resolves a translation with a fallback to the
  first available locale.
- The set of locales comes from `config/locales.php`; the admin language lines
  are stored in the `Language` / `LanguageLine` models via
  `spatie/laravel-translation-loader`.

## Admin UI strings

Admin views are rendered by Blade, so translations are resolved on the server
with Laravel's translator — there is no translation payload shipped to the
browser.

- Shared shell strings live in `resources/lang/{en,vi}/common.php` and are read
  with `__('common.layout.brand')`.
- Each module owns its strings in `modules/<Module>/resources/lang/{en,vi}/`:
  `admin.php` (admin), `admin_auth.php` (auth), `blog.php` (blog).
- Read them in Blade with `__('admin.nav.dashboard')`,
  `__('admin_auth.login.emailLabel')`, `__('blog.posts.title')` or
  `__('common.shell.viewSite')`.
- Theme strings live in `themes/<theme>/resources/lang/{en,vi}/messages.php`
  and are read through the theme namespace, e.g. `__('default::messages.latest_posts')`.

When a view reuses a key that may not exist in every locale yet, use the helper
`trans_or('admin.some.key', 'English fallback')` from `app/Support/helpers.php`;
it returns the translation when present and the literal fallback otherwise.

### Registering namespaces and locales

Each module registers its admin translation namespace from its service provider
so locale discovery and any runtime consumers stay in sync:

```php
use App\Facades\AdminTranslation;

AdminTranslation::make($this->nameLower, fn (): array => [
    'group' => 'reports',
    'path' => module_path($this->name, 'resources/lang'),
]);
```

When `path` is omitted the convention
`modules/<Studly(namespace)>/resources/lang` is used.
`App\Support\AdminTranslations::locales()` lists every locale that ships admin
translations across the application and modules; the settings screen uses it to
build per-language tabs. `registerNamespaces()` exposes each module's language
directory as a Laravel translation namespace.

| Group | Stored in |
| --- | --- |
| `common` | `resources/lang/{en,vi}/common.php` (shell) |
| `admin` | `modules/admin/resources/lang/{en,vi}/admin.php` (also holds backend menu labels) |
| `admin_auth` | `modules/auth/resources/lang/{en,vi}/admin_auth.php` |
| `blog` | `modules/blog/resources/lang/{en,vi}/blog.php` |
| `default::messages` | `themes/default/resources/lang/{en,vi}/messages.php` |

Do **not** hardcode user-facing strings in Blade; add them to the owning
language file (both `en` and `vi` where practical) and reference them with `__()`.

## See also

- [Modules — Information](../modules/information.md)
- [Theme Settings](theme-settings.md)
