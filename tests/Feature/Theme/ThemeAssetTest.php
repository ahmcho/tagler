<?php

use Tagler\Modules\Theme\Contracts\ThemeSourceServiceContract;
use Tagler\Modules\Theme\Enums\ThemeSourceTypeEnum;
use Tagler\Modules\Theme\Models\Theme;

beforeEach(function (): void {
    $this->theme = Theme::factory()->create(['slug' => 'demo']);
    app(ThemeSourceServiceContract::class)->save($this->theme, ThemeSourceTypeEnum::Asset, 'css/site.css', null, 'body{color:red}');
    $this->hash = substr(md5('body{color:red}'), 0, 12);
});

test('an asset is served with its type and a long cache life', function (): void {
    $response = $this->get("/theme-assets/demo/{$this->hash}/css/site.css");

    $response->assertOk()
        ->assertHeader('Content-Type', 'text/css; charset=UTF-8')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeaderMissing('Set-Cookie');
    expect($response->getContent())->toBe('body{color:red}')
        ->and($response->headers->get('Cache-Control'))->toContain('max-age=31536000')->toContain('immutable');
});

test('an asset address with an old hash is not found', function (): void {
    $this->get('/theme-assets/demo/000000000000/css/site.css')->assertNotFound();
});

test('an unknown asset, theme or file type is not found', function (string $url): void {
    app(ThemeSourceServiceContract::class)->save($this->theme, ThemeSourceTypeEnum::Asset, 'notes.txt', null, 'body{color:red}');

    $this->get(str_replace('{hash}', $this->hash, $url))->assertNotFound();
})->with([
    'missing asset' => '/theme-assets/demo/{hash}/css/other.css',
    'other theme' => '/theme-assets/other/{hash}/css/site.css',
    'not css or js' => '/theme-assets/demo/{hash}/notes.txt',
]);
