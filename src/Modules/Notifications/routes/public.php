<?php

use App\Enums\ModuleEnum;
use App\Http\Middleware\EnsureModuleIsEnabled;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;
use Tagler\Modules\Notifications\Controllers\Public\SubscriptionController;

Route::middleware(EnsureModuleIsEnabled::class.':'.ModuleEnum::Notifications->value)->group(function (): void {
    Route::post('subscriptions', [SubscriptionController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('subscriptions.store');
    Route::get('subscriptions/{subscriber}/confirm', [SubscriptionController::class, 'showConfirm'])
        ->whereNumber('subscriber')
        ->name('subscriptions.confirm');
    Route::post('subscriptions/{subscriber}/confirm', [SubscriptionController::class, 'confirm'])
        ->whereNumber('subscriber')
        ->name('subscriptions.confirm.store');
});

/*
 * A person can unsubscribe also while the module is off. Mail programs post here without a session, so there is no
 * CSRF token. The signature of the address protects the request.
 */
Route::get('subscriptions/{subscriber}/unsubscribe', [SubscriptionController::class, 'showUnsubscribe'])
    ->whereNumber('subscriber')
    ->name('subscriptions.unsubscribe');
Route::post('subscriptions/{subscriber}/unsubscribe', [SubscriptionController::class, 'unsubscribe'])
    ->whereNumber('subscriber')
    ->withoutMiddleware(PreventRequestForgery::class)
    ->name('subscriptions.unsubscribe.store');
