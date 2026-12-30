<?php

namespace Database\Seeders;

use Digbly\Core\Auth\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     *
     * Safe to run on every deploy: permissions are always synced, while the
     * accounts and demo content are only created when there are no users yet.
     */
    public function run(): void
    {
        Artisan::call('permission:generate');

        if (User::withTrashed()->exists()) {
            $this->command?->info('Users already exist, skipping the demo content.');

            return;
        }

        $password = null;

        // One transaction, so a failed seed is retried in full on the next run.
        DB::transaction(function () use (&$password): void {
            if (app()->isProduction()) {
                $password = $this->createAdmin();
            } else {
                User::factory()->create([
                    'name' => 'Test User',
                    'email' => 'test@example.com',
                ]);
            }

            $this->call(SiteDemoSeeder::class);
        });

        if ($password !== null) {
            $this->command?->warn("Super admin created: admin@example.com / {$password}");
            $this->command?->warn('Shown only once. Sign in and change it.');
        }
    }

    /**
     * Create the first super admin and return its generated password.
     */
    protected function createAdmin(): string
    {
        $password = Str::password(24, symbols: false);

        // forceCreate: these attributes are deliberately not mass assignable.
        User::forceCreate([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => Hash::make($password),
            'is_super_admin' => true,
            'email_verified_at' => now(),
        ]);

        return $password;
    }
}
