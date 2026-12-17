<?php

use Tagler\Modules\Theme\Enums\ThemeSourceTypeEnum;
use Tagler\Modules\Theme\Exceptions\InvalidThemeException;
use Tagler\Modules\Theme\Support\ThemePackageReader;
use Tests\Support\ThemeFixtures;

afterEach(function (): void {
    if (isset($this->themeRoot)) {
        ThemeFixtures::remove($this->themeRoot);
    }
});

test('the bundled default package has its layouts, templates and stylesheet', function (): void {
    $package = app(ThemePackageReader::class)->read(base_path('src/Modules/Theme/themes/default'));

    $keys = array_map(fn (array $source): string => $source['type']->value.'/'.$source['name'], $package->sources);

    expect($package->name)->toBe('Default Theme')
        ->and($keys)->toContain('layout/default', 'layout/blank', 'template/home', 'template/blog-index', 'template/blog-post', 'template/404', 'asset/css/theme.css')
        ->and($keys)->not->toContain('asset/js/index.tsx');
});

test('a package keeps the locale of a content block and the path of an asset', function (): void {
    $root = $this->themeRoot = ThemeFixtures::root();

    $folder = ThemeFixtures::write($root, 'sample', ThemeFixtures::manifest('sample'), [
        'content/intro.az.html' => '<p>Salam</p>',
        'assets/js/menu.js' => 'console.log(1);',
    ]);

    expect(app(ThemePackageReader::class)->read($folder)->sources)->toBe([
        ['type' => ThemeSourceTypeEnum::Content, 'name' => 'intro', 'locale' => 'az', 'body' => '<p>Salam</p>'],
        ['type' => ThemeSourceTypeEnum::Asset, 'name' => 'js/menu.js', 'locale' => null, 'body' => 'console.log(1);'],
    ]);
});

test('an invalid package is rejected', function (array $manifestOverrides, array $files, string $folderName): void {
    $root = $this->themeRoot = ThemeFixtures::root();

    $folder = ThemeFixtures::write($root, $folderName, ThemeFixtures::manifest('bad', $manifestOverrides), $files);

    app(ThemePackageReader::class)->read($folder);
})->throws(InvalidThemeException::class)->with([
    'empty name' => [['name' => ''], [], 'bad'],
    'slug differs from the folder' => [[], [], 'other-folder'],
    'newer Tagler major version' => [['requires' => ['tagler' => '^2.0', 'php' => '^8.4']], [], 'bad'],
    'newer PHP' => [['requires' => ['tagler' => '^1.0', 'php' => '^9.0']], [], 'bad'],
    'old schema version' => [['schema_version' => 1], [], 'bad'],
    'unknown manifest key' => [['frontend' => ['framework' => 'react']], [], 'bad'],
    'PHP file in templates' => [[], ['templates/home.php' => '<?php echo 1;'], 'bad'],
    'image in assets' => [[], ['assets/logo.png' => 'png'], 'bad'],
    'content for an unknown locale' => [[], ['content/intro.de.html' => '<p>Hallo</p>'], 'bad'],
]);

test('a package without theme.json is rejected', function (): void {
    $root = $this->themeRoot = ThemeFixtures::root();

    app(ThemePackageReader::class)->read(ThemeFixtures::write($root, 'bad', null));
})->throws(InvalidThemeException::class);

test('a source that is a link is rejected', function (): void {
    $root = $this->themeRoot = ThemeFixtures::root();

    $folder = ThemeFixtures::write($root, 'linked', ThemeFixtures::manifest('linked'), []);
    mkdir($folder.'/partials');
    symlink(base_path('.env'), $folder.'/partials/secret.twig');

    app(ThemePackageReader::class)->read($folder);
})->throws(InvalidThemeException::class, 'is missing or is a link');

test('reading a package never runs code from it', function (): void {
    $root = $this->themeRoot = ThemeFixtures::root();
    $marker = storage_path('framework/testing/theme-executed-'.uniqid().'.txt');

    $folder = ThemeFixtures::write($root, 'untrusted', ThemeFixtures::manifest('untrusted'));
    file_put_contents($folder.'/hook.php', "<?php file_put_contents('{$marker}', 'ran');");

    app(ThemePackageReader::class)->read($folder);

    expect(file_exists($marker))->toBeFalse();
});
