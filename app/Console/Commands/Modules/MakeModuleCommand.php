<?php

namespace App\Console\Commands\Modules;

use Nwidart\Modules\Commands\Make\ModuleMakeCommand as BaseModuleMakeCommand;

/**
 * Module generator without the removed Inertia option.
 *
 * The third-party generator still advertises `--inertia` and renders stubs
 * that import the removed `inertiajs/inertia-laravel` package. Blade is now the
 * only supported module front end, so the option is stripped from the command
 * definition; passing `--inertia` is rejected as an unknown option.
 */
class MakeModuleCommand extends BaseModuleMakeCommand
{
    /**
     * @return array<int, array<int, mixed>>
     */
    protected function getOptions()
    {
        return array_values(array_filter(
            parent::getOptions(),
            fn (array $option): bool => $option[0] !== 'inertia'
        ));
    }

    /**
     * Keep the inherited handler working now that the option is not defined.
     */
    public function option($key = null)
    {
        if ($key === 'inertia') {
            return false;
        }

        return parent::option($key);
    }
}
