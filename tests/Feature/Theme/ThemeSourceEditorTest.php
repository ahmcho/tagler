<?php

use App\Models\User;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tagler\Modules\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use Tagler\Modules\Auth\Models\Role;
use Tagler\Modules\Pages\Models\Page;
use Tagler\Modules\Theme\Contracts\ThemeSourceServiceContract;
use Tagler\Modules\Theme\Enums\ThemeSourceTypeEnum;
use Tagler\Modules\Theme\Models\ThemeSource;
use Tests\Support\ThemeFixtures;

beforeEach(function (): void {
    (new RolesAndPermissionsSeeder)->run();
    $this->theme = ThemeFixtures::installDefault();
});

/**
 * @param  list<string>  $permissions
 */
function sourceEditor(array $permissions): User
{
    $role = Role::create(['name' => 'Editor '.Str::random(8), 'guard_name' => 'web']);
    $role->givePermissionTo($permissions);

    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}

function storedSource(string $type, string $name, ?string $locale = null): ?ThemeSource
{
    return app(ThemeSourceServiceContract::class)->find('default', ThemeSourceTypeEnum::from($type), $name, $locale);
}

test('each source type needs its own permission', function (string $type, string $permission): void {
    $this->actingAs(sourceEditor(['themes.index']))
        ->get(route('themes.sources.index', ['slug' => 'default', 'type' => $type]))
        ->assertForbidden();

    $this->actingAs(sourceEditor([$permission]))
        ->get(route('themes.sources.index', ['slug' => 'default', 'type' => $type]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('themes/sources')->where('types', [['value' => $type, 'icon' => ThemeSourceTypeEnum::from($type)->icon()]]));
})->with([
    ['layout', 'themes.layouts'],
    ['partial', 'themes.partials'],
    ['template', 'themes.templates'],
    ['content', 'themes.content'],
    ['asset', 'themes.assets'],
]);

test('the editor shows the picked source with its body', function (): void {
    $this->actingAs(sourceEditor(['themes.partials']))
        ->get(route('themes.sources.index', ['slug' => 'default', 'type' => 'partial', 'name' => 'page-header']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('source_name', 'page-header')
            ->where('files.0.body', storedSource('partial', 'page-header')->body)
            ->where('files.0.exists', true));
});

test('saving a partial stores a revision and shows on the next request', function (): void {
    $this->actingAs(sourceEditor(['themes.partials']))
        ->put(route('themes.sources.update', ['slug' => 'default', 'type' => 'partial', 'name' => 'page-header']), ['body' => '<h1>{{ page.title }}!</h1>'])
        ->assertRedirect(route('themes.sources.index', ['slug' => 'default', 'type' => 'partial', 'name' => 'page-header']))
        ->assertSessionHasNoErrors();

    $source = storedSource('partial', 'page-header');

    expect($source->body)->toBe('<h1>{{ page.title }}!</h1>')
        ->and($source->revisions()->latest('id')->first()->snapshot['body'])->toBe('<h1>{{ page.title }}!</h1>');
});

test('a Twig error blocks the save and names the line', function (string $body, string $message): void {
    $before = storedSource('partial', 'page-header')->body;

    $this->actingAs(sourceEditor(['themes.partials']))
        ->put(route('themes.sources.update', ['slug' => 'default', 'type' => 'partial', 'name' => 'page-header']), ['body' => $body])
        ->assertSessionHasErrors(['body' => $message]);

    expect(storedSource('partial', 'page-header')->body)->toBe($before);
})->with([
    'syntax error' => ["<p>\n{% if true %}", 'Twig error on line 2: Unexpected end of template.'],
    'refused tag' => ["<p>\n{% include 'partials/x' %}", 'Twig error on line 2: Tag "include" is not allowed.'],
]);

test('a new partial is created on its first save', function (): void {
    $this->actingAs(sourceEditor(['themes.partials']))
        ->put(route('themes.sources.update', ['slug' => 'default', 'type' => 'partial', 'name' => 'banner']), ['body' => '<p>Hi</p>'])
        ->assertSessionHasNoErrors();

    expect(storedSource('partial', 'banner')->body)->toBe('<p>Hi</p>');
});

test('templates are a fixed set', function (): void {
    $user = sourceEditor(['themes.templates']);

    $this->actingAs($user)
        ->put(route('themes.sources.update', ['slug' => 'default', 'type' => 'template', 'name' => 'extra']), ['body' => 'x'])
        ->assertNotFound();

    $this->actingAs($user)
        ->delete(route('themes.sources.destroy', ['slug' => 'default', 'type' => 'template', 'name' => 'home']))
        ->assertNotFound();
});

test('a content block saves each locale and skips an empty new one', function (): void {
    $this->actingAs(sourceEditor(['themes.content']))
        ->put(route('themes.sources.update', ['slug' => 'default', 'type' => 'content', 'name' => 'intro']), [
            'bodies' => ['az' => '<p>Salam</p>', 'en' => '<p>Hello</p>', 'ru' => ''],
        ])
        ->assertSessionHasNoErrors();

    expect(storedSource('content', 'intro', 'az')->body)->toBe('<p>Salam</p>')
        ->and(storedSource('content', 'intro', 'en')->body)->toBe('<p>Hello</p>')
        ->and(storedSource('content', 'intro', 'ru'))->toBeNull();
});

test('a new content block with every locale empty is refused', function (): void {
    $this->actingAs(sourceEditor(['themes.content']))
        ->put(route('themes.sources.update', ['slug' => 'default', 'type' => 'content', 'name' => 'intro']), [
            'bodies' => ['az' => '', 'en' => null, 'ru' => ''],
        ])
        ->assertSessionHasErrors(['bodies' => 'Write text in at least one locale. An empty content block is not saved.']);

    expect(storedSource('content', 'intro', 'az'))->toBeNull();
});

test('a partial that another source uses cannot be deleted', function (): void {
    $this->actingAs(sourceEditor(['themes.partials']))
        ->from(route('themes.sources.index', ['slug' => 'default', 'type' => 'partial']))
        ->delete(route('themes.sources.destroy', ['slug' => 'default', 'type' => 'partial', 'name' => 'page-header']))
        ->assertRedirect(route('themes.sources.index', ['slug' => 'default', 'type' => 'partial']));

    expect(storedSource('partial', 'page-header'))->not->toBeNull();
});

test('an unused content locale can be deleted', function (): void {
    $service = app(ThemeSourceServiceContract::class);
    $service->save($this->theme, ThemeSourceTypeEnum::Content, 'intro', 'en', '<p>Hello</p>');

    $this->actingAs(sourceEditor(['themes.content']))
        ->delete(route('themes.sources.destroy', ['slug' => 'default', 'type' => 'content', 'name' => 'intro', 'locale' => 'en']))
        ->assertRedirect(route('themes.sources.index', ['slug' => 'default', 'type' => 'content']));

    expect(storedSource('content', 'intro', 'en'))->toBeNull();
});

test('restore puts an older revision back', function (): void {
    $user = sourceEditor(['themes.partials']);
    $original = storedSource('partial', 'page-header');
    $first = $original->revisions()->latest('id')->first();

    $this->actingAs($user)
        ->put(route('themes.sources.update', ['slug' => 'default', 'type' => 'partial', 'name' => 'page-header']), ['body' => '<p>changed</p>']);

    $this->actingAs($user)
        ->post(route('themes.sources.restore', ['slug' => 'default', 'type' => 'partial', 'name' => 'page-header', 'revision' => $first->id]))
        ->assertRedirect();

    expect(storedSource('partial', 'page-header')->body)->toBe($original->body);
});

test('the default layout cannot be deleted', function (): void {
    $this->actingAs(sourceEditor(['themes.layouts']))
        ->from(route('themes.sources.index', ['slug' => 'default', 'type' => 'layout']))
        ->delete(route('themes.sources.destroy', ['slug' => 'default', 'type' => 'layout', 'name' => 'default']))
        ->assertRedirect(route('themes.sources.index', ['slug' => 'default', 'type' => 'layout']));

    expect(storedSource('layout', 'default'))->not->toBeNull();
});

function contentBlockWithCaller(object $test): void
{
    $sources = app(ThemeSourceServiceContract::class);
    $sources->save($test->theme, ThemeSourceTypeEnum::Content, 'intro', 'az', '<p>Salam</p>');
    $sources->save($test->theme, ThemeSourceTypeEnum::Content, 'intro', 'en', '<p>Hello</p>');
    $sources->save($test->theme, ThemeSourceTypeEnum::Partial, 'promo', null, "<aside>{{ content('intro') }}</aside>");
}

test('a content block rename moves every locale and its revisions and updates the calls', function (): void {
    contentBlockWithCaller($this);
    $revisionId = storedSource('content', 'intro', 'az')->revisions()->value('id');

    $this->actingAs(sourceEditor(['themes.content']))
        ->put(route('themes.sources.rename', ['slug' => 'default', 'type' => 'content', 'name' => 'intro']), ['new_name' => 'welcome'])
        ->assertRedirect(route('themes.sources.index', ['slug' => 'default', 'type' => 'content', 'name' => 'welcome']))
        ->assertSessionHas('status', 'Renamed content/intro to welcome. Updated the calls in: partial/promo.');

    expect(storedSource('content', 'intro', 'az'))->toBeNull()
        ->and(storedSource('content', 'welcome', 'az')->revisions()->value('id'))->toBe($revisionId)
        ->and(storedSource('content', 'welcome', 'en')->body)->toBe('<p>Hello</p>')
        ->and(storedSource('partial', 'promo')->body)->toBe("<aside>{{ content('welcome') }}</aside>");
});

test('a content block cannot take a name that is in use', function (string $route): void {
    contentBlockWithCaller($this);
    app(ThemeSourceServiceContract::class)->save($this->theme, ThemeSourceTypeEnum::Content, 'taken', 'en', '<p>x</p>');

    $this->actingAs(sourceEditor(['themes.content']))
        ->from(route('themes.sources.index', ['slug' => 'default', 'type' => 'content']))
        ->{$route === 'rename' ? 'put' : 'post'}(route("themes.sources.{$route}", ['slug' => 'default', 'type' => 'content', 'name' => 'intro']), ['new_name' => 'taken'])
        ->assertSessionHasErrors(['new_name' => 'A source named "taken" already exists.']);
})->with(['rename', 'duplicate']);

test('a content block duplicate copies every locale', function (): void {
    contentBlockWithCaller($this);

    $this->actingAs(sourceEditor(['themes.content']))
        ->post(route('themes.sources.duplicate', ['slug' => 'default', 'type' => 'content', 'name' => 'intro']), ['new_name' => 'intro-copy'])
        ->assertRedirect(route('themes.sources.index', ['slug' => 'default', 'type' => 'content', 'name' => 'intro-copy']));

    expect(storedSource('content', 'intro-copy', 'az')->body)->toBe('<p>Salam</p>')
        ->and(storedSource('content', 'intro-copy', 'en')->body)->toBe('<p>Hello</p>')
        ->and(storedSource('content', 'intro', 'az'))->not->toBeNull();
});

test('a whole content block cannot be deleted while a source calls it', function (): void {
    contentBlockWithCaller($this);

    $this->actingAs(sourceEditor(['themes.content']))
        ->from(route('themes.sources.index', ['slug' => 'default', 'type' => 'content']))
        ->delete(route('themes.sources.destroy', ['slug' => 'default', 'type' => 'content', 'name' => 'intro']))
        ->assertRedirect(route('themes.sources.index', ['slug' => 'default', 'type' => 'content']));

    expect(storedSource('content', 'intro', 'az'))->not->toBeNull()
        ->and(storedSource('content', 'intro', 'en'))->not->toBeNull();
});

test('an unused content block is deleted in every locale', function (): void {
    contentBlockWithCaller($this);
    app(ThemeSourceServiceContract::class)->delete(storedSource('partial', 'promo'));

    $this->actingAs(sourceEditor(['themes.content']))
        ->delete(route('themes.sources.destroy', ['slug' => 'default', 'type' => 'content', 'name' => 'intro']))
        ->assertSessionHas('status', 'Deleted content/intro.');

    expect(storedSource('content', 'intro', 'az'))->toBeNull()
        ->and(storedSource('content', 'intro', 'en'))->toBeNull();
});

test('templates cannot be renamed or duplicated', function (string $route): void {
    $this->actingAs(sourceEditor(['themes.templates']))
        ->{$route === 'rename' ? 'put' : 'post'}(route("themes.sources.{$route}", ['slug' => 'default', 'type' => 'template', 'name' => 'home']), ['new_name' => 'start'])
        ->assertNotFound();

    expect(storedSource('template', 'home'))->not->toBeNull();
})->with(['rename', 'duplicate']);

test('rename and duplicate check the permission of the route type', function (): void {
    $this->actingAs(sourceEditor(['themes.partials']))
        ->post(route('themes.sources.duplicate', ['slug' => 'default', 'type' => 'content', 'name' => 'intro']), ['new_name' => 'copy'])
        ->assertForbidden();
});

test('a partial rename updates the partial tags that use it', function (): void {
    $this->actingAs(sourceEditor(['themes.partials']))
        ->put(route('themes.sources.rename', ['slug' => 'default', 'type' => 'partial', 'name' => 'page-header']), ['new_name' => 'top'])
        ->assertRedirect(route('themes.sources.index', ['slug' => 'default', 'type' => 'partial', 'name' => 'top']));

    expect(storedSource('partial', 'page-header'))->toBeNull()
        ->and(storedSource('partial', 'top'))->not->toBeNull()
        ->and(storedSource('template', '404')->body)->toContain("{% partial 'top' %}")->not->toContain('page-header');
});

test('an asset rename updates the asset() calls and keeps the extension', function (): void {
    $user = sourceEditor(['themes.assets']);
    $route = ['slug' => 'default', 'type' => 'asset', 'name' => 'css/theme.css'];

    $this->actingAs($user)
        ->from(route('themes.sources.index', ['slug' => 'default', 'type' => 'asset']))
        ->put(route('themes.sources.rename', $route), ['new_name' => 'css/site.js'])
        ->assertSessionHasErrors(['new_name' => 'Keep the extension ".css".']);

    $this->actingAs($user)
        ->put(route('themes.sources.rename', $route), ['new_name' => 'styles/site.css'])
        ->assertSessionHas('status', 'Renamed asset/css/theme.css to styles/site.css. Updated the calls in: layout/default.');

    expect(storedSource('asset', 'css/theme.css'))->toBeNull()
        ->and(storedSource('layout', 'default')->body)->toContain("asset('styles/site.css')");
});

test('an asset duplicate copies the body under the new path', function (): void {
    $this->actingAs(sourceEditor(['themes.assets']))
        ->post(route('themes.sources.duplicate', ['slug' => 'default', 'type' => 'asset', 'name' => 'css/theme.css']), ['new_name' => 'css/theme-copy.css'])
        ->assertRedirect(route('themes.sources.index', ['slug' => 'default', 'type' => 'asset', 'name' => 'css/theme-copy.css']));

    expect(storedSource('asset', 'css/theme-copy.css')->body)->toBe(storedSource('asset', 'css/theme.css')->body);
});

test('a layout rename of the active theme moves the pages that pick it', function (bool $active): void {
    $this->theme->update(['is_active' => $active]);
    $page = Page::factory()->create(['layout' => 'blank']);

    $this->actingAs(sourceEditor(['themes.layouts']))
        ->put(route('themes.sources.rename', ['slug' => 'default', 'type' => 'layout', 'name' => 'blank']), ['new_name' => 'plain'])
        ->assertRedirect(route('themes.sources.index', ['slug' => 'default', 'type' => 'layout', 'name' => 'plain']));

    expect(storedSource('layout', 'plain'))->not->toBeNull()
        ->and($page->fresh()->layout)->toBe($active ? 'plain' : 'blank');
})->with(['active theme' => true, 'inactive theme' => false]);

test('a layout that pages of the active theme pick cannot be deleted', function (): void {
    $this->theme->update(['is_active' => true]);
    Page::factory()->create(['layout' => 'blank']);

    $this->actingAs(sourceEditor(['themes.layouts']))
        ->from(route('themes.sources.index', ['slug' => 'default', 'type' => 'layout']))
        ->delete(route('themes.sources.destroy', ['slug' => 'default', 'type' => 'layout', 'name' => 'blank']))
        ->assertRedirect(route('themes.sources.index', ['slug' => 'default', 'type' => 'layout']));

    expect(storedSource('layout', 'blank'))->not->toBeNull();
});

test('the default layout cannot be renamed, but it can be duplicated', function (): void {
    $user = sourceEditor(['themes.layouts']);

    $this->actingAs($user)
        ->from(route('themes.sources.index', ['slug' => 'default', 'type' => 'layout']))
        ->put(route('themes.sources.rename', ['slug' => 'default', 'type' => 'layout', 'name' => 'default']), ['new_name' => 'main'])
        ->assertRedirect(route('themes.sources.index', ['slug' => 'default', 'type' => 'layout']));

    $this->actingAs($user)
        ->post(route('themes.sources.duplicate', ['slug' => 'default', 'type' => 'layout', 'name' => 'default']), ['new_name' => 'main'])
        ->assertRedirect();

    expect(storedSource('layout', 'default'))->not->toBeNull()
        ->and(storedSource('layout', 'main')->body)->toBe(storedSource('layout', 'default')->body);
});

test('the editor passes the flashed status to the page', function (): void {
    $this->actingAs(sourceEditor(['themes.partials']))
        ->withSession(['status' => 'Saved partial/page-header.'])
        ->get(route('themes.sources.index', ['slug' => 'default', 'type' => 'partial']))
        ->assertInertia(fn (Assert $page) => $page->where('status', 'Saved partial/page-header.'));
});

test('the editor sends its UI text in the app locale', function (): void {
    app()->setLocale('az');

    $this->actingAs(sourceEditor(['themes.partials']))
        ->get(route('themes.sources.index', ['slug' => 'default', 'type' => 'partial']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('translations.themes.revisions', 'Versiyalar')
            ->where('translations.common.save', 'Yadda saxla'));
});

test('an asset path is saved and restored through the editor routes', function (): void {
    $user = sourceEditor(['themes.assets']);
    $route = ['slug' => 'default', 'type' => 'asset', 'name' => 'css/theme.css'];
    $original = storedSource('asset', 'css/theme.css');
    $first = $original->revisions()->latest('id')->first();

    $this->actingAs($user)
        ->put(route('themes.sources.update', $route), ['body' => 'body{color:red}'])
        ->assertRedirect(route('themes.sources.index', $route));

    expect(storedSource('asset', 'css/theme.css')->body)->toBe('body{color:red}');

    $this->actingAs($user)
        ->post(route('themes.sources.restore', [...$route, 'revision' => $first->id]))
        ->assertRedirect();

    expect(storedSource('asset', 'css/theme.css')->body)->toBe($original->body);
});

test('a new JS asset is created on its first save', function (): void {
    $this->actingAs(sourceEditor(['themes.assets']))
        ->put(route('themes.sources.update', ['slug' => 'default', 'type' => 'asset', 'name' => 'js/menu.js']), ['body' => 'console.log(1);'])
        ->assertRedirect();

    expect(storedSource('asset', 'js/menu.js')->body)->toBe('console.log(1);');
});

test('an asset name must be a path that ends in .css or .js', function (string $name): void {
    $this->actingAs(sourceEditor(['themes.assets']))
        ->put('/admin/themes/default/sources/asset/'.$name, ['body' => 'x'])
        ->assertClientError();

    expect(storedSource('asset', $name))->toBeNull();
})->with(['notes.txt', 'css/theme', 'a/b/c/d/e.css', 'Css/theme.css']);

test('an asset that a source calls cannot be deleted, an unused one can', function (): void {
    app(ThemeSourceServiceContract::class)->save($this->theme, ThemeSourceTypeEnum::Asset, 'js/menu.js', null, 'console.log(1);');
    $user = sourceEditor(['themes.assets']);

    $this->actingAs($user)
        ->from(route('themes.sources.index', ['slug' => 'default', 'type' => 'asset']))
        ->delete(route('themes.sources.destroy', ['slug' => 'default', 'type' => 'asset', 'name' => 'css/theme.css']))
        ->assertRedirect(route('themes.sources.index', ['slug' => 'default', 'type' => 'asset']));

    $this->actingAs($user)
        ->delete(route('themes.sources.destroy', ['slug' => 'default', 'type' => 'asset', 'name' => 'js/menu.js']))
        ->assertRedirect(route('themes.sources.index', ['slug' => 'default', 'type' => 'asset']));

    expect(storedSource('asset', 'css/theme.css'))->not->toBeNull()
        ->and(app(ThemeSourceServiceContract::class)->usedBy(storedSource('asset', 'css/theme.css')))->toBe(['layout/default'])
        ->and(storedSource('asset', 'js/menu.js'))->toBeNull();
});
