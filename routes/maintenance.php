<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TransportOfficer\MaintenanceController;

// Transport Officer Maintenance Management routes
Route::prefix('transport/maintenance')->name('transport.maintenance.')->group(function () {
    Route::get('/', [MaintenanceController::class, 'index'])->name('index');
    Route::get('/create', [MaintenanceController::class, 'create'])->name('create');
    Route::post('/', [MaintenanceController::class, 'store'])->name('store');
    
    // Specific routes that should come BEFORE the parameterized routes
    Route::get('/schedule', [MaintenanceController::class, 'schedule'])->name('schedule');
    Route::get('/active', [MaintenanceController::class, 'active'])->name('active');
    Route::get('/history', [MaintenanceController::class, 'history'])->name('history');
    
    // Parameterized routes should come AFTER specific routes
    Route::get('/{maintenance}', [MaintenanceController::class, 'show'])->name('show');
    Route::get('/{maintenance}/edit', [MaintenanceController::class, 'edit'])->name('edit');
    Route::patch('/{maintenance}', [MaintenanceController::class, 'update'])->name('update');
    Route::post('/{maintenance}/parts', [MaintenanceController::class, 'storeParts'])->name('parts.store');
});