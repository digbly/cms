# Hooks

Hooks let a module change what the core does without editing it, in the style of
WordPress actions and filters.

- An **action** runs your code when something happens.
- A **filter** receives a value and returns the value the core should use.

> Hooks require a `digbly/core` release **newer than 1.0.0**. Run
> `composer update digbly/core` after that release is available.

## Register a hook

Register hooks from a service provider's `boot()`, so a disabled module adds none:

```php
use Digbly\Core\Models\Pages\Page;

public function boot(): void
{
    add_filter('page.rules', fn (array $rules, ?Page $page): array => $rules + [
        'subtitle' => ['nullable', 'string', 'max:255'],
    ]);

    add_action('page.updated', function (Page $page, array $data): void {
        // Store $data['subtitle'].
    });
}
```

## API

| Helper | `Digbly\Core\Facades\Hook` | Description |
| --- | --- | --- |
| `add_action($hook, $callback, $priority = 10)` | `addAction` | Attach a callback to an action. |
| `do_action($hook, ...$args)` | `doAction` | Run an action. |
| `remove_action($hook, $callback, $priority = 10)` | `removeAction` | Detach a callback. |
| `has_action($hook, $callback = null)` | `hasAction` | Check for callbacks. |
| `add_filter($hook, $callback, $priority = 10)` | `addFilter` | Attach a callback to a filter. |
| `apply_filters($hook, $value, ...$args)` | `applyFilters` | Run a value through a filter. |
| `remove_filter($hook, $callback, $priority = 10)` | `removeFilter` | Detach a callback. |
| `has_filter($hook, $callback = null)` | `hasFilter` | Check for callbacks. |

In Blade, `@do_action('name', $arg)` runs an action.

- Lower priorities run first. Callbacks with the same priority run in
  registration order.
- Adding the same callback twice at one priority has no effect.
- Callbacks receive every argument; there is no `accepted_args` parameter.
- A filter callback **must return** the value.
- `remove_*` needs the same callback instance and priority, so keep a reference
  to a closure you want to remove later.
- `has_*` with a callback returns its priority or `false`. A priority can be
  `0`, so compare with `!== false`.
- Exceptions are not caught.

Actions and filters share one registry, so do not use one name for both.

## Add a field to an admin form

Four hooks cover the whole round trip. The page form is used here; posts,
categories and users work the same way.

```php
use Digbly\Core\Models\Pages\Page;

// 1. Validate the field. Without a rule it never reaches $data.
add_filter('page.rules', fn (array $rules): array => $rules + [
    'subtitle' => ['nullable', 'string', 'max:255'],
]);

// 2. Print it. The view receives the page as an array, or null when creating.
add_action('admin.pages.form', function (?array $page): void {
    echo view('mymodule::pages.subtitle', [
        'subtitle' => old('subtitle', /* your stored value for $page['id'] */ ''),
    ]);
});

// 3. Store it, on create and on update.
$save = function (Page $page, array $data): void {
    // Save $data['subtitle'] to your module's own table.
};

add_action('page.created', $save);
add_action('page.updated', $save);

// 4. Clean up.
add_action('page.deleted', function (Page $page): void {
    // Delete your row for this page.
});
```

The form's `$page` array does not contain module fields, so load your own data by
`$page['id']`. Admin views can only use Tailwind classes and icons that are part
of the core build; see [Assets](../frontend/structure.md#assets).

## Data hooks

| Hook | Type | Arguments |
| --- | --- | --- |
| `page.rules`, `post.rules`, `category.rules`, `user.rules` | filter | `$rules`, model or `null` |
| `page.data`, `post.data`, `category.data`, `user.data` | filter | `$data`, model or `null` |
| `page.query`, `post.query`, `category.query`, `comment.query`, `user.query`, `media.query` | filter | `$query`, `$filters` |
| `page.created`, `page.updated`, `post.created`, `post.updated`, `category.created`, `category.updated`, `user.created`, `user.updated` | action | model, `$data` |
| `page.deleted`, `post.deleted`, `category.deleted`, `comment.updated`, `comment.deleted`, `user.deleted`, `user.restored` | action | model |
| `media.uploaded`, `media.updated`, `media.deleted` | action | `MediaItem` |
| `menu.created`, `menu.deleted` | action | `Menu` |
| `menu.updated` | action | `Menu`, `$items` |
| `menu.items` | filter | `$items`, `Menu` |
| `menu.boxes` | filter | `$boxes` |
| `menu.box_items` | filter | `$results`, `$box`, `$search` |
| `settings.rules` | filter | `$rules` |
| `settings.data` | filter | `$data` |
| `settings.saved` | action | `$data` |
| `auth.register.rules`, `auth.profile.rules` | filter | `$rules`, request |
| `auth.register.data` | filter | `$data` |
| `auth.profile.data` | filter | `$data`, `User` |
| `auth.registered`, `auth.profile.updated` | action | `User`, `$data` |
| `auth.login`, `auth.logout` | action | `User` |

`*.data` filters run after validation and their result is not validated again.
Rich-text `content` is still sanitized afterwards, and the super admin checks
still apply. Public registration never grants super admin.

`auth.registered` also runs when a social login creates the account; `$data` is
then an empty array.

## Transactions

| Runs inside the database transaction | Runs after the change is stored |
| --- | --- |
| `page.*`, `category.*`, `comment.*`, `user.*`, `menu.*` actions, `post.created`, `auth.registered` | `post.updated`, `post.deleted`, `media.*`, `settings.saved`, `auth.login`, `auth.logout`, `auth.profile.updated` |

- Inside a transaction, an exception rolls the database change back. Queue mail,
  API calls and other side effects to run after the commit.
- After the change is stored, an exception shows an error but the change stays.
  Open your own transaction if your writes must succeed together.

## View hooks

| Hook | Arguments |
| --- | --- |
| `admin.head`, `admin.footer`, `admin.content.before`, `admin.content.after` | |
| `admin.sidebar.before`, `admin.sidebar.after` | |
| `admin.pages.form`, `admin.pages.form.sidebar` | page array or `null` |
| `admin.posts.form`, `admin.posts.form.sidebar` | post array or `null` |
| `admin.categories.form`, `admin.users.form` | record array or `null` |
| `admin.settings.general.form`, `admin.settings.social.form` | `$settings` |
| `auth.head`, `auth.footer`, `auth.login.form`, `auth.register.form` | |
| `auth.profile.form` | `$profile` |

The sidebar hooks run twice per page, for the desktop and the mobile sidebar.

Output is printed as is. Escape user data, for example by rendering a Blade view.

## Change the admin sidebar

To add an item, prefer the `Menu` facade (see [Admin Menus](menus.md)). Use the
`admin.menu` filter to change or remove existing ones. It receives the menu tree
before the permission check:

```php
use Illuminate\Support\Collection;

add_filter('admin.menu', fn (Collection $menu): Collection => $menu->reject(
    fn (array $item): bool => $item['key'] === 'blog'
));
```

This hides the item only; the routes stay reachable for users who have the
permission.

## Extend settings

Define new settings with the [`Setting` facade](settings.md). `settings.rules`,
`settings.data` and `settings.saved` are for values you handle yourself.
