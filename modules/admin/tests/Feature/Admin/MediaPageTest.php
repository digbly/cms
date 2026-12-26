<?php

namespace Modules\Admin\Tests\Feature\Admin;

use Digbly\Core\Models\MediaItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Storage;
use Modules\Admin\Tests\TestCase;
use Modules\Auth\Models\User;

class MediaPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('public');
        $this->artisan('permission:generate');
    }

    protected function admin(): User
    {
        return User::factory()->create(['is_super_admin' => true]);
    }

    protected function base(): string
    {
        return '/admin/media';
    }

    public function test_super_admin_can_view_media_library(): void
    {
        $this->actingAs($this->admin(), 'web')
            ->get($this->base())
            ->assertOk()
            ->assertViewIs('admin::media.index')
            ->assertViewHas('items', fn (LengthAwarePaginator $items): bool => $items->total() === 0)
            ->assertViewHas('abilities', fn ($abilities): bool => is_array($abilities)
                && $abilities['create'] === true
                && $abilities['update'] === true
                && $abilities['delete'] === true)
            ->assertViewHas('filters', fn ($filters): bool => is_array($filters)
                && array_key_exists('search', $filters)
                && array_key_exists('type', $filters)
                && array_key_exists('month', $filters))
            ->assertSee(__('admin.media.title'))
            ->assertSee(trans_or('admin.media.dropzone.title', 'Click or drag files here to upload'))
            ->assertSee(route('admin.media.store'), false)
            ->assertSee(route('admin.media.list'), false);
    }

    public function test_media_library_renders_existing_items_in_the_grid(): void
    {
        $item = MediaItem::factory()->create(['title' => 'Hero banner']);

        $this->actingAs($this->admin(), 'web')
            ->get($this->base())
            ->assertOk()
            ->assertViewIs('admin::media.index')
            ->assertViewHas('items', fn (LengthAwarePaginator $items): bool => $items->total() === 1
                && $items->items()[0]['id'] === $item->id
                && $items->items()[0]['title'] === 'Hero banner')
            ->assertSee('Hero banner');
    }

    public function test_failed_media_update_repopulates_old_input_and_reopens_the_details_modal(): void
    {
        $admin = $this->admin();
        $item = MediaItem::factory()->create(['title' => 'Original title']);

        $this->actingAs($admin, 'web')
            ->from($this->base())
            ->followingRedirects()
            ->put($this->base().'/'.$item->id, [
                'title' => str_repeat('t', 256),
                'alt' => 'Kept alt',
                'caption' => 'Kept caption',
                'description' => 'Kept description',
                'media_id' => $item->id,
            ])
            ->assertOk()
            ->assertViewIs('admin::media.index')
            ->assertSee('Kept alt')
            ->assertSee('Kept caption')
            ->assertSee('Kept description')
            ->assertSee(__('validation.max.string', ['attribute' => 'title', 'max' => 255]))
            ->assertSee('detailOpen: true', false)
            ->assertSee('media_id', false);

        $this->assertSame('Original title', $item->fresh()->title);
    }

    public function test_super_admin_can_upload_media(): void
    {
        $this->actingAs($this->admin(), 'web')
            ->post($this->base(), [
                'files' => [UploadedFile::fake()->image('photo.jpg', 800, 600)],
                'alt' => 'A photo',
            ])
            ->assertRedirect();

        $this->assertDatabaseCount('media_items', 1);
        $this->assertDatabaseCount('media', 1);
        $this->assertSame('A photo', MediaItem::query()->firstOrFail()->alt);
    }

    public function test_super_admin_can_update_media_details(): void
    {
        $item = MediaItem::factory()->create();

        $this->actingAs($this->admin(), 'web')
            ->put($this->base().'/'.$item->id, ['title' => 'Renamed', 'alt' => 'Alt'])
            ->assertRedirect();

        $this->assertSame('Renamed', $item->fresh()->title);
    }

    public function test_super_admin_can_delete_media(): void
    {
        $item = MediaItem::factory()->create();

        $this->actingAs($this->admin(), 'web')
            ->delete($this->base().'/'.$item->id)
            ->assertRedirect();

        $this->assertDatabaseMissing('media_items', ['id' => $item->id]);
    }

    public function test_user_without_permission_is_forbidden(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'web')
            ->get($this->base())
            ->assertForbidden();
    }

    public function test_media_list_endpoint_returns_json_for_picker(): void
    {
        MediaItem::factory()->create();

        $this->actingAs($this->admin(), 'web')
            ->getJson($this->base().'/list')
            ->assertOk()
            ->assertJsonStructure(['data' => [['id', 'url', 'thumb_url', 'is_image']], 'meta']);
    }
}
