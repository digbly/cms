<?php

namespace App\Contracts;

/**
 * Registry of module language directories that ship admin translations.
 * Modules register their own namespace and directory from their service
 * provider so locale discovery never requires a central configuration file.
 */
interface AdminTranslation
{
    /**
     * Register a translation namespace.
     *
     * The callback returns a definition with an optional `path` to the language
     * directory. When `path` is omitted the convention
     * `modules/<Studly(namespace)>/resources/lang` is used; a namespace without
     * a matching module directory is treated as an application-level group in
     * `resources/lang` (e.g. `common`).
     *
     *     ['path' => module_path('Auth', 'resources/lang')]
     */
    public function make(string $namespace, callable $callback): void;

    /**
     * @return array{path?: string}|null
     */
    public function get(string $namespace): ?array;

    /**
     * @return array<string, array{path?: string}>
     */
    public function all(): array;
}
