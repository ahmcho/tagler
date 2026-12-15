<?php

use App\Modules\Blog\Controllers\PostController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->middleware(['auth', 'verified'])->group(function (): void {
    Route::get('posts-authors-search', [PostController::class, 'authorsSearch'])->name('posts.authors-search');
    Route::get('posts-series-search', [PostController::class, 'seriesSearch'])->name('posts.series-search');

    Route::resource('posts', PostController::class)
        ->names('posts')
        ->except(['show']);

    Route::post('posts/{post}/publish', [PostController::class, 'publish'])->name('posts.publish');
    Route::post('posts/{post}/unpublish', [PostController::class, 'unpublish'])->name('posts.unpublish');
});
