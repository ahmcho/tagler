<?php

// Routes that belong to no module. Each module loads its own routes, see bootstrap/app.php.

use App\Http\Controllers\Admin\ModuleController;
use App\Http\Controllers\Admin\SetupController;
use Illuminate\Support\Facades\Route;
use Tagler\Modules\Settings\Models\Setting;

Route::patch('admin/modules/{module}', [ModuleController::class, 'update'])
    ->middleware(['auth', 'verified', 'can:update,'.Setting::class])
    ->name('modules.update');

// Open to guests, but only while the application has no user. See RedirectToSetup.
Route::prefix('admin/setup')->name('setup.')->group(function (): void {
    Route::get('/', [SetupController::class, 'show'])->name('show');
    Route::post('check', [SetupController::class, 'check'])->middleware('throttle:30,1')->name('check');
    Route::post('/', [SetupController::class, 'store'])->middleware('throttle:30,1')->name('store');
});
