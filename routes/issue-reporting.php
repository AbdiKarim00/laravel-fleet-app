<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\IssueReportingController;

/*
|--------------------------------------------------------------------------
| Issue Reporting Routes
|--------------------------------------------------------------------------
| Routes for the Issue Reporting Module - handles incident reporting,
| transport officer workflow, and maintenance coordination
*/

Route::middleware(['auth'])->group(function () {
    
    // Issue Reporting Dashboard (Transport Officers & Drivers)
    Route::get('/issues', [IssueReportingController::class, 'index'])
        ->name('issues.index')
        ->middleware('role:transport_officer|driver|system_admin');
    
    // Create New Issue Report (Drivers & Transport Officers)
    Route::get('/issues/create', [IssueReportingController::class, 'create'])
        ->name('issues.create')
        ->middleware('role:transport_officer|driver');
    
    Route::post('/issues', [IssueReportingController::class, 'store'])
        ->name('issues.store')
        ->middleware('role:transport_officer|driver');
    
    // View Specific Issue
    Route::get('/issues/{incident}', [IssueReportingController::class, 'show'])
        ->name('issues.show')
        ->middleware('role:transport_officer|driver|maintenance_officer|system_admin');
    
    // Transport Officer Actions
    Route::middleware(['role:transport_officer'])->group(function () {
        
        // Acknowledge incident
        Route::post('/issues/{incident}/acknowledge', [IssueReportingController::class, 'acknowledge'])
            ->name('issues.acknowledge');
        
        // Assign backup vehicle
        Route::post('/issues/{incident}/assign-backup', [IssueReportingController::class, 'assignBackupVehicle'])
            ->name('issues.assign-backup');
        
        // Escalate to maintenance
        Route::post('/issues/{incident}/escalate', [IssueReportingController::class, 'escalateToMaintenance'])
            ->name('issues.escalate');
        
        // Close incident
        Route::post('/issues/{incident}/close', [IssueReportingController::class, 'close'])
            ->name('issues.close');
    });
    
    // Maintenance Officer Actions
    Route::middleware(['role:maintenance_officer'])->group(function () {
        
        // Start repair
        Route::post('/issues/{incident}/start-repair', [IssueReportingController::class, 'startRepair'])
            ->name('issues.start-repair');
        
        // Complete repair
        Route::post('/issues/{incident}/complete-repair', [IssueReportingController::class, 'completeRepair'])
            ->name('issues.complete-repair');
    });
    
    // System Admin can close any incident
    Route::post('/issues/{incident}/close', [IssueReportingController::class, 'close'])
        ->name('issues.admin-close')
        ->middleware('role:system_admin');
});

// API Routes for real-time updates
Route::middleware(['auth', 'api'])->prefix('api')->group(function () {
    
    // Get incident statistics for dashboard
    Route::get('/issues/stats', function () {
        return response()->json([
            'total' => \App\Models\Incident::count(),
            'reported' => \App\Models\Incident::where('status', 'reported')->count(),
            'in_progress' => \App\Models\Incident::where('status', 'in_progress')->count(),
            'under_repair' => \App\Models\Incident::underRepair()->count(),
            'requiring_attention' => \App\Models\Incident::requiringAttention()->count(),
        ]);
    })->name('api.issues.stats');
    
    // Get recent incidents for notifications
    Route::get('/issues/recent', function () {
        return \App\Models\Incident::with(['reporter', 'vehicle'])
            ->where('created_at', '>=', now()->subHours(24))
            ->latest()
            ->limit(10)
            ->get();
    })->name('api.issues.recent');
});