<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TransportOfficer\DisposalController;

// Transport Officer Vehicle Disposal Management routes
Route::prefix('transport/disposal')->name('transport.disposal.')->group(function () {
    Route::get('/', [DisposalController::class, 'index'])->name('index');
    Route::get('/create', [DisposalController::class, 'create'])->name('create');
    Route::post('/', [DisposalController::class, 'store'])->name('store');
    Route::get('/approvals', [DisposalController::class, 'approvals'])->name('approvals');
    Route::post('/{disposal}/approve', [DisposalController::class, 'processApproval'])->name('approve');
});