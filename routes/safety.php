<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TransportOfficer\SafetyController;

// Transport Officer Safety & Compliance Management routes
Route::prefix('transport/safety')->name('transport.safety.')->group(function () {
    Route::get('/', [SafetyController::class, 'index'])->name('index');
    
    // Incidents Management
    Route::get('/incidents', [SafetyController::class, 'incidents'])->name('incidents');
    Route::get('/incidents/create', [SafetyController::class, 'createIncident'])->name('incidents.create');
    Route::post('/incidents', [SafetyController::class, 'storeIncident'])->name('incidents.store');
    
    // Investigations
    Route::get('/investigations', [SafetyController::class, 'investigations'])->name('investigations');
    
    // Compliance Tracking
    Route::get('/compliance', [SafetyController::class, 'compliance'])->name('compliance');
});