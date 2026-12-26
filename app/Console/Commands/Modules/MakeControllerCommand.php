<?php

namespace App\Console\Commands\Modules;

use Nwidart\Modules\Commands\Make\ControllerMakeCommand as BaseControllerMakeCommand;

/**
 * Controller generator without the removed Inertia option.
 */
class MakeControllerCommand extends BaseControllerMakeCommand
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
