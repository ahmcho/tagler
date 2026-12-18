<?php

use Illuminate\Support\Facades\Route;
use Tagler\Modules\Theme\Controllers\Public\ThemeAssetController;

/*
 * A static file with a year-long public cache: no session, cookie or CSRF middleware, so no Set-Cookie header.
 */
Route::get('theme-assets/{slug}/{hash}/{path}', ThemeAssetController::class)
    ->where(['slug' => '[a-z][a-z0-9-]{1,39}', 'hash' => '[a-f0-9]{12}', 'path' => '[A-Za-z0-9_./-]+'])
    ->withoutMiddleware('web')
    ->name('themes.assets');
