<?php

use App\Modules\Auth\Providers\AuthServiceProvider;
use App\Modules\Blog\Providers\BlogServiceProvider;
use App\Modules\Media\Providers\MediaServiceProvider;
use App\Modules\Meta\Providers\MetaServiceProvider;
use App\Modules\Pages\Providers\PagesServiceProvider;
use App\Modules\Settings\Providers\SettingsServiceProvider;
use App\Modules\Theme\Providers\ThemeServiceProvider;
use App\Modules\Translation\Providers\TranslationServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\TypeScriptTransformerServiceProvider;

return [
    TranslationServiceProvider::class,
    AppServiceProvider::class,
    AuthServiceProvider::class,
    SettingsServiceProvider::class,
    MediaServiceProvider::class,
    MetaServiceProvider::class,
    PagesServiceProvider::class,
    BlogServiceProvider::class,
    ThemeServiceProvider::class,
    TypeScriptTransformerServiceProvider::class,
];
