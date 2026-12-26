<?php

namespace Tests\Feature\Themes;

use App\Contracts\ThemeActivator;
use App\Themes\Exceptions\ThemeNotFoundException;
use App\Themes\FileActivator;
use App\Themes\FileRepository;
use App\Themes\Theme;
use App\Themes\ThemeManager;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\Str;
use Tests\TestCase;

class ThemeTest extends TestCase
{
    protected Filesystem $files;

    protected string $themesPath;

    protected string $assetsPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->files = new Filesystem;
        $this->themesPath = sys_get_temp_dir().'/laravel-themes-'.uniqid();
        $this->assetsPath = sys_get_temp_dir().'/laravel-theme-assets-'.uniqid();

        $this->files->ensureDirectoryExists($this->themesPath);

        config([
            'themes.paths.themes' => $this->themesPath,
            'themes.paths.assets' => $this->assetsPath,
            'themes.activators.file.statuses-file' => $this->themesPath.'/statuses.json',
            'themes.default' => null,
        ]);

        $this->app->forgetInstance(ThemeActivator::class);
        $this->app->forgetInstance(FileRepository::class);
        $this->app->forgetInstance(ThemeManager::class);

        $this->app->singleton(ThemeActivator::class, fn ($app) => new FileActivator($app));
        $this->app->singleton(FileRepository::class, fn ($app) => new FileRepository($app, $this->themesPath));
        $this->app->alias(FileRepository::class, 'themes');
        $this->app->singleton(ThemeManager::class, fn ($app) => new ThemeManager($app, $app->make(FileRepository::class)));
    }

    protected function tearDown(): void
    {
        $this->files->deleteDirectory($this->themesPath);
        $this->files->deleteDirectory($this->assetsPath);

        parent::tearDown();
    }

    protected function repository(): FileRepository
    {
        return $this->app->make(FileRepository::class);
    }

    protected function manager(): ThemeManager
    {
        return $this->app->make(ThemeManager::class);
    }

    protected function makeTheme(
        string $name,
        bool $enabled = true,
        int $priority = 0,
        array $views = [],
        array $config = [],
        array $lang = [],
        array $assets = [],
        ?string $routes = null,
    ): Theme {
        $studly = Str::studly($name);
        $alias = Str::kebab($name);
        $directory = $this->themesPath.'/'.$studly;

        $this->files->ensureDirectoryExists($directory);
        $this->files->put($directory.'/theme.json', json_encode([
            'name' => $studly,
            'alias' => $alias,
            'priority' => $priority,
            'providers' => [],
            'aliases' => [],
            'files' => [],
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        foreach ($views as $view => $contents) {
            $path = $directory.'/resources/views/'.$view;
            $this->files->ensureDirectoryExists(dirname($path));
            $this->files->put($path, $contents);
        }

        if ($config !== []) {
            $this->files->ensureDirectoryExists($directory.'/config');
            $this->files->put($directory.'/config/config.php', "<?php\n\nreturn ".var_export($config, true).";\n");
        }

        foreach ($lang as $locale => $messages) {
            $path = $directory."/resources/lang/{$locale}/messages.php";
            $this->files->ensureDirectoryExists(dirname($path));
            $this->files->put($path, "<?php\n\nreturn ".var_export($messages, true).";\n");
        }

        foreach ($assets as $asset => $contents) {
            $path = $directory.'/resources/assets/'.$asset;
            $this->files->ensureDirectoryExists(dirname($path));
            $this->files->put($path, $contents);
        }

        if ($routes !== null) {
            $this->files->ensureDirectoryExists($directory.'/routes');
            $this->files->put($directory.'/routes/web.php', $routes);
        }

        if ($enabled) {
            $this->app->make(ThemeActivator::class)->setActiveByName($studly, true);
        }

        return new Theme($this->app, $studly, $directory);
    }

    public function test_repository_discovers_themes(): void
    {
        $this->makeTheme('Alpha');

        $this->assertSame(['alpha'], array_keys($this->repository()->all()));
        $this->assertSame('Alpha', $this->repository()->find('Alpha')->getName());
        $this->assertNull($this->repository()->find('Missing'));
    }

    public function test_find_or_fail_throws_for_unknown_theme(): void
    {
        $this->expectException(ThemeNotFoundException::class);

        $this->repository()->findOrFail('Missing');
    }

    public function test_repository_orders_enabled_themes_by_priority(): void
    {
        $this->makeTheme('Alpha', priority: 10);
        $this->makeTheme('Beta', priority: 5);
        $this->makeTheme('Gamma', enabled: false, priority: 1);

        $this->assertSame(['Beta', 'Alpha'], array_values(array_map(
            fn (Theme $theme) => $theme->getName(),
            $this->repository()->getOrdered()
        )));
    }

    public function test_repository_filters_by_status(): void
    {
        $this->makeTheme('Alpha');
        $this->makeTheme('Beta', enabled: false);

        $this->assertSame(['alpha'], array_keys($this->repository()->allEnabled()));
        $this->assertSame(['beta'], array_keys($this->repository()->allDisabled()));
    }

    public function test_resolve_prefers_requested_theme(): void
    {
        $this->makeTheme('Alpha');
        $this->makeTheme('Beta');

        $this->assertSame('Beta', $this->manager()->resolve('Beta')->getName());
    }

    public function test_resolve_falls_back_to_first_enabled_theme(): void
    {
        $this->makeTheme('Alpha', enabled: false);
        $this->makeTheme('Beta');

        config(['themes.default' => 'Alpha']);

        $this->assertSame('Beta', $this->manager()->resolve()->getName());
    }

    public function test_resolve_returns_null_when_no_theme_is_enabled(): void
    {
        $this->makeTheme('Alpha', enabled: false);

        $this->assertNull($this->manager()->resolve());
        $this->assertNull($this->manager()->activate());
    }

    public function test_activate_registers_namespaced_views_and_overrides_app_views(): void
    {
        $theme = $this->makeTheme('Blog', views: [
            'welcome.blade.php' => 'THEME_WELCOME',
        ]);

        $this->manager()->activate($theme);

        $this->assertStringContainsString('THEME_WELCOME', view('welcome')->render());
        $this->assertStringContainsString('THEME_WELCOME', view('blog::welcome')->render());
        $this->assertSame('blog', theme_name());
        $this->assertSame('blog', config('themes.current'));
    }

    public function test_hot_file_path_lives_in_the_theme_asset_directory(): void
    {
        $theme = $this->makeTheme('Blog');

        $this->assertSame($this->assetsPath.'/blog/hot', $theme->getHotFilePath());
    }

    public function test_activate_merges_theme_config(): void
    {
        $theme = $this->makeTheme('Blog', config: ['color' => 'red']);

        $this->manager()->activate($theme);

        $this->assertSame('red', config('blog.color'));
    }

    public function test_activate_registers_theme_translations(): void
    {
        $theme = $this->makeTheme('Blog', lang: ['en' => ['hello' => 'Hi']]);

        $this->manager()->activate($theme);

        $this->assertSame('Hi', trans('blog::messages.hello'));
    }

    public function test_activate_registers_theme_routes(): void
    {
        $theme = $this->makeTheme('Blog', routes: <<<'PHP'
        <?php

        use Illuminate\Support\Facades\Route;

        Route::get('/theme-probe', fn () => 'ok')->name('theme.probe');
        PHP);

        $this->manager()->activate($theme);

        $this->get('/theme-probe')->assertOk()->assertSee('ok');
    }

    public function test_make_command_scaffolds_and_enables_theme(): void
    {
        $this->artisan('theme:make', ['name' => 'Blog'])->assertSuccessful();

        $directory = $this->themesPath.'/blog';

        $this->assertFileExists($directory.'/theme.json');
        $this->assertFileExists($directory.'/composer.json');
        $this->assertFileExists($directory.'/package.json');
        $this->assertFileExists($directory.'/vite.config.js');
        $this->assertFileExists($directory.'/app/Providers/ThemeServiceProvider.php');
        $this->assertFileExists($directory.'/resources/views/theme.blade.php');
        $this->assertFileExists($directory.'/resources/views/pages/home.blade.php');
        $this->assertFileExists($directory.'/resources/assets/js/app.js');
        $this->assertFileExists($directory.'/config/config.php');
        $this->assertFileExists($directory.'/routes/web.php');
        $this->assertFileExists($directory.'/resources/assets/css/app.css');
        $this->assertFileDoesNotExist($directory.'/tsconfig.json');
        $this->assertFileDoesNotExist($directory.'/resources/views/app.tsx');
        $this->assertFileDoesNotExist($directory.'/resources/views/ssr.tsx');
        $this->assertFileDoesNotExist($directory.'/resources/views/pages/Home.tsx');
        $this->assertFileDoesNotExist($directory.'/resources/views/welcome.blade.php');

        $manifest = json_decode($this->files->get($directory.'/theme.json'), true);
        $this->assertArrayNotHasKey('ssr', $manifest);

        $this->assertTrue($this->repository()->findOrFail('Blog')->isEnabled());
    }

    public function test_make_command_does_not_overwrite_without_force(): void
    {
        $this->artisan('theme:make', ['name' => 'Blog'])->assertSuccessful();
        $this->artisan('theme:make', ['name' => 'Blog'])->assertFailed();
    }

    public function test_made_theme_renders_its_home_page(): void
    {
        $this->artisan('theme:make', ['name' => 'Blog'])->assertSuccessful();

        $this->manager()->activate($this->repository()->findOrFail('Blog'));

        $this->get('/')
            ->assertOk()
            ->assertSee('Blog theme is ready');
    }

    public function test_theme_pages_ignore_the_application_vite_dev_server(): void
    {
        (new Filesystem)->ensureDirectoryExists($this->assetsPath);

        $this->artisan('theme:make', ['name' => 'ProbeTheme'])->assertSuccessful();
        $this->manager()->activate($this->repository()->findOrFail('ProbeTheme'));

        $appHot = $this->assetsPath.'/app-hot';
        (new Filesystem)->put($appHot, 'http://app-dev.test:5173');
        Vite::useHotFile($appHot);

        $this->get('/')
            ->assertOk()
            ->assertSee('ProbeTheme theme is ready')
            ->assertDontSee('app-dev.test', false);
    }

    public function test_theme_pages_use_their_own_dev_server_hot_file(): void
    {
        (new Filesystem)->ensureDirectoryExists($this->assetsPath);

        $this->artisan('theme:make', ['name' => 'ProbeTheme'])->assertSuccessful();
        $this->manager()->activate($this->repository()->findOrFail('ProbeTheme'));

        $appHot = $this->assetsPath.'/app-hot';
        (new Filesystem)->put($appHot, 'http://app-dev.test:5173');
        Vite::useHotFile($appHot);

        $themeHot = $this->assetsPath.'/probe-theme/hot';
        (new Filesystem)->ensureDirectoryExists(dirname($themeHot));
        (new Filesystem)->put($themeHot, 'http://theme-dev.test:5174');

        $this->get('/')
            ->assertOk()
            ->assertSee('theme-dev.test', false)
            ->assertDontSee('app-dev.test', false);
    }

    public function test_theme_pages_prefer_the_built_manifest_when_the_application_dev_server_is_running(): void
    {
        $previousAssets = config('themes.paths.assets');
        $publicThemeAssets = public_path('themes/probe-theme');

        try {
            (new Filesystem)->ensureDirectoryExists($this->assetsPath);
            config(['themes.paths.assets' => public_path('themes')]);

            $this->artisan('theme:make', ['name' => 'ProbeTheme'])->assertSuccessful();
            $this->manager()->activate($this->repository()->findOrFail('ProbeTheme'));

            (new Filesystem)->ensureDirectoryExists($publicThemeAssets.'/assets');
            (new Filesystem)->put($publicThemeAssets.'/assets/app.js', '// built bundle');
            (new Filesystem)->put($publicThemeAssets.'/manifest.json', json_encode([
                'resources/assets/js/app.js' => [
                    'file' => 'assets/app.js',
                    'src' => 'resources/assets/js/app.js',
                    'isEntry' => true,
                ],
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

            $appHot = $this->assetsPath.'/app-hot';
            (new Filesystem)->put($appHot, 'http://app-dev.test:5173');
            Vite::useHotFile($appHot);

            $this->get('/')
                ->assertOk()
                ->assertSee('themes/probe-theme/assets/app.js', false)
                ->assertDontSee('app-dev.test', false);
        } finally {
            (new Filesystem)->deleteDirectory($publicThemeAssets);
            config(['themes.paths.assets' => $previousAssets]);
        }
    }

    public function test_make_command_rejects_unsafe_name(): void
    {
        $this->artisan('theme:make', ['name' => '../evil'])->assertFailed();

        $this->assertSame([], $this->repository()->all());
        $this->assertFileDoesNotExist($this->themesPath.'/../evil/theme.json');
    }

    public function test_make_command_accepts_human_readable_name(): void
    {
        $this->artisan('theme:make', ['name' => 'My Theme'])->assertSuccessful();

        $this->assertFileExists($this->themesPath.'/my-theme/theme.json');
        $this->assertTrue($this->repository()->findOrFail('MyTheme')->isEnabled());
    }

    public function test_enable_and_disable_commands_toggle_status(): void
    {
        $this->makeTheme('Blog', enabled: false);

        $this->artisan('theme:enable', ['theme' => 'Blog'])->assertSuccessful();
        $this->assertTrue($this->repository()->findOrFail('Blog')->isEnabled());

        $this->artisan('theme:disable', ['theme' => 'Blog'])->assertSuccessful();
        $this->assertTrue($this->repository()->findOrFail('Blog')->isDisabled());
    }

    public function test_enable_command_fails_for_unknown_theme(): void
    {
        $this->artisan('theme:enable', ['theme' => 'Missing'])->assertFailed();
    }

    public function test_list_command_reports_themes(): void
    {
        $this->makeTheme('Alpha');
        $this->makeTheme('Beta', enabled: false);

        $this->artisan('theme:list')
            ->expectsOutputToContain('Alpha')
            ->expectsOutputToContain('Beta')
            ->assertSuccessful();
    }

    public function test_publish_command_copies_assets(): void
    {
        $this->makeTheme('Blog', assets: ['css/theme.css' => 'body{}']);

        $this->artisan('theme:publish', ['theme' => 'Blog'])->assertSuccessful();

        $this->assertFileExists($this->assetsPath.'/blog/css/theme.css');
    }
}
