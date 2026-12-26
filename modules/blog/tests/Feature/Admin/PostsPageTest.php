<?php

namespace Modules\Blog\Tests\Feature\Admin;

use Digbly\Core\Models\MediaItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Auth\Models\User;
use Modules\Blog\Enums\PostStatus;
use Modules\Blog\Models\Category;
use Modules\Blog\Models\Post;
use Modules\Blog\Models\PostTranslation;
use Modules\Blog\Tests\TestCase;

class PostsPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->artisan('permission:generate');
    }

    protected function admin(): User
    {
        return User::factory()->create(['is_super_admin' => true]);
    }

    protected function base(): string
    {
        return '/admin/blog/posts';
    }

    protected function makePost(): Post
    {
        $post = Post::factory()->create();

        $post->translations()->updateOrCreate(
            ['locale' => 'en'],
            ['locale' => 'en', 'title' => 'Default title', 'slug' => 'default-'.uniqid()]
        );

        return $post;
    }

    public function test_super_admin_can_view_posts(): void
    {
        $this->actingAs($this->admin(), 'web')
            ->get($this->base())
            ->assertOk()
            ->assertViewIs('blog::posts.index')
            ->assertViewHas('posts', fn ($posts) => $posts->total() === 0)
            ->assertViewHas('abilities', fn (array $abilities) => array_key_exists('create', $abilities)
                && array_key_exists('update', $abilities)
                && array_key_exists('delete', $abilities))
            ->assertSee(trans_or('blog.posts.title', 'Blog Posts'))
            ->assertSee(trans_or('blog.posts.add', 'Add post'))
            ->assertSee(trans_or('blog.posts.empty', 'No posts match your filters.'));
    }

    public function test_super_admin_can_view_create_form(): void
    {
        Category::factory()->create();

        $this->actingAs($this->admin(), 'web')
            ->get($this->base().'/create')
            ->assertOk()
            ->assertViewIs('blog::posts.form')
            ->assertViewHas('post', null)
            ->assertViewHas('categories', fn ($categories) => is_array($categories))
            ->assertViewHas('locales', fn (array $locales) => in_array('en', $locales, true) && in_array('vi', $locales, true))
            ->assertSee('action="'.route('admin.blog.posts.store').'"', false)
            ->assertSee('name="translations[en][locale]"', false)
            ->assertSee('name="translations[vi][locale]"', false)
            ->assertSee('name="translations[en][title]"', false)
            ->assertSee('name="translations[vi][title]"', false)
            ->assertSee('name="translations[en][slug]"', false)
            ->assertSee('name="translations[en][description]"', false)
            ->assertSee('name="translations[en][content]"', false)
            ->assertSee('name="status"', false)
            ->assertSee('name="thumb_id"', false)
            ->assertSee('name="remove_thumb"', false)
            ->assertSee('name="categories[]"', false)
            ->assertSee('name="categories_present"', false)
            ->assertSee(trans_or('blog.posts.form.create', 'Create post'));
    }

    public function test_super_admin_can_view_edit_form(): void
    {
        $post = $this->makePost();

        $this->actingAs($this->admin(), 'web')
            ->get($this->base().'/'.$post->id.'/edit')
            ->assertOk()
            ->assertViewIs('blog::posts.form')
            ->assertViewHas('post', fn (array $payload) => $payload['id'] === $post->id && $payload['title'] === 'Default title')
            ->assertViewHas('categories', fn ($categories) => is_array($categories))
            ->assertSee('action="'.route('admin.blog.posts.update', ['post' => $post->id]).'"', false)
            ->assertSee('name="_method"', false)
            ->assertSee('value="Default title"', false)
            ->assertSee(trans_or('blog.posts.form.save', 'Save changes'));
    }

    public function test_index_lists_posts_with_categories_and_actions(): void
    {
        $category = Category::factory()->create();
        $category->translations()->updateOrCreate(
            ['locale' => 'en'],
            ['locale' => 'en', 'name' => 'Tech News', 'slug' => 'tech-news']
        );

        $post = Post::factory()->create(['status' => PostStatus::Published]);
        $post->translations()->updateOrCreate(
            ['locale' => 'en'],
            ['locale' => 'en', 'title' => 'Visible post title', 'slug' => 'visible-post-title']
        );
        $post->categories()->attach($category);

        $this->actingAs($this->admin(), 'web')
            ->get($this->base())
            ->assertOk()
            ->assertViewHas('posts', fn ($posts) => $posts->total() === 1)
            ->assertSee('Visible post title')
            ->assertSee('/visible-post-title')
            ->assertSee('Tech News')
            ->assertSee('Published')
            ->assertSee(route('admin.blog.posts.edit', ['post' => $post->id]), false)
            ->assertSee(route('admin.blog.posts.destroy', ['post' => $post->id]), false);
    }

    public function test_validation_errors_repopulate_post_form_and_open_error_locale(): void
    {
        $this->actingAs($this->admin(), 'web');

        $this->from($this->base().'/create')
            ->post($this->base(), [
                'status' => PostStatus::Published->value,
                'translations' => [
                    'en' => ['locale' => 'en', 'title' => 'English title', 'slug' => 'english-title'],
                    'vi' => ['locale' => 'vi', 'title' => 'Tiêu đề tiếng Việt', 'slug' => ''],
                ],
            ])
            ->assertRedirect($this->base().'/create')
            ->assertSessionHasErrors(['translations.vi.slug']);

        $response = $this->actingAs($this->admin(), 'web')->get($this->base().'/create');

        $response->assertOk()
            ->assertViewIs('blog::posts.form')
            ->assertSee('value="English title"', false)
            ->assertSee('value="Tiêu đề tiếng Việt"', false)
            ->assertSee('translations.vi.slug', false);

        $html = $response->getContent();

        $this->assertMatchesRegularExpression('/data-locale-panel="en"\s+x-show="[^"]*"\s+x-cloak/', $html);
        $this->assertMatchesRegularExpression('/data-locale-panel="vi"\s+x-show="[^"]*"\s+class="space-y-5"/', $html);
    }

    public function test_super_admin_can_create_post(): void
    {
        $category = Category::factory()->create();

        $this->actingAs($this->admin(), 'web')
            ->post($this->base(), [
                'status' => PostStatus::Published->value,
                'categories' => [$category->id],
                'translations' => [
                    ['locale' => 'en', 'title' => 'Hello world', 'slug' => 'hello-world'],
                ],
            ])
            ->assertRedirect(route('admin.blog.posts.index'));

        $this->assertDatabaseHas('post_translations', ['slug' => 'hello-world', 'title' => 'Hello world']);
    }

    public function test_super_admin_can_attach_post_thumb_from_media_library(): void
    {
        Storage::fake('public');

        $mediaItem = MediaItem::factory()->create();
        $mediaItem->addMedia(UploadedFile::fake()->image('thumb.jpg', 400, 300))
            ->toMediaCollection('default');

        $this->actingAs($this->admin(), 'web')
            ->post($this->base(), [
                'status' => PostStatus::Published->value,
                'translations' => [
                    ['locale' => 'en', 'title' => 'With thumb', 'slug' => 'with-thumb'],
                ],
                'thumb_id' => $mediaItem->id,
            ])
            ->assertRedirect(route('admin.blog.posts.index'));

        $post = Post::query()->firstOrFail();

        $this->assertNotNull($post->thumbUrl());
        $this->assertDatabaseHas('media', [
            'model_type' => Post::class,
            'model_id' => $post->id,
            'collection_name' => 'thumb',
        ]);
    }

    public function test_super_admin_can_remove_post_thumb(): void
    {
        Storage::fake('public');

        $post = $this->makePost();
        $post->addMedia(UploadedFile::fake()->image('thumb.jpg', 400, 300))
            ->toMediaCollection('thumb');

        $this->assertNotNull($post->thumbUrl());

        $this->actingAs($this->admin(), 'web')
            ->put($this->base().'/'.$post->id, [
                'status' => PostStatus::Draft->value,
                'remove_thumb' => true,
                'translations' => [
                    ['locale' => 'en', 'title' => 'No thumb', 'slug' => 'no-thumb'],
                ],
            ])
            ->assertRedirect();

        $this->assertNull($post->fresh()->thumbUrl());
    }

    public function test_edit_form_checks_attached_categories(): void
    {
        $post = $this->makePost();
        $attached = Category::factory()->create();
        $unattached = Category::factory()->create();
        $post->categories()->attach($attached);

        $response = $this->actingAs($this->admin(), 'web')
            ->get($this->base().'/'.$post->id.'/edit')
            ->assertOk();

        $html = $response->getContent();

        $this->assertMatchesRegularExpression(
            '/name="categories\[\]"\s+value="'.preg_quote($attached->id, '/').'"[^>]*\bchecked\b/',
            $html
        );
        $this->assertDoesNotMatchRegularExpression(
            '/name="categories\[\]"\s+value="'.preg_quote($unattached->id, '/').'"[^>]*\bchecked\b/',
            $html
        );
    }

    public function test_edit_form_previews_existing_post_thumb(): void
    {
        Storage::fake('public');

        $post = $this->makePost();
        $post->addMedia(UploadedFile::fake()->image('thumb.jpg', 400, 300))
            ->toMediaCollection('thumb');

        $thumbUrl = $post->thumbUrl();
        $this->assertNotNull($thumbUrl);

        $this->actingAs($this->admin(), 'web')
            ->get($this->base().'/'.$post->id.'/edit')
            ->assertOk()
            ->assertViewHas('post', fn (array $payload) => $payload['thumb_url'] === $thumbUrl)
            ->assertSee('name="thumb_id"', false)
            ->assertSee('name="remove_thumb"', false);
    }

    public function test_edit_form_sanitizes_legacy_dirty_content(): void
    {
        $post = $this->makePost();
        $post->translations()->updateOrCreate(
            ['locale' => 'en'],
            [
                'locale' => 'en',
                'title' => 'Legacy post',
                'slug' => 'legacy-post',
                'content' => '<p onclick="evil()">Safe body</p><script>alert(1)</script>',
            ]
        );

        $this->actingAs($this->admin(), 'web')
            ->get($this->base().'/'.$post->id.'/edit')
            ->assertOk()
            ->assertViewIs('blog::posts.form')
            ->assertViewHas('post', function (array $payload): bool {
                $content = (string) ($payload['content'] ?? '');

                return str_contains($content, 'Safe body')
                    && ! str_contains($content, '<script')
                    && ! str_contains($content, 'onclick');
            })
            ->assertDontSee('alert(1)', false)
            ->assertDontSee('onclick', false);
    }

    public function test_post_content_is_sanitized_on_store(): void
    {
        $this->actingAs($this->admin(), 'web')
            ->post($this->base(), [
                'status' => PostStatus::Published->value,
                'translations' => [
                    [
                        'locale' => 'en',
                        'title' => 'XSS attempt',
                        'slug' => 'xss-attempt',
                        'content' => '<p onclick="evil()">Hi</p><script>alert(1)</script>',
                    ],
                ],
            ])
            ->assertRedirect(route('admin.blog.posts.index'));

        $content = PostTranslation::query()->where('slug', 'xss-attempt')->value('content');

        $this->assertStringNotContainsString('<script', $content);
        $this->assertStringNotContainsString('onclick', $content);
        $this->assertStringContainsString('Hi', $content);
    }

    public function test_store_validates_translations(): void
    {
        $this->actingAs($this->admin(), 'web')
            ->post($this->base(), ['status' => 'invalid', 'translations' => []])
            ->assertSessionHasErrors(['status', 'translations']);
    }

    public function test_super_admin_can_update_post(): void
    {
        $post = $this->makePost();

        $this->actingAs($this->admin(), 'web')
            ->put($this->base().'/'.$post->id, [
                'status' => PostStatus::Draft->value,
                'translations' => [
                    ['locale' => 'en', 'title' => 'Updated title', 'slug' => 'updated-title'],
                ],
            ])
            ->assertRedirect();

        $this->assertSame('Updated title', $post->fresh()->translate('en')->title);
        $this->assertSame(PostStatus::Draft, $post->fresh()->status);
    }

    public function test_super_admin_can_clear_all_post_categories_with_form_marker(): void
    {
        $category = Category::factory()->create();

        $post = $this->makePost();
        $post->categories()->attach($category);

        $this->assertSame(1, $post->fresh()->categories()->count());

        $this->actingAs($this->admin(), 'web')
            ->put($this->base().'/'.$post->id, [
                'status' => PostStatus::Draft->value,
                'categories_present' => '1',
                'translations' => [
                    ['locale' => 'en', 'title' => 'No categories', 'slug' => 'no-categories'],
                ],
            ])
            ->assertRedirect();

        $this->assertSame(0, $post->fresh()->categories()->count());
    }

    public function test_super_admin_can_delete_post(): void
    {
        $post = $this->makePost();

        $this->actingAs($this->admin(), 'web')
            ->delete($this->base().'/'.$post->id)
            ->assertRedirect();

        $this->assertDatabaseMissing('posts', ['id' => $post->id]);
    }

    public function test_index_paginates_posts_and_renders_pagination(): void
    {
        foreach (range(1, 5) as $index) {
            $post = Post::factory()->create();
            $post->translations()->updateOrCreate(
                ['locale' => 'en'],
                ['locale' => 'en', 'title' => 'Paged post '.$index, 'slug' => 'paged-post-'.$index]
            );
        }

        $this->actingAs($this->admin(), 'web')
            ->get($this->base().'?per_page=2')
            ->assertOk()
            ->assertViewIs('blog::posts.index')
            ->assertViewHas('posts', fn ($posts) => $posts->total() === 5
                && $posts->perPage() === 2
                && $posts->lastPage() === 3
                && count($posts->items()) === 2)
            ->assertSee('aria-label="Pagination"', false)
            ->assertSee('Showing 1-2 of 5 items')
            ->assertSee('page=2', false);
    }

    public function test_index_filters_posts_by_status(): void
    {
        $this->makePost();
        Post::factory()->draft()->create();

        $this->actingAs($this->admin(), 'web')
            ->get($this->base().'?status=published')
            ->assertOk()
            ->assertViewIs('blog::posts.index')
            ->assertViewHas('posts', fn ($posts) => $posts->total() === 1 && $posts->items()[0]['status'] === 'published')
            ->assertViewHas('filters', fn (array $filters) => $filters['status'] === 'published');
    }

    public function test_index_filters_posts_by_search(): void
    {
        $this->makePost();

        $other = Post::factory()->create();
        $other->translations()->updateOrCreate(
            ['locale' => 'en'],
            ['locale' => 'en', 'title' => 'Completely different article', 'slug' => 'different-article']
        );

        $this->actingAs($this->admin(), 'web')
            ->get($this->base().'?search=Completely')
            ->assertOk()
            ->assertViewHas('posts', fn ($posts) => $posts->total() === 1 && $posts->items()[0]['title'] === 'Completely different article')
            ->assertSee('Completely different article')
            ->assertDontSee('Default title');
    }

    public function test_user_without_permission_is_forbidden(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'web')
            ->get($this->base())
            ->assertForbidden();
    }
}
