<?php

use App\Models\User;
use Illuminate\Cache\Events\CacheHit;
use Illuminate\Cache\Events\CacheMissed;
use Illuminate\Support\Facades\Event;
use Inertia\Testing\AssertableInertia;
use Tagler\Modules\Auth\Database\Seeders\RolesAndPermissionsSeeder;

test('the application name is shared with every page', function (): void {
    config(['app.name' => 'Tagler CMS']);

    $this->get(route('login'))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('name', 'Tagler CMS')
        ->missing('sidebarOpen'));
});

test('a guest has no permissions shared with the page', function (): void {
    $this->get(route('login'))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('auth.permissions', []));
});

test('the signed in user permission names are shared with every page', function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);

    $user = User::factory()->create();
    $user->givePermissionTo('translations.update');

    $this->actingAs($user)->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('auth.permissions', ['translations.update']));
});

test('the class-level abilities are shared as the can prop', function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);

    $admin = User::factory()->create();
    $admin->assignRole('Admin');

    $can = $this->actingAs($admin)->get(route('dashboard'))->viewData('page')['props']['can'];

    expect($can)->toMatchArray([
        'roles.index' => true,
        'roles.store' => true,
        'users.index' => true,
        'activity-logs.index' => true,
        'translations.index' => true,
    ]);
});

test('a User role holder gets false for every class-level ability', function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);

    $user = User::factory()->create();
    $user->assignRole('User');

    $can = $this->actingAs($user)->get(route('dashboard'))->viewData('page')['props']['can'];

    expect($can)->toMatchArray([
        'roles.index' => false,
        'users.index' => false,
        'translations.index' => false,
    ]);
});

test('the shared user carries no roles or permissions relations', function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);

    $admin = User::factory()->create();
    $admin->assignRole('Admin');

    $this->actingAs($admin)->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page
        ->missing('auth.user.roles')
        ->missing('auth.user.permissions'));
});

test('the settings are read from the cache store at most twice per request on a cold cache', function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);

    $admin = User::factory()->create();
    $admin->assignRole('Admin');

    $reads = 0;
    Event::listen([CacheHit::class, CacheMissed::class], function (CacheHit|CacheMissed $event) use (&$reads): void {
        if ($event->key === 'settings:all') {
            $reads++;
        }
    });

    $this->actingAs($admin)->get(route('users.index'))->assertOk();

    expect($reads)->toBeLessThanOrEqual(2);
});
