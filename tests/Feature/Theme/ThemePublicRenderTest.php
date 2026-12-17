<?php

use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;
use Tagler\Modules\Pages\Support\PagePath;
use Tagler\Modules\Theme\Contracts\ThemeRegistryContract;
use Tagler\Modules\Theme\Contracts\ThemeServiceContract;
use Tagler\Modules\Theme\Contracts\ThemeSourceServiceContract;
use Tagler\Modules\Theme\Enums\ThemeSourceTypeEnum;
use Tagler\Modules\Theme\Models\Theme;
use Tests\Support\PageFixtures;
use Tests\Support\ThemeFixtures;

beforeEach(function (): void {
    $this->locale = config('app.locale');
    $this->defaultTheme = ThemeFixtures::installDefault();
    app(ThemeServiceContract::class)->activate('default');
});

afterEach(function (): void {
    if (isset($this->themeRoot)) {
        ThemeFixtures::remove($this->themeRoot);
    }
});

/**
 * @param  array<string, mixed>  $attributes
 */
function homepage(string $locale, array $attributes = []): void
{
    PageFixtures::create(['is_homepage' => true, 'status' => 'published', ...$attributes], [
        'locale' => $locale,
        'title' => 'Welcome',
        'slug' => 'home',
        'path' => PagePath::HOMEPAGE,
    ]);
}

test('the homepage at the root and at the locale renders the theme home template with Twig', function (string $url): void {
    homepage($this->locale);

    $this->get(str_replace('{locale}', $this->locale, $url))
        ->assertOk()
        ->assertHeader('Content-Type', 'text/html; charset=UTF-8')
        ->assertSee('<main class="theme-default"', false)
        ->assertSee('<h1>Welcome</h1>', false)
        ->assertSee('<title>Welcome', false);
})->with(['root' => '/', 'locale' => '/{locale}']);

test('a page renders its layout with its body, its child pages and the theme stylesheet', function (): void {
    $parent = PageFixtures::create(['status' => 'published'], ['locale' => $this->locale, 'title' => 'About', 'slug' => 'about', 'path' => 'about', 'body' => '<p>About us</p>']);
    PageFixtures::create(['status' => 'published', 'parent_id' => $parent->id], ['locale' => $this->locale, 'title' => 'Team', 'slug' => 'team', 'path' => 'about/team']);

    $this->get("/{$this->locale}/about")
        ->assertOk()
        ->assertSee('<div class="theme-default__body"><p>About us</p></div>', false)
        ->assertSee('<a href="/'.$this->locale.'/about/team">Team</a>', false)
        ->assertSee('/theme-assets/default/', false)
        ->assertSee('<link rel="canonical" href="'.url("/{$this->locale}/about").'"', false);
});

test('a page title is escaped in the HTML', function (): void {
    PageFixtures::create(['status' => 'published'], ['locale' => $this->locale, 'title' => '<script>alert(1)</script>', 'slug' => 'xss', 'path' => 'xss']);

    $this->get("/{$this->locale}/xss")
        ->assertOk()
        ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
        ->assertDontSee('<script>alert(1)</script>', false);
});

test('a page with the blank layout renders without the theme chrome', function (): void {
    PageFixtures::create(['status' => 'published', 'layout' => 'blank'], ['locale' => $this->locale, 'title' => 'Plain', 'slug' => 'plain', 'path' => 'plain']);

    $this->get("/{$this->locale}/plain")
        ->assertOk()
        ->assertSee('<h1>Plain</h1>', false)
        ->assertDontSee('theme-default', false);
});

test('a homepage with the blank layout uses it through the home template', function (): void {
    homepage($this->locale, ['layout' => 'blank']);

    $this->get('/')
        ->assertOk()
        ->assertSee('<h1>Welcome</h1>', false)
        ->assertDontSee('theme-default', false);
});

test('a page whose layout the theme lacks uses the default layout', function (): void {
    PageFixtures::create(['status' => 'published', 'layout' => 'missing'], ['locale' => $this->locale, 'title' => 'Fallback', 'slug' => 'fallback', 'path' => 'fallback']);

    $this->get("/{$this->locale}/fallback")
        ->assertOk()
        ->assertSee('<main class="theme-default"', false);
});

test('a preview of a draft homepage is themed and never indexed', function (): void {
    $page = PageFixtures::create(['is_homepage' => true, 'status' => 'draft', 'publish_date' => null, 'publish_time' => null], [
        'locale' => $this->locale,
        'title' => 'Draft home',
        'slug' => 'home',
        'path' => PagePath::HOMEPAGE,
    ]);

    $this->get(URL::temporarySignedRoute('pages.preview.show', now()->addMinutes(30), ['page' => $page, 'locale' => $this->locale]))
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertSee('<h1>Draft home</h1>', false);
});

test('the not-found page renders the theme 404 template with a 404 status', function (): void {
    $this->get("/{$this->locale}/no-such-page")
        ->assertNotFound()
        ->assertSee('<h1>Page not found</h1>', false)
        ->assertSee('<main class="theme-default"', false);
});

test('the not-found page is a server error when the active theme has no 404 template', function (): void {
    $root = $this->themeRoot = ThemeFixtures::root();
    ThemeFixtures::install($root, 'other');
    app(ThemeServiceContract::class)->activate('other');

    $this->get("/{$this->locale}/no-such-page")->assertStatus(Response::HTTP_INTERNAL_SERVER_ERROR);
});

test('switching the theme changes the homepage on the next request', function (): void {
    $root = $this->themeRoot = ThemeFixtures::root();
    ThemeFixtures::install($root, 'other', ['templates/home.twig' => '<p>Other {{ page.title }}</p>']);
    homepage($this->locale);
    $this->get('/')->assertSee('<h1>Welcome</h1>', false);

    app(ThemeServiceContract::class)->activate('other');

    $this->get('/')->assertOk()->assertSee('<p>Other Welcome</p>', false);
});

test('a homepage is a server error when the active theme has no home template', function (): void {
    $root = $this->themeRoot = ThemeFixtures::root();
    ThemeFixtures::install($root, 'other', ['templates/404.twig' => '<h1>Missing</h1>']);
    app(ThemeServiceContract::class)->activate('other');
    homepage($this->locale);

    $this->get('/')->assertStatus(Response::HTTP_INTERNAL_SERVER_ERROR);
});

test('with no active theme the site is unavailable', function (): void {
    Theme::query()->update(['is_active' => false]);
    app(ThemeRegistryContract::class)->forget();
    homepage($this->locale);

    $this->get('/')->assertStatus(Response::HTTP_SERVICE_UNAVAILABLE);
});

test('a saved theme source shows on the next request and flushes the public page cache', function (): void {
    homepage($this->locale);
    $this->get('/')->assertOk();
    $version = Cache::get('pages.public.version');

    app(ThemeSourceServiceContract::class)->save($this->defaultTheme, ThemeSourceTypeEnum::Template, 'home', null, '<p>Edited {{ page.title }}</p>');

    $this->get('/')->assertOk()->assertSee('<p>Edited Welcome</p>', false);
    expect(Cache::get('pages.public.version'))->toBe($version + 1);
});

test('an Inertia visit to a Twig page becomes a full page load', function (): void {
    homepage($this->locale);

    $this->get('/', ['X-Inertia' => 'true', 'X-Inertia-Version' => app(HandleInertiaRequests::class)->version(request())])
        ->assertStatus(Response::HTTP_CONFLICT)
        ->assertHeader('X-Inertia-Location', url('/'));
});
