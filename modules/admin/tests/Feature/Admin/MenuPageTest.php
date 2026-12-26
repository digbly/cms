<?php

namespace Modules\Admin\Tests\Feature\Admin;

use Digbly\Core\Facades\Setting;
use Digbly\Core\Models\Menus\Menu;
use Digbly\Core\Models\Menus\MenuItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Admin\Tests\TestCase;
use Modules\Auth\Models\User;

class MenuPageTest extends TestCase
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
        return '/admin/menus';
    }

    /**
     * Create a menu item with a label in the given locale.
     *
     * @param  array<string, mixed>  $attributes
     */
    protected function item(Menu|MenuItem $parent, array $attributes, string $label): MenuItem
    {
        $item = $parent instanceof MenuItem
            ? $parent->children()->create(array_merge($attributes, ['menu_id' => $parent->menu_id]))
            : $parent->items()->create($attributes);

        $item->translateOrNew('en')->label = $label;
        $item->save();

        return $item;
    }

    public function test_super_admin_can_view_menus(): void
    {
        $menu = Menu::create(['name' => 'Main Menu']);
        $about = $this->item($menu, ['box_key' => 'custom', 'link' => '/about', 'display_order' => 0], 'About');
        $this->item($about, ['box_key' => 'custom', 'link' => '/about/team', 'display_order' => 0], 'Team');
        $home = $this->item($menu, ['box_key' => 'custom', 'link' => '/', 'is_home' => true, 'display_order' => 1], 'Home');

        $response = $this->actingAs($this->admin(), 'web')->get($this->base());

        $response->assertOk()
            ->assertViewIs('admin::menus.index')
            ->assertViewHas('title', __('admin.menus.title'))
            ->assertViewHas('selectedMenuId', null)
            ->assertViewHas('abilities', fn (array $abilities): bool => $abilities['create'] === true
                && $abilities['update'] === true
                && $abilities['delete'] === true)
            ->assertViewHas('menus', function (array $menus) use ($menu, $about): bool {
                if (count($menus) !== 1) {
                    return false;
                }

                $data = $menus[0];

                if ($data['id'] !== $menu->id || $data['name'] !== 'Main Menu' || count($data['items']) !== 2) {
                    return false;
                }

                $items = collect($data['items'])->keyBy('label');

                return $items->has('About')
                    && $items->has('Home')
                    && $items['About']['id'] === $about->id
                    && $items['About']['is_custom'] === true
                    && $items['About']['is_home'] === false
                    && $items['About']['link'] === '/about'
                    && count($items['About']['children']) === 1
                    && $items['About']['children'][0]['label'] === 'Team'
                    && $items['About']['children'][0]['is_home'] === false
                    && $items['Home']['is_home'] === true;
            })
            ->assertViewHas('boxes')
            ->assertViewHas('locations', fn (array $locations): bool => array_key_exists('data', $locations)
                && array_key_exists('selected', $locations))
            // The Blade page is rendered with the Alpine root.
            ->assertDontSee('data-page=', false)
            ->assertSee('id="menu-manager"', false)
            ->assertSee('id="menu-switcher"', false)
            ->assertSee('id="menu-editor-form"', false)
            ->assertSee('id="menu-create-name"', false)
            ->assertSee('action="'.route('admin.menus.store').'"', false)
            ->assertSee('name="location[]"', false)
            ->assertSee('data-menu-item', false)
            ->assertSee('Main Menu', false)
            ->assertSee('Create new menu', false);
    }

    public function test_selected_menu_query_is_passed_to_view(): void
    {
        Menu::create(['name' => 'First Menu']);
        $second = Menu::create(['name' => 'Second Menu']);

        $this->actingAs($this->admin(), 'web')
            ->get($this->base().'?menu='.$second->id)
            ->assertOk()
            ->assertViewIs('admin::menus.index')
            ->assertViewHas('selectedMenuId', $second->id)
            ->assertSee('First Menu', false)
            ->assertSee('Second Menu', false)
            ->assertSee('value="'.$second->id.'"', false);
    }

    public function test_empty_state_is_rendered_when_there_are_no_menus(): void
    {
        $this->actingAs($this->admin(), 'web')
            ->get($this->base())
            ->assertOk()
            ->assertViewIs('admin::menus.index')
            ->assertViewHas('menus', fn (array $menus): bool => $menus === [])
            ->assertSee('id="menu-manager"', false)
            ->assertDontSee('id="menu-switcher"', false)
            ->assertSee('No menus yet', false);
    }

    public function test_super_admin_can_create_menu(): void
    {
        $this->actingAs($this->admin(), 'web')
            ->post($this->base(), ['name' => 'Main Menu'])
            ->assertRedirect();

        $this->assertDatabaseHas('menus', ['name' => 'Main Menu']);
    }

    public function test_store_validates_required_name(): void
    {
        $this->actingAs($this->admin(), 'web')
            ->post($this->base(), ['name' => ''])
            ->assertSessionHasErrors('name');
    }

    public function test_super_admin_can_update_menu_tree(): void
    {
        $menu = Menu::create(['name' => 'Main']);
        $menu->items()->create(['box_key' => 'custom', 'link' => '/stale', 'display_order' => 0]);

        $content = json_encode([
            ['label' => 'Home', 'link' => '/', 'is_home' => 1],
            [
                'label' => 'About',
                'link' => '/about',
                'children' => [
                    ['label' => 'Team', 'link' => '/about/team'],
                ],
            ],
        ]);

        $this->actingAs($this->admin(), 'web')
            ->put($this->base().'/'.$menu->id, [
                'name' => 'Main Updated',
                'content' => $content,
                'locale' => 'en',
            ])
            ->assertRedirect();

        $menu->refresh();

        $this->assertSame('Main Updated', $menu->name);
        $this->assertSame(3, $menu->items()->count());
        $this->assertDatabaseMissing('menu_items', ['link' => '/stale']);

        $about = $menu->items()->where('link', '/about')->firstOrFail();

        $this->assertSame(1, $about->children()->count());
        $this->assertSame('Team', $about->children()->first()->label);
        $this->assertDatabaseHas('menu_item_translations', [
            'menu_item_id' => $about->id,
            'locale' => 'en',
            'label' => 'About',
        ]);
    }

    public function test_update_assigns_menu_to_locations(): void
    {
        $menu = Menu::create(['name' => 'Main']);

        $this->actingAs($this->admin(), 'web')
            ->put($this->base().'/'.$menu->id, [
                'name' => 'Main',
                'content' => json_encode([]),
                'locale' => 'en',
                'location' => ['primary'],
            ])
            ->assertRedirect();

        $this->assertSame($menu->id, Setting::get('nav_location')['primary']);
    }

    public function test_update_rejects_non_array_menu_content(): void
    {
        $menu = Menu::create(['name' => 'Main']);
        $admin = $this->admin();

        foreach (['null', '123', '"text"', '{"label":"Home"}'] as $content) {
            $this->actingAs($admin, 'web')
                ->put($this->base().'/'.$menu->id, [
                    'name' => 'Main',
                    'content' => $content,
                    'locale' => 'en',
                ])
                ->assertSessionHasErrors('content');
        }

        $this->assertSame(0, $menu->items()->count());
    }

    public function test_dangerous_custom_links_and_targets_are_sanitized_on_save(): void
    {
        $menu = Menu::create(['name' => 'Main']);

        $content = json_encode([
            [
                'label' => 'Evil link',
                'link' => 'javascript:alert(1)',
                'target' => '"_blank" onmouseover="alert(2)',
            ],
            [
                'label' => 'Data link',
                'link' => 'data:text/html,<script>alert(1)</script>',
            ],
            [
                'label' => 'Docs',
                'link' => 'https://example.com/docs',
                'target' => '_blank',
            ],
        ]);

        $this->actingAs($this->admin(), 'web')
            ->put($this->base().'/'.$menu->id, [
                'name' => 'Main',
                'content' => $content,
                'locale' => 'en',
            ])
            ->assertRedirect();

        $items = $menu->items()->get()->keyBy(fn (MenuItem $item): string => $item->translate('en')->label);

        $this->assertNull($items['Evil link']->link);
        $this->assertSame('_self', $items['Evil link']->target);
        $this->assertNull($items['Evil link']->getUrl());

        $this->assertNull($items['Data link']->link);
        $this->assertSame('_self', $items['Data link']->target);

        $this->assertSame('https://example.com/docs', $items['Docs']->link);
        $this->assertSame('_blank', $items['Docs']->target);
        $this->assertSame('https://example.com/docs', $items['Docs']->getUrl());
    }

    public function test_super_admin_can_delete_menu(): void
    {
        $menu = Menu::create(['name' => 'Main']);

        $this->actingAs($this->admin(), 'web')
            ->delete($this->base().'/'.$menu->id)
            ->assertRedirect();

        $this->assertDatabaseMissing('menus', ['id' => $menu->id]);
    }

    public function test_box_items_endpoint_returns_results(): void
    {
        $this->actingAs($this->admin(), 'web')
            ->get($this->base().'/boxes/posts/items')
            ->assertOk()
            ->assertJsonStructure(['results']);
    }

    public function test_user_without_permission_is_forbidden(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'web')
            ->get($this->base())
            ->assertForbidden();
    }
}
