<?php

use Illuminate\Support\Facades\Route;
use Tagler\Modules\Notifications\Controllers\Admin\NotificationController;
use Tagler\Modules\Notifications\Controllers\Admin\SubscriberController;

Route::prefix('admin')->middleware(['auth', 'verified'])->group(function (): void {
    Route::resource('subscribers', SubscriberController::class)
        ->names('subscribers')
        ->except(['show']);

    Route::get('notifications-subscribers-search', [NotificationController::class, 'subscribersSearch'])->name('notifications.subscribers-search');
    Route::resource('notifications', NotificationController::class)->names('notifications');

    Route::prefix('notifications/{notification}')->name('notifications.')->group(function (): void {
        Route::get('preview', [NotificationController::class, 'preview'])->name('preview');
        Route::post('send', [NotificationController::class, 'send'])->name('send');
        Route::post('schedule', [NotificationController::class, 'schedule'])->name('schedule');
        Route::post('unschedule', [NotificationController::class, 'unschedule'])->name('unschedule');
        Route::post('cancel', [NotificationController::class, 'cancel'])->name('cancel');
        Route::post('retry', [NotificationController::class, 'retry'])->name('retry');
        Route::post('duplicate', [NotificationController::class, 'duplicate'])->name('duplicate');
        Route::post('test', [NotificationController::class, 'test'])->middleware('throttle:5,1')->name('test');
    });
});
