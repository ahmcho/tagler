<?php

use App\Models\User;
use App\Modules\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use App\Modules\Auth\Models\Role;
use App\Modules\Theme\Contracts\ThemeRegistryContract;
use App\Modules\Theme\Contracts\ThemeServiceContract;
use App\Modules\Theme\Models\Theme;
use App\Modules\Theme\Models\ThemeHistory;
use App\Modules\Theme\Support\ThemeSettings;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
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

    expect(Theme::query()->where('slug', 'default')->first()->settings)
        ->toMatchArray(['primary_color' => '#112233', 'font' => 'serif']);

    expect(ThemeHistory::query()->where('theme_slug', 'default')->latest('id')->first())
        ->action->value->toBe('settings_updated')
        ->user_id->toBe($user->id);

    $this->get('/'.config('app.locale'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('theme.tokens.--theme-primary-color', '#112233')
            ->where('theme.tokens.--theme-font', 'Georgia, serif'));
});

test('an invalid colour is rejected and nothing is stored', function (): void {
    $this->actingAs(settingsUser(['themes.update']))
        ->put(route('themes.settings.update', 'default'), [
            'values' => ['primary_color' => 'red', 'text_color' => '#101010', 'font' => 'serif'],
        ])
        ->assertSessionHasErrors(['values.primary_color']);

    expect(Theme::query()->where('slug', 'default')->first()->settings)->toBeNull();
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
    Theme::query()->where('slug', 'default')->update(['settings' => ['font' => 'removed-option']]);

    $this->get('/'.config('app.locale'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('theme.tokens.--theme-font', 'system-ui, sans-serif'));
});

test('a font default that the CMS does not provide is skipped', function (): void {
    $root = $this->themeRoot = ThemeFixtures::root();

    ThemeFixtures::write($root, 'bad-font', ThemeFixtures::manifest('bad-font', [
        'settings' => [
            'font' => ['type' => 'font', 'label' => 'Font', 'default' => 'comic-sans'],
        ],
    ]));

    config(['modules.theme.path' => $root]);
    app(ThemeRegistryContract::class)->forget();

    expect(app(ThemeRegistryContract::class)->all())->toBe([]);
});

test('a theme with a select default that is not an option is skipped', function (): void {
    $root = $this->themeRoot = ThemeFixtures::root();

    ThemeFixtures::write($root, 'bad-default', ThemeFixtures::manifest('bad-default', [
        'settings' => [
            'font' => ['type' => 'select', 'label' => 'Font', 'default' => 'missing', 'options' => ['system' => 'system-ui']],
        ],
    ]));

    config(['modules.theme.path' => $root]);
    app(ThemeRegistryContract::class)->forget();

    expect(app(ThemeRegistryContract::class)->all())->toBe([]);
});

test('a setting value with CSS characters outside the allowed set is not accepted by the schema', function (): void {
    $root = $this->themeRoot = ThemeFixtures::root();

    ThemeFixtures::write($root, 'css-injection', ThemeFixtures::manifest('css-injection', [
        'settings' => [
            'font' => ['type' => 'select', 'label' => 'Font', 'default' => 'a', 'options' => ['a' => 'red; background: url(x)']],
        ],
    ]));

    config(['modules.theme.path' => $root]);
    app(ThemeRegistryContract::class)->forget();

    expect(app(ThemeRegistryContract::class)->all())->toBe([]);
});

test('the token mapper turns a setting key into a CSS custom property', function (): void {
    $theme = app(ThemeRegistryContract::class)->find('default');

    expect(app(ThemeSettings::class)->tokens($theme, ['primary_color' => '#000000', 'text_color' => '#ffffff', 'font' => 'mono']))
        ->toBe([
            '--theme-primary-color' => '#000000',
            '--theme-text-color' => '#ffffff',
            '--theme-font' => 'ui-monospace, monospace',
        ]);
});
