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

/*
 * A POST to a page calls an on{Event}() handler of its code section. See PageCodeRunner.
 */
Route::post('/', PublicPageController::class)
    ->middleware('throttle:page-code')
    ->name('home.handler');

Route::post('{locale}/{path?}', PublicPageController::class)
    ->where(['locale' => $localeCodes, 'path' => '.*'])
    ->middleware('throttle:page-code')
    ->name('pages.localized.handler');

Route::fallback(PublicNotFoundController::class);
