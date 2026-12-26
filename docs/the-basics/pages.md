# Pages, Templates & Blocks

The site can build dynamic pages from a template plus a list of **blocks**. A
`Page` is a translatable content record with a `status` and a `template`; its
`PageBlock` rows are placed into named **containers** defined by that template
and rendered in Blade.

## Page model

`Digbly\Core\Models\Pages\Page` is UUID-keyed and translatable.

```php
$page->status;     // Digbly\Core\Enums\PageStatus (cast)
$page->template;   // registered template key, or null
$page->blocks();   // HasMany PageBlock
Page::home();      // the page assigned as homepage, or null
```

Translated attributes: `title`, `slug`, `content`, `description`. Persist a
locale's values with `fillTranslation($locale, $data)`.

`Page::home()` reads the `home_page` [theme setting](theme-settings.md) and
returns the matching page — this is what the customizer's homepage control
writes.

## Register a page template

```php
use Digbly\Core\Facades\PageTemplate;

PageTemplate::make('landing', fn () => [
    'label' => __('frontend.page_template_landing'),
    'blocks' => [
        'content' => __('frontend.page_container_content'),
    ],
]);
```

`blocks` maps a **container key** to its human label. A page's blocks are
placed into one of these containers. `Digbly\Core\Support\PageTemplateRepository`
returns `Digbly\Core\Support\Entities\PageTemplate` objects (`key`, `label`, `blocks`).

## Register a page block

```php
use Digbly\Core\Facades\PageBlock;
use Digbly\Core\Models\Pages\PageBlock as PageBlockModel;

PageBlock::make('posts', fn () => [
    'label' => __('frontend.page_block_posts'),
    'view' => 'frontend.components.blocks.posts',   // Blade view used to render
    'data' => fn (PageBlockModel $block, array $data): array => [
        'posts' => $this->presentPosts($this->postsForBlock($data)),
    ],
]);
```

`Digbly\Core\Support\Entities\PageBlock` options:

| Option | Description |
| --- | --- |
| `label` | Shown in the admin block picker. |
| `form` | Optional Blade form used to edit the block's `data`. |
| `view` | Blade view rendered for the block. |
| `component` | Optional frontend component key (kept for backwards compatibility; Blade views use `view`). |
| `data` | Resolver `(PageBlockModel $block, array $data) => array`. |

## PageBlock model

`Digbly\Core\Models\Pages\PageBlock` stores each placed block:

```php
$block->page_id;
$block->block;            // registered block key
$block->data;             // array cast
$block->container;        // template container key
$block->display_order;
```

Translated attributes: `label`, `fields`. It requires the matching
`PageBlockTranslation` model.

## Rendering

`Digbly\Core\Support\PageBlockRenderer::payload(Page $page)` groups a page's blocks by
container and resolves each one into `{ id, key, label, view, component, data }`:

```php
$containers = app(PageBlockRenderer::class)->payload($page);
// ['content' => [ ['id' => ..., 'key' => 'posts', 'view' => 'frontend.components.blocks.posts', 'component' => 'Blocks/Posts', 'data' => [...]] ]]
```

`schema()` on the same service returns the registered block definitions. A theme
renders each container by looping over the payload and including the block's
`view`, falling back to a switch on `key`/`component` for component-keyed blocks.

## Admin integration

| Route (name) | Purpose |
| --- | --- |
| `admin.pages.index` | List/filter pages (`admin::pages.index`). |
| `admin.pages.store` | Create a page + translation. |
| `admin.pages.update` | Update status/template + translation. |
| `admin.pages.destroy` | Delete a page. |
| `admin.customize.page-blocks` | JSON feed of a page's blocks for the customizer. |

`PageController` uses `PageRequest` for validation and `PageResource` for
mapping rows for the view. Block editing happens through the customizer
(`CustomizeCatalog::pageBlocks()` / `UpdateCustomize`), which persists
`page_blocks` rows.

## Frontend contract

The front end renders each block through its registered `view` or built-in
dispatcher. The front end uses
`resources/views/frontend/components/block-renderer.blade.php`:

```blade
@foreach ($blocks as $block)
    @include('frontend.components.block-renderer', ['block' => $block])
@endforeach
```

The renderer includes `$block['view']` when set (passing `['block' => $block, 'data' => $block['data'] ?? []]`),
otherwise it matches `key`/`component` for the bundled `hero` and `posts` blocks.
For a `landing` template the page view loops over each container in
`$template['blocks']`, renders the blocks in `$blocks[$container]` inside a
wrapper, and falls back to the regular post listing when the homepage has no
template or no blocks.

The front end ships `hero` and `posts` blocks
(`components/blocks/hero.blade.php`, `components/blocks/posts.blade.php`), each
registered with both `view` and a compatibility `component` key, plus a `landing`
template exposing a `content` container.

## Conventions

- Register templates and blocks from `FrontendServiceProvider`.
- Keep block keys in sync with the `block-renderer` partial.
- Resolve content in the `data` callback (server-side) so payloads stay
  serialisable and views stay simple.
- Prefer a template + blocks for composed landing pages; use a plain `content`
  page for simple content.
