<?php

use App\Models\User;
use App\Modules\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use App\Modules\Theme\Contracts\ThemeRegistryContract;
use App\Modules\Theme\Contracts\ThemeServiceContract;
use App\Modules\Theme\Models\Theme;
use App\Modules\Theme\Models\ThemeHistory;
use Tests\Support\ThemeFixtures;

beforeEach(function (): void {
    (new RolesAndPermissionsSeeder)->run();
});

afterEach(function (): void {
    if (isset($this->themeRoot)) {
        ThemeFixtures::remove($this->themeRoot);
        config(['modules.theme.path' => app_path('Modules/Theme/themes')]);
        app(ThemeRegistryContract::class)->forget();
    }
});

test('a scan records each new theme as installed, with no user', function (): void {
    app(ThemeRegistryContract::class)->forget();
    app(ThemeRegistryContract::class)->all();

    expect(Theme::query()->where('slug', 'default')->first())
        ->name->toBe('Default Theme')
        ->version->toBe('1.0.0');

    expect(ThemeHistory::query()->where('theme_slug', 'default')->first())
        ->action->value->toBe('installed')
        ->user_id->toBeNull();
});

test('a version change on disk records an update and keeps the saved settings', function (): void {
    $root = $this->themeRoot = ThemeFixtures::root();

    ThemeFixtures::write($root, 'versioned', ThemeFixtures::manifest('versioned', ['version' => '1.0.0']));
    config(['modules.theme.path' => $root]);
    app(ThemeRegistryContract::class)->forget();
    app(ThemeRegistryContract::class)->all();

    Theme::query()->where('slug', 'versioned')->update(['settings' => ['kept' => 'yes']]);

    file_put_contents($root.'/versioned/theme.json', json_encode(ThemeFixtures::manifest('versioned', ['version' => '1.1.0'])));
    app(ThemeRegistryContract::class)->forget();
    app(ThemeRegistryContract::class)->all();

    expect(ThemeHistory::query()->where('theme_slug', 'versioned')->orderBy('id')->pluck('action')->map->value->all())
        ->toBe(['installed', 'updated'])
        ->and(Theme::query()->where('slug', 'versioned')->first()->settings)->toBe(['kept' => 'yes']);
});

test('activating a theme records who activated it', function (): void {
    $user = User::factory()->create();

    app(ThemeServiceContract::class)->activate('default', $user->id);

    expect(ThemeHistory::query()->where('theme_slug', 'default')->latest('id')->first())
        ->action->value->toBe('activated')
        ->user_id->toBe($user->id);
});

test('the theme history lists the newest entries first', function (): void {
    app(ThemeServiceContract::class)->activate('default');
    app(ThemeServiceContract::class)->activate('default');

    $actions = app(ThemeServiceContract::class)->history('default')->map(fn (ThemeHistory $entry): string => $entry->action->value)->all();

    expect($actions)->toBe(['activated', 'activated', 'installed']);
});
