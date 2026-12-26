<?php

namespace Modules\Admin\Tests\Feature\Admin;

use App\Enums\PageStatus;
use App\Models\Pages\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Modules\Admin\Tests\TestCase;
use Modules\Auth\Models\User;

class PagePageTest extends TestCase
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
        return '/admin/pages';
    }

    public function test_super_admin_can_view_pages(): void
    {
        $this->actingAs($this->admin(), 'web')
            ->get($this->base())
            ->assertOk()
            ->assertViewIs('admin::pages.index')
            ->assertViewHas('pages', fn (LengthAwarePaginator $pages): bool => $pages->total() === 0)
            ->assertViewHas('abilities', fn ($abilities): bool => is_array($abilities)
                && $abilities['create'] === true
                && $abilities['update'] === true
                && $abilities['delete'] === true)
            ->assertViewHas('filters', fn ($filters): bool => is_array($filters)
                && array_key_exists('search', $filters)
                && array_key_exists('status', $filters))
            ->assertSee(__('admin.pages.title'))
            ->assertSee(trans_or('admin.pages.addPage', 'Add page'))
            ->assertSee(route('admin.pages.store'), false);
    }

    public function test_failed_page_update_repopulates_old_input_and_reopens_the_form_modal(): void
    {
        $admin = $this->admin();
        $page = Page::create(['status' => PageStatus::Draft->value]);
        $page->fillTranslation('en', ['title' => 'Original', 'slug' => 'original', 'content' => '<p>old</p>', 'description' => null]);

        $this->actingAs($admin, 'web')
            ->from($this->base())
            ->followingRedirects()
            ->put($this->base().'/'.$page->id, [
                'title' => 'Edited Title',
                'slug' => 'edited-title',
                'content' => '<p>edited body</p>',
                'description' => str_repeat('a', 501),
                'status' => 'draft',
                'template' => 'landing',
                'locale' => 'en',
                'page_id' => $page->id,
            ])
            ->assertOk()
            ->assertViewIs('admin::pages.index')
            ->assertSee('Edited Title')
            ->assertSee('edited-title')
            ->assertSee('&lt;p&gt;edited body&lt;/p&gt;', false)
            ->assertSee('landing')
            ->assertSee(__('validation.max.string', ['attribute' => 'description', 'max' => 500]))
            ->assertSee('formOpen: true', false)
            ->assertSee('editing: JSON.parse', false);

        $this->assertSame('Original', $page->fresh()->translate('en')->title);
    }

    public function test_super_admin_can_create_page(): void
    {
        $this->actingAs($this->admin(), 'web')
            ->post($this->base(), [
                'title' => 'About us',
                'slug' => 'about-us',
                'content' => '<p>Hello</p>',
                'status' => PageStatus::Published->value,
                'locale' => 'en',
            ])
            ->assertRedirect();

        $this->assertDatabaseCount('pages', 1);
        $this->assertDatabaseHas('page_translations', ['slug' => 'about-us', 'title' => 'About us']);
    }

    public function test_store_validates_required_title(): void
    {
        $this->actingAs($this->admin(), 'web')
            ->post($this->base(), ['slug' => 'no-title'])
            ->assertSessionHasErrors('title');
    }

    public function test_super_admin_can_update_page(): void
    {
        $page = Page::create(['status' => PageStatus::Draft->value]);
        $page->fillTranslation('en', ['title' => 'Old', 'slug' => 'old', 'content' => null, 'description' => null]);

        $this->actingAs($this->admin(), 'web')
            ->put($this->base().'/'.$page->id, [
                'title' => 'New Title',
                'slug' => 'new-title',
                'status' => PageStatus::Published->value,
                'locale' => 'en',
            ])
            ->assertRedirect();

        $this->assertSame('New Title', $page->fresh()->translate('en')->title);
        $this->assertSame(PageStatus::Published, $page->fresh()->status);
    }

    public function test_super_admin_can_delete_page(): void
    {
        $page = Page::create(['status' => PageStatus::Draft->value]);
        $page->fillTranslation('en', ['title' => 'Temp', 'slug' => 'temp', 'content' => null, 'description' => null]);

        $this->actingAs($this->admin(), 'web')
            ->delete($this->base().'/'.$page->id)
            ->assertRedirect();

        $this->assertDatabaseMissing('pages', ['id' => $page->id]);
    }

    public function test_user_without_permission_is_forbidden(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'web')
            ->get($this->base())
            ->assertForbidden();
    }

    public function test_index_filters_pages_by_search_and_status(): void
    {
        $published = Page::create(['status' => PageStatus::Published->value]);
        $published->fillTranslation('en', ['title' => 'About us', 'slug' => 'about', 'content' => null, 'description' => null]);

        $draft = Page::create(['status' => PageStatus::Draft->value]);
        $draft->fillTranslation('en', ['title' => 'Contact', 'slug' => 'contact', 'content' => null, 'description' => null]);

        $admin = $this->admin();

        $this->actingAs($admin, 'web')
            ->get($this->base().'?search=about')
            ->assertOk()
            ->assertViewIs('admin::pages.index')
            ->assertViewHas('pages', fn (LengthAwarePaginator $pages): bool => count($pages->items()) === 1
                && $pages->items()[0]['title'] === 'About us'
                && $pages->items()[0]['slug'] === 'about')
            ->assertSee('About us')
            ->assertDontSee('Contact');

        $this->actingAs($admin, 'web')
            ->get($this->base().'?status=draft')
            ->assertOk()
            ->assertViewIs('admin::pages.index')
            ->assertViewHas('pages', fn (LengthAwarePaginator $pages): bool => count($pages->items()) === 1
                && $pages->items()[0]['slug'] === 'contact')
            ->assertSee('Contact')
            ->assertDontSee('About us');
    }
}
