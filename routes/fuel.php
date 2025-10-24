<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TransportOfficer\FuelController;

// Transport Officer Fuel Management routes
Route::prefix('transport/fuel')->name('transport.fuel.')->group(function () {
    Route::get('/', [FuelController::class, 'index'])->name('index');
    
    // Fuel Cards Management
    Route::get('/cards', [FuelController::class, 'cards'])->name('cards');
    Route::get('/cards/create', [FuelController::class, 'createCard'])->name('cards.create');
    Route::post('/cards', [FuelController::class, 'storeCard'])->name('cards.store');
    
    // Fuel Transactions
    Route::get('/transactions', [FuelController::class, 'transactions'])->name('transactions');
    
    // Fuel Reports
    Route::get('/reports', [FuelController::class, 'reports'])->name('reports');
});