<?php

namespace App\Modules\Theme\Providers;

use App\Models\User;
use App\Modules\Auth\Support\AbilityRegistry;
use App\Modules\Auth\Support\PermissionRegistry;
use App\Modules\Theme\Console\Commands\ThemeActivateCommand;
use App\Modules\Theme\Console\Commands\ThemeClearCacheCommand;
use App\Modules\Theme\Console\Commands\ThemeInstallCommand;
use App\Modules\Theme\Console\Commands\ThemeListCommand;
use App\Modules\Theme\Contracts\ThemeRegistryContract;
use App\Modules\Theme\Contracts\ThemeServiceContract;
use App\Modules\Theme\Contracts\ThemeSourceServiceContract;
use App\Modules\Theme\Enums\ThemeSourceTypeEnum;
use App\Modules\Theme\Models\Theme;
use App\Modules\Theme\Repositories\Contracts\ThemeRepositoryContract;
use App\Modules\Theme\Repositories\Contracts\ThemeRevisionRepositoryContract;
use App\Modules\Theme\Repositories\Contracts\ThemeSourceRepositoryContract;
use App\Modules\Theme\Repositories\Contracts\ThemeSourceRevisionRepositoryContract;
use App\Modules\Theme\Repositories\ThemeRepository;
use App\Modules\Theme\Repositories\ThemeRevisionRepository;
use App\Modules\Theme\Repositories\ThemeSourceRepository;
use App\Modules\Theme\Repositories\ThemeSourceRevisionRepository;
use App\Modules\Theme\Services\ThemeService;
use App\Modules\Theme\Services\ThemeSourceService;
use App\Modules\Theme\Support\ThemeAudit;
use App\Modules\Theme\Support\ThemePackageReader;
use App\Modules\Theme\Support\ThemeRegistry;
use App\Modules\Theme\Support\ThemeSettings;
use Crud\Providers\ModuleServiceProvider;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Gate;

class ThemeServiceProvider extends ModuleServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    protected array $repositories = [
        ThemeRepositoryContract::class => ThemeRepository::class,
        ThemeRevisionRepositoryContract::class => ThemeRevisionRepository::class,
        ThemeSourceRepositoryContract::class => ThemeSourceRepository::class,
        ThemeSourceRevisionRepositoryContract::class => ThemeSourceRevisionRepository::class,
    ];

    /**
     * @var array<class-string, class-string>
     */
    protected array $services = [
        ThemeServiceContract::class => ThemeService::class,
        ThemeSourceServiceContract::class => ThemeSourceService::class,
    ];

    public function register(): void
    {
        parent::register();

        $this->app->singleton(ThemePackageReader::class);
        $this->app->singleton(ThemeAudit::class);
        $this->app->singleton(ThemeSettings::class);
        $this->app->singleton(ThemeRegistryContract::class, ThemeRegistry::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
        $this->mergeConfigFrom(__DIR__.'/../config/theme.php', 'modules.theme');

        Relation::morphMap(['theme' => Theme::class]);

        $this->registerPermissions();
        $this->registerAbilities();
        $this->registerGates();
        $this->registerConsole();
    }

    private function registerConsole(): void
    {
        $this->commands([
            ThemeInstallCommand::class,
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
            'themes.layouts' => 'themes.layouts',
            'themes.partials' => 'themes.partials',
            'themes.templates' => 'themes.templates',
            'themes.content' => 'themes.content',
            'themes.assets' => 'themes.assets',
            'themes.import' => 'themes.import',
            'themes.export' => 'themes.export',
            'themes.duplicate' => 'themes.duplicate',
        ]);
    }

    /**
     * `themes.sources` gets the route's source type and checks that type's own permission, so one set of editor
     * routes serves every type.
     */
    private function registerGates(): void
    {
        Gate::define('themes.sources', fn (User $user, string $type): bool => $user->can(ThemeSourceTypeEnum::from($type)->permission()));
    }

    private function registerPermissions(): void
    {
        app(PermissionRegistry::class)->register([
            ['name' => 'themes.index', 'description' => 'View the theme list and preview themes'],
            ['name' => 'themes.activate', 'description' => 'Activate a theme'],
            ['name' => 'themes.update', 'description' => 'Change theme settings'],
            ['name' => 'themes.layouts', 'description' => 'Edit and delete theme layouts'],
            ['name' => 'themes.partials', 'description' => 'Edit and delete theme partials'],
            ['name' => 'themes.templates', 'description' => 'Edit and delete theme templates'],
            ['name' => 'themes.content', 'description' => 'Edit and delete theme content blocks'],
            ['name' => 'themes.assets', 'description' => 'Edit and delete theme CSS and JS assets'],
            ['name' => 'themes.import', 'description' => 'Import a theme package'],
            ['name' => 'themes.export', 'description' => 'Export a theme package'],
            ['name' => 'themes.duplicate', 'description' => 'Duplicate a theme'],
        ]);
    }
}
