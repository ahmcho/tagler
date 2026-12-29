<?php

namespace Tagler\Modules\Notifications\Providers;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\Eloquent\Relations\Relation;
use Tagler\Crud\Providers\ModuleServiceProvider;
use Tagler\Modules\Auth\Support\AbilityRegistry;
use Tagler\Modules\Auth\Support\PermissionRegistry;
use Tagler\Modules\Notifications\Console\Commands\PurgeSubscribers;
use Tagler\Modules\Notifications\Models\Subscriber;
use Tagler\Modules\Notifications\Repositories\Contracts\SubscriberRepositoryContract;
use Tagler\Modules\Notifications\Repositories\SubscriberRepository;
use Tagler\Modules\Notifications\Services\Contracts\SubscriberServiceContract;
use Tagler\Modules\Notifications\Services\SubscriberService;

/**
 * The subscribers of the site, and the messages that an admin sends to them.
 */
class NotificationsServiceProvider extends ModuleServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    protected array $repositories = [
        SubscriberRepositoryContract::class => SubscriberRepository::class,
    ];

    /**
     * @var array<class-string, class-string>
     */
    protected array $services = [
        SubscriberServiceContract::class => SubscriberService::class,
    ];

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
        $this->mergeConfigFrom(__DIR__.'/../config/notifications.php', 'modules.notifications');

        Relation::morphMap(['subscriber' => Subscriber::class]);

        $this->registerPermissions();
        $this->registerAbilities();
        $this->registerConsole();
    }

    private function registerConsole(): void
    {
        $this->commands([PurgeSubscribers::class]);

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->command(PurgeSubscribers::class)->daily()->withoutOverlapping();
        });
    }

    private function registerPermissions(): void
    {
        app(PermissionRegistry::class)->register([
            ['name' => 'subscribers.index', 'description' => 'permissions.descriptions.subscribers_index'],
            ['name' => 'subscribers.store', 'description' => 'permissions.descriptions.subscribers_store'],
            ['name' => 'subscribers.update', 'description' => 'permissions.descriptions.subscribers_update'],
            ['name' => 'subscribers.destroy', 'description' => 'permissions.descriptions.subscribers_destroy'],
        ]);
    }

    /**
     * Only class-level checks belong here. Row-level checks reach the frontend through each resource's `can` object.
     */
    private function registerAbilities(): void
    {
        app(AbilityRegistry::class)->register([
            'subscribers.index' => [Subscriber::class, 'viewAny'],
            'subscribers.store' => [Subscriber::class, 'create'],
        ]);
    }
}
