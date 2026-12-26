<?php

namespace Modules\Admin\Tests\Feature\Admin;

use Digbly\Core\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Admin\Enums\DashboardPermission;
use Modules\Admin\Tests\TestCase;
use Modules\Auth\Models\User;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->artisan('permission:generate');
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/admin')->assertRedirect('/login');
    }

    public function test_super_admin_can_view_dashboard(): void
    {
        $user = User::factory()->create(['is_super_admin' => true]);

        $this->actingAs($user, 'web')
            ->get('/admin')
            ->assertOk()
            ->assertViewIs('admin::dashboard.index')
            ->assertViewHas('stats', fn (array $stats): bool => count($stats) === 3)
            ->assertViewHas('adminMenu')
            ->assertSee(__('admin.nav.dashboard'))
            ->assertSee(__('admin.dashboard.subtitle'))
            ->assertSee(admin_url('users'), false)
            ->assertSee(admin_url('pages'), false);
    }

    public function test_admin_menu_follows_wordpress_order(): void
    {
        $user = User::factory()->create(['is_super_admin' => true]);

        $this->actingAs($user, 'web')
            ->get('/admin')
            ->assertViewHas('adminMenu', function (mixed $adminMenu): bool {
                $menu = collect(value($adminMenu));

                $this->assertSame(
                    ['dashboard', 'blog', 'media', 'pages', 'appearance', 'users', 'settings'],
                    $menu->pluck('key')->all()
                );
                $this->assertSame(
                    ['customize', 'widgets', 'menus'],
                    collect($menu->firstWhere('key', 'appearance')['children'])->pluck('key')->all()
                );

                return true;
            });
    }

    public function test_user_with_dashboard_permission_can_view_dashboard(): void
    {
        $role = Role::findOrCreate('dashboard-viewer', 'api');
        $role->syncPermissions([DashboardPermission::View->value]);

        $user = User::factory()->create();
        $user->assignRole($role);

        $this->actingAs($user, 'web')
            ->get('/admin')
            ->assertOk()
            ->assertViewIs('admin::dashboard.index')
            ->assertViewHas('stats', fn (array $stats): bool => count($stats) === 3)
            ->assertSee('href="'.admin_url().'"', false)
            ->assertDontSee('href="'.admin_url('users').'"', false)
            ->assertDontSee('href="'.admin_url('media').'"', false)
            ->assertDontSee('href="'.admin_url('pages').'"', false)
            ->assertDontSee('href="'.admin_url('settings').'"', false)
            ->assertDontSee('href="'.admin_url('menus').'"', false);
    }

    public function test_user_without_permission_is_forbidden(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'web')
            ->get('/admin')
            ->assertForbidden();
    }
}
