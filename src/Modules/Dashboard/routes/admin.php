<?php

use Illuminate\Support\Facades\Route;
use Tagler\Modules\Dashboard\Controllers\Admin\DashboardController;

Route::prefix('admin')->middleware(['auth', 'verified'])->group(function (): void {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
});
