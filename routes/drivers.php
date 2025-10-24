<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DriverController;

// Transport Officer Driver Management routes
Route::prefix('transport/drivers')->name('transport.drivers.')->group(function () {
    Route::get('/', [DriverController::class, 'index'])->name('index');
    Route::get('/create', [DriverController::class, 'create'])->name('create');
    Route::post('/', [DriverController::class, 'store'])->name('store');
    Route::get('/{driver}', [DriverController::class, 'show'])->name('show');
    Route::get('/{driver}/edit', [DriverController::class, 'edit'])->name('edit');
    Route::put('/{driver}', [DriverController::class, 'update'])->name('update');
    Route::delete('/{driver}', [DriverController::class, 'destroy'])->name('destroy');
});