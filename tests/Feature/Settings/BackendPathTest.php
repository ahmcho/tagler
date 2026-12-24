<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia;
use Tagler\Modules\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use Tagler\Modules\Settings\Enums\InputValueTypeEnum;
use Tagler\Modules\Settings\Enums\SettingKeyEnum;
use Tests\Support\ThemeFixtures;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
    ThemeFixtures::activateDefault();

    $this->admin = User::factory()->create();
    $this->admin->assignRole('Admin');
});

/**
 * @return array<string, mixed>
 */
function generalSettings(string $backendPath): array
{
    return collect(SettingKeyEnum::editable())
        ->reject(fn (SettingKeyEnum $key): bool => $key->type() === InputValueTypeEnum::File)
        ->mapWithKeys(fn (SettingKeyEnum $key): array => [$key->value => $key->defaultValue()])
        ->merge(['backend_path' => $backendPath])
        ->all();
}

test('the admin panel answers only on the path from the settings', function (): void {
    setting()->setMany(['backend_path' => 'office']);

    expect(route('dashboard', absolute: false))->toBe('/office/dashboard')
        ->and(url('/admin/dashboard'))->toEndWith('/office/dashboard');

    $this->get('/office/login')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
        ->component('auth/login')
        ->where('backendPath', 'office')
        ->where('locale', 'en')
        ->has('translations'));
    // An absolute URL, because the test client sends a relative one through url(), which translates it.
    $this->get('http://localhost/admin/login')->assertNotFound()->assertDontSee('office');
    $this->get('http://localhost/%61dmin/login')->assertNotFound();
    $this->get('/office/dashboard')->assertRedirect('/office/login');
});

test('route parameters and queries work on a custom path', function (): void {
    setting()->setMany(['backend_path' => 'office']);

    $this->actingAs($this->admin)
        ->get("/office/users/{$this->admin->id}/edit?tab=a")
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('model.id', $this->admin->id)
            ->url("/office/users/{$this->admin->id}/edit?tab=a"));
});

test('a login on a custom path opens the dashboard there', function (): void {
    setting()->setMany(['backend_path' => 'office']);

    $this->post('/office/login', ['email' => $this->admin->email, 'password' => 'password'])
        ->assertRedirect('/office/dashboard');
    $this->assertAuthenticatedAs($this->admin);
});

test('a signed admin link works on a custom path', function (): void {
    setting()->setMany(['backend_path' => 'office']);
    $user = User::factory()->unverified()->create();
    $link = URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $user->id, 'hash' => sha1($user->email)]);

    expect($link)->toContain('/office/email/verify/');
    $this->actingAs($user)->get($link.'x')->assertForbidden();
    $this->actingAs($user)->get($link)->assertRedirect();

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
});

test('a custom path works with cached routes', function (): void {
    setting()->setMany(['backend_path' => 'office']);
    @Route::setCompiledRoutes(Route::getRoutes()->compile());

    $this->actingAs($this->admin)->get("/office/users/{$this->admin->id}/edit")->assertOk();
    $this->get('http://localhost/admin/dashboard')->assertNotFound();
});

test('a new path is saved with a full page load to the new address', function (): void {
    $this->actingAs($this->admin)
        ->put('/admin/settings/application', ['settings' => generalSettings('my-office')], ['X-Inertia' => 'true'])
        ->assertConflict()
        ->assertHeader('X-Inertia-Location', url('/my-office/settings/application'));

    $this->get('/my-office/settings/application')->assertOk();
});

test('a path that is not valid or already in use is refused', function (string $path): void {
    $this->actingAs($this->admin)
        ->put(route('settings.update'), ['settings' => generalSettings($path)])
        ->assertSessionHasErrors('settings.backend_path');
})->with(['', 'Office', 'a/b', 'a b', '-a', '_boost', 'en', 'media', 'theme-assets', 'up', 'blog', 'build', 'robots.txt']);

test('the health check does not read the settings', function (): void {
    DB::enableQueryLog();
    $this->get('/up')->assertOk();

    expect(DB::getQueryLog())->toBe([]);
});
