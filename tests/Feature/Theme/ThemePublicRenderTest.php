<?php

use App\Modules\Pages\Support\PagePath;
use App\Modules\Theme\Contracts\ThemeRegistryContract;
use App\Modules\Theme\Contracts\ThemeServiceContract;
use App\Modules\Theme\Models\Theme;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\PageFixtures;
use Tests\Support\ThemeFixtures;

beforeEach(function (): void {
    // Theme components live in app/Modules/Theme/themes and load in the browser, not from the Inertia pages folder.
    config(['inertia.testing.ensure_pages_exist' => false]);

    $this->locale = config('app.locale');
    ThemeFixtures::installDefault();
    app(ThemeServiceContract::class)->activate('default');
});

afterEach(function (): void {
    if (isset($this->themeRoot)) {
        ThemeFixtures::remove($this->themeRoot);
    }
});

function homepage(string $locale): void
{
    PageFixtures::create(['is_homepage' => true, 'status' => 'published'], [
        'locale' => $locale,
        'title' => 'Welcome',
        'slug' => 'home',
        'path' => PagePath::HOMEPAGE,
    ]);
}

test('the homepage at the root uses the theme home template', function (): void {
    homepage($this->locale);

    $this->get('/')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('theme/default/home')
            ->where('page.title', 'Welcome'));
});

test('the locale homepage uses the theme home template too', function (): void {
    homepage($this->locale);

    $this->get("/{$this->locale}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('theme/default/home'));
});

test('a page that is not the homepage uses the theme page template', function (): void {
    PageFixtures::create(['status' => 'published'], ['locale' => $this->locale, 'title' => 'About', 'slug' => 'about', 'path' => 'about']);

    $this->get("/{$this->locale}/about")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('theme/default/page'));
});

test('a page with the theme layout turned off uses the plain view', function (): void {
    PageFixtures::create(['status' => 'published', 'theme_layout' => false], ['locale' => $this->locale, 'title' => 'Plain', 'slug' => 'plain', 'path' => 'plain']);

    $this->get("/{$this->locale}/plain")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('pages/public/show'));
});

test('a homepage with the theme layout turned off uses the plain view', function (): void {
    PageFixtures::create(['is_homepage' => true, 'status' => 'published', 'theme_layout' => false], [
        'locale' => $this->locale,
        'title' => 'Plain home',
        'slug' => 'home',
        'path' => PagePath::HOMEPAGE,
    ]);

    $this->get('/')->assertInertia(fn (Assert $page) => $page->component('pages/public/show'));
});

test('a preview of the homepage is themed too', function (): void {
    $page = PageFixtures::create(['is_homepage' => true, 'status' => 'draft', 'publish_date' => null, 'publish_time' => null], [
        'locale' => $this->locale,
        'title' => 'Draft home',
        'slug' => 'home',
        'path' => PagePath::HOMEPAGE,
    ]);

    $this->get(URL::temporarySignedRoute('pages.preview.show', now()->addMinutes(30), ['page' => $page, 'locale' => $this->locale]))
        ->assertOk()
        ->assertInertia(fn (Assert $inertia) => $inertia->component('theme/default/home'));
});

test('the not-found page uses the theme not-found template', function (): void {
    $this->get("/{$this->locale}/no-such-page")
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page
            ->component('theme/default/not-found')
            ->where('page.title', 'Page not found'));
});

test('the not-found page falls back to the plain view when the active theme has no 404 template', function (): void {
    $root = $this->themeRoot = ThemeFixtures::root();

    ThemeFixtures::install($root, 'other');
    app(ThemeServiceContract::class)->activate('other');

    $this->get("/{$this->locale}/no-such-page")
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page->component('pages/public/not-found'));
});

test('switching the theme changes the homepage on the next request', function (): void {
    $root = $this->themeRoot = ThemeFixtures::root();

    ThemeFixtures::install($root, 'other');
    homepage($this->locale);

    $this->get('/')->assertInertia(fn (Assert $page) => $page->component('theme/default/home'));

    app(ThemeServiceContract::class)->activate('other');

    $this->get('/')->assertInertia(fn (Assert $page) => $page->component('theme/other/home'));
});

test('a homepage falls back to the plain view when the active theme has no home template', function (): void {
    $root = $this->themeRoot = ThemeFixtures::root();

    ThemeFixtures::install($root, 'other', ['templates/404.twig' => '<h1>Missing</h1>']);
    app(ThemeServiceContract::class)->activate('other');
    homepage($this->locale);

    $this->get('/')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('pages/public/show'));
});

test('with no active theme the homepage uses the plain view', function (): void {
    Theme::query()->update(['is_active' => false]);
    app(ThemeRegistryContract::class)->forget();

    homepage($this->locale);

    $this->get('/')->assertInertia(fn (Assert $page) => $page->component('pages/public/show'));
});
