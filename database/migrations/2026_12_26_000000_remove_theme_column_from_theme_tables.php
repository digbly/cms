<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The application ships a single front end, so records are no longer scoped by
 * theme. Data owned by any other theme is deleted to keep setting codes unique.
 */
return new class extends Migration
{
    public function up(): void
    {
        // NULL theme rows are shared records and are kept.
        foreach (['theme_settings', 'theme_sidebars', 'page_blocks'] as $table) {
            DB::table($table)->where('theme', '!=', 'default')->delete();
        }

        // The stored active theme name is obsolete.
        DB::table('settings')->where('code', 'theme')->delete();

        // Indexes are dropped before the column, as SQLite requires.
        Schema::table('theme_settings', function (Blueprint $table) {
            $table->dropUnique(['code', 'theme']);
            $table->dropIndex(['theme']);
        });

        Schema::table('theme_settings', function (Blueprint $table) {
            $table->dropColumn('theme');
            $table->unique('code');
        });

        foreach (['theme_sidebars', 'page_blocks'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropIndex(['theme']));
            Schema::table($name, fn (Blueprint $table) => $table->dropColumn('theme'));
        }
    }

    public function down(): void
    {
        Schema::table('theme_settings', function (Blueprint $table) {
            $table->dropUnique(['code']);
            $table->string('theme', 100)->default('default')->index();
            $table->unique(['code', 'theme']);
        });

        foreach (['theme_sidebars', 'page_blocks'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->string('theme', 100)->nullable()->index());

            DB::table($name)->update(['theme' => 'default']);
        }
    }
};
