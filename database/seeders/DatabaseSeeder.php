<?php

namespace Database\Seeders;

use Digbly\Core\Auth\Models\User;
use Faker\Factory;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Hosted environments install without dev dependencies, so factories
        // cannot run there.
        if (! class_exists(Factory::class)) {
            $this->call(DeploySeeder::class);

            return;
        }

        // User::factory(10)->create();

        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        $this->call(SiteDemoSeeder::class);
    }
}
