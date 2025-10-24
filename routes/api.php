<?php

use App\Http\Controllers\Api\DriverSearchController;
use App\Http\Controllers\Api\VehicleController;
use App\Http\Controllers\Api\MaintenanceRecordController;
use App\Http\Controllers\DriverController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Public API test route
Route::get('/test', function () {
    return response()->json([
        'message' => 'API is working',
        'timestamp' => now()->toISOString()
    ]);
});

// Protected API routes (require authentication)
Route::middleware(['auth:sanctum'])->group(function () {
    
    // Current authenticated user
    Route::get('/user', function (Request $request) {
        return response()->json([
            'user' => $request->user(),
            'permissions' => $request->user()->getAllPermissions()->pluck('name')
        ]);
    });

    // Driver Search API (reuses existing DriverController logic)
    Route::get('/drivers/search', [DriverController::class, 'apiSearch']);
    
    // Alternative route that maps to existing drivers index with JSON response
    Route::get('/drivers', [DriverController::class, 'index']);

    // Vehicle Management API
    Route::prefix('vehicles')->group(function () {
        Route::get('/', [VehicleController::class, 'index']);
        Route::post('/', [VehicleController::class, 'store']);
        Route::get('/{vehicle}', [VehicleController::class, 'show']);
        Route::put('/{vehicle}', [VehicleController::class, 'update']);
        Route::delete('/{vehicle}', [VehicleController::class, 'destroy']);
        Route::get('/{vehicle}/maintenance', [VehicleController::class, 'maintenanceRecords']);
    });

    // Maintenance Records API
    Route::prefix('maintenance-records')->group(function () {
        Route::get('/', [MaintenanceRecordController::class, 'index']);
        Route::post('/', [MaintenanceRecordController::class, 'store']);
        Route::get('/{maintenanceRecord}', [MaintenanceRecordController::class, 'show']);
        Route::put('/{maintenanceRecord}', [MaintenanceRecordController::class, 'update']);
        Route::delete('/{maintenanceRecord}', [MaintenanceRecordController::class, 'destroy']);
        Route::post('/{maintenanceRecord}/status', [MaintenanceRecordController::class, 'updateStatus']);
    });

    // Trip Monitoring API
    Route::prefix('trip-monitoring')->group(function () {
        Route::get('/', [App\Http\Controllers\TripMonitoringController::class, 'index']);
        Route::get('/statistics', [App\Http\Controllers\TripMonitoringController::class, 'getStatistics']);
        Route::get('/realtime-updates', [App\Http\Controllers\TripMonitoringController::class, 'getRealtimeUpdates']);
        Route::get('/gps-data', [App\Http\Controllers\TripMonitoringController::class, 'getGpsData']);
        Route::get('/export', [App\Http\Controllers\TripMonitoringController::class, 'exportLogs']);
        
        Route::get('/{trip}', [App\Http\Controllers\TripMonitoringController::class, 'show']);
        Route::post('/{trip}/logs', [App\Http\Controllers\TripMonitoringController::class, 'addLog']);
        Route::get('/{trip}/logs', [App\Http\Controllers\TripMonitoringController::class, 'getLogs']);
        Route::post('/logs/{log}/verify', [App\Http\Controllers\TripMonitoringController::class, 'verifyLog']);
    });

    // Trip Completion & Reporting API
    Route::prefix('trip-completion')->group(function () {
        Route::get('/{trip}', [App\Http\Controllers\TripCompletionController::class, 'show']);
        Route::post('/{trip}/complete', [App\Http\Controllers\TripCompletionController::class, 'complete']);
        Route::post('/completions/{completion}/verify', [App\Http\Controllers\TripCompletionController::class, 'verify']);
        Route::get('/statistics', [App\Http\Controllers\TripCompletionController::class, 'getStatistics']);
        Route::get('/maintenance-alerts', [App\Http\Controllers\TripCompletionController::class, 'getMaintenanceAlerts']);
        Route::get('/export', [App\Http\Controllers\TripCompletionController::class, 'exportCompletions']);
    });

    // Trip Reports API
    Route::prefix('trip-reports')->group(function () {
        Route::get('/', [App\Http\Controllers\TripCompletionController::class, 'getReports']);
        Route::post('/generate-monthly', [App\Http\Controllers\TripCompletionController::class, 'generateMonthlyReport']);
        Route::get('/{report}', [App\Http\Controllers\TripCompletionController::class, 'showReport']);
        Route::post('/{report}/finalize', [App\Http\Controllers\TripCompletionController::class, 'finalizeReport']);
    });

    // Parts Inventory API
    Route::prefix('parts')->group(function () {
        Route::get('/search', [App\Http\Controllers\Api\PartsController::class, 'search']);
        Route::get('/stats', [App\Http\Controllers\Api\PartsController::class, 'stats']);
        Route::get('/analytics', [App\Http\Controllers\Api\PartsController::class, 'analytics']);
    });
});