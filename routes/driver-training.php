<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TransportOfficer\DriverTrainingController;

// Transport Officer Driver Training & Performance Management routes
Route::prefix('transport/drivers')->name('transport.drivers.')->group(function () {
    
    // Training Management
    Route::prefix('training')->name('training.')->group(function () {
        Route::get('/', [DriverTrainingController::class, 'index'])->name('index');
        Route::get('/create', [DriverTrainingController::class, 'createTraining'])->name('create');
        Route::post('/', [DriverTrainingController::class, 'storeTraining'])->name('store');
        Route::get('/schedule', [DriverTrainingController::class, 'schedule'])->name('schedule');
    });
    
    // Performance Management
    Route::get('/performance', [DriverTrainingController::class, 'performance'])->name('performance');
    
    // Certifications Management
    Route::get('/certifications', [DriverTrainingController::class, 'certifications'])->name('certifications');
});