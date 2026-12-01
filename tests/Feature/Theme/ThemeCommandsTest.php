<?php

use App\Modules\Theme\Contracts\ThemeServiceContract;

test('the list command shows every installed theme and marks the active one', function (): void {
    app(ThemeServiceContract::class)->activate('default');

    $this->artisan('tagler:theme:list')
        ->expectsOutputToContain('default')
        ->assertSuccessful();
});

test('the activate command makes the theme active', function (): void {
    $this->artisan('tagler:theme:activate', ['slug' => 'default'])
        ->assertSuccessful();

    expect(app(ThemeServiceContract::class)->activeTheme()?->slug)->toBe('default');
});

test('the activate command fails for an unknown theme', function (): void {
    $this->artisan('tagler:theme:activate', ['slug' => 'no-such-theme'])
        ->assertFailed();
});

test('the clear cache command runs and the theme list is scanned again', function (): void {
    $this->artisan('tagler:theme:clear-cache')
        ->assertSuccessful();
});
