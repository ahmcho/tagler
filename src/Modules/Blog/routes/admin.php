<?php

use Illuminate\Support\Facades\Route;
use Tagler\Modules\Blog\Controllers\Admin\BlogDumpController;
use Tagler\Modules\Blog\Controllers\Admin\BlogImportController;
use Tagler\Modules\Blog\Controllers\Admin\CategoryController;
use Tagler\Modules\Blog\Controllers\Admin\PostBatchController;
use Tagler\Modules\Blog\Controllers\Admin\PostController;
use Tagler\Modules\Blog\Controllers\Admin\SeriesController;
use Tagler\Modules\Blog\Controllers\Admin\TagController;
use Tagler\Modules\Pages\Enums\LocaleEnum;

Route::prefix('admin')->middleware(['auth', 'verified'])->group(function (): void {
    Route::get('posts-authors-search', [PostController::class, 'authorsSearch'])->name('posts.authors-search');
    Route::get('posts-series-search', [PostController::class, 'seriesSearch'])->name('posts.series-search');
    Route::get('posts-categories-search', [PostController::class, 'categoriesSearch'])->name('posts.categories-search');
    Route::get('posts-tags-search', [PostController::class, 'tagsSearch'])->name('posts.tags-search');
    Route::get('posts-social-preview', [PostController::class, 'socialPreview'])->name('posts.social-preview');

    Route::post('posts/batch/status', [PostBatchController::class, 'status'])->name('posts.batch.status');
    Route::post('posts/batch/delete', [PostBatchController::class, 'delete'])->name('posts.batch.delete');

    Route::prefix('posts/import')->name('posts.import.')->group(function (): void {
        Route::post('test', [BlogImportController::class, 'test'])->middleware('throttle:20,1')->name('test');
        Route::post('analyze', [BlogImportController::class, 'analyze'])->name('analyze');
        Route::post('/', [BlogImportController::class, 'import'])->name('start');
        Route::get('state', [BlogImportController::class, 'state'])->name('state');
        Route::post('cancel', [BlogImportController::class, 'cancel'])->name('cancel');
        Route::post('dump/upload', [BlogDumpController::class, 'upload'])->name('dump.upload');
        Route::post('dump', [BlogDumpController::class, 'load'])->name('dump.load');
        Route::delete('dump', [BlogDumpController::class, 'drop'])->name('dump.drop');
        Route::get('dump/{source}', [BlogDumpController::class, 'show'])->name('dump.show');
    });

    Route::resource('posts', PostController::class)
        ->names('posts')
        ->except(['show']);

    Route::post('posts/{post}/publish', [PostController::class, 'publish'])->name('posts.publish');
    Route::get('posts/{post}/preview/{locale}', [PostController::class, 'preview'])
        ->where(['locale' => implode('|', LocaleEnum::codes())])
        ->name('posts.preview');
    Route::get('posts/{post}/view-online', [PostController::class, 'viewOnline'])->name('posts.view-online');
    Route::post('posts/{post}/unpublish', [PostController::class, 'unpublish'])->name('posts.unpublish');

    Route::resource('series', SeriesController::class)
        ->names('series')
        ->parameters(['series' => 'series'])
        ->except(['show']);

    Route::put('series/{series}/reorder', [SeriesController::class, 'reorder'])->name('series.reorder');

    Route::get('categories-parent-search', [CategoryController::class, 'parentSearch'])->name('categories.parent-search');
    Route::put('categories/reorder', [CategoryController::class, 'reorder'])->name('categories.reorder');

    Route::resource('categories', CategoryController::class)
        ->names('categories')
        ->except(['show']);

    Route::resource('tags', TagController::class)
        ->names('tags')
        ->except(['show']);
});
