<?php

namespace Tagler\Modules\Theme\Providers;

use App\Models\User;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Gate;
use Tagler\Crud\Providers\ModuleServiceProvider;
use Tagler\Modules\Auth\Support\AbilityRegistry;
use Tagler\Modules\Auth\Support\PermissionRegistry;
use Tagler\Modules\Theme\Console\Commands\ThemeActivateCommand;
use Tagler\Modules\Theme\Console\Commands\ThemeClearCacheCommand;
use Tagler\Modules\Theme\Console\Commands\ThemeInstallCommand;
use Tagler\Modules\Theme\Console\Commands\ThemeListCommand;
use Tagler\Modules\Theme\Contracts\ThemeRegistryContract;
use Tagler\Modules\Theme\Contracts\ThemeServiceContract;
use Tagler\Modules\Theme\Contracts\ThemeSourceServiceContract;
use Tagler\Modules\Theme\Enums\ThemeSourceTypeEnum;
use Tagler\Modules\Theme\Models\Theme;
use Tagler\Modules\Theme\Repositories\Contracts\ThemeRepositoryContract;
use Tagler\Modules\Theme\Repositories\Contracts\ThemeRevisionRepositoryContract;
use Tagler\Modules\Theme\Repositories\Contracts\ThemeSourceRepositoryContract;
use Tagler\Modules\Theme\Repositories\Contracts\ThemeSourceRevisionRepositoryContract;
use Tagler\Modules\Theme\Repositories\ThemeRepository;
use Tagler\Modules\Theme\Repositories\ThemeRevisionRepository;
use Tagler\Modules\Theme\Repositories\ThemeSourceRepository;
use Tagler\Modules\Theme\Repositories\ThemeSourceRevisionRepository;
use Tagler\Modules\Theme\Services\ThemeService;
use Tagler\Modules\Theme\Services\ThemeSourceService;
use Tagler\Modules\Theme\Support\ThemeAudit;
use Tagler\Modules\Theme\Support\ThemePackageReader;
use Tagler\Modules\Theme\Support\ThemeRegistry;
use Tagler\Modules\Theme\Support\ThemeSettings;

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
            'themes.delete' => 'themes.delete',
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
            ['name' => 'themes.index', 'description' => 'permissions.descriptions.themes_index'],
            ['name' => 'themes.activate', 'description' => 'permissions.descriptions.themes_activate'],
            ['name' => 'themes.update', 'description' => 'permissions.descriptions.themes_update'],
            ['name' => 'themes.layouts', 'description' => 'permissions.descriptions.themes_layouts'],
            ['name' => 'themes.partials', 'description' => 'permissions.descriptions.themes_partials'],
            ['name' => 'themes.templates', 'description' => 'permissions.descriptions.themes_templates'],
            ['name' => 'themes.content', 'description' => 'permissions.descriptions.themes_content'],
            ['name' => 'themes.assets', 'description' => 'permissions.descriptions.themes_assets'],
            ['name' => 'themes.import', 'description' => 'permissions.descriptions.themes_import'],
            ['name' => 'themes.export', 'description' => 'permissions.descriptions.themes_export'],
            ['name' => 'themes.duplicate', 'description' => 'permissions.descriptions.themes_duplicate'],
            ['name' => 'themes.delete', 'description' => 'permissions.descriptions.themes_delete'],
        ]);
    }
}
