<?php

namespace Modules\Blog\Tests\Feature\Admin;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Auth\Models\User;
use Modules\Blog\Models\Category;
use Modules\Blog\Tests\TestCase;

class CategoriesPageTest extends TestCase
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
        return '/admin/blog/categories';
    }

    public function test_super_admin_can_view_categories(): void
    {
        $category = Category::factory()->create();
        $name = $category->translations()->where('locale', 'en')->value('name');

        $this->actingAs($this->admin(), 'web')
            ->get($this->base())
            ->assertOk()
            ->assertViewIs('blog::categories.index')
            ->assertViewHas('categories', fn ($categories) => $categories->total() === 1
                && $categories->items()[0]['id'] === $category->id)
            ->assertViewHas('abilities', fn (array $abilities) => array_key_exists('create', $abilities)
                && array_key_exists('update', $abilities)
                && array_key_exists('delete', $abilities))
            ->assertSee(trans_or('blog.categories.title', 'Blog Categories'))
            ->assertSee(trans_or('blog.categories.add', 'Add category'))
            ->assertSee($name)
            ->assertSee(route('admin.blog.categories.edit', ['category' => $category->id]), false)
            ->assertSee(route('admin.blog.categories.destroy', ['category' => $category->id]), false);
    }

    public function test_super_admin_can_view_create_form(): void
    {
        $this->actingAs($this->admin(), 'web')
            ->get($this->base().'/create')
            ->assertOk()
            ->assertViewIs('blog::categories.form')
            ->assertViewHas('category', null)
            ->assertViewHas('categories', fn ($categories) => is_array($categories))
            ->assertViewHas('locales', fn (array $locales) => in_array('en', $locales, true) && in_array('vi', $locales, true))
            ->assertSee('action="'.route('admin.blog.categories.store').'"', false)
            ->assertSee('name="translations[en][locale]"', false)
            ->assertSee('name="translations[vi][locale]"', false)
            ->assertSee('name="translations[en][name]"', false)
            ->assertSee('name="translations[vi][name]"', false)
            ->assertSee('name="translations[en][slug]"', false)
            ->assertSee('name="translations[en][description]"', false)
            ->assertSee('name="parent_id"', false)
            ->assertSee('name="is_home"', false)
            ->assertSee(trans_or('blog.categories.form.create', 'Create category'));
    }

    public function test_super_admin_can_view_edit_form(): void
    {
        $category = Category::factory()->create();
        $other = Category::factory()->create();
        $name = $category->translations()->where('locale', 'en')->value('name');

        $this->actingAs($this->admin(), 'web')
            ->get($this->base().'/'.$category->id.'/edit')
            ->assertOk()
            ->assertViewIs('blog::categories.form')
            ->assertViewHas('category', fn (array $payload) => $payload['id'] === $category->id)
            ->assertSee('action="'.route('admin.blog.categories.update', ['category' => $category->id]).'"', false)
            ->assertSee('name="_method"', false)
            ->assertSee('value="'.$name.'"', false)
            ->assertSee('<option value="'.$other->id.'"', false)
            ->assertDontSee('<option value="'.$category->id.'"', false)
            ->assertSee(trans_or('blog.categories.form.save', 'Save changes'));
    }

    public function test_super_admin_can_create_category(): void
    {
        $this->actingAs($this->admin(), 'web')
            ->post($this->base(), [
                'is_home' => true,
                'translations' => [
                    ['locale' => 'en', 'name' => 'News', 'slug' => 'news'],
                ],
            ])
            ->assertRedirect(route('admin.blog.categories.index'));

        $this->assertDatabaseHas('post_category_translations', ['slug' => 'news', 'name' => 'News']);
        $this->assertDatabaseHas('post_categories', ['is_home' => true]);
    }

    public function test_store_validates_translations(): void
    {
        $this->actingAs($this->admin(), 'web')
            ->post($this->base(), ['translations' => []])
            ->assertSessionHasErrors('translations');
    }

    public function test_super_admin_can_update_category(): void
    {
        $category = Category::factory()->create();

        $this->actingAs($this->admin(), 'web')
            ->put($this->base().'/'.$category->id, [
                'translations' => [
                    ['locale' => 'en', 'name' => 'Updated', 'slug' => 'updated'],
                ],
            ])
            ->assertRedirect();

        $this->assertSame('Updated', $category->fresh()->translate('en')->name);
    }

    public function test_super_admin_can_delete_category(): void
    {
        $category = Category::factory()->create();

        $this->actingAs($this->admin(), 'web')
            ->delete($this->base().'/'.$category->id)
            ->assertRedirect();

        $this->assertDatabaseMissing('post_categories', ['id' => $category->id]);
    }

    public function test_index_filters_categories_by_search(): void
    {
        $category = Category::factory()->create();
        $category->translations()->updateOrCreate(
            ['locale' => 'en'],
            ['locale' => 'en', 'name' => 'Searchable Matters', 'slug' => 'searchable-matters']
        );

        $other = Category::factory()->create();
        $other->translations()->updateOrCreate(
            ['locale' => 'en'],
            ['locale' => 'en', 'name' => 'Unrelated Things', 'slug' => 'unrelated-things']
        );

        $this->actingAs($this->admin(), 'web')
            ->get($this->base().'?search=Searchable')
            ->assertOk()
            ->assertViewIs('blog::categories.index')
            ->assertViewHas('categories', fn ($categories) => $categories->total() === 1
                && $categories->items()[0]['name'] === 'Searchable Matters')
            ->assertViewHas('filters', fn (array $filters) => $filters['search'] === 'Searchable')
            ->assertSee('Searchable Matters')
            ->assertDontSee('Unrelated Things');
    }

    public function test_user_without_permission_is_forbidden(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'web')
            ->get($this->base())
            ->assertForbidden();
    }
}
