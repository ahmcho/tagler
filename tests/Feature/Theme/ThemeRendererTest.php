<?php

use Tagler\Modules\Media\Models\Media;
use Tagler\Modules\Pages\Support\PagePath;
use Tagler\Modules\Theme\Contracts\ThemeRegistryContract;
use Tagler\Modules\Theme\Contracts\ThemeSourceServiceContract;
use Tagler\Modules\Theme\Enums\ThemeSourceTypeEnum;
use Tagler\Modules\Theme\Models\Theme;
use Tagler\Modules\Theme\Support\ThemeRenderer;
use Tests\Support\PageFixtures;
use Twig\Error\Error;
use Twig\Error\SyntaxError;
use Twig\Sandbox\SecurityError;

beforeEach(function (): void {
    $this->theme = Theme::factory()->create(['slug' => 'demo']);
});

/**
 * Saves the sources and renders `templates/test` in a locale.
 *
 * @param  array<string, string>  $templates  Template name => body; `test` is the one rendered
 * @param  array<string, mixed>  $context
 */
function renderTheme(Theme $theme, array $templates, array $context = [], string $locale = 'en'): string
{
    foreach ($templates as $key => $body) {
        [$type, $name] = explode('/', $key, 2);
        app(ThemeSourceServiceContract::class)->save($theme, ThemeSourceTypeEnum::from($type), $name, null, $body);
    }

    $manifest = app(ThemeRegistryContract::class)->find($theme->slug);

    return app(ThemeRenderer::class)->render($manifest, 'templates/test', $locale, $context);
}

test('a template that uses a disallowed tag, filter or function is refused', function (string $body): void {
    renderTheme($this->theme, ['template/test' => $body]);
})->throws(SecurityError::class)->with([
    'include tag' => "{% include 'templates/test' %}",
    'map filter' => '{{ [1]|map(v => v)|join }}',
    'constant function' => "{{ constant('PHP_VERSION') }}",
]);

test('a template that calls a method on an object is refused', function (): void {
    renderTheme($this->theme, ['template/test' => '{{ item.delete() }}'], ['item' => new class
    {
        public function delete(): string
        {
            return 'deleted';
        }
    }]);
})->throws(SecurityError::class);

test('output is escaped unless the template marks it raw', function (): void {
    $html = renderTheme($this->theme, ['template/test' => '{{ value }}|{{ value|raw }}'], ['value' => '<b>x</b>']);

    expect($html)->toBe('&lt;b&gt;x&lt;/b&gt;|<b>x</b>');
});

test('a template extends a layout and includes a partial with values', function (): void {
    $html = renderTheme($this->theme, [
        'layout/base' => '<main>{% block body %}{% endblock %}</main>',
        'partial/greeting' => 'Hello {{ name }}',
        'template/test' => "{% extends 'layouts/base' %}{% block body %}{% partial 'greeting' with {name: 'Ann'} %}{% endblock %}",
    ]);

    expect($html)->toBe('<main>Hello Ann</main>');
});

test('content() reads the request locale, falls back to the fallback locale and sanitizes', function (): void {
    config(['app.fallback_locale' => 'en']);
    $sources = app(ThemeSourceServiceContract::class);
    $sources->save($this->theme, ThemeSourceTypeEnum::Content, 'intro', 'en', '<p>English</p><script>alert(1)</script>');
    $sources->save($this->theme, ThemeSourceTypeEnum::Content, 'intro', 'az', '<p>Azərbaycan</p>');

    $template = ['template/test' => "{{ content('intro') }}|{{ content('missing') }}"];

    expect(renderTheme($this->theme, $template, locale: 'az'))->toBe('<p>Azərbaycan</p>|')
        ->and(renderTheme($this->theme, $template, locale: 'ru'))->toBe('<p>English</p>|');
});

test('trans reads only the theme strings of the theme', function (): void {
    app('translator')->addLines(['theme.demo.hello' => 'Hi :name', 'theme.errors.unknown_theme' => 'Secret'], 'en');

    $html = renderTheme($this->theme, ['template/test' => "{{ 'hello'|trans({name: 'Ann'}) }}|{{ 'errors.unknown_theme'|trans }}"]);

    expect($html)->toBe('Hi Ann|theme.demo.errors.unknown_theme');
});

test('an edited source shows on the next render in the same process', function (): void {
    renderTheme($this->theme, ['template/test' => 'First']);

    expect(renderTheme($this->theme, ['template/test' => 'Second']))->toBe('Second');
});

test('pages() gives the live pages of the locale as a tree', function (): void {
    $parent = PageFixtures::create(['status' => 'published'], ['locale' => 'en', 'title' => 'Services', 'slug' => 'services', 'path' => 'services']);
    PageFixtures::create(['status' => 'published', 'parent_id' => $parent->id], ['locale' => 'en', 'title' => 'Web', 'slug' => 'web', 'path' => 'services/web']);
    PageFixtures::create(['status' => 'draft'], ['locale' => 'en', 'title' => 'Draft', 'slug' => 'draft', 'path' => 'draft']);
    PageFixtures::create(['is_homepage' => true, 'status' => 'published'], ['locale' => 'az', 'title' => 'Ana', 'slug' => 'home', 'path' => PagePath::HOMEPAGE]);

    $html = renderTheme($this->theme, [
        'template/test' => '{% for p in pages() %}[{{ p.title }} {{ p.url }}{% for c in p.children %} ({{ c.title }} {{ c.url }}){% endfor %}]{% endfor %}',
    ]);

    expect($html)->toBe('[Services /en/services (Web /en/services/web)]');
});

test('asset() gives a hashed address that changes with the body', function (): void {
    $sources = app(ThemeSourceServiceContract::class);
    $sources->save($this->theme, ThemeSourceTypeEnum::Asset, 'css/site.css', null, 'body{}');
    $first = renderTheme($this->theme, ['template/test' => "{{ asset('css/site.css') }}|{{ asset('css/missing.css') }}"]);

    $sources->save($this->theme, ThemeSourceTypeEnum::Asset, 'css/site.css', null, 'body{color:red}');
    $second = renderTheme($this->theme, ['template/test' => "{{ asset('css/site.css') }}"]);

    expect($first)->toMatch('#^/theme-assets/demo/[a-f0-9]{12}/css/site\.css\|$#')
        ->and($second)->not->toBe(rtrim($first, '|'));
});

test('media() gives the public address of a public file and nothing for a private or missing one', function (): void {
    $public = Media::factory()->public()->create();
    $private = Media::factory()->create();

    $html = renderTheme($this->theme, ['template/test' => '{{ media(public) }}|{{ media(private) }}|{{ media(0) }}'], [
        'public' => $public->id,
        'private' => $private->id,
    ]);

    expect($html)->toBe(rtrim(config('app.url'), '/').'/media/'.$public->uuid.'||');
});

test('a layout without cms_head() gets a save warning', function (): void {
    $sources = app(ThemeSourceServiceContract::class);

    expect($sources->warnings(ThemeSourceTypeEnum::Layout, '<head></head>'))->toBe([__('theme.warnings.missing_cms_head')])
        ->and($sources->warnings(ThemeSourceTypeEnum::Layout, '<head>{{ cms_head() }}</head>'))->toBe([])
        ->and($sources->warnings(ThemeSourceTypeEnum::Template, '<h1></h1>'))->toBe([]);
});

test('compile accepts a valid template that extends a layout of the theme', function (): void {
    app(ThemeSourceServiceContract::class)->save($this->theme, ThemeSourceTypeEnum::Layout, 'default', null, '{% block body %}{% endblock %}');
    $manifest = app(ThemeRegistryContract::class)->find($this->theme->slug);

    app(ThemeRenderer::class)->compile($manifest, ThemeSourceTypeEnum::Template, 'home', "{% extends 'layouts/default' %}{% block body %}{{ content('intro') }}{% endblock %}");
})->throwsNoExceptions();

test('compile throws with the line of a syntax error or a refused tag', function (string $body, string $error, int $line): void {
    $manifest = app(ThemeRegistryContract::class)->find($this->theme->slug);

    try {
        app(ThemeRenderer::class)->compile($manifest, ThemeSourceTypeEnum::Template, 'home', $body);
        $this->fail('No error was thrown.');
    } catch (Error $exception) {
        expect($exception)->toBeInstanceOf($error)
            ->and($exception->getTemplateLine())->toBe($line);
    }
})->with([
    'unclosed block' => ["<p>\n{% if true %}\n", SyntaxError::class, 3],
    'unknown function' => ["<p>\n\n{{ dump() }}", SyntaxError::class, 3],
    'include tag' => ["\n{% include 'partials/x' %}", SecurityError::class, 2],
]);
