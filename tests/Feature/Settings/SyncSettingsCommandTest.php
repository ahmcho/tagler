<?php

use Illuminate\Support\Facades\Storage;
use Tagler\Modules\Settings\Enums\SettingKeyEnum;
use Tagler\Modules\Settings\Models\Setting;

test('the sync command adds missing settings with defaults and keeps stored values', function (): void {
    Setting::query()->delete();
    Setting::create(['key' => SettingKeyEnum::AppName->value, 'value' => 'Edited in admin', 'type' => SettingKeyEnum::AppName->type()]);

    $this->artisan('tagler:settings:sync')->assertSuccessful();

    expect(Setting::query()->count())->toBe(count(SettingKeyEnum::cases()))
        ->and(Setting::where('key', SettingKeyEnum::AppName->value)->value('value'))->toBe('Edited in admin')
        ->and(Setting::where('key', SettingKeyEnum::MediaLinkTtlMinutes->value)->value('value'))
        ->toBe(SettingKeyEnum::MediaLinkTtlMinutes->defaultValue())
        ->and(setting(SettingKeyEnum::AppName))->toBe('Edited in admin');
});

test('the --force option resets stored settings and deletes the uploaded favicon', function (): void {
    Storage::fake('public');
    Storage::disk('public')->put('settings/icon.png', 'png');
    Setting::query()->delete();
    Setting::create(['key' => SettingKeyEnum::AppName->value, 'value' => 'Edited in admin', 'type' => SettingKeyEnum::AppName->type()]);
    Setting::create(['key' => SettingKeyEnum::Favicon->value, 'value' => 'settings/icon.png', 'type' => SettingKeyEnum::Favicon->type()]);

    $this->artisan('tagler:settings:sync --force')->assertSuccessful();

    expect(Setting::where('key', SettingKeyEnum::AppName->value)->value('value'))->toBe(SettingKeyEnum::AppName->defaultValue())
        ->and(Setting::where('key', SettingKeyEnum::Favicon->value)->value('value'))->toBe('/favicon.ico');
    Storage::disk('public')->assertMissing('settings/icon.png');
});
