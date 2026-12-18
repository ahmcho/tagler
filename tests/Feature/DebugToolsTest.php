<?php

use App\Providers\AppServiceProvider;
use Fruitcake\LaravelDebugbar\ServiceProvider as DebugbarServiceProvider;
use Laravel\Telescope\TelescopeServiceProvider;

it('registers debugbar and telescope only in the local environment', function (string $environment, bool $isRegistered): void {
    app()->detectEnvironment(fn (): string => $environment);

    app()->register(AppServiceProvider::class, force: true);

    expect(app()->providerIsLoaded(DebugbarServiceProvider::class))->toBe($isRegistered)
        ->and(app()->providerIsLoaded(TelescopeServiceProvider::class))->toBe($isRegistered);
})->with([
    'production' => ['production', false],
    'testing' => ['testing', false],
    'local' => ['local', true],
]);
