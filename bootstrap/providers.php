<?php

use App\Providers\AppServiceProvider;
use App\Providers\FrontendServiceProvider;
use App\Providers\PermissionServiceProvider;
use Digbly\Core\Modules\ModulesServiceProvider;
use Modules\Admin\Providers\AdminServiceProvider;
use Modules\Auth\Providers\AuthServiceProvider;

return [
    AppServiceProvider::class,
    ModulesServiceProvider::class,

    // Core modules are always loaded. Every other module is loaded by
    // ModulesServiceProvider from the activator (database) settings.
    AdminServiceProvider::class,
    AuthServiceProvider::class,

    PermissionServiceProvider::class,

    // Registered last so the catch-all page route never shadows other routes.
    FrontendServiceProvider::class,
];
