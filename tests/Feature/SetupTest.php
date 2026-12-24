<?php

use App\Contracts\SetupServiceContract;
use App\Enums\CacheKeyEnum;
use App\Http\Middleware\RedirectToSetup;
use App\Models\Module;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Tagler\Modules\Auth\Models\Role;
use Tagler\Modules\Auth\Services\Contracts\UserServiceContract;
use Tagler\Modules\Settings\Enums\SettingKeyEnum;
use Tagler\Modules\Settings\Models\Setting;
use Tagler\Modules\Theme\Contracts\ThemeServiceContract;

beforeEach(fn () => $this->withMiddleware(RedirectToSetup::class));

/**
 * @param  array<string, mixed>  $changes
 * @return array<string, mixed>
 */
function setupForm(array $changes = [], array $settings = []): array
{
    return [
        'token' => app(SetupServiceContract::class)->token(),
        'name' => 'First Admin',
        'email' => 'first@example.com',
        'password' => 'Secret-pass-123',
        'password_confirmation' => 'Secret-pass-123',
        'settings' => [
            'app_name' => 'My Site',
            'backend_path' => 'office',
            'date_format' => SettingKeyEnum::DateFormat->defaultValue(),
            'datetime_format' => SettingKeyEnum::DateTimeFormat->defaultValue(),
            'time_format' => SettingKeyEnum::TimeFormat->defaultValue(),
            'timezone' => 'Asia/Baku',
            ...$settings,
        ],
        'modules' => ['blog' => '0'],
        ...$changes,
    ];
}

test('every page opens the setup screen while there is no user', function (string $path): void {
    $this->get($path)->assertRedirect('/admin/setup');
})->with(['/', '/en', '/en/blog', '/admin/login', '/admin/dashboard', '/no-such-page']);

test('the setup screen shows the general settings and the toggleable modules', function (): void {
    $this->get('/admin/setup')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
        ->component('setup')
        ->where('fields', fn ($fields): bool => $fields->pluck('key')->all() === [
            'app_name', 'app_logo', 'favicon', 'backend_path', 'date_format', 'datetime_format', 'time_format', 'timezone',
        ])
        ->has('modules', 1)
        ->has('translations')
        ->has('supportedLocales'));
});

test('a guest can switch the language of the setup screen', function (): void {
    $this->from('/admin/setup')->put('/admin/locale', ['locale' => 'az'])->assertRedirect('/admin/setup');
    $this->get('/admin/setup')->assertInertia(fn (AssertableInertia $page) => $page->where('locale', 'az'));
});

test('the check of the first step saves nothing', function (): void {
    $this->post('/admin/setup/check', setupForm())->assertRedirect('/admin/setup')->assertSessionHasNoErrors();
    $this->get('/')->assertRedirect('/admin/setup');

    expect(User::count())->toBe(0)->and(Setting::count())->toBe(0);
});

test('the setup saves everything, logs the admin in and closes itself', function (): void {
    Storage::fake('public');

    $this->post('/admin/setup', setupForm(settings: ['app_logo' => UploadedFile::fake()->image('logo.png', 300, 80)]))
        ->assertRedirect('/office/dashboard');

    $admin = User::sole();
    $this->assertAuthenticatedAs($admin);
    expect($admin->hasRole('Admin'))->toBeTrue()
        ->and($admin->hasVerifiedEmail())->toBeTrue()
        ->and($admin->can('settings.update'))->toBeTrue()
        ->and(Role::where('name', 'User')->exists())->toBeTrue()
        ->and(setting(SettingKeyEnum::AppName))->toBe('My Site')
        ->and(setting(SettingKeyEnum::Timezone))->toBe('Asia/Baku')
        ->and(setting()->string(SettingKeyEnum::AppLogo))->toStartWith('/storage/settings/')
        ->and(modules('blog')->isDisabled())->toBeTrue()
        ->and(app(ThemeServiceContract::class)->activeTheme())->not->toBeNull();

    $this->get('/office/dashboard')->assertOk();
    $this->get('/office/setup')->assertNotFound();
    $this->post('/office/setup', setupForm(['email' => 'second@example.com']))->assertNotFound();
    expect(User::count())->toBe(1);
});

test('input that is not valid is refused and creates no user', function (array $changes, array $settings, string $error): void {
    foreach (['/admin/setup/check', '/admin/setup'] as $url) {
        $this->post($url, setupForm($changes, $settings))->assertSessionHasErrors($error);
    }

    expect(User::count())->toBe(0);
})->with([
    'no token' => [['token' => ''], [], 'token'],
    'wrong token' => [['token' => str_repeat('a', 32)], [], 'token'],
    'no name' => [['name' => ''], [], 'name'],
    'bad email' => [['email' => 'nope'], [], 'email'],
    'other confirmation' => [['password_confirmation' => 'other'], [], 'password'],
    'no application name' => [[], ['app_name' => ''], 'settings.app_name'],
    'taken backend path' => [[], ['backend_path' => 'media'], 'settings.backend_path'],
    'unknown timezone' => [[], ['timezone' => 'Mars/Base'], 'settings.timezone'],
    'module that is always on' => [['modules' => ['media' => '0']], [], 'modules'],
]);

test('a failure rolls everything back and the setup opens again', function (): void {
    $this->mock(UserServiceContract::class)->shouldReceive('create')->andThrow(new RuntimeException('no user'));

    $this->post('/admin/setup', setupForm())->assertServerError();

    expect(Setting::count())->toBe(0)
        ->and(Module::count())->toBe(0)
        ->and(Role::count())->toBe(0)
        ->and(setting(SettingKeyEnum::BackendPath))->toBe('admin')
        ->and(Cache::lock(CacheKeyEnum::SetupLock->value)->get())->toBeTrue();
    $this->get('/')->assertRedirect('/admin/setup');
});

test('an installation that has a user never shows the setup', function (): void {
    User::factory()->create();

    $this->get('/admin/login')->assertOk();
    $this->get('/admin/setup')->assertNotFound();
    $this->post('/admin/setup', setupForm())->assertNotFound();
});

test('the command shows the token only while the setup is open', function (): void {
    $token = app(SetupServiceContract::class)->token();

    expect($token)->toHaveLength(32);
    $this->get('/admin/setup')->assertDontSee($token);
    $this->artisan('tagler:setup:token')->expectsOutputToContain($token)->assertSuccessful();

    User::factory()->create();

    $this->artisan('tagler:setup:token')->doesntExpectOutputToContain($token)->assertSuccessful();
});
