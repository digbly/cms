# Themes — Templates & Blocks

Themes are Blade applications. A theme supplies its own layout, pages and
components under `themes/<theme>/resources/views`; the bundled `default` theme is
the reference implementation.

## Blade front end

```
themes/default/
  resources/
    views/
      theme.blade.php            # full HTML layout (header, flash, content, sidebar, footer)
      pages/                     # home, post, category, page, search
      components/                # post card, nav menu, comments, widgets, blocks
      errors/404.blade.php       # themed 404 page
    assets/
      js/app.js                  # Alpine bootstrap (imports ../css/app.css)
      css/app.css                # Tailwind entry + .article-content typography
```

- Theme controllers return `view('default::pages.home', [...])` etc. The
  `default::` namespace points at the active theme's `resources/views` directory.
- The theme layout keeps a distinct name (`theme.blade.php`) so it never shadows
  application views, while the theme's unprefixed views are also prepended to
  Laravel's view finder (so `view('welcome')` prefers the theme's copy when one
  exists).
- Build with `php artisan theme:build default` (or `--dev` for the Vite dev
  server) — see [Asset Compilation](assets.md).

## Register templates & blocks (backend)

Register a theme's page templates and the blocks they accept from the theme
service provider's `boot()`:

```php
use App\Facades\PageBlock;
use App\Facades\PageTemplate;
use App\Models\Pages\PageBlock as PageBlockModel;

protected function registerPageTemplates(): void
{
    PageTemplate::make('landing', fn () => [
        'label' => __('default::messages.page_template_landing'),
        'blocks' => [
            'content' => __('default::messages.page_container_content'),
        ],
    ]);
}

protected function registerPageBlocks(): void
{
    PageBlock::make('hero', fn () => [
        'label' => __('default::messages.page_block_hero'),
        'view' => 'default::components.blocks.hero',
    ]);

    PageBlock::make('posts', fn () => [
        'label' => __('default::messages.page_block_posts'),
        'view' => 'default::components.blocks.posts',
        'data' => fn (PageBlockModel $block, array $data): array => [
            'posts' => $this->presentPosts($this->postsForBlock($data)),
        ],
    ]);
}
```

A template's `blocks` maps each **container key** to its label. A block's
`view` points at the Blade component that renders it; the optional `data`
resolver supplies server-side data. Register them from the theme provider so an
inactive theme contributes neither. The bundled provider registers both `view`
and a compatibility `component` key for its built-in blocks.

## Rendering blocks

`App\Support\PageBlockRenderer::payload($page)` groups a page's blocks by
container and resolves each into `{ id, key, label, view, component, data }`:

```php
$containers = app(PageBlockRenderer::class)->payload($page);
// ['content' => [ ['id' => ..., 'key' => 'posts', 'view' => 'default::components.blocks.posts', 'component' => 'Blocks/Posts', 'data' => [...]] ]]
```

The `default` theme's `resources/views/components/block-renderer.blade.php`
includes `$block['view']` when present (passing `['block' => $block, 'data' => $block['data'] ?? []]`);
blocks without a view fall back to a switch on `key`/`component`. The bundled
theme ships the `hero` and `posts` blocks (`blocks/hero.blade.php`,
`blocks/posts.blade.php`) and a `landing` template with a `content` container.

## See also

- [Pages, Templates & Blocks](../the-basics/pages.md)
- [Widgets](widgets.md) · [Asset Compilation](assets.md)
