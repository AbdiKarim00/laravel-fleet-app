<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\VehicleController;

// Transport Officer Vehicle Management routes
Route::prefix('transport/vehicles')->name('transport.vehicles.')->group(function () {
    Route::get('/', [VehicleController::class, 'index'])->name('index');
    Route::get('/create', [VehicleController::class, 'create'])->name('create');
    Route::post('/', [VehicleController::class, 'store'])->name('store');
    Route::get('/archived', [VehicleController::class, 'archived'])->name('archived');
    Route::get('/{vehicle}', [VehicleController::class, 'show'])->name('show');
    Route::get('/{vehicle}/edit', [VehicleController::class, 'edit'])->name('edit');
    Route::put('/{vehicle}', [VehicleController::class, 'update'])->name('update');
    Route::delete('/{vehicle}', [VehicleController::class, 'destroy'])->name('destroy');
    Route::post('/{id}/restore', [VehicleController::class, 'restore'])->name('restore');
    Route::delete('/{id}/force-delete', [VehicleController::class, 'forceDelete'])->name('force-delete');
    Route::get('/metrics/realtime', [VehicleController::class, 'getMetrics'])->name('metrics.realtime');
});