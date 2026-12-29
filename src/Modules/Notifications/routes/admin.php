<?php

use Illuminate\Support\Facades\Route;
use Tagler\Modules\Notifications\Controllers\Admin\SubscriberController;

Route::prefix('admin')->middleware(['auth', 'verified'])->group(function (): void {
    Route::resource('subscribers', SubscriberController::class)
        ->names('subscribers')
        ->except(['show']);
});
