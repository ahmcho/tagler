<?php

use App\Models\User;
use Tagler\Modules\Auth\Database\Seeders\RolesAndPermissionsSeeder;
use Tagler\Modules\Media\Models\Media;
use Tagler\Modules\Settings\Enums\SettingKeyEnum;
use Tagler\Modules\Settings\Services\Contracts\SettingServiceContract;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);

    $this->admin = User::factory()->create();
    $this->admin->assignRole('Admin');
});

/**
 * @param  array<string, mixed>  $settings
 */
function saveSeoSettings(array $settings): mixed
{
    return test()->actingAs(test()->admin)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->put(route('settings.update'), ['settings' => [
            'app_name' => 'Tagler',
            'date_format' => SettingKeyEnum::DateFormat->defaultValue(),
            'datetime_format' => SettingKeyEnum::DateTimeFormat->defaultValue(),
            'time_format' => SettingKeyEnum::TimeFormat->defaultValue(),
            'timezone' => config('app.timezone'),
            'media_link_ttl_minutes' => '15',
            'max_image_preview' => 'large',
            'blog_posts_per_page' => '10',
            ...$settings,
        ]]);
}

test('the default sharing image and the X handle are optional and saved', function (): void {
    $image = Media::factory()->public()->create(['mime_type' => 'image/png', 'size' => 1000]);

    saveSeoSettings(['default_og_image' => $image->uuid, 'twitter_site' => '@tagler'])->assertSessionHasNoErrors();

    expect(app(SettingServiceContract::class)->string(SettingKeyEnum::DefaultOgImage))->toBe($image->uuid)
        ->and(app(SettingServiceContract::class)->string(SettingKeyEnum::TwitterSite))->toBe('@tagler');

    saveSeoSettings(['default_og_image' => null, 'twitter_site' => null])->assertSessionHasNoErrors();

    expect(app(SettingServiceContract::class)->string(SettingKeyEnum::DefaultOgImage))->toBe('');
});

test('the default sharing image must be shareable', function (): void {
    $image = Media::factory()->create(['mime_type' => 'image/png', 'size' => 1000]);

    saveSeoSettings(['default_og_image' => $image->uuid])
        ->assertSessionHasErrors(['settings.default_og_image' => __('meta.validation.image_not_public')]);
});

test('the X handle must be a valid handle', function (string $handle): void {
    saveSeoSettings(['twitter_site' => $handle])->assertSessionHasErrors('settings.twitter_site');
})->with(['spaces in it', '@'.str_repeat('a', 16), 'bad-handle']);

test('the title separator, image preview and verification codes are saved', function (): void {
    saveSeoSettings([
        'title_separator' => '|',
        'max_image_preview' => 'standard',
        'google_site_verification' => 'AbC-12_x',
        'bing_site_verification' => null,
    ])->assertSessionHasNoErrors();

    $settings = app(SettingServiceContract::class);

    expect($settings->string(SettingKeyEnum::TitleSeparator))->toBe('|')
        ->and($settings->string(SettingKeyEnum::MaxImagePreview))->toBe('standard')
        ->and($settings->string(SettingKeyEnum::GoogleVerification))->toBe('AbC-12_x');
});

test('invalid search settings are rejected', function (string $key, mixed $value): void {
    saveSeoSettings([$key => $value])->assertSessionHasErrors("settings.{$key}");
})->with([
    'long separator' => ['title_separator', '----'],
    'unknown preview' => ['max_image_preview', 'huge'],
    'missing preview' => ['max_image_preview', null],
    'pasted tag' => ['google_site_verification', '<meta name="google-site-verification" content="x">'],
    'spaces' => ['yandex_verification', 'a b'],
]);

test('an error names the setting by its label', function (): void {
    saveSeoSettings(['title_separator' => '----'])
        ->assertSessionHasErrors(['settings.title_separator' => __('validation.max.string', ['attribute' => __('translations.settings.title_separator'), 'max' => 3])]);
});

test('the search and social settings are on their own tab', function (): void {
    $fields = collect(app(SettingServiceContract::class)->fields())->keyBy('key');

    expect($fields['default_og_image'])->tab->toBe('seo')->required->toBeFalse()->input->value->toBe('media')
        ->and($fields['twitter_site'])->tab->toBe('seo')->required->toBeFalse();
});
