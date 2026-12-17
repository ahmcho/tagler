<?php

namespace Tagler\Modules\Translation\Providers;

use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Laravel\Octane\Events\RequestReceived;
use Tagler\Crud\Providers\ModuleServiceProvider;
use Tagler\Modules\Auth\Support\AbilityRegistry;
use Tagler\Modules\Translation\Console\Commands\SyncFileTranslationsToDatabase;
use Tagler\Modules\Translation\Models\Translation;
use Tagler\Modules\Translation\Observers\TranslationObserver;
use Tagler\Modules\Translation\Repositories\Contracts\TranslationRepositoryContract;
use Tagler\Modules\Translation\Repositories\TranslationRepository;
use Tagler\Modules\Translation\Services\Contracts\TranslationServiceContract;
use Tagler\Modules\Translation\Services\TranslationService;
use Tagler\Modules\Translation\Support\CachingTranslationLoader;
use Tagler\Modules\Translation\Support\DatabaseTranslationLoader;

class TranslationServiceProvider extends ModuleServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    protected array $repositories = [
        TranslationRepositoryContract::class => TranslationRepository::class,
    ];

    /**
     * @var array<class-string, class-string>
     */
    protected array $services = [
        TranslationServiceContract::class => TranslationService::class,
    ];

    /**
     * Runs in boot() so it wraps the 'translation.loader' binding that
     * Laravel's own translation provider registers during register().
     */
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');

        $this->app->extend('translation.loader', fn ($fileLoader, Application $app) => new CachingTranslationLoader(
            new DatabaseTranslationLoader($fileLoader, $app['db']),
            $app,
        ));

        Translation::observe(TranslationObserver::class);

        Event::listen(RequestReceived::class, fn () => $this->refreshLoadedTranslations());
        Queue::before(fn () => $this->refreshLoadedTranslations());

        $this->commands([SyncFileTranslationsToDatabase::class]);

        $this->registerAbilities();
    }

    /**
     * Class-level abilities for the Inertia `can` prop.
     */
    private function registerAbilities(): void
    {
        app(AbilityRegistry::class)->register([
            'translations.index' => 'translations.index',
        ]);
    }

    private function refreshLoadedTranslations(): void
    {
        $loader = app('translator')->getLoader();

        if ($loader instanceof CachingTranslationLoader) {
            $loader->refreshIfChanged();
        }
    }
}
