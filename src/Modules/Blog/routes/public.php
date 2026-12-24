<?php

use App\Enums\ModuleEnum;
use App\Http\Middleware\EnsureModuleIsEnabled;
use Illuminate\Support\Facades\Route;
use Tagler\Modules\Blog\Controllers\Public\PostPreviewController;
use Tagler\Modules\Blog\Controllers\Public\PublicBlogController;
use Tagler\Modules\Blog\Middleware\CountPostView;
use Tagler\Modules\Pages\Enums\LocaleEnum;

/*
 * This file loads before the Pages routes (module folders load in name order), so these routes win over the
 * Pages catch-all. `blog` is also a reserved page path in the Pages config.
 */
$localeCodes = implode('|', LocaleEnum::codes());
$blogPath = config('modules.blog.path');

Route::middleware(EnsureModuleIsEnabled::class.':'.ModuleEnum::Blog->value)->group(function () use ($localeCodes, $blogPath): void {
    Route::get("{locale}/{$blogPath}", [PublicBlogController::class, 'index'])
        ->where(['locale' => $localeCodes])
        ->name('blog.public.index');

    Route::get("{locale}/{$blogPath}/feed.xml", [PublicBlogController::class, 'feed'])
        ->where(['locale' => $localeCodes])
        ->name('blog.public.feed');

    $slugPattern = '[a-z0-9]+(?:-[a-z0-9]+)*';

    Route::get("{locale}/{$blogPath}/category/{slug}", [PublicBlogController::class, 'category'])
        ->where(['locale' => $localeCodes, 'slug' => $slugPattern])
        ->name('blog.public.category');

    Route::get("{locale}/{$blogPath}/tag/{slug}", [PublicBlogController::class, 'tag'])
        ->where(['locale' => $localeCodes, 'slug' => $slugPattern])
        ->name('blog.public.tag');

    Route::get("{locale}/{$blogPath}/{slug}", [PublicBlogController::class, 'show'])
        ->where(['locale' => $localeCodes, 'slug' => $slugPattern])
        ->middleware(CountPostView::class)
        ->name('blog.public.show');

    /*
     * A POST to a post calls an on{Event}() handler of its code section. See PageCodeRunner.
     */
    Route::post("{locale}/{$blogPath}/{slug}", [PublicBlogController::class, 'show'])
        ->where(['locale' => $localeCodes, 'slug' => $slugPattern])
        ->middleware('throttle:page-code')
        ->name('blog.public.handler');

    Route::get('preview/posts/{post}/{locale}', PostPreviewController::class)
        ->where(['locale' => $localeCodes])
        ->middleware('signed')
        ->name('blog.preview.show');
});
