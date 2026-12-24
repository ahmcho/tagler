<?php

// Routes that belong to no module. Each module loads its own routes, see bootstrap/app.php.

use App\Http\Controllers\Admin\ModuleController;
use Illuminate\Support\Facades\Route;
use Tagler\Modules\Settings\Models\Setting;

Route::patch('admin/modules/{module}', [ModuleController::class, 'update'])
    ->middleware(['auth', 'verified', 'can:update,'.Setting::class])
    ->name('modules.update');
