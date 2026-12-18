<?php

use Illuminate\Support\Facades\Route;
use Tagler\Modules\Pages\Controllers\Public\PagePreviewController;
use Tagler\Modules\Pages\Controllers\Public\PublicNotFoundController;
use Tagler\Modules\Pages\Controllers\Public\PublicPageController;
use Tagler\Modules\Pages\Enums\LocaleEnum;

$localeCodes = implode('|', LocaleEnum::codes());

Route::get('/', PublicPageController::class)->name('home');

Route::get('preview/pages/{page}/{locale}', PagePreviewController::class)
    ->where(['locale' => $localeCodes])
    ->middleware('signed')
    ->name('pages.preview.show');

Route::get('{locale}/{path?}', PublicPageController::class)
    ->where(['locale' => $localeCodes, 'path' => '.*'])
    ->name('pages.localized');

Route::fallback(PublicNotFoundController::class);
