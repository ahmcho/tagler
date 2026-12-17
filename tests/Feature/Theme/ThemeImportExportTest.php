<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Tagler\Modules\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use Tagler\Modules\Auth\Models\Role;
use Tagler\Modules\Theme\Models\Theme;
use Tagler\Modules\Theme\Models\ThemeRevision;
use Tagler\Modules\Theme\Models\ThemeSource;
use Tagler\Modules\Theme\Models\ThemeSourceRevision;
use Tagler\Modules\Translation\Models\Translation;
use Tests\Support\ThemeFixtures;

beforeEach(function (): void {
    (new RolesAndPermissionsSeeder)->run();
    $this->theme = ThemeFixtures::installDefault();
    $this->admin = User::factory()->create();
    $this->admin->assignRole(config('modules.auth.admin_role_name'));
});

/**
 * A zip upload with the given entries, written as given so tests can break the layout.
 *
 * @param  array<string, string>  $entries  Entry name => body
 */
function themeZip(array $entries): UploadedFile
{
    $path = sys_get_temp_dir().'/theme-test-'.Str::uuid().'.zip';
    $zip = new ZipArchive;
    $zip->open($path, ZipArchive::CREATE);

    foreach ($entries as $name => $body) {
        $zip->addFromString($name, $body);
    }

    $zip->close();

    return new UploadedFile($path, 'theme.zip', 'application/zip', null, true);
}

/**
 * @param  array<string, string>  $files
 * @return array<string, string>
 */
function sampleEntries(array $files = []): array
{
    return [
        'theme.json' => json_encode(ThemeFixtures::manifest('sample')),
        'layouts/default.twig' => '{{ cms_head() }}{% block body %}{% endblock %}',
        'templates/home.twig' => '{% extends "layouts/default" %}{% block body %}{{ "hello"|trans }}{% endblock %}',
        'lang/en.json' => json_encode(['hello' => 'Hello']),
        ...$files,
    ];
}

test('an imported zip creates the theme with its sources and strings', function (): void {
    $this->actingAs($this->admin)
        ->post(route('themes.import'), ['file' => themeZip(sampleEntries())])
        ->assertRedirect(route('themes.index'))
        ->assertSessionHasNoErrors();

    $theme = Theme::query()->where('slug', 'sample')->firstOrFail();

    expect($theme->is_active)->toBeFalse()
        ->and($theme->sources()->pluck('name')->sort()->values()->all())->toBe(['default', 'home'])
        ->and(Translation::query()->where(['lang' => 'en', 'group' => 'theme', 'key' => 'sample.hello'])->value('value'))->toBe('Hello');
});

test('an exported theme imports again as a replace that writes new revisions', function (): void {
    $this->theme->sources()->where('name', 'home')->update(['body' => '{% extends layout %}{% block content %}edited{% endblock %}']);

    $response = $this->actingAs($this->admin)->get(route('themes.export', 'default'))->assertOk();
    $exported = sys_get_temp_dir().'/theme-test-'.Str::uuid().'.zip';
    copy($response->baseResponse->getFile()->getPathname(), $exported);

    $zip = new ZipArchive;
    $zip->open($exported);
    $manifest = json_decode((string) $zip->getFromName('theme.json'), true);
    $zip->close();

    expect($manifest['slug'])->toBe('default')
        ->and(json_decode((string) file_get_contents('zip://'.$exported.'#lang/en.json'), true))->toHaveKey('by', 'Author');

    // The DB row is changed again, so the import has a body to put back.
    $this->theme->sources()->where('name', 'home')->update(['body' => 'later']);
    $revisions = ThemeSourceRevision::query()->count();

    $this->post(route('themes.import'), ['file' => new UploadedFile($exported, 'default.zip', 'application/zip', null, true), 'replace' => true])
        ->assertSessionHasNoErrors();

    expect($this->theme->sources()->where('name', 'home')->value('body'))->toContain('edited')
        ->and(ThemeSourceRevision::query()->count())->toBeGreaterThan($revisions);
});

test('importing a slug that exists asks for replace first', function (): void {
    $zip = themeZip([...sampleEntries(), 'theme.json' => json_encode(ThemeFixtures::manifest('default'))]);

    $this->actingAs($this->admin)
        ->post(route('themes.import'), ['file' => $zip])
        ->assertSessionHasErrors(['replace' => __('theme.errors.import_exists', ['slug' => 'default'])]);

    expect($this->theme->sources()->where('name', 'home')->value('body'))->not->toContain('hello');
});

test('an invalid zip is refused and saves nothing', function (array $entries, string $reason): void {
    $this->actingAs($this->admin)
        ->post(route('themes.import'), ['file' => themeZip($entries)])
        ->assertSessionHasErrors('file');

    expect(session('errors')->first('file'))->toContain($reason)
        ->and(Theme::query()->where('slug', 'sample')->exists())->toBeFalse();
})->with([
    'Twig syntax error' => [sampleEntries(['partials/bad.twig' => '{% if %}']), 'partials/bad.twig: Twig error on line 1'],
    'tag the sandbox refuses' => [sampleEntries(['partials/bad.twig' => '{% include "x" %}']), 'partials/bad.twig'],
    'unknown folder' => [sampleEntries(['resources/js/index.tsx' => 'x']), 'resources/js/index.tsx'],
    'path traversal' => [sampleEntries(['assets/../../evil.css' => 'x']), 'assets/../../evil.css'],
    'wrapper folder' => [['sample/theme.json' => json_encode(ThemeFixtures::manifest('sample'))], 'sample/theme.json'],
    'schema error' => [[...sampleEntries(), 'theme.json' => json_encode(ThemeFixtures::manifest('sample', ['version' => 'one']))], 'theme.json is invalid'],
    'reserved slug' => [[...sampleEntries(), 'theme.json' => json_encode(ThemeFixtures::manifest('errors'))], 'reserved'],
    'string that is not text' => [sampleEntries(['lang/en.json' => json_encode(['hello' => ['x']])]), 'lang/en.json'],
]);

test('a duplicate copies the sources, strings and settings under a new slug', function (): void {
    $this->theme->update(['settings_values' => ['primary_color' => '#112233']]);

    $this->actingAs($this->admin)
        ->post(route('themes.duplicate', 'default'), ['slug' => 'default-copy', 'name' => 'My copy'])
        ->assertRedirect(route('themes.index'));

    $copy = Theme::query()->where('slug', 'default-copy')->firstOrFail();

    expect($copy->name)->toBe('My copy')
        ->and($copy->is_active)->toBeFalse()
        ->and($copy->settings_values)->toBe(['primary_color' => '#112233'])
        ->and($copy->sources()->count())->toBe($this->theme->sources()->count())
        ->and(Translation::query()->where(['lang' => 'az', 'group' => 'theme', 'key' => 'default-copy.by'])->value('value'))
        ->toBe(trans('theme.default.by', [], 'az'));
});

test('a duplicate needs a free, valid slug', function (string $slug): void {
    $this->actingAs($this->admin)
        ->post(route('themes.duplicate', 'default'), ['slug' => $slug, 'name' => 'Copy'])
        ->assertSessionHasErrors('slug');
})->with(['taken' => 'default', 'invalid' => 'Bad Slug', 'reserved' => 'errors']);

test('a delete removes an inactive theme with its sources and strings', function (): void {
    $this->actingAs($this->admin)
        ->delete(route('themes.destroy', 'default'))
        ->assertRedirect(route('themes.index'))
        ->assertSessionHasNoErrors();

    expect(Theme::query()->where('slug', 'default')->exists())->toBeFalse()
        ->and(ThemeSource::query()->where('theme_id', $this->theme->id)->exists())->toBeFalse()
        ->and(Translation::query()->where('group', 'theme')->where('key', 'like', 'default.%')->exists())->toBeFalse();
});

test('the active theme cannot be deleted', function (): void {
    ThemeFixtures::activateDefault();

    $this->actingAs($this->admin)
        ->delete(route('themes.destroy', 'default'))
        ->assertSessionHasErrors('delete');

    expect(Theme::query()->where('slug', 'default')->exists())->toBeTrue();
});

test('each action needs its own permission', function (string $method, string $route, array $parameters): void {
    $role = Role::create(['name' => 'Viewer', 'guard_name' => 'web']);
    $role->givePermissionTo('themes.index');
    $user = User::factory()->create();
    $user->assignRole($role);

    $this->actingAs($user)->{$method}(route($route, $parameters))->assertForbidden();
})->with([
    'import' => ['post', 'themes.import', []],
    'export' => ['get', 'themes.export', ['default']],
    'duplicate' => ['post', 'themes.duplicate', ['default']],
    'delete' => ['delete', 'themes.destroy', ['default']],
    'restore a theme revision' => ['post', 'themes.revisions.restore', ['default', 1]],
]);

test('a restore undoes a replace: details, strings and files', function (): void {
    $this->theme->update(['name' => 'Old name']);
    Translation::query()->create(['lang' => 'az', 'group' => 'theme', 'key' => 'default.by', 'value' => 'Old']);
    $homeBefore = $this->theme->sources()->where('name', 'home')->value('body');
    $sourceCount = $this->theme->sources()->count();

    $this->actingAs($this->admin)->post(route('themes.import'), ['replace' => true, 'file' => themeZip([
        'theme.json' => json_encode(ThemeFixtures::manifest('default', ['name' => 'New name'])),
        'templates/home.twig' => '<p>new</p>',
        'partials/added.twig' => '<p>added</p>',
        'lang/az.json' => json_encode(['by' => 'New', 'added' => 'Added']),
    ])])->assertSessionHasNoErrors();

    $revision = ThemeRevision::query()->where('theme_id', $this->theme->id)->sole();

    expect($this->theme->fresh()->name)->toBe('New name')
        ->and($revision->snapshot['name'])->toBe('Old name');

    $this->post(route('themes.revisions.restore', ['default', $revision->id]))
        ->assertRedirect(route('themes.settings', 'default'))
        ->assertSessionHas('status', __('theme.messages.theme_restored'));

    $strings = Translation::query()->where('group', 'theme')->where('key', 'like', 'default.%')->pluck('value', 'key')->all();

    expect($this->theme->fresh()->name)->toBe('Old name')
        ->and($this->theme->sources()->where('name', 'home')->value('body'))->toBe($homeBefore)
        ->and($this->theme->sources()->where('name', 'added')->exists())->toBeFalse()
        ->and($this->theme->sources()->count())->toBe($sourceCount)
        ->and($strings)->toBe(['default.by' => 'Old'])
        ->and(ThemeRevision::query()->where('theme_id', $this->theme->id)->count())->toBe(2);
});

test('a revision of another theme is not found', function (): void {
    $other = ThemeRevision::factory()->create();

    $this->actingAs($this->admin)
        ->post(route('themes.revisions.restore', ['default', $other->id]))
        ->assertNotFound();
});

test('the import error is in the locale of the user', function (): void {
    app()->setLocale('az');

    $this->actingAs($this->admin)
        ->post(route('themes.import'), ['file' => themeZip(sampleEntries(['resources/js/index.tsx' => 'x']))])
        ->assertSessionHasErrors(['file' => __('theme.errors.import_invalid', [
            'reason' => __('theme.package.file_not_allowed', ['file' => 'resources/js/index.tsx']),
        ])]);
});
