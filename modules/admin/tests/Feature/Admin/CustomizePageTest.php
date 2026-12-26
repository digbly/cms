<?php

namespace Modules\Admin\Tests\Feature\Admin;

use App\Models\Pages\Page;
use App\Themes\FileRepository;
use App\Themes\ThemeManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Admin\Tests\TestCase;
use Modules\Auth\Models\User;
use Themes\Default\Providers\ThemeServiceProvider;

class CustomizePageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->artisan('permission:generate');

        $this->app->register(ThemeServiceProvider::class);
        $this->app->make(ThemeManager::class)->activate(
            $this->app->make(FileRepository::class)->findOrFail('Default')
        );
    }

    protected function admin(): User
    {
        return User::factory()->create(['is_super_admin' => true]);
    }

    protected function base(): string
    {
        return '/admin/customize';
    }

    protected function makePage(string $title = 'Home', string $template = 'landing'): Page
    {
        $page = Page::create([
            'status' => 'published',
            'template' => $template,
        ]);

        $page->translateOrNew('en')->title = $title;
        $page->translateOrNew('en')->slug = strtolower($title);
        $page->save();

        return $page->fresh('translations');
    }

    public function test_super_admin_can_view_customizer(): void
    {
        $page = $this->makePage('About');

        $this->actingAs($this->admin(), 'web')
            ->get($this->base())
            ->assertOk()
            ->assertViewIs('admin::customize.index')
            ->assertViewHas('panels')
            ->assertViewHas('settings.setting')
            ->assertViewHas('pages')
            ->assertViewHas('pageTemplates')
            ->assertViewHas('availableBlocks')
            ->assertViewHas('widgets')
            ->assertViewHas('sidebars')
            ->assertViewHas('sidebarWidgets')
            ->assertViewHas('abilities', fn (array $abilities) => array_key_exists('update', $abilities))
            ->assertViewHas('theme', 'default');
    }

    public function test_super_admin_can_save_settings_blocks_and_widgets(): void
    {
        $page = $this->makePage('Home');

        $this->actingAs($this->admin(), 'web')
            ->post($this->base(), [
                'locale' => 'en',
                'setting' => ['sitename' => 'My Site'],
                'theme_setting' => ['home_page' => $page->id],
                'blocks' => [
                    'content' => [['block' => 'hero', 'label' => 'Hero', 'data' => ['title' => 'Welcome']]],
                ],
                'blocks_page_id' => $page->id,
                'widgets' => [
                    'sidebar' => [['widget' => 'recent-posts', 'label' => 'Fresh', 'data' => ['limit' => 3]]],
                ],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('page_blocks', [
            'page_id' => $page->id,
            'block' => 'hero',
            'display_order' => 1,
        ]);

        $this->assertDatabaseHas('theme_sidebars', [
            'sidebar' => 'sidebar',
            'widget' => 'recent-posts',
        ]);
    }

    public function test_page_blocks_endpoint_returns_grouped_blocks(): void
    {
        $page = $this->makePage('Home');

        $this->actingAs($this->admin(), 'web')
            ->post($this->base(), [
                'theme_setting' => ['home_page' => $page->id],
                'blocks' => ['content' => [['block' => 'hero', 'label' => 'Hero', 'data' => ['title' => 'Hi']]]],
                'blocks_page_id' => $page->id,
            ])
            ->assertRedirect();

        $this->actingAs($this->admin(), 'web')
            ->get($this->base().'/page-blocks/'.$page->id)
            ->assertOk()
            ->assertJsonPath('template', 'landing')
            ->assertJsonPath('blocks.content.0.block', 'hero');
    }

    public function test_saving_blocks_without_matching_page_marker_never_deletes_home_page_blocks(): void
    {
        $home = $this->makePage('Home');
        $other = $this->makePage('About');

        $existing = $home->blocks()->create([
            'block' => 'hero',
            'container' => 'content',
            'display_order' => 1,
            'data' => ['title' => 'Keep me'],
        ]);
        $existing->translateOrNew('en')->label = 'Hero';
        $existing->save();

        $admin = $this->admin();

        // No marker at all (legacy payload / stale client): refuse the save.
        $this->actingAs($admin, 'web')
            ->postJson($this->base(), [
                'theme_setting' => ['home_page' => $home->id],
                'blocks' => [],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('blocks_page_id');

        // Marker for a different page: refuse the save instead of copying that
        // page's block tree over the new homepage.
        $this->actingAs($admin, 'web')
            ->postJson($this->base(), [
                'theme_setting' => ['home_page' => $home->id],
                'blocks' => [],
                'blocks_page_id' => $other->id,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('blocks_page_id');

        $this->assertDatabaseHas('page_blocks', [
            'id' => $existing->id,
            'page_id' => $home->id,
            'block' => 'hero',
        ]);
    }

    public function test_saving_an_empty_block_tree_with_the_matching_page_marker_clears_the_home_page(): void
    {
        $home = $this->makePage('Home');

        $existing = $home->blocks()->create([
            'block' => 'hero',
            'container' => 'content',
            'display_order' => 1,
            'data' => ['title' => 'Remove me'],
        ]);
        $existing->translateOrNew('en')->label = 'Hero';
        $existing->save();

        $this->actingAs($this->admin(), 'web')
            ->post($this->base(), [
                'theme_setting' => ['home_page' => $home->id],
                'blocks' => [],
                'blocks_page_id' => $home->id,
            ])
            ->assertRedirect();

        $this->assertDatabaseMissing('page_blocks', ['id' => $existing->id]);
    }

    public function test_user_without_permission_is_forbidden(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'web')
            ->get($this->base())
            ->assertForbidden();
    }
}
