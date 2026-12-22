<?php

use Illuminate\Support\Facades\Route;
use Tagler\Modules\Pages\Controllers\Admin\PageBatchController;
use Tagler\Modules\Pages\Controllers\Admin\PageController;
use Tagler\Modules\Pages\Controllers\Admin\PublicPageCacheController;
use Tagler\Modules\Pages\Enums\LocaleEnum;

Route::prefix('admin')->middleware(['auth', 'verified'])->group(function (): void {
    Route::post('pages/batch/status', [PageBatchController::class, 'status'])->name('pages.batch.status');
    Route::post('pages/batch/delete', [PageBatchController::class, 'delete'])->name('pages.batch.delete');

    Route::resource('pages', PageController::class)
        ->names('pages')
        ->parameters(['pages' => 'page'])
        ->except(['show']);

    Route::post('pages/{page}/publish', [PageController::class, 'publish'])->name('pages.publish');
    Route::post('pages/{page}/unpublish', [PageController::class, 'unpublish'])->name('pages.unpublish');
    Route::post('pages/{page}/homepage', [PageController::class, 'setHomepage'])->name('pages.homepage');
    Route::get('pages/{page}/preview/{locale}', [PageController::class, 'preview'])
        ->where('locale', implode('|', LocaleEnum::codes()))
        ->name('pages.preview');
    Route::get('pages/{page}/view-online', [PageController::class, 'viewOnline'])->name('pages.view-online');

    Route::post('pages/cache/clear', PublicPageCacheController::class)
        ->middleware('can:pages.clear-cache')
        ->name('pages.clear-cache');
});
