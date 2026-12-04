<?php

namespace App\Providers;

use Carbon\CarbonImmutable;
use Fruitcake\LaravelDebugbar\ServiceProvider as DebugbarServiceProvider;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Inertia\ExceptionResponse;
use Inertia\Inertia;
use Laravel\Telescope\TelescopeServiceProvider as TelescopeCoreServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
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
     * Server errors keep Laravel's debug page when APP_DEBUG is on.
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

            return $response->render('errors/error', ['status' => $status])->withSharedData();
        });
    }
}
