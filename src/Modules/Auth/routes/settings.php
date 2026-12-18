<?php

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Route;
use Tagler\Modules\Auth\Controllers\Admin\LocaleController;
use Tagler\Modules\Auth\Controllers\Admin\ProfileController;
use Tagler\Modules\Auth\Controllers\Admin\SecurityController;

// Guests can switch too, so the login pages follow the choice.
Route::put('admin/locale', [LocaleController::class, 'update'])->name('locale.update');

Route::prefix('admin')->middleware(['auth'])->group(function (): void {
    Route::get('settings', fn (): RedirectResponse => redirect()->route('profile.edit'));

    Route::get('settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('settings/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('settings/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('settings/security', [SecurityController::class, 'edit'])->name('security.edit');

    Route::put('settings/password', [SecurityController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('user-password.update');

    Route::inertia('settings/appearance', 'settings/appearance')->name('appearance.edit');
});
