<?php

use App\Models\User;
use Illuminate\Database\QueryException;
use Inertia\Testing\AssertableInertia as Assert;
use Tagler\Modules\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use Tagler\Modules\Auth\Models\ActivityLog;
use Tagler\Modules\Theme\Contracts\ThemeServiceContract;
use Tagler\Modules\Theme\Contracts\ThemeSourceServiceContract;
use Tagler\Modules\Theme\Enums\ThemeSourceTypeEnum;
use Tagler\Modules\Theme\Models\Theme;
use Tests\Support\ThemeFixtures;

beforeEach(function (): void {
    (new RolesAndPermissionsSeeder)->run();
});

test('installing a theme logs one import with the theme as subject and no user', function (): void {
    $theme = ThemeFixtures::installDefault();

    expect(ActivityLog::query()->where('log_name', 'themes')->sole())
        ->event->toBe('imported')
        ->subject_type->toBe('theme')
        ->subject_id->toBe($theme->id)
        ->causer_id->toBeNull();
});

test('activating a theme logs who activated it', function (): void {
    ThemeFixtures::installDefault();
    $user = User::factory()->create();

    app(ThemeServiceContract::class)->activate('default', $user->id);

    expect(ActivityLog::query()->where('event', 'activated')->sole()->causer_id)->toBe($user->id);
});

test('the settings page lists the history newest first with translated actions and the changed source', function (): void {
    $theme = ThemeFixtures::installDefault();
    $user = User::factory()->create(['name' => 'Editor']);
    $user->assignRole(config('modules.auth.admin_role_name'));

    $this->travel(1)->minutes();
    app(ThemeSourceServiceContract::class)->save($theme, ThemeSourceTypeEnum::Partial, 'header', null, '<header></header>', $user->id);

    $this->actingAs($user)
        ->get(route('themes.settings', 'default'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('history', 2)
            ->where('history.0.action', 'Saved')
            ->where('history.0.source', 'partial/header')
            ->where('history.0.user', 'Editor')
            ->where('history.1.action', 'Imported')
            ->where('history.1.user', null));
});

test('the database allows only one active theme', function (): void {
    Theme::factory()->create(['is_active' => true]);

    Theme::factory()->create(['is_active' => true]);
})->throws(QueryException::class);
