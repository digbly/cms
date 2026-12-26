<?php

namespace Tests\Feature\Modules;

use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class ModuleCommandsTest extends TestCase
{
    public function test_inertia_generator_commands_are_not_registered(): void
    {
        $commands = Artisan::all();

        foreach (['module:make-inertia-page', 'module:make-inertia-component', 'module:publish-inertia'] as $name) {
            $this->assertArrayNotHasKey($name, $commands, "{$name} should not be registered after removing Inertia.");
        }
    }

    public function test_module_generators_do_not_advertise_the_removed_inertia_option(): void
    {
        $commands = Artisan::all();

        foreach (['module:make', 'module:make-controller', 'module:make-middleware'] as $name) {
            $this->assertArrayHasKey($name, $commands);
            $this->assertFalse(
                $commands[$name]->getDefinition()->hasOption('inertia'),
                "{$name} still advertises the removed --inertia option."
            );
        }
    }
}
