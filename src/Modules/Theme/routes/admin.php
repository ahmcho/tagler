<?php

use Illuminate\Support\Facades\Route;
use Tagler\Modules\Theme\Controllers\Admin\ThemeController;
use Tagler\Modules\Theme\Controllers\Admin\ThemePreviewController;
use Tagler\Modules\Theme\Controllers\Admin\ThemeSourceController;
use Tagler\Modules\Theme\Support\ThemePackageReader;

Route::prefix('admin')->middleware(['auth', 'verified'])->group(function (): void {
    Route::get('themes', [ThemeController::class, 'index'])
        ->middleware('can:themes.index')
        ->name('themes.index');

    Route::post('themes/import', [ThemeController::class, 'import'])
        ->middleware('can:themes.import')
        ->name('themes.import');

    Route::get('themes/{slug}/export', [ThemeController::class, 'export'])
        ->where('slug', '[a-z][a-z0-9-]{1,39}')
        ->middleware('can:themes.export')
        ->name('themes.export');

    Route::post('themes/{slug}/duplicate', [ThemeController::class, 'duplicate'])
        ->where('slug', '[a-z][a-z0-9-]{1,39}')
        ->middleware('can:themes.duplicate')
        ->name('themes.duplicate');

    Route::post('themes/{slug}/revisions/{revision}/restore', [ThemeController::class, 'restoreRevision'])
        ->where('slug', '[a-z][a-z0-9-]{1,39}')
        ->whereNumber('revision')
        ->middleware('can:themes.import')
        ->name('themes.revisions.restore');

    Route::post('themes/{slug}/activate', [ThemeController::class, 'activate'])
        ->where('slug', '[a-z][a-z0-9-]{1,39}')
        ->middleware('can:themes.activate')
        ->name('themes.activate');

    Route::put('themes/{slug}', [ThemeController::class, 'update'])
        ->where('slug', '[a-z][a-z0-9-]{1,39}')
        ->middleware('can:themes.update')
        ->name('themes.update');

    Route::delete('themes/{slug}', [ThemeController::class, 'destroy'])
        ->where('slug', '[a-z][a-z0-9-]{1,39}')
        ->middleware('can:themes.delete')
        ->name('themes.destroy');

    Route::get('themes/{slug}/settings', [ThemeController::class, 'settings'])
        ->where('slug', '[a-z][a-z0-9-]{1,39}')
        ->middleware('can:themes.update')
        ->name('themes.settings');

    Route::put('themes/{slug}/settings', [ThemeController::class, 'updateSettings'])
        ->where('slug', '[a-z][a-z0-9-]{1,39}')
        ->middleware('can:themes.update')
        ->name('themes.settings.update');

    /*
     * An asset name is a path such as `css/theme.css`. Its `.css` or `.js` end keeps `{name}/rename` and
     * `{name}/revisions/...` from matching as a name.
     */
    Route::prefix('themes/{slug}/sources/{type}')
        ->where([
            'slug' => '[a-z][a-z0-9-]{1,39}',
            'type' => 'layout|partial|template|content|asset',
            'name' => '[a-z0-9][a-z0-9-]{0,63}|'.ThemePackageReader::ASSET_NAME_PATTERN,
        ])
        ->middleware('can:themes.sources,type')
        ->name('themes.sources.')
        ->group(function (): void {
            Route::get('/', [ThemeSourceController::class, 'index'])->name('index');
            Route::put('{name}', [ThemeSourceController::class, 'update'])->name('update');
            Route::delete('{name}', [ThemeSourceController::class, 'destroy'])->name('destroy');
            Route::put('{name}/rename', [ThemeSourceController::class, 'rename'])->name('rename');
            Route::post('{name}/duplicate', [ThemeSourceController::class, 'duplicate'])->name('duplicate');
            Route::post('{name}/revisions/{revision}/restore', [ThemeSourceController::class, 'restore'])
                ->whereNumber('revision')
                ->name('restore');
            Route::post('{name}/preview', [ThemePreviewController::class, 'source'])->name('preview');
        });

    Route::get('themes/{slug}/preview', [ThemePreviewController::class, 'show'])
        ->where('slug', '[a-z][a-z0-9-]{1,39}')
        ->middleware('can:themes.index')
        ->name('themes.preview');

    Route::post('themes/preview/exit', [ThemePreviewController::class, 'exit'])
        ->name('themes.preview.exit');
});
