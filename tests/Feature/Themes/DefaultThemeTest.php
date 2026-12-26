<?php

namespace Tests\Feature\Themes;

use App\Facades\PageBlock;
use App\Facades\Setting;
use App\Facades\Widget;
use App\Models\Menus\Menu;
use App\Models\Pages\Page;
use App\Themes\FileRepository;
use App\Themes\ThemeManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Blog\Enums\CommentStatus;
use Modules\Blog\Enums\PostStatus;
use Modules\Blog\Models\Category;
use Modules\Blog\Models\Comment;
use Modules\Blog\Models\Post;
use Tests\TestCase;
use Themes\Default\Providers\ThemeServiceProvider;

class DefaultThemeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $this->app->register(ThemeServiceProvider::class);

        $theme = $this->app->make(FileRepository::class)->findOrFail('Default');

        $this->app->make(ThemeManager::class)->activate($theme);
    }

    protected function makePost(array $translation = [], array $attributes = []): Post
    {
        $post = Post::factory()->create($attributes);

        $post->translations()->updateOrCreate(
            ['locale' => 'en'],
            array_merge([
                'locale' => 'en',
                'title' => 'Default title',
                'slug' => 'default-'.uniqid(),
                'content' => '<p>Default content</p>',
            ], $translation)
        );

        return $post;
    }

    protected function makeCategory(array $translation = []): Category
    {
        $category = Category::factory()->create();

        $category->translations()->updateOrCreate(
            ['locale' => 'en'],
            array_merge([
                'locale' => 'en',
                'name' => 'Default',
                'slug' => 'default-'.uniqid(),
            ], $translation)
        );

        return $category;
    }

    public function test_home_lists_published_posts_with_pagination(): void
    {
        $base = now();

        foreach (range(1, 10) as $index) {
            $number = str_pad((string) $index, 2, '0', STR_PAD_LEFT);
            $this->makePost(
                ['title' => "Article {$number}", 'slug' => "article-{$number}"],
                ['created_at' => $base->copy()->subSeconds($index), 'updated_at' => $base->copy()->subSeconds($index)],
            );
        }

        $this->makePost(
            ['title' => 'Hidden draft', 'slug' => 'hidden-draft'],
            ['status' => PostStatus::Draft],
        );

        $pageOne = $this->get('/')->assertOk();
        $pageOne->assertSee('Article 01')
            ->assertDontSee('Hidden draft')
            ->assertViewIs('default::pages.home')
            ->assertViewHas('posts.data', fn ($posts) => count($posts) === 9)
            ->assertViewHas('posts.total', 10)
            ->assertViewHas('posts.current_page', 1);

        $pageTwo = $this->get('/?page=2')->assertOk();
        $pageTwo->assertSee('Article 10')
            ->assertViewIs('default::pages.home')
            ->assertViewHas('posts.data', fn ($posts) => count($posts) === 1)
            ->assertViewHas('posts.current_page', 2);
    }

    public function test_post_page_shows_content_and_only_approved_comments(): void
    {
        $post = $this->makePost(['title' => 'Read me', 'slug' => 'read-me', 'content' => '<p>Body copy</p>']);

        Comment::factory()->create([
            'post_id' => $post->getKey(),
            'content' => 'Approved comment',
            'status' => CommentStatus::Approved,
        ]);

        Comment::factory()->create([
            'post_id' => $post->getKey(),
            'content' => 'Pending comment',
            'status' => CommentStatus::Pending,
        ]);

        $this->get('/posts/read-me')
            ->assertOk()
            ->assertSee('Read me')
            ->assertSee('Body copy', false)
            ->assertSee('Approved comment')
            ->assertDontSee('Pending comment')
            ->assertViewIs('default::pages.post')
            ->assertViewHas('post.title', 'Read me')
            ->assertViewHas('comments.data', fn ($comments) => count($comments) === 1)
            ->assertViewHas('comments.total', 1)
            ->assertViewHas('comments.data.0.content', 'Approved comment');
    }

    public function test_category_page_lists_its_posts(): void
    {
        $category = $this->makeCategory(['name' => 'News', 'slug' => 'news']);

        $inCategory = $this->makePost(['title' => 'In category', 'slug' => 'in-category']);
        $inCategory->categories()->sync([$category->getKey()]);

        $this->get('/categories/news')
            ->assertOk()
            ->assertSee('News')
            ->assertSee('In category')
            ->assertViewIs('default::pages.category')
            ->assertViewHas('category.name', 'News')
            ->assertViewHas('posts.data', fn ($posts) => count($posts) === 1);
    }

    public function test_category_page_ignores_drafts(): void
    {
        $category = $this->makeCategory(['name' => 'News', 'slug' => 'news']);

        $draft = $this->makePost(
            ['title' => 'Draft in category', 'slug' => 'draft-in-category'],
            ['status' => PostStatus::Draft],
        );
        $draft->categories()->sync([$category->getKey()]);

        $this->get('/categories/news')
            ->assertOk()
            ->assertDontSee('Draft in category')
            ->assertViewIs('default::pages.category')
            ->assertViewHas('posts.data', fn ($posts) => count($posts) === 0);
    }

    public function test_search_filters_posts_by_title(): void
    {
        $this->makePost(['title' => 'Tailwind tricks', 'slug' => 'tailwind-tricks']);
        $this->makePost(['title' => 'Blade basics', 'slug' => 'blade-basics']);

        $this->get('/search?q=Tailwind')
            ->assertOk()
            ->assertSee('Tailwind tricks')
            ->assertViewIs('default::pages.search')
            ->assertViewHas('search', 'Tailwind')
            ->assertViewHas('posts.data', fn ($posts) => count($posts) === 1);

        $this->get('/search?q=zzz-no-match')
            ->assertOk()
            ->assertViewIs('default::pages.search')
            ->assertViewHas('posts.data', fn ($posts) => count($posts) === 0);
    }

    public function test_guest_can_submit_a_comment(): void
    {
        $post = $this->makePost(['title' => 'Comment here', 'slug' => 'comment-here']);

        $this->post("/posts/{$post->getKey()}/comments", [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'content' => 'Nice article!',
        ])->assertRedirect(route('default.posts.show', 'comment-here'));

        $this->assertDatabaseHas('comments', [
            'post_id' => $post->getKey(),
            'name' => 'Jane Doe',
            'content' => 'Nice article!',
            'status' => CommentStatus::Pending->value,
        ]);
    }

    public function test_comment_form_and_redirect_keep_the_locale_prefix(): void
    {
        Setting::set('multiple_language', 'prefix');
        Setting::set('language', 'en');

        $post = $this->makePost(['title' => 'Xin chao', 'slug' => 'xin-chao']);
        $action = url('/vi/posts/'.$post->id.'/comments');

        $this->get('/vi/posts/xin-chao')
            ->assertOk()
            ->assertSee('action="'.$action.'"', false);

        $this->post('/vi/posts/'.$post->id.'/comments', [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'content' => 'Nice article!',
        ])->assertRedirect(url('/vi/posts/xin-chao'));

        $this->assertDatabaseHas('comments', [
            'post_id' => $post->getKey(),
            'name' => 'Jane Doe',
            'content' => 'Nice article!',
        ]);
    }

    public function test_home_renders_accessible_pagination_links(): void
    {
        $base = now();

        foreach (range(1, 10) as $index) {
            $number = str_pad((string) $index, 2, '0', STR_PAD_LEFT);
            $this->makePost(
                ['title' => "Article {$number}", 'slug' => "article-{$number}"],
                ['created_at' => $base->copy()->subSeconds($index), 'updated_at' => $base->copy()->subSeconds($index)],
            );
        }

        $this->get('/')
            ->assertOk()
            ->assertSee('aria-label="Pagination"', false)
            ->assertSee('href="'.url('/').'?page=2"', false)
            ->assertSeeInOrder(['href="'.url('/').'?page=1"', 'aria-current="page"'], false);

        $this->get('/?page=2')
            ->assertOk()
            ->assertSee('aria-label="Pagination"', false)
            ->assertSee('href="'.url('/').'?page=1"', false)
            ->assertSeeInOrder(['href="'.url('/').'?page=2"', 'aria-current="page"'], false);
    }

    public function test_comment_requires_valid_input(): void
    {
        $post = $this->makePost(['title' => 'Validated', 'slug' => 'validated']);

        $this->post("/posts/{$post->getKey()}/comments", [
            'name' => '',
            'email' => 'not-an-email',
            'content' => '',
        ])->assertSessionHasErrors(['name', 'email', 'content']);

        $this->assertDatabaseCount('comments', 0);
    }

    public function test_theme_views_are_namespaced_and_do_not_shadow_application_views(): void
    {
        // The theme prepends its views for error pages; its layout must use a
        // namespaced, non-colliding name so application views keep resolving
        // to the application directory.
        $this->assertSame(
            resource_path('views/auth/authorize.blade.php'),
            view()->getFinder()->find('auth.authorize')
        );

        $this->assertSame(
            theme_path('Default', 'resources/views/theme.blade.php'),
            view()->getFinder()->find('default::theme')
        );
    }

    public function test_unknown_post_uses_themed_404(): void
    {
        $this->get('/posts/does-not-exist')
            ->assertNotFound()
            ->assertSee('Back to home')
            ->assertSee('Page not found')
            ->assertSee('The page you are looking for could not be found.')
            ->assertSee('404');

        // The themed error view is resolved through the "errors" namespace.
        $this->assertSame(
            theme_path('Default', 'resources/views/errors/404.blade.php'),
            view()->getFinder()->find('errors::404')
        );
    }

    public function test_prefix_mode_serves_non_default_language_under_its_locale(): void
    {
        Setting::set('multiple_language', 'prefix');
        Setting::set('language', 'en');

        $this->makePost(['title' => 'Hello', 'slug' => 'hello']);

        $this->get('/vi')
            ->assertOk()
            ->assertViewIs('default::pages.home');

        $this->get('/')
            ->assertOk()
            ->assertViewIs('default::pages.home');
    }

    public function test_home_url_honours_the_multiple_language_setting(): void
    {
        Setting::set('language', 'en');
        Setting::set('multiple_language', 'none');

        $this->assertSame(url('/posts/x'), home_url('posts/x', 'en'));
        $this->assertSame(url('/posts/x'), home_url('posts/x', 'vi'));

        Setting::set('multiple_language', 'prefix');

        $this->assertSame(url('/posts/x'), home_url('posts/x', 'en'));
        $this->assertSame(url('/vi/posts/x'), home_url('posts/x', 'vi'));
    }

    public function test_page_renders_published_content(): void
    {
        $page = Page::create(['status' => 'published']);
        $page->translations()->create([
            'locale' => 'en',
            'title' => 'About us',
            'slug' => 'about-us',
            'content' => '<p>Hello page</p>',
        ]);

        $this->get('/about-us')
            ->assertOk()
            ->assertSee('About us')
            ->assertSee('Hello page', false)
            ->assertViewIs('default::pages.page')
            ->assertViewHas('heading', 'About us');
    }

    public function test_page_content_is_sanitized_before_rendering(): void
    {
        $page = Page::create(['status' => 'published']);
        $page->translations()->create([
            'locale' => 'en',
            'title' => 'Unsafe page',
            'slug' => 'unsafe-page',
            'content' => '<p onclick="evil()">Safe body</p><script>alert(1)</script>',
        ]);

        $this->get('/unsafe-page')
            ->assertOk()
            ->assertSee('Unsafe page')
            ->assertSee('Safe body')
            ->assertDontSee('alert(1)', false)
            ->assertDontSee('onclick', false);
    }

    public function test_post_content_is_sanitized_before_rendering(): void
    {
        $post = $this->makePost([
            'title' => 'Unsafe post',
            'slug' => 'unsafe-post',
            'content' => '<p onclick="evil()">Safe body</p><script>alert(1)</script>',
        ]);

        $this->get('/posts/unsafe-post')
            ->assertOk()
            ->assertSee('Unsafe post')
            ->assertSee('Safe body')
            ->assertDontSee('alert(1)', false)
            ->assertDontSee('onclick', false);
    }

    public function test_draft_page_is_not_publicly_visible(): void
    {
        $page = Page::create(['status' => 'draft']);
        $page->translations()->create([
            'locale' => 'en',
            'title' => 'Secret',
            'slug' => 'secret',
        ]);

        $this->get('/secret')->assertNotFound();
    }

    public function test_unknown_locale_falls_back_to_the_default_language(): void
    {
        $this->makePost(['title' => 'Fallback', 'slug' => 'fallback']);

        $this->get('/zz/posts/fallback')
            ->assertOk()
            ->assertViewIs('default::pages.post')
            ->assertViewHas('post.title', 'Fallback');
    }

    public function test_header_renders_brand_and_primary_menu(): void
    {
        Setting::set('sitename', 'My Site');

        $menu = Menu::create(['name' => 'Main']);

        $home = $menu->items()->create([
            'box_key' => 'custom',
            'link' => '/',
            'is_home' => true,
            'display_order' => 0,
        ]);
        $home->translations()->create(['locale' => 'en', 'label' => 'Home']);

        $about = $menu->items()->create([
            'box_key' => 'custom',
            'link' => '/about',
            'display_order' => 1,
        ]);
        $about->translations()->create(['locale' => 'en', 'label' => 'About']);

        $team = $menu->items()->create([
            'parent_id' => $about->id,
            'box_key' => 'custom',
            'link' => '/about/team',
            'display_order' => 0,
        ]);
        $team->translations()->create(['locale' => 'en', 'label' => 'Team']);

        Setting::set('nav_location', ['primary' => $menu->id]);

        $this->get('/')
            ->assertOk()
            ->assertSee('My Site')
            ->assertViewIs('default::pages.home')
            ->assertViewHas('siteName', 'My Site')
            ->assertViewHas('siteLogo', null)
            ->assertViewHas('navMenu.0.label', 'Home')
            ->assertViewHas('navMenu.1.label', 'About')
            ->assertViewHas('navMenu.1.children.0.label', 'Team')
            ->assertViewHas('navMenu.1.children.0.url', '/about/team');
    }

    public function test_custom_menu_links_with_dangerous_schemes_are_not_rendered_as_links(): void
    {
        Setting::set('sitename', 'My Site');

        $menu = Menu::create(['name' => 'Main']);

        $unsafe = $menu->items()->create([
            'box_key' => 'custom',
            'link' => 'javascript:alert(1)',
            'display_order' => 0,
            'is_home' => false,
        ]);
        $unsafe->translations()->create(['locale' => 'en', 'label' => 'Unsafe link']);

        $safe = $menu->items()->create([
            'box_key' => 'custom',
            'link' => 'https://example.com/docs',
            'target' => '_blank',
            'display_order' => 1,
            'is_home' => false,
        ]);
        $safe->translations()->create(['locale' => 'en', 'label' => 'Docs']);

        Setting::set('nav_location', ['primary' => $menu->getKey()]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Unsafe link</span>', false)
            ->assertDontSee('javascript:', false)
            ->assertSee('href="https://example.com/docs"', false)
            ->assertSee('rel="noreferrer"', false);
    }

    public function test_home_page_renders_view_backed_custom_block_and_widget(): void
    {
        $page = Page::create([
            'status' => 'published',
            'template' => 'landing',
        ]);

        $page->translateOrNew('en')->title = 'Home';
        $page->translateOrNew('en')->slug = 'home';
        $page->save();

        $block = $page->blocks()->create([
            'block' => 'promo',
            'container' => 'content',
            'display_order' => 1,
            'data' => ['title' => 'Custom view block'],
        ]);
        $block->translateOrNew('en')->label = 'Promo';
        $block->save();

        PageBlock::make('promo', fn () => [
            'label' => 'Promo block',
            'view' => 'default::components.blocks.hero',
        ]);

        Widget::make('notice', fn () => [
            'label' => 'Notice widget',
            'view' => 'default::components.widgets.recent-posts',
            'only' => ['sidebar'],
            'data' => fn (): array => ['posts' => []],
        ]);

        theme_setting()->set('home_page', $page->id);

        $this->get('/')
            ->assertOk()
            ->assertViewIs('default::pages.home')
            ->assertSee('Custom view block')
            ->assertSee('Notice widget')
            ->assertSee('No posts yet.');
    }

    public function test_home_page_renders_configured_blocks(): void
    {
        $page = Page::create([
            'status' => 'published',
            'template' => 'landing',
        ]);

        $page->translateOrNew('en')->title = 'Home';
        $page->translateOrNew('en')->slug = 'home';
        $page->save();

        $hero = $page->blocks()->create([
            'block' => 'hero',
            'container' => 'content',
            'display_order' => 1,
            'data' => ['title' => 'Welcome aboard'],
        ]);
        $hero->translateOrNew('en')->label = 'Hero';
        $hero->save();

        $posts = $page->blocks()->create([
            'block' => 'posts',
            'container' => 'content',
            'display_order' => 2,
            'data' => ['title' => 'Latest', 'limit' => 3],
        ]);
        $posts->translateOrNew('en')->label = 'Latest';
        $posts->save();

        $this->makePost(['title' => 'Block article', 'slug' => 'block-article']);

        theme_setting()->set('home_page', $page->id);

        $this->get('/')
            ->assertOk()
            ->assertSee('Welcome aboard')
            ->assertSee('Block article')
            ->assertViewIs('default::pages.home')
            ->assertViewHas('template.key', 'landing')
            ->assertViewHas('blocks.content', fn ($blocks) => count($blocks) === 2)
            ->assertViewHas('blocks.content.0.key', 'hero')
            ->assertViewHas('blocks.content.0.component', 'Blocks/Hero')
            ->assertViewHas('blocks.content.0.data.title', 'Welcome aboard')
            ->assertViewHas('blocks.content.1.key', 'posts')
            ->assertViewHas('blocks.content.1.component', 'Blocks/Posts')
            ->assertViewHas('blocks.content.1.data.posts', fn ($posts) => count($posts) === 1)
            ->assertViewHas('blocks.content.1.data.posts.0.title', 'Block article');
    }
}
