<?php

namespace Tagler\Modules\Pages\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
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
        RateLimiter::for('page-code', fn (Request $request): Limit => Limit::perMinute((int) config('modules.pages.code.handler_rate_limit'))->by($request->ip().'|'.$request->path()));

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
            ['name' => 'pages.index', 'description' => 'permissions.descriptions.pages_index'],
            ['name' => 'pages.store', 'description' => 'permissions.descriptions.pages_store'],
            ['name' => 'pages.update', 'description' => 'permissions.descriptions.pages_update'],
            ['name' => 'pages.destroy', 'description' => 'permissions.descriptions.pages_destroy'],
            ['name' => 'pages.publish', 'description' => 'permissions.descriptions.pages_publish'],
            ['name' => 'pages.homepage', 'description' => 'permissions.descriptions.pages_homepage'],
            ['name' => 'pages.clear-cache', 'description' => 'permissions.descriptions.pages_clear_cache'],
            ['name' => 'pages.code', 'description' => 'permissions.descriptions.pages_code'],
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
