# Modules — Helpers

Blade/Alpine helpers shared by every admin page (and available to theme front
ends), plus the PHP helpers modules commonly use.

## Frontend helpers

Admin pages are server-rendered Blade views, so URLs and translations are
resolved in PHP before the page reaches the browser:

- `route('admin.blog.posts.index')`, `route('admin.blog.posts.destroy', ['post' => $id])`
  — Laravel's named-route helper. Use it for links, form actions and JS config
  passed with `@js(...)`; never hardcode the admin prefix.
- `admin_url(?string $uri = null)` — URL under `config('app.admin_prefix')`, for
  links inside the admin area.
- `home_url(?string $uri = null, ?string $locale = null)` — absolute public-site
  URL that honours `multiple_language` prefix mode.
- `__('admin.nav.dashboard')`, `__('admin_auth.login.emailLabel')`,
  `__('blog.posts.title')` — backend translations. `trans_or('key', 'Fallback')`
  returns a literal fallback only when the key is missing.
- The admin layout (`admin::layouts.app`) receives `$title` plus the shared
  data documented in [Modules — Information](information.md#shared-view-data):
  `$authUser` (lazy; use `value($authUser)`), `$adminMenu`, `$adminPrefix`,
  `$flash`, `$locale` and `$errors`.
- Shared UI components: `<x-ui.button>`, `<x-ui.input>`, `<x-ui.select>`,
  `<x-ui.checkbox>`, `<x-ui.card>`, `<x-ui.alert>`, `<x-ui.badge>`,
  `<x-ui.modal>`, `<x-ui.pagination>`, `<x-ui.rich-text-editor>`,
  `<x-ui.theme-toggle>` and `<x-admin::media-field>`. Read the component file
  under `resources/views/components/ui/` before using it.
- `window.openMediaPicker(callback)` opens the shared media library modal and
  calls `callback(item)` with the selected MediaResource payload
  (`id`, `url`, `thumb_url`, `title`, `alt`, `file_name`, `is_image`).
- `window.RichEditor.set(rootOrSelector, html)` replaces CKEditor content (for
  example when an edit modal opens another record).
- Client-side behaviour uses Alpine.js (`x-data`, `x-show`, `x-model`, `@click`,
  `@submit.prevent`, ...) and SortableJS (`window.Sortable`) where drag-and-drop
  is needed. Register reusable Alpine components with `Alpine.data('name', ...)`
  from `resources/js/app.js` or a module imported by it; page-specific state can
  stay inline in the Blade view.
- Icons are `<i data-lucide="pencil" class="h-4 w-4"></i>` placeholders. Add new
  icons to `resources/js/icons.js`; unknown names fall back to a circle. Keep
  placeholders inside stable wrappers — never on an `x-if`/`x-for` root or as
  the direct carrier of Alpine directives.

Rebuild the admin bundle with `pnpm run build` after changing `resources/js` or
adding Tailwind classes in Blade views.

## PHP helpers

From `app/Support/helpers.php`:

| Helper | Description |
| --- | --- |
| `admin_url(?string $uri = null)` | Builds a URL under the admin prefix. |
| `home_url(?string $uri = null, ?string $locale = null)` | Builds a public-site URL, honouring `multiple_language` prefix mode. |
| `trans_or(string $key, string $fallback = '')` | Translates a key, returning the literal fallback only when the key is missing. |
| `theme()` | The active `App\Themes\Theme`, or `null`. |
| `theme_name()` | The active theme alias (falls back to `themes.default`). |
| `theme_setting(?string $key, $default)` | A [theme setting](../the-basics/theme-settings.md). |
| `theme_path(string $theme, string $path = '')` | Absolute path inside a theme. |
| `theme_asset(string $asset, ?string $theme)` | URL to a published theme asset. |
| `is_json(mixed $value)` | Whether a string is valid JSON. |

Module code also has `module_path($name, $path)` from
`nwidart/laravel-modules` and the `Modules\...` PSR-4 namespace.

## See also

- [Theme Helpers](../themes/helpers.md)
- [Information](information.md)
