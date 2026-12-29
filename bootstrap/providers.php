<?php

use App\Providers\AppServiceProvider;
use App\Providers\TypeScriptTransformerServiceProvider;
use Tagler\Crud\Providers\CrudServiceProvider;
use Tagler\Modules\Auth\Providers\AuthServiceProvider;
use Tagler\Modules\Blog\Providers\BlogServiceProvider;
use Tagler\Modules\Dashboard\Providers\DashboardServiceProvider;
use Tagler\Modules\Media\Providers\MediaServiceProvider;
use Tagler\Modules\Meta\Providers\MetaServiceProvider;
use Tagler\Modules\Notifications\Providers\NotificationsServiceProvider;
use Tagler\Modules\Pages\Providers\PagesServiceProvider;
use Tagler\Modules\Settings\Providers\SettingsServiceProvider;
use Tagler\Modules\Theme\Providers\ThemeServiceProvider;
use Tagler\Modules\Transfer\Providers\TransferServiceProvider;
use Tagler\Modules\Translation\Providers\TranslationServiceProvider;

return [
    CrudServiceProvider::class,
    TranslationServiceProvider::class,
    AppServiceProvider::class,
    AuthServiceProvider::class,
    SettingsServiceProvider::class,
    MediaServiceProvider::class,
    MetaServiceProvider::class,
    PagesServiceProvider::class,
    BlogServiceProvider::class,
    ThemeServiceProvider::class,
    NotificationsServiceProvider::class,
    DashboardServiceProvider::class,
    TransferServiceProvider::class,
    TypeScriptTransformerServiceProvider::class,
];
