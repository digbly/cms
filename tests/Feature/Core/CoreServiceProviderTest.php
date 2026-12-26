<?php

namespace Tests\Feature\Core;

use Digbly\Core\Models\MediaItem;
use Digbly\Core\Models\Menus\Menu;
use Digbly\Core\Models\Pages\Page;
use Digbly\Core\Models\Permission;
use Digbly\Core\Models\Role;
use Digbly\Core\Support\DatePathGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class CoreServiceProviderTest extends TestCase
{
    use RefreshDatabase;

    public function test_core_config_wins_over_third_party_defaults(): void
    {
        $this->assertSame(Permission::class, config('permission.models.permission'));
        $this->assertSame(Role::class, config('permission.models.role'));
        $this->assertSame(
            DatePathGenerator::class,
            config('media-library.custom_path_generators')[MediaItem::class] ?? null
        );
    }

    public function test_morph_type_migration_renames_legacy_class_names(): void
    {
        $menu = Menu::factory()->create();

        DB::table('menu_items')->insert([
            'id' => $id = (string) Str::uuid(),
            'menu_id' => $menu->getKey(),
            'box_key' => 'pages',
            'display_order' => 0,
            'menuable_type' => 'App\Models\Pages\Page',
            'menuable_id' => (string) Str::uuid(),
        ]);

        $migration = require base_path('vendor/digbly/core/database/migrations/2026_12_26_000100_rename_core_model_morph_types.php');
        $migration->up();

        $this->assertSame(Page::class, DB::table('menu_items')->where('id', $id)->value('menuable_type'));
    }
}
