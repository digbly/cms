<?php

namespace App\Providers;

use App\Support\Frontend\PostPresenter;
use App\Support\Frontend\SidebarData;
use Digbly\Core\Facades\Customize;
use Digbly\Core\Facades\PageBlock;
use Digbly\Core\Facades\PageTemplate;
use Digbly\Core\Facades\Sidebar;
use Digbly\Core\Facades\ThemeSetting;
use Digbly\Core\Facades\Widget;
use Digbly\Core\Models\Pages\PageBlock as PageBlockModel;
use Digbly\Core\Models\ThemeSidebar;
use Digbly\Core\Support\Customizes\Customize as CustomizeBuilder;
use Digbly\Core\Support\Customizes\CustomizeControl;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Modules\Blog\Models\Post;

class FrontendServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->registerSidebars();
        $this->registerWidgets();
        $this->registerPageTemplates();
        $this->registerPageBlocks();
        $this->registerThemeSettings();
        $this->registerCustomizePanels();
        $this->registerRoutes();
    }

    /**
     * The public routes end with a catch-all page route, so they are loaded
     * only after every other provider has registered its own routes.
     */
    protected function registerRoutes(): void
    {
        if ($this->app->routesAreCached()) {
            return;
        }

        $this->app->booted(function (): void {
            Route::middleware('web')->group(base_path('routes/frontend.php'));

            Route::getRoutes()->refreshNameLookups();
            Route::getRoutes()->refreshActionLookups();
        });
    }

    /**
     * Register the sidebars widgets can be assigned to.
     */
    protected function registerSidebars(): void
    {
        Sidebar::make('sidebar', fn () => [
            'label' => __('frontend.sidebar_main'),
            'description' => __('frontend.sidebar_main_description'),
        ]);
    }

    /**
     * Register the widgets of the public site. Each widget exposes a
     * component key plus a resolver whose payload the Blade partials
     * render server-side.
     */
    protected function registerWidgets(): void
    {
        Widget::make('categories', fn () => [
            'label' => __('frontend.widget_categories'),
            'description' => __('frontend.widget_categories_description'),
            'view' => 'frontend.components.widgets.categories',
            'component' => 'Widgets/Categories',
            'only' => ['sidebar'],
            'data' => fn (): array => [
                'categories' => app(SidebarData::class)
                    ->categories()
                    ->map(fn ($category) => PostPresenter::category($category))
                    ->values()
                    ->all(),
            ],
        ]);

        Widget::make('recent-posts', fn () => [
            'label' => __('frontend.widget_recent_posts'),
            'description' => __('frontend.widget_recent_posts_description'),
            'view' => 'frontend.components.widgets.recent-posts',
            'component' => 'Widgets/RecentPosts',
            'only' => ['sidebar'],
            'defaults' => ['limit' => 5],
            'data' => fn (ThemeSidebar $sidebar, array $data): array => [
                'posts' => $this->presentPosts(
                    app(SidebarData::class)->recent((int) ($data['limit'] ?? 5))
                ),
            ],
        ]);

        Widget::make('popular-posts', fn () => [
            'label' => __('frontend.widget_popular_posts'),
            'description' => __('frontend.widget_popular_posts_description'),
            'view' => 'frontend.components.widgets.popular-posts',
            'component' => 'Widgets/PopularPosts',
            'only' => ['sidebar'],
            'defaults' => ['limit' => 5],
            'data' => fn (ThemeSidebar $sidebar, array $data): array => [
                'posts' => $this->presentPosts(
                    app(SidebarData::class)->popular((int) ($data['limit'] ?? 5))
                ),
            ],
        ]);
    }

    /**
     * Register the page templates the homepage builder can assign to a page,
     * mapping each template to the containers its blocks are placed in.
     */
    protected function registerPageTemplates(): void
    {
        PageTemplate::make('landing', fn () => [
            'label' => __('frontend.page_template_landing'),
            'blocks' => [
                'content' => __('frontend.page_container_content'),
            ],
        ]);
    }

    /**
     * Register the blocks available to the page templates, with
     * the frontend component and data resolver used to render each block.
     */
    protected function registerPageBlocks(): void
    {
        PageBlock::make('hero', fn () => [
            'label' => __('frontend.page_block_hero'),
            'view' => 'frontend.components.blocks.hero',
            'component' => 'Blocks/Hero',
        ]);

        PageBlock::make('posts', fn () => [
            'label' => __('frontend.page_block_posts'),
            'view' => 'frontend.components.blocks.posts',
            'component' => 'Blocks/Posts',
            'data' => fn (PageBlockModel $block, array $data): array => [
                'posts' => $this->presentPosts($this->postsForBlock($data)),
            ],
        ]);
    }

    /**
     * @param  Collection<int, Post>  $posts
     * @return array<int, array<string, mixed>>
     */
    protected function presentPosts(Collection $posts): array
    {
        return $posts
            ->map(fn (Post $post) => PostPresenter::post($post))
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return Collection<int, Post>
     */
    protected function postsForBlock(array $data): Collection
    {
        $limit = (int) ($data['limit'] ?? 6);

        return Post::query()
            ->published()
            ->with(['translations', 'categories.translations', 'author'])
            ->latest()
            ->limit(max(1, $limit))
            ->get();
    }

    /**
     * Register the theme settings the customizer exposes.
     */
    protected function registerThemeSettings(): void
    {
        ThemeSetting::make('home_page')
            ->type('string')
            ->default(null)
            ->add();
    }

    /**
     * Register the customizer panels of the public site. The homepage control
     * pairs the theme setting with the page templates registered above; the
     * widgets control exposes the sidebars.
     */
    protected function registerCustomizePanels(): void
    {
        Customize::register(function (CustomizeBuilder $customize): void {
            $customize->addSection('home_page_settings', [
                'title' => __('admin.customize.home_page'),
                'priority' => 1,
            ]);

            $customize->addControl(new CustomizeControl('home_page', [
                'label' => __('admin.customize.home_page'),
                'section' => 'home_page_settings',
                'settings' => 'home_page',
                'type' => 'homepage',
                'is_theme' => true,
            ]));

            $customize->addSection('widgets', [
                'title' => __('admin.customize.widgets_title'),
                'priority' => 3,
            ]);

            $customize->addControl(new CustomizeControl('widgets', [
                'label' => __('admin.customize.widgets_title'),
                'section' => 'widgets',
                'settings' => 'widgets',
                'type' => 'widgets',
                'is_theme' => true,
            ]));
        });
    }
}
