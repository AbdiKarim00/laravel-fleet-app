<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\InsuranceClaimController;

/*
|--------------------------------------------------------------------------
| Insurance Claims Routes
|--------------------------------------------------------------------------
| Routes for the Insurance Claims Management system - handles accident
| claims, documentation, approval workflow, and settlement tracking
*/

Route::middleware(['auth'])->group(function () {
    
    // Insurance Claims Dashboard
    Route::get('/insurance-claims', [InsuranceClaimController::class, 'index'])
        ->name('insurance-claims.index')
        ->middleware('role:insurance_officer|transport_officer|system_admin');
    
    // Create claim from incident
    Route::get('/incidents/{incident}/create-insurance-claim', [InsuranceClaimController::class, 'createFromIncident'])
        ->name('insurance-claims.create-from-incident')
        ->middleware('role:insurance_officer|transport_officer|system_admin');
    
    Route::post('/incidents/{incident}/create-insurance-claim', [InsuranceClaimController::class, 'storeFromIncident'])
        ->name('insurance-claims.store-from-incident')
        ->middleware('role:insurance_officer|transport_officer|system_admin');
    
    // View specific claim
    Route::get('/insurance-claims/{insuranceClaim}', [InsuranceClaimController::class, 'show'])
        ->name('insurance-claims.show')
        ->middleware('role:insurance_officer|transport_officer|insurance_adjuster|system_admin');
    
    // Claim workflow actions
    Route::middleware(['role:insurance_officer|system_admin'])->group(function () {
        
        // Submit claim for review
        Route::post('/insurance-claims/{insuranceClaim}/submit', [InsuranceClaimController::class, 'submit'])
            ->name('insurance-claims.submit');
        
        // Approve/Reject claim
        Route::post('/insurance-claims/{insuranceClaim}/approve', [InsuranceClaimController::class, 'approve'])
            ->name('insurance-claims.approve');
        
        Route::post('/insurance-claims/{insuranceClaim}/reject', [InsuranceClaimController::class, 'reject'])
            ->name('insurance-claims.reject');
        
        // Assign adjuster
        Route::post('/insurance-claims/{insuranceClaim}/assign-adjuster', [InsuranceClaimController::class, 'assignAdjuster'])
            ->name('insurance-claims.assign-adjuster');
        
        // Record settlement
        Route::post('/insurance-claims/{insuranceClaim}/record-settlement', [InsuranceClaimController::class, 'recordSettlement'])
            ->name('insurance-claims.record-settlement');
        
        // Close claim
        Route::post('/insurance-claims/{insuranceClaim}/close', [InsuranceClaimController::class, 'close'])
            ->name('insurance-claims.close');
    });
    
    // Adjuster actions
    Route::middleware(['role:insurance_adjuster|insurance_officer|system_admin'])->group(function () {
        
        // Schedule inspection
        Route::post('/insurance-claims/{insuranceClaim}/schedule-inspection', [InsuranceClaimController::class, 'scheduleInspection'])
            ->name('insurance-claims.schedule-inspection');
    });
    
    Route::middleware(['role:insurance_adjuster'])->group(function () {
        
        // Complete inspection
        Route::post('/insurance-claims/{insuranceClaim}/complete-inspection', [InsuranceClaimController::class, 'completeInspection'])
            ->name('insurance-claims.complete-inspection');
    });
    
    // Document management
    Route::post('/insurance-claims/{insuranceClaim}/upload-document', [InsuranceClaimController::class, 'uploadDocument'])
        ->name('insurance-claims.upload-document')
        ->middleware('role:insurance_officer|transport_officer|insurance_adjuster|system_admin');
    
    Route::post('/insurance-claim-documents/{document}/verify', [InsuranceClaimController::class, 'verifyDocument'])
        ->name('insurance-claims.verify-document')
        ->middleware('role:insurance_officer|system_admin');
    
    Route::delete('/insurance-claim-documents/{document}', [InsuranceClaimController::class, 'deleteDocument'])
        ->name('insurance-claims.delete-document');
});

// API Routes for statistics and real-time updates
Route::middleware(['auth', 'api'])->prefix('api')->group(function () {
    
    // Get claim statistics
    Route::get('/insurance-claims/statistics', [InsuranceClaimController::class, 'getStatistics'])
        ->name('api.insurance-claims.statistics');
    
    // Get recent claims for notifications
    Route::get('/insurance-claims/recent', function () {
        return \App\Models\InsuranceClaim::with(['incident', 'vehicle', 'reportedBy'])
            ->where('created_at', '>=', now()->subHours(24))
            ->latest()
            ->limit(10)
            ->get();
    })->name('api.insurance-claims.recent');
    
    // Get claims requiring attention
    Route::get('/insurance-claims/requiring-attention', function () {
        return \App\Models\InsuranceClaim::with(['incident', 'vehicle'])
            ->requireingAction()
            ->latest()
            ->limit(20)
            ->get();
    })->name('api.insurance-claims.requiring-attention');
});