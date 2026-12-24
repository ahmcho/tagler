<?php

namespace Tagler\Modules\Settings\Providers;

use Illuminate\Support\Facades\URL;
use Tagler\Crud\Providers\ModuleServiceProvider;
use Tagler\Modules\Auth\Support\AbilityRegistry;
use Tagler\Modules\Auth\Support\PermissionRegistry;
use Tagler\Modules\Settings\Console\Commands\SyncSettingsCommand;
use Tagler\Modules\Settings\Models\Setting;
use Tagler\Modules\Settings\Repositories\Contracts\SettingRepositoryContract;
use Tagler\Modules\Settings\Repositories\SettingRepository;
use Tagler\Modules\Settings\Services\Contracts\SettingServiceContract;
use Tagler\Modules\Settings\Services\SettingService;
use Tagler\Modules\Settings\Support\BackendPath;

class SettingsServiceProvider extends ModuleServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    protected array $repositories = [
        SettingRepositoryContract::class => SettingRepository::class,
    ];

    /**
     * @var array<class-string, class-string>
     */
    protected array $services = [
        SettingServiceContract::class => SettingService::class,
    ];

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');

        URL::formatPathUsing(BackendPath::toPublic(...));

        $this->registerPermissions();
        $this->registerAbilities();

        $this->commands([SyncSettingsCommand::class]);
    }

    /**
     * The permissions this module declares. The Auth seeder creates them.
     */
    private function registerPermissions(): void
    {
        app(PermissionRegistry::class)->register([
            ['name' => 'settings.index', 'description' => 'permissions.descriptions.settings_index'],
            ['name' => 'settings.update', 'description' => 'permissions.descriptions.settings_update'],
        ]);
    }

    /**
     * Class-level abilities for the Inertia `can` prop.
     */
    private function registerAbilities(): void
    {
        app(AbilityRegistry::class)->register([
            'settings.index' => [Setting::class, 'viewAny'],
            'settings.update' => [Setting::class, 'update'],
        ]);
    }
}
