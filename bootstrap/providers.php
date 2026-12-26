<?php

use App\Providers\AppServiceProvider;
use App\Providers\FrontendServiceProvider;
use Digbly\Core\Modules\ModulesServiceProvider;

return [
    AppServiceProvider::class,
    ModulesServiceProvider::class,

    // Registered last so the catch-all page route never shadows other routes.
    FrontendServiceProvider::class,
];
