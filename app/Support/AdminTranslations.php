<?php

namespace App\Support;

use App\Facades\AdminTranslation;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Discovers the locales that ship admin translations.
 *
 * Module language directories are registered by their owner (the application
 * shell or a feature module) through the {@see AdminTranslation} registry, so
 * the settings and blog translation tabs pick up new module locales
 * automatically.
 */
class AdminTranslations
{
    /**
     * @return array<string, array{path?: string}>
     */
    public function namespaces(): array
    {
        return AdminTranslation::all();
    }

    /**
     * Resolve the language directory of a module-owned namespace, falling back
     * to the `modules/<Studly>/resources/lang` convention when one is not
     * given explicitly. Returns null for application-level namespaces.
     */
    public function path(string $namespace): ?string
    {
        $definition = $this->namespaces()[$namespace] ?? [];

        if (array_key_exists('path', $definition) && $definition['path'] !== null) {
            return $definition['path'];
        }

        $module = Str::studly($namespace);

        if (app('modules')->find($module) === null) {
            return null;
        }

        $path = module_path($module, config('modules.paths.generator.lang.path'));

        return File::isDirectory($path) ? $path : null;
    }

    /**
     * Every locale that ships admin translations, from the application and any
     * owning module, so a locale added to either place is exposed.
     *
     * @return list<string>
     */
    public function locales(): array
    {
        $directories = collect([lang_path(), ...$this->moduleLangPaths()]);

        return $directories
            ->filter(fn (string $directory) => File::isDirectory($directory))
            ->flatMap(fn (string $directory) => File::directories($directory))
            ->map(fn (string $directory) => basename($directory))
            ->reject(fn (string $locale) => $locale === 'vendor')
            ->unique()
            ->sort()
            ->values()
            ->all();
    }

    /**
     * Language directories owned by the registered module namespaces.
     *
     * @return list<string>
     */
    protected function moduleLangPaths(): array
    {
        return collect(array_keys($this->namespaces()))
            ->map(fn (string $namespace): ?string => $this->path($namespace))
            ->filter()
            ->values()
            ->all();
    }
}
