<?php

namespace Modules\Admin\Tests\Feature\Admin;

use Digbly\Core\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Hash;
use Modules\Admin\Enums\UserPermission;
use Modules\Admin\Tests\TestCase;
use Modules\Auth\Models\User;

class UsersPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->artisan('permission:generate');
    }

    public function test_super_admin_can_list_users(): void
    {
        $admin = User::factory()->create(['is_super_admin' => true]);

        $this->actingAs($admin, 'web')
            ->get('/admin/users')
            ->assertOk()
            ->assertViewIs('admin::users.index')
            ->assertViewHas('users', function (LengthAwarePaginator $users) use ($admin): bool {
                $rows = $users->items();

                return $users->total() === 1
                    && count($rows) === 1
                    && $rows[0]['id'] === $admin->id
                    && $rows[0]['email'] === $admin->email
                    && $rows[0]['is_super_admin'] === true;
            })
            ->assertViewHas('roles', fn ($roles): bool => is_array($roles))
            ->assertViewHas('filters', fn ($filters): bool => is_array($filters)
                && array_key_exists('search', $filters)
                && array_key_exists('role', $filters)
                && array_key_exists('trashed', $filters))
            ->assertViewHas('selfId', $admin->id)
            ->assertViewHas('canManageSuperAdmin', true)
            ->assertSee($admin->name)
            ->assertSee($admin->email)
            ->assertSee(trans_or('admin.users.addUser', 'Add user'))
            ->assertSee(route('admin.users.create'), false);
    }

    public function test_super_admin_can_create_user(): void
    {
        $admin = User::factory()->create(['is_super_admin' => true]);

        $this->actingAs($admin, 'web')
            ->post('/admin/users', [
                'name' => 'Created User',
                'email' => 'created@example.com',
                'password' => 'Password123!',
                'password_confirmation' => 'Password123!',
                'roles' => [],
                'is_super_admin' => false,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('users', ['email' => 'created@example.com']);
    }

    public function test_store_validates_unique_email(): void
    {
        $admin = User::factory()->create(['is_super_admin' => true]);

        $this->actingAs($admin, 'web')
            ->post('/admin/users', [
                'name' => 'Dup',
                'email' => $admin->email,
                'password' => 'Password123!',
                'password_confirmation' => 'Password123!',
            ])
            ->assertSessionHasErrors('email');
    }

    public function test_super_admin_can_update_user(): void
    {
        $admin = User::factory()->create(['is_super_admin' => true]);
        $target = User::factory()->create(['name' => 'Old Name']);

        $this->actingAs($admin, 'web')
            ->put('/admin/users/'.$target->id, [
                'name' => 'New Name',
                'email' => $target->email,
            ])
            ->assertRedirect();

        $this->assertSame('New Name', $target->fresh()->name);
    }

    public function test_super_admin_can_reset_user_password(): void
    {
        $admin = User::factory()->create(['is_super_admin' => true]);
        $target = User::factory()->create();

        $this->actingAs($admin, 'web')
            ->put('/admin/users/'.$target->id.'/password', [
                'password' => 'NewPassword123!',
                'password_confirmation' => 'NewPassword123!',
            ])
            ->assertRedirect();

        $this->assertTrue(Hash::check('NewPassword123!', $target->fresh()->password));
    }

    public function test_super_admin_can_delete_and_restore_user(): void
    {
        $admin = User::factory()->create(['is_super_admin' => true]);
        $target = User::factory()->create();

        $this->actingAs($admin, 'web')
            ->delete('/admin/users/'.$target->id)
            ->assertRedirect();

        $this->assertSoftDeleted('users', ['id' => $target->id]);

        $this->actingAs($admin, 'web')
            ->post('/admin/users/'.$target->id.'/restore')
            ->assertRedirect();

        $this->assertDatabaseHas('users', ['id' => $target->id, 'deleted_at' => null]);
    }

    public function test_user_without_permission_is_forbidden(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'web')
            ->get('/admin/users')
            ->assertForbidden();
    }

    public function test_admin_with_permission_can_list_users(): void
    {
        $actor = $this->userWithPermission();

        $this->actingAs($actor, 'web')
            ->get('/admin/users')
            ->assertOk()
            ->assertViewIs('admin::users.index')
            ->assertViewHas('canManageSuperAdmin', false)
            ->assertViewHas('selfId', $actor->id)
            ->assertSee($actor->name)
            ->assertSee($actor->email);
    }

    public function test_non_super_admin_cannot_update_a_super_admin(): void
    {
        $actor = $this->userWithPermission();

        $target = User::factory()->create(['is_super_admin' => true]);

        $this->actingAs($actor, 'web')
            ->put('/admin/users/'.$target->id, [
                'name' => 'Hacked',
                'email' => $target->email,
            ])
            ->assertSessionHasErrors('user');
    }

    public function test_non_super_admin_cannot_restore_a_super_admin(): void
    {
        $actor = $this->userWithPermission();

        $target = User::factory()->create(['is_super_admin' => true]);
        $target->delete();

        $this->actingAs($actor, 'web')
            ->post('/admin/users/'.$target->id.'/restore')
            ->assertSessionHasErrors('user');
    }

    public function test_user_cannot_delete_self(): void
    {
        $actor = $this->userWithPermission();

        $this->actingAs($actor, 'web')
            ->delete('/admin/users/'.$actor->id)
            ->assertSessionHasErrors('user');

        $this->assertNotSoftDeleted('users', ['id' => $actor->id]);
    }

    public function test_user_cannot_remove_own_management_permission(): void
    {
        $actor = $this->userWithPermission();

        $this->actingAs($actor, 'web')
            ->put('/admin/users/'.$actor->id, [
                'name' => $actor->name,
                'email' => $actor->email,
                'roles' => [],
            ])
            ->assertSessionHasErrors('roles');

        $this->assertTrue($actor->fresh()->hasRole('user-manager'));
    }

    public function test_super_admin_can_view_create_user_form(): void
    {
        $admin = User::factory()->create(['is_super_admin' => true]);

        $this->actingAs($admin, 'web')
            ->get('/admin/users/create')
            ->assertOk()
            ->assertViewIs('admin::users.form')
            ->assertViewHas('user', null)
            ->assertViewHas('roles', fn ($roles): bool => is_array($roles))
            ->assertViewHas('canManageSuperAdmin', true)
            ->assertSee(trans_or('admin.users.form.createTitle', 'Add user'))
            ->assertSee('name="password"', false)
            ->assertSee('name="password_confirmation"', false);
    }

    public function test_super_admin_can_view_edit_user_form(): void
    {
        $admin = User::factory()->create(['is_super_admin' => true]);
        $target = User::factory()->create(['name' => 'Target Person']);

        $this->actingAs($admin, 'web')
            ->get('/admin/users/'.$target->id.'/edit')
            ->assertOk()
            ->assertViewIs('admin::users.form')
            ->assertViewHas('user', fn ($user): bool => is_array($user) && $user['id'] === $target->id)
            ->assertViewHas('canManageSuperAdmin', true)
            ->assertViewHas('selfId', $admin->id)
            ->assertSee('Target Person')
            ->assertDontSee('name="password"', false);
    }

    public function test_edit_form_keeps_the_current_users_roles_locked(): void
    {
        $actor = $this->userWithPermission();

        $this->actingAs($actor, 'web')
            ->get('/admin/users/'.$actor->id.'/edit')
            ->assertOk()
            ->assertViewIs('admin::users.form')
            ->assertSee(trans_or('admin.users.form.selfRolesHint', 'You cannot change your own roles.'));
    }

    public function test_role_checkboxes_render_for_editing_other_users_and_are_locked_for_self_edits(): void
    {
        Role::findOrCreate('editor', 'api');
        $admin = User::factory()->create(['is_super_admin' => true]);

        // Another user: roles are editable and the form asks the controller to sync them.
        $this->actingAs($admin, 'web')
            ->get('/admin/users/'.User::factory()->create()->id.'/edit')
            ->assertOk()
            ->assertSee('name="roles[]"', false)
            ->assertSee('value="editor"', false)
            ->assertSee('name="roles_present"', false)
            ->assertDontSee('You cannot change your own roles.');

        // Yourself: role checkboxes are disabled and the roles are not submitted.
        $this->actingAs($admin, 'web')
            ->get('/admin/users/'.$admin->id.'/edit')
            ->assertOk()
            ->assertSee('name="roles[]"', false)
            ->assertSee(trans_or('admin.users.form.selfRolesHint', 'You cannot change your own roles.'))
            ->assertSee('disabled="disabled"', false)
            ->assertDontSee('name="roles_present"', false);
    }

    public function test_failed_self_update_keeps_current_roles_checked_and_locked(): void
    {
        $actor = $this->userWithPermission();
        $role = Role::findOrCreate('user-manager', 'api');
        $actor->assignRole($role);

        $this->actingAs($actor, 'web')
            ->from('/admin/users/'.$actor->id.'/edit')
            ->followingRedirects()
            ->put('/admin/users/'.$actor->id, [
                'name' => '',
                'email' => 'not-an-email',
                'is_super_admin' => '0',
            ])
            ->assertOk()
            ->assertViewIs('admin::users.form')
            ->assertSeeInOrder(['value="user-manager"', 'checked', 'disabled="disabled"'], false)
            ->assertDontSee('name="roles_present"', false);
    }

    public function test_failed_user_creation_repopulates_old_input_and_shows_inline_errors(): void
    {
        $admin = User::factory()->create(['is_super_admin' => true]);
        Role::findOrCreate('editor', 'api');

        $this->actingAs($admin, 'web')
            ->from('/admin/users/create')
            ->followingRedirects()
            ->post('/admin/users', [
                'name' => 'Keep My Name',
                'email' => 'not-an-email',
                'password' => 'Password123!',
                'password_confirmation' => 'Password123!',
                'roles' => ['editor'],
                'is_super_admin' => '0',
            ])
            ->assertOk()
            ->assertViewIs('admin::users.form')
            ->assertSee('Keep My Name')
            ->assertSee('not-an-email')
            ->assertSee('name="roles[]"', false)
            ->assertSee('value="editor"', false)
            ->assertSee(__('validation.email', ['attribute' => 'email']));
    }

    public function test_blade_form_can_clear_all_roles_through_the_roles_present_marker(): void
    {
        $admin = User::factory()->create(['is_super_admin' => true]);
        $role = Role::findOrCreate('editor', 'api');
        $target = User::factory()->create();
        $target->assignRole($role);

        $this->actingAs($admin, 'web')
            ->put('/admin/users/'.$target->id, [
                'name' => $target->name,
                'email' => $target->email,
                'roles_present' => '1',
                'is_super_admin' => '0',
            ])
            ->assertRedirect();

        $this->assertCount(0, $target->fresh()->roles);
    }

    protected function userWithPermission(): User
    {
        $role = Role::findOrCreate('user-manager', 'api');
        $role->syncPermissions([UserPermission::Manage->value]);

        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }
}
