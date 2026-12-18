<?php

use Illuminate\Support\Facades\Route;
use Tagler\Modules\Media\Controllers\Public\MediaPublicController;
use Tagler\Modules\Media\Enums\MediaConversionEnum;

Route::get('media/{file}', [MediaPublicController::class, 'show'])->name('media.public');

Route::get('media/{file}/conversions/{conversion}', [MediaPublicController::class, 'conversion'])
    ->where('conversion', implode('|', array_column(MediaConversionEnum::cases(), 'value')))
    ->name('media.public.conversion');
