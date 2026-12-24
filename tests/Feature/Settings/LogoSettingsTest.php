<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Inertia\Testing\AssertableInertia;
use Tagler\Modules\Settings\Enums\SettingKeyEnum;

beforeEach(fn () => Storage::fake('public'));

test('an uploaded logo keeps its proportions and never grows', function (string $extension, int $width, int $height, array $expected): void {
    setting()->setMany(['app_logo' => UploadedFile::fake()->image("logo.{$extension}", $width, $height)]);

    $path = str_replace('/storage/', '', setting()->string(SettingKeyEnum::AppLogo));
    [$storedWidth, $storedHeight, $type] = getimagesizefromstring(Storage::disk('public')->get($path));

    expect([$storedWidth, $storedHeight])->toBe($expected)->and($type)->toBe(IMAGETYPE_PNG);
})->with([
    'wide' => ['jpg', 1024, 256, [512, 128]],
    'tall' => ['png', 100, 1000, [51, 512]],
    'small webp' => ['webp', 120, 40, [120, 40]],
]);

test('the favicon stays a 32x32 square', function (): void {
    setting()->setMany(['favicon' => UploadedFile::fake()->image('icon.png', 200, 100)]);

    $path = str_replace('/storage/', '', setting()->string(SettingKeyEnum::Favicon));

    expect(array_slice(getimagesizefromstring(Storage::disk('public')->get($path)), 0, 2))->toBe([32, 32]);
});

test('the logo accepts only small PNG, JPEG and WebP images', function (Closure $file, bool $passes): void {
    expect(Validator::make(['logo' => $file()], ['logo' => SettingKeyEnum::AppLogo->rules()])->passes())->toBe($passes);
})->with([
    'png' => [fn () => UploadedFile::fake()->image('logo.png', 300, 80), true],
    'jpeg' => [fn () => UploadedFile::fake()->image('logo.jpg', 300, 80), true],
    'webp' => [fn () => UploadedFile::fake()->image('logo.webp', 300, 80), true],
    'svg' => [fn () => UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'), false],
    'too wide' => [fn () => UploadedFile::fake()->image('logo.png', 5000, 10), false],
]);

test('the login page gets the bundled logo until one is uploaded', function (): void {
    $this->get(route('login'))->assertInertia(fn (AssertableInertia $page) => $page->where('logo', '/logo.svg'));

    setting()->setMany(['app_logo' => UploadedFile::fake()->image('logo.png', 300, 80)]);

    $this->get(route('login'))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('logo', fn (string $logo): bool => str_starts_with($logo, '/storage/settings/')));
});
