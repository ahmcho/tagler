<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tagler\Modules\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use Tagler\Modules\Auth\Models\Role;
use Tagler\Modules\Pages\Models\Page;
use Tagler\Modules\Pages\Models\PageRevision;
use Tagler\Modules\Theme\Contracts\ThemeServiceContract;
use Tests\Support\PageFixtures;
use Tests\Support\ThemeFixtures;

beforeEach(function (): void {
    (new RolesAndPermissionsSeeder)->run();
    $this->locale = config('app.locale');
});

function themeLayoutEditor(): User
{
    $role = Role::create(['name' => 'Theme layout '.Str::random(8), 'guard_name' => 'web']);
    $role->givePermissionTo(['pages.store', 'pages.update', 'pages.index']);

    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}

test('a page saves the layout chosen in the form', function (): void {
    $this->actingAs(themeLayoutEditor())
        ->post(route('pages.store'), PageFixtures::payload(['status' => 'published', 'layout' => 'blank'], [config('app.locale') => ['title' => 'Plain', 'slug' => 'plain-layout']]))
        ->assertSessionHasNoErrors();

    expect(Page::query()->latest('id')->firstOrFail()->layout)->toBe('blank');
});

test('the page form lists the layouts of the active theme', function (): void {
    ThemeFixtures::installDefault();
    app(ThemeServiceContract::class)->activate('default');

    $this->actingAs(themeLayoutEditor())
        ->get(route('pages.create'))
        ->assertInertia(fn (Assert $inertia) => $inertia
            ->where('layoutField.label', __('pages.form.layout'))
            ->where('layoutField.default_label', __('pages.form.layout_default', ['layout' => 'default']))
            ->where('layoutField.options', ['blank', 'default']));
});

test('a revision saved with the theme layout turned off opens with the blank layout', function (): void {
    $page = PageFixtures::create(['status' => 'published'], ['locale' => $this->locale, 'title' => 'Old', 'slug' => 'old', 'path' => 'old']);
    $revision = PageRevision::factory()->for($page)->create();
    $revision->update(['snapshot' => [...$revision->snapshot, 'theme_layout' => false]]);

    $this->actingAs(themeLayoutEditor())
        ->get(route('pages.edit', ['page' => $page, 'revision' => $revision->id]))
        ->assertInertia(fn (Assert $inertia) => $inertia->where('model.layout', 'blank'));
});

test('the migration moves pages with the theme layout turned off to the blank layout', function (): void {
    $migration = require base_path('src/Modules/Pages/Database/Migrations/2026_12_16_131203_replace_theme_layout_with_blank_layout_on_pages_table.php');
    $off = PageFixtures::create(['status' => 'published'], ['locale' => $this->locale, 'title' => 'Off', 'slug' => 'off', 'path' => 'off']);
    $on = PageFixtures::create(['status' => 'published', 'layout' => 'wide'], ['locale' => $this->locale, 'title' => 'On', 'slug' => 'on', 'path' => 'on']);
    $migration->down();
    DB::table('pages')->where('id', $off->id)->update(['theme_layout' => false]);

    $migration->up();

    expect($off->fresh()->layout)->toBe('blank')
        ->and($on->fresh()->layout)->toBe('wide');
});
