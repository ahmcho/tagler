<?php

use App\Modules\Theme\Controllers\ThemeController;
use App\Modules\Theme\Controllers\ThemePreviewController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->middleware(['auth', 'verified'])->group(function (): void {
    Route::get('themes', [ThemeController::class, 'index'])
        ->middleware('can:themes.index')
        ->name('themes.index');

    Route::post('themes/{slug}/activate', [ThemeController::class, 'activate'])
        ->where('slug', '[a-z][a-z0-9-]{1,39}')
        ->middleware('can:themes.activate')
        ->name('themes.activate');

    Route::get('themes/{slug}/settings', [ThemeController::class, 'settings'])
        ->where('slug', '[a-z][a-z0-9-]{1,39}')
        ->middleware('can:themes.update')
        ->name('themes.settings');

    Route::put('themes/{slug}/settings', [ThemeController::class, 'updateSettings'])
        ->where('slug', '[a-z][a-z0-9-]{1,39}')
        ->middleware('can:themes.update')
        ->name('themes.settings.update');

    Route::get('themes/{slug}/preview/{template}', ThemePreviewController::class)
        ->where('slug', '[a-z][a-z0-9-]{1,39}')
        ->where('template', '[a-z][a-z0-9.-]*')
        ->middleware('can:themes.index')
        ->name('themes.preview');
});
