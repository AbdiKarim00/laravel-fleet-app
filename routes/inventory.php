<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TransportOfficer\InventoryController;

// Transport Officer Inventory Management routes
Route::prefix('transport/inventory')->name('transport.inventory.')->group(function () {
    Route::get('/', [InventoryController::class, 'index'])->name('index');
    Route::get('/create', [InventoryController::class, 'create'])->name('create');
    Route::post('/', [InventoryController::class, 'store'])->name('store');
    Route::get('/add', [InventoryController::class, 'create'])->name('add'); // Alias for create
    Route::get('/alerts', [InventoryController::class, 'alerts'])->name('alerts');
    Route::get('/reports', [InventoryController::class, 'reports'])->name('reports');
});