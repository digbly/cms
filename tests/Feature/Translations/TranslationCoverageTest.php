<?php

namespace Tests\Feature\Translations;

use Illuminate\Support\Facades\Lang;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use Tests\TestCase;

class TranslationCoverageTest extends TestCase
{
    /**
     * Every trans_or() key used by application code must have an en and a vi
     * translation; trans_or()'s literal fallback is only for third-party views
     * that may not ship both locales.
     */
    public function test_trans_or_keys_exist_in_english_and_vietnamese(): void
    {
        $missing = [];

        foreach ($this->phpFiles() as $file) {
            $contents = file_get_contents($file->getPathname());

            if (! is_string($contents) || ! str_contains($contents, 'trans_or(')) {
                continue;
            }

            if (! preg_match_all("/trans_or\\(\\s*'([^']+)'\\s*,\\s*'((?:[^'\\\\]|\\\\.)*)'/s", $contents, $matches, PREG_SET_ORDER)) {
                continue;
            }

            foreach ($matches as $match) {
                $key = $match[1];

                if (! Lang::has($key, 'en', false) || ! Lang::has($key, 'vi', false)) {
                    $missing[$key] = str_replace(base_path().DIRECTORY_SEPARATOR, '', $file->getPathname());
                }
            }
        }

        ksort($missing);

        $this->assertSame([], $missing, 'Missing en/vi translations for: '.implode(', ', array_keys($missing)));
    }

    /**
     * @return list<SplFileInfo>
     */
    protected function phpFiles(): array
    {
        $paths = [
            base_path('resources/views'),
            base_path('modules'),
            base_path('app'),
            base_path('vendor/digbly/core/src'),
            base_path('vendor/digbly/core/resources'),
        ];

        $files = [];

        foreach ($paths as $path) {
            if (! is_dir($path)) {
                continue;
            }

            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($path, RecursiveDirectoryIterator::SKIP_DOTS)
            );

            /** @var SplFileInfo $file */
            foreach ($iterator as $file) {
                $normalized = str_replace('\\', '/', $file->getPathname());

                if (! $file->isFile() || $file->getExtension() !== 'php') {
                    continue;
                }

                if (str_contains($normalized, '/node_modules/') || str_contains($normalized, '/resources/lang/')) {
                    continue;
                }

                $files[] = $file;
            }
        }

        return $files;
    }
}
