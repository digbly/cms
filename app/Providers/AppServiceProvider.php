<?php

namespace App\Providers;

use Digbly\Core\Facades\AdminTranslation;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // The shared admin shell strings live in the application resources/lang.
        AdminTranslation::make('common', fn (): array => []);
    }
}
