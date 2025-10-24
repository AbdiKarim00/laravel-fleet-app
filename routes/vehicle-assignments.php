<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\VehicleAssignmentController;

// Transport Officer Vehicle Assignment Management routes
Route::prefix('transport/vehicle-assignments')->name('transport.vehicle-assignments.')->group(function () {
    Route::get('/', [VehicleAssignmentController::class, 'index'])->name('index');
    Route::get('/create', [VehicleAssignmentController::class, 'create'])->name('create');
    Route::post('/', [VehicleAssignmentController::class, 'store'])->name('store');
    Route::get('/{vehicleAssignment}', [VehicleAssignmentController::class, 'show'])->name('show');
    Route::post('/{vehicleAssignment}/approve', [VehicleAssignmentController::class, 'approve'])->name('approve');
    Route::post('/{vehicleAssignment}/terminate', [VehicleAssignmentController::class, 'terminate'])->name('terminate');
});