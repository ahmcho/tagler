<?php

use App\Modules\Theme\Controllers\ThemeAssetController;
use Illuminate\Support\Facades\Route;

Route::get('theme-assets/{slug}/{hash}/{path}', ThemeAssetController::class)
    ->where(['slug' => '[a-z][a-z0-9-]{1,39}', 'hash' => '[a-f0-9]{12}', 'path' => '[A-Za-z0-9_./-]+'])
    ->name('themes.assets');
