<?php

use App\Models\User;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Tagler\Modules\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use Tagler\Modules\Auth\Models\Role;
use Tagler\Modules\Pages\Support\PagePath;
use Tagler\Modules\Theme\Contracts\ThemeServiceContract;
use Tagler\Modules\Theme\Contracts\ThemeSourceServiceContract;
use Tagler\Modules\Theme\Enums\ThemeSourceTypeEnum;
use Tagler\Modules\Theme\Support\PublicThemeView;
use Tests\Support\PageFixtures;
use Tests\Support\ThemeFixtures;

beforeEach(function (): void {
    (new RolesAndPermissionsSeeder)->run();
    $this->locale = config('app.locale');
    ThemeFixtures::installDefault();
    app(ThemeServiceContract::class)->activate('default');

    $this->themeRoot = ThemeFixtures::root();
    ThemeFixtures::install($this->themeRoot, 'alt', [
        'layouts/default.twig' => '<html><head>{{ cms_head() }}<link rel="stylesheet" href="{{ asset(\'css/alt.css\') }}"></head><body>{% block body %}{% endblock %}</body></html>',
        'templates/home.twig' => '{% extends layout %}{% block body %}<h1>Alt {{ page.title }}</h1>{{ content(\'intro\') }}{% endblock %}',
        'content/intro.'.config('app.locale').'.html' => '<p>Saved intro</p>',
        'assets/css/alt.css' => 'body { color: red; }',
    ]);

    PageFixtures::create(['is_homepage' => true, 'status' => 'published'], [
        'locale' => $this->locale,
        'title' => 'Welcome',
        'slug' => 'home',
        'path' => PagePath::HOMEPAGE,
    ]);
});

afterEach(function (): void {
    ThemeFixtures::remove($this->themeRoot);
});

/**
 * @param  list<string>  $permissions
 */
function previewUser(array $permissions): User
{
    $role = Role::create(['name' => 'Preview '.Str::random(8), 'guard_name' => 'web']);
    $role->givePermissionTo($permissions);

    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}

test('the theme preview needs the themes.index permission', function (): void {
    $this->actingAs(previewUser(['pages.index']))
        ->get(route('themes.preview', 'alt'))
        ->assertForbidden();
});

test('the preview answers 404 for an unknown theme', function (): void {
    $this->actingAs(previewUser(['themes.index']))
        ->get(route('themes.preview', 'no-such-theme'))
        ->assertNotFound();
});

test('an admin browses the public site with an inactive theme, never indexed or cached', function (): void {
    $this->actingAs(previewUser(['themes.index']))
        ->get(route('themes.preview', 'alt'))
        ->assertRedirect(route('home'));

    $this->get("/{$this->locale}")
        ->assertOk()
        ->assertSee('<h1>Alt Welcome</h1>', false)
        ->assertSee('<p>Saved intro</p>', false)
        ->assertSee(__('theme.preview.exit'))
        ->assertSee(route('themes.preview.exit'), false)
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertHeader('Cache-Control', 'no-store, private');
});

test('a visitor who is not logged in sees the active theme even with a preview in the session', function (): void {
    $this->withSession([PublicThemeView::PREVIEW_SESSION_KEY => ['slug' => 'alt', 'sources' => []]])
        ->get("/{$this->locale}")
        ->assertOk()
        ->assertSee('<main class="theme-default"', false)
        ->assertDontSee('Alt Welcome')
        ->assertDontSee(__('theme.preview.exit'));
});

test('exit ends the preview', function (): void {
    $this->actingAs(previewUser(['themes.index']))->get(route('themes.preview', 'alt'));

    $this->from("/{$this->locale}")
        ->post(route('themes.preview.exit'))
        ->assertRedirect("/{$this->locale}")
        ->assertSessionMissing(PublicThemeView::PREVIEW_SESSION_KEY);

    $this->get("/{$this->locale}")->assertSee('<main class="theme-default"', false);
});

test('an unsaved layout body shows on the page picked and is not saved', function (): void {
    $this->actingAs(previewUser(['themes.layouts']))
        ->postJson(route('themes.sources.preview', ['slug' => 'alt', 'type' => 'layout', 'name' => 'default']), [
            'body' => '<html><body><p>Unsaved layout</p>{% block body %}{% endblock %}</body></html>',
            'url' => "/{$this->locale}",
        ])
        ->assertOk()
        ->assertJson(['url' => "/{$this->locale}"]);

    $this->get("/{$this->locale}")
        ->assertOk()
        ->assertSee('<p>Unsaved layout</p>', false)
        ->assertSee(__('theme.preview.unsaved', ['source' => 'layout/default']));

    expect(app(ThemeSourceServiceContract::class)->find('alt', ThemeSourceTypeEnum::Layout, 'default', null)->body)
        ->not->toContain('Unsaved layout');
});

test('an unsaved content block shows in its locale', function (): void {
    $this->actingAs(previewUser(['themes.content']))
        ->postJson(route('themes.sources.preview', ['slug' => 'alt', 'type' => 'content', 'name' => 'intro']), [
            'bodies' => [$this->locale => '<p>Unsaved intro</p>'],
            'url' => "/{$this->locale}",
        ])
        ->assertOk();

    $this->get("/{$this->locale}")
        ->assertSee('<p>Unsaved intro</p>', false)
        ->assertDontSee('Saved intro');
});

test('an unsaved asset is inlined as a data address', function (): void {
    $this->actingAs(previewUser(['themes.assets']))
        ->postJson(route('themes.sources.preview', ['slug' => 'alt', 'type' => 'asset', 'name' => 'css/alt.css']), [
            'body' => 'body { color: blue; }',
            'url' => "/{$this->locale}",
        ])
        ->assertOk();

    $this->get("/{$this->locale}")
        ->assertSee('href="data:text/css;base64,'.base64_encode('body { color: blue; }').'"', false);
});

test('a source preview needs the permission of its type', function (): void {
    $this->actingAs(previewUser(['themes.index', 'themes.content']))
        ->postJson(route('themes.sources.preview', ['slug' => 'alt', 'type' => 'layout', 'name' => 'default']), [
            'body' => '',
            'url' => "/{$this->locale}",
        ])
        ->assertForbidden();
});

test('a source preview only goes to a page of this site', function (string $url): void {
    $this->actingAs(previewUser(['themes.layouts']))
        ->postJson(route('themes.sources.preview', ['slug' => 'alt', 'type' => 'layout', 'name' => 'default']), [
            'body' => '',
            'url' => $url,
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('url');
})->with(['other host' => '//example.com', 'backslash' => '/\\example.com', 'absolute' => 'https://example.com']);

test('a render error shows its source and line in the preview', function (): void {
    $this->actingAs(previewUser(['themes.templates']))
        ->postJson(route('themes.sources.preview', ['slug' => 'alt', 'type' => 'template', 'name' => 'home']), [
            'body' => "{% extends layout %}\n{% block body %}\n{% partial 'missing' %}\n{% endblock %}",
            'url' => "/{$this->locale}",
        ])
        ->assertOk();

    $this->get("/{$this->locale}")
        ->assertStatus(Response::HTTP_INTERNAL_SERVER_ERROR)
        ->assertSee(__('theme.preview.error_title'))
        ->assertSee(__('theme.preview.error_at', ['source' => 'templates/home', 'line' => 3]))
        ->assertSee('partials/missing')
        ->assertSee(__('theme.preview.exit'));
});

test('outside a preview a render error is a plain server error without details', function (): void {
    config(['app.debug' => false]);
    app(ThemeSourceServiceContract::class)->save(
        app(ThemeServiceContract::class)->modelOrFail('default'),
        ThemeSourceTypeEnum::Template,
        'home',
        null,
        "{% extends layout %}{% block body %}{% partial 'missing' %}{% endblock %}",
    );

    $this->get("/{$this->locale}")
        ->assertStatus(Response::HTTP_INTERNAL_SERVER_ERROR)
        ->assertDontSee('partials/missing')
        ->assertDontSee(__('theme.preview.error_title'));
});

test('the editor offers the public pages to preview on', function (): void {
    $this->actingAs(previewUser(['themes.layouts']))
        ->get(route('themes.sources.index', ['slug' => 'alt', 'type' => 'layout']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('preview_pages.0.key', 'home')
            ->where('preview_pages.0.url', "/{$this->locale}")
            ->where('preview_pages.1.key', 'blog')
            ->where('preview_pages.2.key', 'not_found'));
});
