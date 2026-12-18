<?php

use Tagler\Modules\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use Tagler\Modules\Auth\Models\Permission;
use Tagler\Modules\Auth\Models\Role;
use Tagler\Modules\Theme\Contracts\ThemeRegistryContract;
use Tagler\Modules\Theme\Database\Seeders\ThemeSeeder;
use Tagler\Modules\Theme\Models\Theme;
use Tests\Support\ThemeFixtures;

test('the seeder creates the theme permissions and gives them to the Admin role', function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);

    $names = ['themes.layouts', 'themes.partials', 'themes.templates', 'themes.content', 'themes.assets', 'themes.import', 'themes.export', 'themes.duplicate', 'themes.delete'];
    $admin = Role::query()->where('name', config('modules.auth.admin_role_name'))->firstOrFail();

    expect(Permission::query()->whereIn('name', $names)->count())->toBe(count($names))
        ->and(Permission::query()->where('name', 'themes.partials')->value('description'))->toBe('permissions.descriptions.themes_partials')
        ->and($admin->getAllPermissions()->pluck('name')->intersect($names)->count())->toBe(count($names));
});

test('the theme seeder installs and activates the default theme', function (): void {
    $this->seed(ThemeSeeder::class);

    expect(Theme::query()->where('is_active', true)->value('slug'))->toBe('default');
});

test('the theme seeder keeps another active theme active', function (): void {
    Theme::factory()->create(['slug' => 'custom', 'is_active' => true]);

    $this->seed(ThemeSeeder::class);

    expect(Theme::query()->where('is_active', true)->value('slug'))->toBe('custom');
});

test('the theme seeder keeps edits to an installed default theme', function (): void {
    $theme = ThemeFixtures::installDefault();
    $theme->sources()->where('name', 'home')->update(['body' => 'edited']);
    app(ThemeRegistryContract::class)->forget();

    $this->seed(ThemeSeeder::class);

    expect($theme->sources()->where('name', 'home')->value('body'))->toBe('edited');
});
