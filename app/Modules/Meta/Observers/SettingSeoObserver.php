<?php

namespace App\Modules\Meta\Observers;

use App\Modules\Meta\Events\SeoDefaultsChanged;
use App\Modules\Settings\Enums\SettingKeyEnum;
use App\Modules\Settings\Models\Setting;

/**
 * The site name, the default Open Graph image and the X handle appear in every owner's meta.
 */
class SettingSeoObserver
{
    private const array KEYS = [SettingKeyEnum::AppName, SettingKeyEnum::DefaultOgImage, SettingKeyEnum::TwitterSite];

    public function saved(Setting $setting): void
    {
        if (($setting->wasRecentlyCreated || $setting->wasChanged('value')) && in_array(SettingKeyEnum::tryFrom($setting->key), self::KEYS, true)) {
            SeoDefaultsChanged::dispatch();
        }
    }
}
