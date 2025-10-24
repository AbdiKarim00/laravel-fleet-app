<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use App\Http\Controllers\DashboardController;

// Include module routes
require __DIR__.'/vehicles.php';
require __DIR__.'/drivers.php';
require __DIR__.'/driver-training.php';
require __DIR__.'/maintenance.php';
require __DIR__.'/inventory.php';
require __DIR__.'/disposal.php';
require __DIR__.'/safety.php';
require __DIR__.'/fuel.php';
require __DIR__.'/vehicle-assignments.php';
require __DIR__.'/issue-reporting.php';
require __DIR__.'/insurance-claims.php';

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// Guest routes
Route::get('/login', [App\Http\Controllers\Auth\LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [App\Http\Controllers\Auth\LoginController::class, 'login']);

// Authenticated routes
Route::middleware(['auth'])->group(function () {
    // Logout
    Route::post('/logout', [App\Http\Controllers\Auth\LoginController::class, 'logout'])->name('logout');
    
    // Home redirect
    Route::get('/', function () {
        $user = auth()->user();
        if ($user && $user->hasRole('system_admin')) {
            return redirect('/admin');
        }
        return redirect('/dashboard');
    });
    
    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    
    // Session Management API
    Route::get('/api/sessions/status', [App\Http\Controllers\SessionManagementController::class, 'status'])->name('api.sessions.status');
    
    // Transport Officer Routes
    Route::prefix('transport')->name('transport.')->middleware(['role:transport_officer'])->group(function () {
        // Dashboard
        Route::get('/', [App\Http\Controllers\TransportOfficer\DashboardController::class, 'index'])->name('dashboard');
        Route::get('/metrics/realtime', [App\Http\Controllers\TransportOfficer\DashboardController::class, 'getRealtimeMetrics'])->name('metrics.realtime');
        Route::get('/widgets/{widget}', [App\Http\Controllers\TransportOfficer\DashboardController::class, 'getWidgetData'])->name('widgets.data');
        Route::post('/preferences', [App\Http\Controllers\TransportOfficer\DashboardController::class, 'updatePreferences'])->name('preferences.update');
        
        // Dashboard Charts
        Route::prefix('reports/charts')->name('reports.charts.')->group(function () {
            Route::get('/fleet-utilization', [App\Http\Controllers\TransportOfficer\DashboardController::class, 'getFleetUtilizationChart'])->name('fleet-utilization');
            Route::get('/vehicle-utilization', [App\Http\Controllers\TransportOfficer\DashboardController::class, 'getVehicleUtilizationChart'])->name('vehicle-utilization');
            Route::get('/maintenance-trends', [App\Http\Controllers\TransportOfficer\DashboardController::class, 'getMaintenanceTrendsChart'])->name('maintenance-trends');
            Route::get('/assignment-trends', [App\Http\Controllers\TransportOfficer\DashboardController::class, 'getAssignmentTrendsChart'])->name('assignment-trends');
        });
        
        // Compliance Monitoring Routes
        Route::prefix('compliance')->name('compliance.')->group(function () {
            Route::get('/', [App\Http\Controllers\ComplianceMonitoringController::class, 'index'])->name('index');
            Route::get('/drivers', [App\Http\Controllers\ComplianceMonitoringController::class, 'driverCompliance'])->name('drivers');
            Route::get('/vehicles', [App\Http\Controllers\ComplianceMonitoringController::class, 'vehicleCompliance'])->name('vehicles');
            Route::get('/assignments', [App\Http\Controllers\ComplianceMonitoringController::class, 'assignmentCompliance'])->name('assignments');
            Route::post('/run-check', [App\Http\Controllers\ComplianceMonitoringController::class, 'runCheck'])->name('run-check');
            Route::post('/generate-report', [App\Http\Controllers\ComplianceMonitoringController::class, 'generateReport'])->name('generate-report');
            Route::get('/statistics', [App\Http\Controllers\ComplianceMonitoringController::class, 'getStatistics'])->name('statistics');
        });

        // Safety Monitoring Routes
        Route::prefix('safety-monitoring')->name('safety-monitoring.')->group(function () {
            Route::get('/', [App\Http\Controllers\TransportOfficer\SafetyMonitoringController::class, 'index'])->name('index');
            Route::get('/create', [App\Http\Controllers\TransportOfficer\SafetyMonitoringController::class, 'create'])->name('create');
            Route::post('/', [App\Http\Controllers\TransportOfficer\SafetyMonitoringController::class, 'store'])->name('store');
            Route::get('/{incident}', [App\Http\Controllers\TransportOfficer\SafetyMonitoringController::class, 'show'])->name('show');
            Route::get('/{incident}/edit', [App\Http\Controllers\TransportOfficer\SafetyMonitoringController::class, 'edit'])->name('edit');
            Route::put('/{incident}', [App\Http\Controllers\TransportOfficer\SafetyMonitoringController::class, 'update'])->name('update');
            Route::delete('/{incident}', [App\Http\Controllers\TransportOfficer\SafetyMonitoringController::class, 'destroy'])->name('destroy');
            Route::post('/{incident}/investigate', [App\Http\Controllers\TransportOfficer\SafetyMonitoringController::class, 'investigate'])->name('investigate');
            Route::post('/{incident}/close', [App\Http\Controllers\TransportOfficer\SafetyMonitoringController::class, 'close'])->name('close');
            Route::get('/analytics/data', [App\Http\Controllers\TransportOfficer\SafetyMonitoringController::class, 'analytics'])->name('analytics');
        });
        
        // Assignment Management Sub-sections (Must come BEFORE generic assignment routes)
        // Allocation Routes
        Route::get('/assignments/allocation', [App\Http\Controllers\AssignmentManagement\AssignmentAllocationController::class, 'index'])->name('assignments.allocation.index');
        Route::get('/assignments/allocation/{assignment}/allocate', [App\Http\Controllers\AssignmentManagement\AssignmentAllocationController::class, 'show'])->name('assignments.allocation.show');
        Route::post('/assignments/allocation/{assignment}/allocate', [App\Http\Controllers\AssignmentManagement\AssignmentAllocationController::class, 'store'])->name('assignments.allocation.store');
        Route::get('/assignments/allocation/search/vehicles', [App\Http\Controllers\AssignmentManagement\AssignmentAllocationController::class, 'searchVehicles'])->name('assignments.allocation.search.vehicles');
        Route::get('/assignments/allocation/search/drivers', [App\Http\Controllers\AssignmentManagement\AssignmentAllocationController::class, 'searchDrivers'])->name('assignments.allocation.search.drivers');

        // Trip Management Routes
        Route::get('/trips', [App\Http\Controllers\TripController::class, 'index'])->name('trips.index');
        Route::get('/trips/monitoring', function () {
            return Inertia::render('Trips/Monitoring');
        })->name('trips.monitoring');
        Route::get('/trips/reports', function () {
            return Inertia::render('Trips/Reports');
        })->name('trips.reports');
        Route::get('/trips/completion-stats', function () {
            return Inertia::render('Trips/CompletionStats');
        })->name('trips.completion-stats');
        Route::get('/trips/maintenance-alerts', function () {
            return Inertia::render('Trips/MaintenanceAlerts');
        })->name('trips.maintenance-alerts');
        Route::get('/trips/create', [App\Http\Controllers\TripController::class, 'create'])->name('trips.create');
        Route::post('/trips', [App\Http\Controllers\TripController::class, 'store'])->name('trips.store');
        Route::get('/trips/{trip}', function (App\Models\Trip $trip) {
            $trip->load([
                'assignment.driver',
                'assignment.vehicle',
                'completion.completedBy',
                'completion.verifiedBy',
                'logs.loggedBy'
            ]);
            
            $canComplete = $trip->status === App\Models\Trip::STATUS_IN_TRANSIT && !$trip->completion;
            $canVerify = $trip->completion && !$trip->completion->is_verified;
            
            return Inertia::render('Trips/Show', [
                'trip' => $trip,
                'can_complete' => $canComplete,
                'can_verify' => $canVerify,
            ]);
        })->name('trips.show');
        Route::get('/trips/{trip}/complete', function (App\Models\Trip $trip) {
            $trip->load(['assignment.driver', 'assignment.vehicle']);
            
            $canComplete = $trip->status === App\Models\Trip::STATUS_IN_TRANSIT && !$trip->completion;
            
            return Inertia::render('Trips/Complete', [
                'trip' => $trip,
                'can_complete' => $canComplete,
            ]);
        })->name('trips.complete');
        Route::post('/trips/{trip}/dispatch', [App\Http\Controllers\TripController::class, 'dispatch'])->name('trips.dispatch');
        Route::post('/trips/{trip}/start', [App\Http\Controllers\TripController::class, 'start'])->name('trips.start');
        Route::post('/trips/{trip}/cancel', [App\Http\Controllers\TripController::class, 'cancel'])->name('trips.cancel');
        Route::get('/api/trips/statistics', [App\Http\Controllers\TripController::class, 'statistics'])->name('trips.statistics');
        
        // Trip Monitoring Web Routes (for frontend)
        Route::prefix('trip-monitoring')->name('trip-monitoring.')->group(function () {
            Route::get('/', [App\Http\Controllers\TripMonitoringController::class, 'index'])->name('index');
            Route::get('/statistics', [App\Http\Controllers\TripMonitoringController::class, 'getStatistics'])->name('statistics');
            Route::get('/realtime-updates', [App\Http\Controllers\TripMonitoringController::class, 'getRealtimeUpdates'])->name('realtime-updates');
            Route::get('/gps-data', [App\Http\Controllers\TripMonitoringController::class, 'getGpsData'])->name('gps-data');
            Route::get('/export', [App\Http\Controllers\TripMonitoringController::class, 'exportLogs'])->name('export');
            Route::get('/{trip}', [App\Http\Controllers\TripMonitoringController::class, 'show'])->name('show');
            Route::post('/{trip}/logs', [App\Http\Controllers\TripMonitoringController::class, 'addLog'])->name('add-log');
            Route::get('/{trip}/logs', [App\Http\Controllers\TripMonitoringController::class, 'getLogs'])->name('logs');
            Route::post('/logs/{log}/verify', [App\Http\Controllers\TripMonitoringController::class, 'verifyLog'])->name('verify-log');
        });
        
        // Trip Completion & Reporting Routes
        Route::prefix('trip-completion')->name('trip-completion.')->group(function () {
            Route::get('/{trip}', [App\Http\Controllers\TripCompletionController::class, 'show'])->name('show');
            Route::post('/{trip}/complete', [App\Http\Controllers\TripCompletionController::class, 'complete'])->name('complete');
            Route::post('/completions/{completion}/verify', [App\Http\Controllers\TripCompletionController::class, 'verify'])->name('verify');
            Route::get('/statistics', [App\Http\Controllers\TripCompletionController::class, 'getStatistics'])->name('statistics');
            Route::get('/maintenance-alerts', [App\Http\Controllers\TripCompletionController::class, 'getMaintenanceAlerts'])->name('maintenance-alerts');
            Route::get('/export', [App\Http\Controllers\TripCompletionController::class, 'exportCompletions'])->name('export');
        });
        
        // Trip Reports Routes
        Route::prefix('trip-reports')->name('trip-reports.')->group(function () {
            Route::get('/', [App\Http\Controllers\TripCompletionController::class, 'getReports'])->name('index');
            Route::post('/generate-monthly', [App\Http\Controllers\TripCompletionController::class, 'generateMonthlyReport'])->name('generate-monthly');
            Route::get('/{report}', [App\Http\Controllers\TripCompletionController::class, 'showReport'])->name('show');
            Route::post('/{report}/finalize', [App\Http\Controllers\TripCompletionController::class, 'finalizeReport'])->name('finalize');
        });

        // Trip Tracking & Dispatcher Dashboard Routes
        Route::prefix('trip-tracking')->name('trip-tracking.')->group(function () {
            Route::get('/', [App\Http\Controllers\TripTrackingController::class, 'dashboard'])->name('dashboard');
            Route::get('/data', [App\Http\Controllers\TripTrackingController::class, 'getTrackingData'])->name('data');
            Route::get('/trips/{trip}/details', [App\Http\Controllers\TripTrackingController::class, 'getTripDetails'])->name('trip-details');
            Route::post('/alerts/{alert}/acknowledge', [App\Http\Controllers\TripTrackingController::class, 'acknowledgeEmergencyAlert'])->name('alerts.acknowledge');
            Route::post('/alerts/{alert}/action', [App\Http\Controllers\TripTrackingController::class, 'recordAlertAction'])->name('alerts.action');
            Route::post('/trips/{trip}/message', [App\Http\Controllers\TripTrackingController::class, 'sendDriverMessage'])->name('trips.message');
            Route::post('/trips/{trip}/status', [App\Http\Controllers\TripTrackingController::class, 'updateTripStatus'])->name('trips.status');
        });
        Route::get('/assignments/allocation/search/vehicles', [App\Http\Controllers\AssignmentManagement\AssignmentAllocationController::class, 'searchVehicles'])->name('assignments.allocation.search.vehicles');
        Route::get('/assignments/allocation/search/drivers', [App\Http\Controllers\AssignmentManagement\AssignmentAllocationController::class, 'searchDrivers'])->name('assignments.allocation.search.drivers');
        Route::post('/assignments/allocation/optimize', [App\Http\Controllers\AssignmentManagement\AssignmentAllocationController::class, 'optimizeAllocation'])->name('assignments.allocation.optimize');
        Route::post('/assignments/allocation/bulk', [App\Http\Controllers\AssignmentManagement\AssignmentAllocationController::class, 'allocateResources'])->name('assignments.allocation.bulk');
        
        // Tracking Routes
        Route::get('/assignments/tracking', [App\Http\Controllers\AssignmentManagement\AssignmentTrackingController::class, 'index'])->name('assignments.tracking.index');
        Route::get('/assignments/tracking/{assignment}/location', [App\Http\Controllers\AssignmentManagement\AssignmentTrackingController::class, 'getRoute'])->name('assignments.tracking.location');
        Route::post('/assignments/tracking/{assignment}/status', [App\Http\Controllers\AssignmentManagement\AssignmentTrackingController::class, 'updateStatus'])->name('assignments.tracking.status');
        Route::post('/assignments/tracking/{assignment}/location', [App\Http\Controllers\AssignmentManagement\AssignmentTrackingController::class, 'updateLocation'])->name('assignments.tracking.location.update');
        
        // Closure Routes
        Route::get('/assignments/closure', [App\Http\Controllers\AssignmentManagement\AssignmentClosureController::class, 'index'])->name('assignments.closure.index');
        Route::get('/assignments/closure/{assignment}', [App\Http\Controllers\AssignmentManagement\AssignmentClosureController::class, 'show'])->name('assignments.closure.show');
        Route::post('/assignments/closure/{assignment}/close', [App\Http\Controllers\AssignmentManagement\AssignmentClosureController::class, 'close'])->name('assignments.closure.close');
        Route::post('/assignments/closure/bulk', [App\Http\Controllers\AssignmentManagement\AssignmentClosureController::class, 'close'])->name('assignments.closure.bulk');
        Route::post('/assignments/closure/{assignment}/verify', [App\Http\Controllers\AssignmentManagement\AssignmentClosureController::class, 'verify'])->name('assignments.closure.verify');
        
        // Assignment Request Inbox Routes
        Route::get('/assignments/inbox', [App\Http\Controllers\AssignmentManagement\AssignmentInboxController::class, 'index'])->name('assignments.inbox.index');
        Route::get('/assignments/inbox/overdue', [App\Http\Controllers\AssignmentManagement\AssignmentInboxController::class, 'overdue'])->name('assignments.inbox.overdue');
        Route::get('/assignments/inbox/create', [App\Http\Controllers\AssignmentManagement\AssignmentInboxController::class, 'create'])->name('assignments.inbox.create');
        Route::post('/assignments/inbox', [App\Http\Controllers\AssignmentManagement\AssignmentInboxController::class, 'store'])->name('assignments.inbox.store');
        Route::get('/assignments/inbox/{assignmentRequest}', [App\Http\Controllers\AssignmentManagement\AssignmentInboxController::class, 'show'])->name('assignments.inbox.show');
        Route::get('/assignments/inbox/{assignmentRequest}/edit', [App\Http\Controllers\AssignmentManagement\AssignmentInboxController::class, 'edit'])->name('assignments.inbox.edit');
        Route::put('/assignments/inbox/{assignmentRequest}', [App\Http\Controllers\AssignmentManagement\AssignmentInboxController::class, 'update'])->name('assignments.inbox.update');
        Route::post('/assignments/inbox/{assignmentRequest}/approve', [App\Http\Controllers\AssignmentManagement\AssignmentInboxController::class, 'approve'])->name('assignments.inbox.approve');
        Route::post('/assignments/inbox/{assignmentRequest}/reject', [App\Http\Controllers\AssignmentManagement\AssignmentInboxController::class, 'reject'])->name('assignments.inbox.reject');
        Route::post('/assignments/inbox/{assignmentRequest}/review', [App\Http\Controllers\AssignmentManagement\AssignmentInboxController::class, 'review'])->name('assignments.inbox.review');
        Route::post('/assignments/inbox/{assignmentRequest}/report-incident', [App\Http\Controllers\AssignmentManagement\AssignmentInboxController::class, 'reportIncident'])->name('assignments.inbox.report-incident');
        Route::post('/assignments/inbox/bulk-approve', [App\Http\Controllers\AssignmentManagement\AssignmentInboxController::class, 'bulkApprove'])->name('assignments.inbox.bulk-approve');
        Route::post('/assignments/inbox/bulk-reject', [App\Http\Controllers\AssignmentManagement\AssignmentInboxController::class, 'bulkReject'])->name('assignments.inbox.bulk-reject');
        
        // Reports Routes
        Route::get('/assignments/reports', [App\Http\Controllers\AssignmentManagement\AssignmentReportsController::class, 'index'])->name('assignments.reports.index');
        Route::get('/assignments/reports/analytics', [App\Http\Controllers\AssignmentManagement\AssignmentReportsController::class, 'getAnalyticsData'])->name('assignments.reports.analytics');
        Route::post('/assignments/reports/generate', [App\Http\Controllers\AssignmentManagement\AssignmentReportsController::class, 'generateReport'])->name('assignments.reports.generate');
        
        // Generic Assignment Management Routes (following driver management pattern)
        Route::get('/assignments', [App\Http\Controllers\AssignmentController::class, 'index'])->name('assignments.index');
        Route::get('/assignments/create', [App\Http\Controllers\AssignmentController::class, 'create'])->name('assignments.create');
        Route::post('/assignments', [App\Http\Controllers\AssignmentController::class, 'store'])->name('assignments.store');
        Route::get('/assignments/{assignment}', [App\Http\Controllers\AssignmentController::class, 'show'])->name('assignments.show');
        Route::get('/assignments/{assignment}/edit', [App\Http\Controllers\AssignmentController::class, 'edit'])->name('assignments.edit');
        Route::put('/assignments/{assignment}', [App\Http\Controllers\AssignmentController::class, 'update'])->name('assignments.update');
        Route::delete('/assignments/{assignment}', [App\Http\Controllers\AssignmentController::class, 'destroy'])->name('assignments.destroy');
        
        // Assignment API endpoint
        Route::get('/assignments/api', [App\Http\Controllers\AssignmentController::class, 'apiIndex'])->name('assignments.api.index');
        
        // Assignment actions
        Route::post('/assignments/{assignment}/transfer', [App\Http\Controllers\AssignmentController::class, 'transfer'])->name('assignments.transfer');
        Route::post('/assignments/{assignment}/end', [App\Http\Controllers\AssignmentController::class, 'end'])->name('assignments.end');
        
        // Assignment Incidents
        Route::prefix('incidents')->name('incidents.')->group(function () {
            Route::get('/', [App\Http\Controllers\AssignmentManagement\AssignmentIncidentController::class, 'index'])->name('index');
            Route::get('/create', [App\Http\Controllers\AssignmentManagement\AssignmentIncidentController::class, 'create'])->name('create');
            Route::post('/', [App\Http\Controllers\AssignmentManagement\AssignmentIncidentController::class, 'store'])->name('store');
            Route::get('/{incident}', [App\Http\Controllers\AssignmentManagement\AssignmentIncidentController::class, 'show'])->name('show');
            Route::put('/{incident}', [App\Http\Controllers\AssignmentManagement\AssignmentIncidentController::class, 'update'])->name('update');
            Route::post('/{incident}/resolve', [App\Http\Controllers\AssignmentManagement\AssignmentIncidentController::class, 'resolve'])->name('resolve');
            Route::post('/{incident}/escalate', [App\Http\Controllers\AssignmentManagement\AssignmentIncidentController::class, 'escalate'])->name('escalate');
            Route::get('/statistics', [App\Http\Controllers\AssignmentManagement\AssignmentIncidentController::class, 'getStatistics'])->name('statistics');
        });

        // Disposal Management Routes
        Route::prefix('disposal')->name('disposal.')->group(function () {
            // Disposal Evaluation Routes
            Route::prefix('evaluation')->name('evaluation.')->group(function () {
                Route::get('/', [App\Http\Controllers\TransportOfficer\Disposal\DisposalEvaluationController::class, 'index'])->name('index');
                Route::get('/create', [App\Http\Controllers\TransportOfficer\Disposal\DisposalEvaluationController::class, 'create'])->name('create');
                Route::post('/', [App\Http\Controllers\TransportOfficer\Disposal\DisposalEvaluationController::class, 'store'])->name('store');
                Route::get('/{evaluation}', [App\Http\Controllers\TransportOfficer\Disposal\DisposalEvaluationController::class, 'show'])->name('show');
                Route::get('/{evaluation}/edit', [App\Http\Controllers\TransportOfficer\Disposal\DisposalEvaluationController::class, 'edit'])->name('edit');
                Route::put('/{evaluation}', [App\Http\Controllers\TransportOfficer\Disposal\DisposalEvaluationController::class, 'update'])->name('update');
                Route::delete('/{evaluation}', [App\Http\Controllers\TransportOfficer\Disposal\DisposalEvaluationController::class, 'destroy'])->name('destroy');
                Route::post('/{evaluation}/approve', [App\Http\Controllers\TransportOfficer\Disposal\DisposalEvaluationController::class, 'approve'])->name('approve');
                Route::post('/{evaluation}/reject', [App\Http\Controllers\TransportOfficer\Disposal\DisposalEvaluationController::class, 'reject'])->name('reject');
                Route::get('/analytics', [App\Http\Controllers\TransportOfficer\Disposal\DisposalEvaluationController::class, 'analytics'])->name('analytics');
            });

            // Disposal Approval Routes
            Route::prefix('approval')->name('approval.')->group(function () {
                Route::get('/', [App\Http\Controllers\TransportOfficer\Disposal\DisposalApprovalController::class, 'index'])->name('index');
                Route::get('/create', [App\Http\Controllers\TransportOfficer\Disposal\DisposalApprovalController::class, 'create'])->name('create');
                Route::post('/', [App\Http\Controllers\TransportOfficer\Disposal\DisposalApprovalController::class, 'store'])->name('store');
                Route::get('/{approval}', [App\Http\Controllers\TransportOfficer\Disposal\DisposalApprovalController::class, 'show'])->name('show');
                Route::get('/{approval}/edit', [App\Http\Controllers\TransportOfficer\Disposal\DisposalApprovalController::class, 'edit'])->name('edit');
                Route::put('/{approval}', [App\Http\Controllers\TransportOfficer\Disposal\DisposalApprovalController::class, 'update'])->name('update');
                Route::post('/{approval}/approve', [App\Http\Controllers\TransportOfficer\Disposal\DisposalApprovalController::class, 'approve'])->name('approve');
                Route::post('/{approval}/reject', [App\Http\Controllers\TransportOfficer\Disposal\DisposalApprovalController::class, 'reject'])->name('reject');
                Route::post('/{approval}/escalate', [App\Http\Controllers\TransportOfficer\Disposal\DisposalApprovalController::class, 'escalate'])->name('escalate');
                Route::get('/analytics', [App\Http\Controllers\TransportOfficer\Disposal\DisposalApprovalController::class, 'analytics'])->name('analytics');
            });

            // Asset Valuation Routes
            Route::prefix('valuation')->name('valuation.')->group(function () {
                Route::get('/', [App\Http\Controllers\TransportOfficer\Disposal\AssetValuationController::class, 'index'])->name('index');
                Route::get('/create', [App\Http\Controllers\TransportOfficer\Disposal\AssetValuationController::class, 'create'])->name('create');
                Route::post('/', [App\Http\Controllers\TransportOfficer\Disposal\AssetValuationController::class, 'store'])->name('store');
                Route::get('/{valuation}', [App\Http\Controllers\TransportOfficer\Disposal\AssetValuationController::class, 'show'])->name('show');
                Route::get('/{valuation}/edit', [App\Http\Controllers\TransportOfficer\Disposal\AssetValuationController::class, 'edit'])->name('edit');
                Route::put('/{valuation}', [App\Http\Controllers\TransportOfficer\Disposal\AssetValuationController::class, 'update'])->name('update');
                Route::delete('/{valuation}', [App\Http\Controllers\TransportOfficer\Disposal\AssetValuationController::class, 'destroy'])->name('destroy');
                Route::post('/{valuation}/finalize', [App\Http\Controllers\TransportOfficer\Disposal\AssetValuationController::class, 'finalize'])->name('finalize');
                Route::post('/market-comparison', [App\Http\Controllers\TransportOfficer\Disposal\AssetValuationController::class, 'marketComparison'])->name('market-comparison');
                Route::get('/analytics', [App\Http\Controllers\TransportOfficer\Disposal\AssetValuationController::class, 'analytics'])->name('analytics');
            });


            // Disposal Documentation Routes
            Route::prefix('documentation')->name('documentation.')->group(function () {
                Route::get('/', [App\Http\Controllers\TransportOfficer\Disposal\DisposalDocumentController::class, 'index'])->name('index');
                Route::get('/create', [App\Http\Controllers\TransportOfficer\Disposal\DisposalDocumentController::class, 'create'])->name('create');
                Route::post('/', [App\Http\Controllers\TransportOfficer\Disposal\DisposalDocumentController::class, 'store'])->name('store');
                Route::get('/{document}', [App\Http\Controllers\TransportOfficer\Disposal\DisposalDocumentController::class, 'show'])->name('show');
                Route::get('/{document}/edit', [App\Http\Controllers\TransportOfficer\Disposal\DisposalDocumentController::class, 'edit'])->name('edit');
                Route::put('/{document}', [App\Http\Controllers\TransportOfficer\Disposal\DisposalDocumentController::class, 'update'])->name('update');
                Route::delete('/{document}', [App\Http\Controllers\TransportOfficer\Disposal\DisposalDocumentController::class, 'destroy'])->name('destroy');
                Route::get('/{document}/download', [App\Http\Controllers\TransportOfficer\Disposal\DisposalDocumentController::class, 'download'])->name('download');
                Route::post('/{document}/approve', [App\Http\Controllers\TransportOfficer\Disposal\DisposalDocumentController::class, 'approve'])->name('approve');
                Route::post('/{document}/reject', [App\Http\Controllers\TransportOfficer\Disposal\DisposalDocumentController::class, 'reject'])->name('reject');
                Route::post('/{document}/mark-expired', [App\Http\Controllers\TransportOfficer\Disposal\DisposalDocumentController::class, 'markExpired'])->name('mark-expired');
                Route::post('/compliance-report', [App\Http\Controllers\TransportOfficer\Disposal\DisposalDocumentController::class, 'complianceReport'])->name('compliance-report');
                Route::get('/analytics', [App\Http\Controllers\TransportOfficer\Disposal\DisposalDocumentController::class, 'analytics'])->name('analytics');
            });

            // Main Asset Disposal Routes (existing)
            Route::get('/', [App\Http\Controllers\AssetDisposalController::class, 'index'])->name('index');
            Route::get('/create', [App\Http\Controllers\AssetDisposalController::class, 'create'])->name('create');
            Route::post('/', [App\Http\Controllers\AssetDisposalController::class, 'store'])->name('store');
            Route::get('/{assetDisposal}', [App\Http\Controllers\AssetDisposalController::class, 'show'])->name('show');
            Route::get('/{assetDisposal}/edit', [App\Http\Controllers\AssetDisposalController::class, 'edit'])->name('edit');
            Route::put('/{assetDisposal}', [App\Http\Controllers\AssetDisposalController::class, 'update'])->name('update');
            Route::delete('/{assetDisposal}', [App\Http\Controllers\AssetDisposalController::class, 'destroy'])->name('destroy');
            Route::post('/{assetDisposal}/approve', [App\Http\Controllers\AssetDisposalController::class, 'approve'])->name('approve');
            Route::post('/{assetDisposal}/reject', [App\Http\Controllers\AssetDisposalController::class, 'reject'])->name('reject');
            Route::post('/{assetDisposal}/complete', [App\Http\Controllers\AssetDisposalController::class, 'complete'])->name('complete');
            Route::get('/analytics', [App\Http\Controllers\AssetDisposalController::class, 'analytics'])->name('analytics');
            Route::get('/export', [App\Http\Controllers\AssetDisposalController::class, 'export'])->name('export');
        });

        // Fleet Management Module
        Route::prefix('fleet-management')->name('fleet-management.')->group(function () {
            // Dashboard
            Route::get('/', [App\Http\Controllers\FleetManagementController::class, 'index'])->name('dashboard');
            Route::get('/realtime-data', [App\Http\Controllers\FleetManagementController::class, 'realtimeData'])->name('realtime-data');
            Route::get('/calendar-data', [App\Http\Controllers\FleetManagementController::class, 'calendarData'])->name('calendar-data');

            // Activity Logs
            Route::get('/activities', [App\Http\Controllers\FleetManagementController::class, 'activities'])->name('activities');
            Route::get('/activities/{activity}', [App\Http\Controllers\FleetManagementController::class, 'showActivity'])->name('activities.show');
            Route::post('/activities/{activity}/review', [App\Http\Controllers\FleetManagementController::class, 'reviewActivity'])->name('activities.review');
            Route::get('/activities-analytics', [App\Http\Controllers\FleetManagementController::class, 'analytics'])->name('activities.analytics');
            Route::post('/activities/export', [App\Http\Controllers\FleetManagementController::class, 'exportActivities'])->name('activities.export');
            Route::post('/activities/archive', [App\Http\Controllers\FleetManagementController::class, 'archiveActivities'])->name('activities.archive');

            // Bookings (if not already in transport routes)
            Route::get('/bookings', [App\Http\Controllers\VehicleBookingController::class, 'index'])->name('bookings');
            Route::get('/bookings/create', [App\Http\Controllers\VehicleBookingController::class, 'create'])->name('bookings.create');
            Route::post('/bookings', [App\Http\Controllers\VehicleBookingController::class, 'store'])->name('bookings.store');
            Route::get('/bookings/{booking}', [App\Http\Controllers\VehicleBookingController::class, 'show'])->name('bookings.show');
            Route::get('/bookings/{booking}/edit', [App\Http\Controllers\VehicleBookingController::class, 'edit'])->name('bookings.edit');
            Route::put('/bookings/{booking}', [App\Http\Controllers\VehicleBookingController::class, 'update'])->name('bookings.update');
            Route::delete('/bookings/{booking}', [App\Http\Controllers\VehicleBookingController::class, 'destroy'])->name('bookings.destroy');

            // Booking Actions
            Route::post('/bookings/{booking}/approve', [App\Http\Controllers\VehicleBookingController::class, 'approve'])->name('bookings.approve');
            Route::post('/bookings/{booking}/reject', [App\Http\Controllers\VehicleBookingController::class, 'reject'])->name('bookings.reject');
            Route::post('/bookings/{booking}/cancel', [App\Http\Controllers\VehicleBookingController::class, 'cancel'])->name('bookings.cancel');
            Route::post('/bookings/{booking}/dispatch', [App\Http\Controllers\VehicleBookingController::class, 'dispatch'])->name('bookings.dispatch');
            Route::post('/bookings/{booking}/complete', [App\Http\Controllers\VehicleBookingController::class, 'complete'])->name('bookings.complete');

            // Booking API endpoints
            Route::get('/bookings/{booking}/conflicts', [App\Http\Controllers\VehicleBookingController::class, 'checkConflicts'])->name('bookings.conflicts');
            Route::get('/available-vehicles', [App\Http\Controllers\VehicleBookingController::class, 'getAvailableVehicles'])->name('available-vehicles');

            // Analytics and Reports
            Route::get('/analytics', [App\Http\Controllers\FleetManagementController::class, 'analytics'])->name('analytics');
            Route::get('/reports', [App\Http\Controllers\FleetManagementController::class, 'reports'])->name('reports');
            Route::post('/reports/generate', [App\Http\Controllers\FleetManagementController::class, 'generateReport'])->name('reports.generate');

            // Settings
            Route::get('/settings', [App\Http\Controllers\FleetManagementController::class, 'settings'])->name('settings');
            Route::post('/settings', [App\Http\Controllers\FleetManagementController::class, 'updateSettings'])->name('settings.update');
        });
    });

    // Admin Routes
    Route::prefix('admin')->name('admin.')->middleware(['role:system_admin'])->group(function () {
        Route::get('/', [App\Http\Controllers\Admin\AdminController::class, 'dashboard'])->name('dashboard');

        // Vehicles
        Route::resource('vehicles', App\Http\Controllers\VehicleController::class);

        // Drivers
        Route::resource('drivers', App\Http\Controllers\DriverController::class);

        // Users
        Route::resource('users', App\Http\Controllers\Admin\UserController::class);
    });
});