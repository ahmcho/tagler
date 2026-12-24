<?php

use Illuminate\Support\Facades\Route;
use Tagler\Modules\Transfer\Controllers\Admin\TransferController;

Route::prefix('admin/settings/import-export')->name('transfer.')->middleware(['auth', 'verified'])->group(function (): void {
    Route::get('/', [TransferController::class, 'index'])->name('index');
    Route::get('state', [TransferController::class, 'state'])->name('state');
    Route::post('export', [TransferController::class, 'export'])->name('export');
    Route::get('download', [TransferController::class, 'download'])->name('download');
    Route::post('upload', [TransferController::class, 'upload'])->name('upload');
    Route::post('inspect', [TransferController::class, 'inspect'])->name('inspect');
    Route::post('import', [TransferController::class, 'import'])->name('import');
});
