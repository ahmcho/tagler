<?php

namespace Tagler\Modules\Pages\Providers;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Event;
use Tagler\Crud\Providers\ModuleServiceProvider;
use Tagler\Modules\Auth\Support\AbilityRegistry;
use Tagler\Modules\Auth\Support\PermissionRegistry;
use Tagler\Modules\Meta\Events\SeoDefaultsChanged;
use Tagler\Modules\Pages\Console\Commands\PublishScheduledPages;
use Tagler\Modules\Pages\Models\Page;
use Tagler\Modules\Pages\Repositories\Contracts\PageRepositoryContract;
use Tagler\Modules\Pages\Repositories\Contracts\PageRevisionRepositoryContract;
use Tagler\Modules\Pages\Repositories\PageRepository;
use Tagler\Modules\Pages\Repositories\PageRevisionRepository;
use Tagler\Modules\Pages\Services\CachingPublicPageProps;
use Tagler\Modules\Pages\Services\Contracts\PageServiceContract;
use Tagler\Modules\Pages\Services\Contracts\PublicPagePropsContract;
use Tagler\Modules\Pages\Services\PageService;
use Tagler\Modules\Pages\Services\PublicPagePropsBuilder;
use Tagler\Modules\Pages\Support\PublicPageCache;

class PagesServiceProvider extends ModuleServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    protected array $repositories = [
        PageRepositoryContract::class => PageRepository::class,
        PageRevisionRepositoryContract::class => PageRevisionRepository::class,
    ];

    /**
     * @var array<class-string, class-string>
     */
    protected array $services = [
        PageServiceContract::class => PageService::class,
    ];

    public function register(): void
    {
        parent::register();

        $this->app->bind(PublicPagePropsContract::class, fn (Application $app): PublicPagePropsContract => new CachingPublicPageProps(
            new PublicPagePropsBuilder,
            $app->make(PublicPageCache::class),
        ));
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
        $this->mergeConfigFrom(__DIR__.'/../config/pages.php', 'modules.pages');

        Relation::morphMap(['page' => Page::class]);
        Event::listen(SeoDefaultsChanged::class, fn () => $this->app->make(PublicPageCache::class)->flushAll());

        $this->registerPermissions();
        $this->registerAbilities();
        $this->registerConsole();
    }

    private function registerConsole(): void
    {
        $this->commands([PublishScheduledPages::class]);

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->command(PublishScheduledPages::class)->everyMinute()->withoutOverlapping();
        });
    }

    private function registerPermissions(): void
    {
        app(PermissionRegistry::class)->register([
            ['name' => 'pages.index', 'description' => 'View the page list'],
            ['name' => 'pages.store', 'description' => 'Create pages'],
            ['name' => 'pages.update', 'description' => 'Edit pages'],
            ['name' => 'pages.destroy', 'description' => 'Delete pages'],
            ['name' => 'pages.publish', 'description' => 'Publish and unpublish pages'],
            ['name' => 'pages.homepage', 'description' => 'Assign the homepage'],
            ['name' => 'pages.clear-cache', 'description' => 'Clear the public page cache'],
        ]);
    }

    /**
     * Only class-level checks belong here. Row-level checks (update, delete, publish) reach the
     * frontend through each resource's `can` object.
     */
    private function registerAbilities(): void
    {
        app(AbilityRegistry::class)->register([
            'pages.index' => [Page::class, 'viewAny'],
            'pages.store' => [Page::class, 'create'],
            'pages.clear-cache' => 'pages.clear-cache',
        ]);
    }
}
