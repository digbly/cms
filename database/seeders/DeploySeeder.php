<?php

namespace Database\Seeders;

use Digbly\Core\Auth\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DeploySeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed a hosted environment. Must not use factories: Faker is a dev
     * dependency and is not installed there.
     *
     * Safe to run on every start: permissions are always synced, while the
     * super admin and demo content are only created when there are no users.
     */
    public function run(): void
    {
        Artisan::call('permission:generate');

        if (User::withTrashed()->exists()) {
            $this->command?->info('Users already exist, skipping the demo content.');

            return;
        }

        $password = Str::password(24, symbols: false);

        // One transaction, so a failed seed is retried in full on the next run.
        DB::transaction(function () use ($password): void {
            // forceCreate: these attributes are deliberately not mass assignable.
            User::forceCreate([
                'name' => 'Admin',
                'email' => 'admin@example.com',
                'password' => Hash::make($password),
                'is_super_admin' => true,
                'email_verified_at' => now(),
            ]);

            $this->call(SiteDemoSeeder::class);
        });

        $this->command?->warn("Super admin created: admin@example.com / {$password}");
        $this->command?->warn('Shown only once. Sign in and change it.');
    }
}
