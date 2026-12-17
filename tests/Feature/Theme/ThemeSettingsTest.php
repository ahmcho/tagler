<?php

use App\Models\User;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tagler\Modules\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use Tagler\Modules\Auth\Models\ActivityLog;
use Tagler\Modules\Auth\Models\Role;
use Tagler\Modules\Theme\Contracts\ThemeRegistryContract;
use Tagler\Modules\Theme\Contracts\ThemeServiceContract;
use Tagler\Modules\Theme\Exceptions\InvalidThemeException;
use Tagler\Modules\Theme\Models\Theme;
use Tagler\Modules\Theme\Support\ThemePackageReader;
use Tagler\Modules\Theme\Support\ThemeSettings;
use Tests\Support\ThemeFixtures;

beforeEach(function (): void {
    (new RolesAndPermissionsSeeder)->run();
    ThemeFixtures::installDefault();
});

afterEach(function (): void {
    if (isset($this->themeRoot)) {
        ThemeFixtures::remove($this->themeRoot);
    }
});

/**
 * @param  list<string>  $permissions
 */
function settingsUser(array $permissions): User
{
    $role = Role::create(['name' => 'Settings '.Str::random(8), 'guard_name' => 'web']);
    $role->givePermissionTo($permissions);

    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}

test('the settings page needs the themes.update permission', function (): void {
    $this->actingAs(settingsUser(['themes.index']))
        ->get(route('themes.settings', 'default'))
        ->assertForbidden();
});

test('the settings page lists the fields with their default values', function (): void {
    $this->actingAs(settingsUser(['themes.update']))
        ->get(route('themes.settings', 'default'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('themes/settings')
            ->has('fields', 3)
            ->where('values.primary_color', '#2563eb')
            ->where('values.font', 'system')
            ->where('font_labels.serif', 'Serif'));
});

test('saving valid values stores them, applies them to the public page and records who saved them', function (): void {
    app(ThemeServiceContract::class)->activate('default');
    $user = settingsUser(['themes.update']);

    $this->actingAs($user)
        ->put(route('themes.settings.update', 'default'), [
            'values' => ['primary_color' => '#112233', 'text_color' => '#101010', 'font' => 'serif'],
        ])
        ->assertRedirect(route('themes.settings', 'default'))
        ->assertSessionHas('status', __('theme.messages.settings_saved'));

    expect(Theme::query()->where('slug', 'default')->first()->settings_values)
        ->toMatchArray(['primary_color' => '#112233', 'font' => 'serif']);

    expect(ActivityLog::query()->where('log_name', 'themes')->where('event', 'settings_updated')->sole())
        ->causer_id->toBe($user->id)
        ->subject_type->toBe('theme');

    $this->get('/'.config('app.locale'))
        ->assertSee('--theme-primary-color:#112233;', false)
        ->assertSee('--theme-font:Georgia, serif;', false);
});

test('an invalid colour is rejected and nothing is stored', function (): void {
    $this->actingAs(settingsUser(['themes.update']))
        ->put(route('themes.settings.update', 'default'), [
            'values' => ['primary_color' => 'red', 'text_color' => '#101010', 'font' => 'serif'],
        ])
        ->assertSessionHasErrors(['values.primary_color']);

    expect(Theme::query()->where('slug', 'default')->first()->settings_values)->toBeNull();
});

test('a select value that is not an option is rejected', function (): void {
    $this->actingAs(settingsUser(['themes.update']))
        ->put(route('themes.settings.update', 'default'), [
            'values' => ['primary_color' => '#112233', 'text_color' => '#101010', 'font' => 'Comic Sans'],
        ])
        ->assertSessionHasErrors(['values.font']);
});

test('a stored value that is no longer valid falls back to the default', function (): void {
    app(ThemeServiceContract::class)->activate('default');
    Theme::query()->where('slug', 'default')->update(['settings_values' => ['font' => 'removed-option']]);
    app(ThemeRegistryContract::class)->forget();

    $this->get('/'.config('app.locale'))
        ->assertSee('--theme-font:system-ui, sans-serif;', false);
});

test('a font default that the CMS does not provide is rejected', function (): void {
    $root = $this->themeRoot = ThemeFixtures::root();

    ThemeFixtures::write($root, 'bad-font', ThemeFixtures::manifest('bad-font', [
        'settings' => [
            'font' => ['type' => 'font', 'label' => 'Font', 'default' => 'comic-sans'],
        ],
    ]));

    app(ThemePackageReader::class)->read("{$root}/bad-font");
})->throws(InvalidThemeException::class);

test('a theme with a select default that is not an option is rejected', function (): void {
    $root = $this->themeRoot = ThemeFixtures::root();

    ThemeFixtures::write($root, 'bad-default', ThemeFixtures::manifest('bad-default', [
        'settings' => [
            'font' => ['type' => 'select', 'label' => 'Font', 'default' => 'missing', 'options' => ['system' => 'system-ui']],
        ],
    ]));

    app(ThemePackageReader::class)->read("{$root}/bad-default");
})->throws(InvalidThemeException::class);

test('a setting value with CSS characters outside the allowed set is rejected by the schema', function (): void {
    $root = $this->themeRoot = ThemeFixtures::root();

    ThemeFixtures::write($root, 'css-injection', ThemeFixtures::manifest('css-injection', [
        'settings' => [
            'font' => ['type' => 'select', 'label' => 'Font', 'default' => 'a', 'options' => ['a' => 'red; background: url(x)']],
        ],
    ]));

    app(ThemePackageReader::class)->read("{$root}/css-injection");
})->throws(InvalidThemeException::class);

test('the token mapper turns a setting key into a CSS custom property', function (): void {
    $theme = app(ThemeRegistryContract::class)->find('default');

    expect(app(ThemeSettings::class)->tokens($theme, ['primary_color' => '#000000', 'text_color' => '#ffffff', 'font' => 'mono']))
        ->toBe([
            '--theme-primary-color' => '#000000',
            '--theme-text-color' => '#ffffff',
            '--theme-font' => 'ui-monospace, monospace',
        ]);
});

test('saving the name and description needs the themes.update permission', function (): void {
    $this->actingAs(settingsUser(['themes.index']))
        ->put(route('themes.update', 'default'), ['name' => 'Renamed', 'description' => 'New text'])
        ->assertForbidden();
});

test('saving the name and description stores them and records who saved them', function (): void {
    $user = settingsUser(['themes.update']);

    $this->actingAs($user)
        ->put(route('themes.update', 'default'), ['name' => 'Renamed', 'description' => ''])
        ->assertRedirect(route('themes.settings', 'default'))
        ->assertSessionHasNoErrors();

    $theme = Theme::query()->where('slug', 'default')->first();

    expect($theme->name)->toBe('Renamed')
        ->and($theme->description)->toBeNull()
        ->and(app(ThemeRegistryContract::class)->find('default')->name)->toBe('Renamed')
        ->and(ActivityLog::query()->where('event', 'details_updated')->where('causer_id', $user->id)->exists())->toBeTrue();
});

test('the theme name is required', function (): void {
    $this->actingAs(settingsUser(['themes.update']))
        ->put(route('themes.update', 'default'), ['name' => '', 'description' => 'x'])
        ->assertSessionHasErrors(['name']);
});
