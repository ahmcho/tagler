<?php

namespace App\Modules\Theme\Providers;

use App\Modules\Auth\Support\AbilityRegistry;
use App\Modules\Auth\Support\PermissionRegistry;
use App\Modules\Theme\Console\Commands\ThemeActivateCommand;
use App\Modules\Theme\Console\Commands\ThemeClearCacheCommand;
use App\Modules\Theme\Console\Commands\ThemeListCommand;
use App\Modules\Theme\Contracts\ThemeRegistryContract;
use App\Modules\Theme\Contracts\ThemeServiceContract;
use App\Modules\Theme\Repositories\Contracts\ThemeHistoryRepositoryContract;
use App\Modules\Theme\Repositories\Contracts\ThemeRepositoryContract;
use App\Modules\Theme\Repositories\ThemeHistoryRepository;
use App\Modules\Theme\Repositories\ThemeRepository;
use App\Modules\Theme\Services\ThemeService;
use App\Modules\Theme\Support\ThemeManifestParser;
use App\Modules\Theme\Support\ThemeRegistry;
use App\Modules\Theme\Support\ThemeSettings;
use Crud\Providers\ModuleServiceProvider;

class ThemeServiceProvider extends ModuleServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    protected array $repositories = [
        ThemeRepositoryContract::class => ThemeRepository::class,
        ThemeHistoryRepositoryContract::class => ThemeHistoryRepository::class,
    ];

    /**
     * @var array<class-string, class-string>
     */
    protected array $services = [
        ThemeServiceContract::class => ThemeService::class,
    ];

    public function register(): void
    {
        parent::register();

        $this->app->singleton(ThemeManifestParser::class);
        $this->app->singleton(ThemeSettings::class);
        $this->app->singleton(ThemeRegistryContract::class, ThemeRegistry::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
        $this->mergeConfigFrom(__DIR__.'/../config/theme.php', 'modules.theme');

        $this->registerPermissions();
        $this->registerAbilities();
        $this->registerConsole();
    }

    private function registerConsole(): void
    {
        $this->commands([
            ThemeListCommand::class,
            ThemeActivateCommand::class,
            ThemeClearCacheCommand::class,
        ]);
    }

    /**
     * Class-level abilities reach the frontend as the shared `can` prop, so the theme list can show its actions.
     */
    private function registerAbilities(): void
    {
        app(AbilityRegistry::class)->register([
            'themes.index' => 'themes.index',
            'themes.activate' => 'themes.activate',
            'themes.update' => 'themes.update',
        ]);
    }

    private function registerPermissions(): void
    {
        app(PermissionRegistry::class)->register([
            ['name' => 'themes.index', 'description' => 'View the theme list and preview themes'],
            ['name' => 'themes.activate', 'description' => 'Activate a theme'],
            ['name' => 'themes.update', 'description' => 'Change theme settings'],
        ]);
    }
}
