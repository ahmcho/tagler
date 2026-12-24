<?php

namespace App\Providers;

use App\Contracts\ModuleRepositoryContract;
use App\Contracts\ModuleServiceContract;
use App\Contracts\SetupServiceContract;
use App\Enums\ModuleEnum;
use App\Repositories\ModuleRepository;
use App\Services\ModuleService;
use App\Services\SetupService;
use Carbon\CarbonImmutable;
use Fruitcake\LaravelDebugbar\ServiceProvider as DebugbarServiceProvider;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Inertia\ExceptionResponse;
use Inertia\Inertia;
use Laravel\Telescope\TelescopeServiceProvider as TelescopeCoreServiceProvider;
use Tagler\Crud\Providers\ModuleServiceProvider;

class AppServiceProvider extends ModuleServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    protected array $repositories = [
        ModuleRepositoryContract::class => ModuleRepository::class,
    ];

    /**
     * @var array<class-string, class-string>
     */
    protected array $services = [
        ModuleServiceContract::class => ModuleService::class,
        SetupServiceContract::class => SetupService::class,
    ];

    /**
     * Register any application services.
     */
    public function register(): void
    {
        parent::register();

        $this->mergeModuleConfigs();
        $this->registerLocalDebugTools();
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureErrorPages();
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }

    /**
     * Load the title and the description of each module, read with `config('modules.{module}.module')`.
     */
    protected function mergeModuleConfigs(): void
    {
        foreach (ModuleEnum::cases() as $module) {
            $this->mergeConfigFrom(base_path("src/Modules/{$module->name}/config/module.php"), "modules.{$module->value}.module");
        }
    }

    /**
     * Register Debugbar and Telescope in the local environment only.
     *
     * Both packages are excluded from auto-discovery in composer.json, and the
     * Docker image installs dev packages, so this check keeps them out of production.
     */
    protected function registerLocalDebugTools(): void
    {
        if (! $this->app->environment('local')) {
            return;
        }

        $this->app->register(DebugbarServiceProvider::class);
        $this->app->register(TelescopeCoreServiceProvider::class);
        $this->app->register(TelescopeServiceProvider::class);
    }

    /**
     * Render HTTP error pages through Inertia for browser requests.
     *
     * Server errors keep Laravel's debug page when APP_DEBUG is on. A policy denial sends its translated message, so
     * the page can say why, for example that a module is off.
     */
    protected function configureErrorPages(): void
    {
        Inertia::handleExceptionsUsing(function (ExceptionResponse $response): ?ExceptionResponse {
            $status = $response->statusCode();

            if ($status < 400 || $response->request->expectsJson()) {
                return null;
            }

            if ($status >= 500 && config('app.debug')) {
                return null;
            }

            $denial = $response->exception->getPrevious();

            return $response->render('errors/error', [
                'status' => $status,
                'message' => $denial instanceof AuthorizationException ? optional($denial->response())->message() : null,
            ])->withSharedData();
        });
    }
}
