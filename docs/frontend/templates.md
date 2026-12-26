# Frontend — Templates & Blocks

Views, assets and file locations are described in [Structure](structure.md).

## Register templates & blocks (backend)

Register the page templates and the blocks they accept from
`FrontendServiceProvider::boot()`:

```php
use Digbly\Core\Facades\PageBlock;
use Digbly\Core\Facades\PageTemplate;
use Digbly\Core\Models\Pages\PageBlock as PageBlockModel;

protected function registerPageTemplates(): void
{
    PageTemplate::make('landing', fn () => [
        'label' => __('frontend.page_template_landing'),
        'blocks' => [
            'content' => __('frontend.page_container_content'),
        ],
    ]);
}

protected function registerPageBlocks(): void
{
    PageBlock::make('hero', fn () => [
        'label' => __('frontend.page_block_hero'),
        'view' => 'frontend.components.blocks.hero',
    ]);

    PageBlock::make('posts', fn () => [
        'label' => __('frontend.page_block_posts'),
        'view' => 'frontend.components.blocks.posts',
        'data' => fn (PageBlockModel $block, array $data): array => [
            'posts' => $this->presentPosts($this->postsForBlock($data)),
        ],
    ]);
}
```

A template's `blocks` maps each **container key** to its label. A block's
`view` points at the Blade component that renders it; the optional `data`
resolver supplies server-side data. The provider registers both `view`
and a compatibility `component` key for its built-in blocks.

## Rendering blocks

`Digbly\Core\Support\PageBlockRenderer::payload($page)` groups a page's blocks by
container and resolves each into `{ id, key, label, view, component, data }`:

```php
$containers = app(PageBlockRenderer::class)->payload($page);
// ['content' => [ ['id' => ..., 'key' => 'posts', 'view' => 'frontend.components.blocks.posts', 'component' => 'Blocks/Posts', 'data' => [...]] ]]
```

`resources/views/frontend/components/block-renderer.blade.php`
includes `$block['view']` when present (passing `['block' => $block, 'data' => $block['data'] ?? []]`);
blocks without a view fall back to a switch on `key`/`component`. The front end
ships the `hero` and `posts` blocks (`blocks/hero.blade.php`,
`blocks/posts.blade.php`) and a `landing` template with a `content` container.

## See also

- [Pages, Templates & Blocks](../the-basics/pages.md)
- [Widgets](widgets.md) · [Structure](structure.md)
