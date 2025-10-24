<?php

namespace App\Http\Controllers\AssignmentManagement;

use App\Http\Controllers\Controller;
use App\Services\AssignmentManagement\TripTrackingService;
use App\Services\AssignmentManagement\AssignmentAnalyticsService;
use App\Models\Assignment;
use App\Models\AssignmentTracking;
use App\Models\Vehicle;
use App\Models\Driver;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\JsonResponse;

/**
 * Trip Tracking Controller
 * 
 * Handles the Trip Tracking Dashboard component (Component 4)
 * Following the driver page template pattern with SAP UI components.
 */
class TripTrackingController extends Controller
{
    public function __construct(
        private TripTrackingService $trackingService,
        private AssignmentAnalyticsService $analyticsService
    ) {}

    /**
     * Display the trip tracking dashboard
     */
    public function index(Request $request): Response
    {
        // Get filters
        $filters = $request->only([
            'status', 'priority', 'driver_id', 'vehicle_id', 
            'date_from', 'date_to', 'search'
        ]);

        // Get active trips for real-time tracking
        $activeTrips = $this->trackingService->getActiveTrips($filters);

        // Get tracking statistics
        $statistics = $this->trackingService->getTrackingStatistics();

        // Get recent trip history
        $recentTrips = $this->trackingService->getRecentTrips([
            'limit' => 20,
            'include_completed' => true
        ]);

        // Get live tracking data for map
        $liveTrackingData = $this->trackingService->getLiveTrackingData();

        // Get trip alerts and notifications
        $tripAlerts = $this->trackingService->getTripAlerts();

        // Get performance metrics
        $performanceMetrics = $this->analyticsService->getTripPerformanceMetrics([
            'start_date' => Carbon::now()->subDays(30)->toDateString(),
            'end_date' => Carbon::now()->toDateString()
        ]);

        return Inertia::render('Assignment/Tracking/Index', [
            'activeTrips' => $activeTrips,
            'statistics' => $statistics,
            'recentTrips' => $recentTrips,
            'liveTrackingData' => $liveTrackingData,
            'tripAlerts' => $tripAlerts,
            'performanceMetrics' => $performanceMetrics,
            'filters' => $filters,
            'statusOptions' => Assignment::STATUSES,
            'priorityOptions' => Assignment::PRIORITIES,
        ]);
    }

    /**
     * Get real-time tracking data for a specific trip
     */
    public function getTripTracking(Assignment $assignment): JsonResponse
    {
        try {
            $trackingData = $this->trackingService->getTripTrackingData($assignment);

            return response()->json([
                'success' => true,
                'tracking_data' => $trackingData
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get tracking data: ' . $e->getMessage()
            ], 422);
        }
    }

    /**
     * Update trip status
     */
    public function updateTripStatus(Request $request, Assignment $assignment): JsonResponse
    {
        $validated = $request->validate([
            'status' => 'required|in:started,en_route,arrived,completed,delayed,cancelled',
            'location' => 'nullable|array',
            'location.latitude' => 'required_with:location|numeric',
            'location.longitude' => 'required_with:location|numeric',
            'notes' => 'nullable|string|max:500',
            'timestamp' => 'nullable|date',
        ]);

        try {
            $tracking = $this->trackingService->updateTripStatus(
                $assignment,
                $validated['status'],
                $validated
            );

            return response()->json([
                'success' => true,
                'message' => 'Trip status updated successfully',
                'tracking' => $tracking,
                'assignment' => $assignment->fresh()->load(['vehicle', 'driver'])
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update trip status: ' . $e->getMessage()
            ], 422);
        }
    }

    /**
     * Record GPS location update
     */
    public function recordLocationUpdate(Request $request, Assignment $assignment): JsonResponse
    {
        $validated = $request->validate([
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'accuracy' => 'nullable|numeric|min:0',
            'speed' => 'nullable|numeric|min:0',
            'heading' => 'nullable|numeric|between:0,360',
            'altitude' => 'nullable|numeric',
            'timestamp' => 'nullable|date',
        ]);

        try {
            $location = $this->trackingService->recordLocationUpdate($assignment, $validated);

            return response()->json([
                'success' => true,
                'location' => $location
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to record location: ' . $e->getMessage()
            ], 422);
        }
    }

    /**
     * Get trip route and waypoints
     */
    public function getTripRoute(Assignment $assignment): JsonResponse
    {
        try {
            $route = $this->trackingService->getTripRoute($assignment);

            return response()->json([
                'success' => true,
                'route' => $route
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get trip route: ' . $e->getMessage()
            ], 422);
        }
    }

    /**
     * Start trip tracking
     */
    public function startTrip(Request $request, Assignment $assignment): JsonResponse
    {
        $validated = $request->validate([
            'starting_location' => 'required|array',
            'starting_location.latitude' => 'required|numeric',
            'starting_location.longitude' => 'required|numeric',
            'starting_mileage' => 'nullable|integer|min:0',
            'fuel_level' => 'nullable|numeric|between:0,100',
            'notes' => 'nullable|string|max:500',
        ]);

        try {
            $tracking = $this->trackingService->startTrip($assignment, $validated);

            return response()->json([
                'success' => true,
                'message' => 'Trip started successfully',
                'tracking' => $tracking,
                'assignment' => $assignment->fresh()->load(['vehicle', 'driver'])
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to start trip: ' . $e->getMessage()
            ], 422);
        }
    }

    /**
     * End trip tracking
     */
    public function endTrip(Request $request, Assignment $assignment): JsonResponse
    {
        $validated = $request->validate([
            'ending_location' => 'required|array',
            'ending_location.latitude' => 'required|numeric',
            'ending_location.longitude' => 'required|numeric',
            'ending_mileage' => 'nullable|integer|min:0',
            'fuel_level' => 'nullable|numeric|between:0,100',
            'trip_summary' => 'nullable|string|max:1000',
            'issues_encountered' => 'nullable|string|max:500',
        ]);

        try {
            $tracking = $this->trackingService->endTrip($assignment, $validated);

            return response()->json([
                'success' => true,
                'message' => 'Trip completed successfully',
                'tracking' => $tracking,
                'assignment' => $assignment->fresh()->load(['vehicle', 'driver'])
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to end trip: ' . $e->getMessage()
            ], 422);
        }
    }

    /**
     * Get trip analytics
     */
    public function getTripAnalytics(Request $request): JsonResponse
    {
        $filters = $request->only([
            'start_date', 'end_date', 'driver_id', 'vehicle_id', 'department_id'
        ]);

        try {
            $analytics = $this->analyticsService->getTripAnalytics($filters);

            return response()->json([
                'success' => true,
                'analytics' => $analytics
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get analytics: ' . $e->getMessage()
            ], 422);
        }
    }

    /**
     * Export trip tracking data
     */
    public function exportTrackingData(Request $request)
    {
        $validated = $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'format' => 'in:csv,pdf,xlsx',
            'include_routes' => 'boolean',
            'include_locations' => 'boolean',
        ]);

        try {
            $export = $this->trackingService->exportTrackingData($validated);

            return response()->download($export['path'], $export['filename'])
                ->deleteFileAfterSend(true);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Export failed: ' . $e->getMessage()
            ], 422);
        }
    }

    /**
     * Get live map data for dashboard
     */
    public function getLiveMapData(Request $request): JsonResponse
    {
        try {
            $mapData = $this->trackingService->getLiveMapData();

            return response()->json([
                'success' => true,
                'map_data' => $mapData
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get map data: ' . $e->getMessage()
            ], 422);
        }
    }

    /**
     * Handle emergency or incident reporting
     */
    public function reportIncident(Request $request, Assignment $assignment): JsonResponse
    {
        $validated = $request->validate([
            'incident_type' => 'required|in:emergency,breakdown,accident,delay,fuel_issue,other',
            'description' => 'required|string|max:1000',
            'severity' => 'required|in:low,medium,high,critical',
            'location' => 'nullable|array',
            'location.latitude' => 'required_with:location|numeric',
            'location.longitude' => 'required_with:location|numeric',
            'requires_assistance' => 'boolean',
        ]);

        try {
            $incident = $this->trackingService->reportIncident($assignment, $validated);

            return response()->json([
                'success' => true,
                'message' => 'Incident reported successfully',
                'incident' => $incident
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to report incident: ' . $e->getMessage()
            ], 422);
        }
    }

    /**
     * Get trip performance summary
     */
    public function getTripPerformance(Assignment $assignment): JsonResponse
    {
        try {
            $performance = $this->trackingService->getTripPerformance($assignment);

            return response()->json([
                'success' => true,
                'performance' => $performance
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get performance data: ' . $e->getMessage()
            ], 422);
        }
    }
}