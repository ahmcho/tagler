<?php

use Tagler\Modules\Auth\Models\ActivityLog;
use Tagler\Modules\Theme\Contracts\ThemeServiceContract;
use Tagler\Modules\Theme\Models\Theme;
use Tagler\Modules\Theme\Models\ThemeSourceRevision;
use Tests\Support\ThemeFixtures;

afterEach(function (): void {
    if (isset($this->themeRoot)) {
        ThemeFixtures::remove($this->themeRoot);
    }
});

test('the install command loads the bundled package into the database', function (): void {
    $this->artisan('tagler:theme:install', ['slug' => 'default'])
        ->expectsOutputToContain('Default Theme')
        ->assertSuccessful();

    $theme = Theme::query()->where('slug', 'default')->sole();

    expect($theme->sources()->pluck('name')->all())->toContain('default', 'home', '404', 'css/theme.css')
        ->and(array_column($theme->settings_schema, 'key'))->toBe(['primary_color', 'text_color', 'font'])
        ->and(ThemeSourceRevision::query()->count())->toBe($theme->sources()->count());
});

test('installing the same package again writes no new revisions and keeps saved settings', function (): void {
    $this->artisan('tagler:theme:install', ['slug' => 'default']);
    Theme::query()->where('slug', 'default')->update(['settings_values' => ['font' => 'serif']]);
    $revisions = ThemeSourceRevision::query()->count();

    $this->artisan('tagler:theme:install', ['slug' => 'default'])->assertSuccessful();

    expect(ThemeSourceRevision::query()->count())->toBe($revisions)
        ->and(Theme::query()->where('slug', 'default')->value('settings_values'))->toBe(['font' => 'serif'])
        ->and(ActivityLog::query()->where('event', 'imported')->count())->toBe(2);
});

test('the install command fails for a folder that does not exist', function (): void {
    $this->artisan('tagler:theme:install', ['slug' => 'no-such-theme'])
        ->assertFailed();

    expect(Theme::query()->count())->toBe(0);
});

test('the install command fails for an invalid package and installs nothing', function (): void {
    $root = $this->themeRoot = ThemeFixtures::root();
    ThemeFixtures::write($root, 'broken', ThemeFixtures::manifest('broken', ['name' => '']));
    config(['modules.theme.path' => $root]);

    $this->artisan('tagler:theme:install', ['slug' => 'broken'])
        ->assertFailed();

    expect(Theme::query()->count())->toBe(0);
});

test('the list command shows every installed theme and marks the active one', function (): void {
    ThemeFixtures::installDefault();
    app(ThemeServiceContract::class)->activate('default');

    $this->artisan('tagler:theme:list')
        ->expectsOutputToContain('default')
        ->assertSuccessful();
});

test('the activate command makes the theme active', function (): void {
    ThemeFixtures::installDefault();

    $this->artisan('tagler:theme:activate', ['slug' => 'default'])
        ->assertSuccessful();

    expect(app(ThemeServiceContract::class)->activeTheme()?->slug)->toBe('default');
});

test('the activate command fails for an unknown theme', function (): void {
    $this->artisan('tagler:theme:activate', ['slug' => 'no-such-theme'])
        ->assertFailed();
});

test('the clear cache command runs', function (): void {
    $this->artisan('tagler:theme:clear-cache')
        ->assertSuccessful();
});
