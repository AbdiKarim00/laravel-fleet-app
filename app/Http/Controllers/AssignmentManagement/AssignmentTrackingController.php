<?php

namespace App\Http\Controllers\AssignmentManagement;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Services\AssignmentManagement\TripTrackingService;
use App\Services\AssignmentManagement\AssignmentAnalyticsService;
use App\Models\Assignment;

/**
 * Assignment Tracking Controller
 * 
 * Handles the Trip Tracking Dashboard functionality,
 * providing real-time tracking and monitoring capabilities.
 */
class AssignmentTrackingController extends Controller
{
    protected $tripTrackingService;
    protected $analyticsService;

    public function __construct(
        TripTrackingService $tripTrackingService,
        AssignmentAnalyticsService $analyticsService
    ) {
        $this->tripTrackingService = $tripTrackingService;
        $this->analyticsService = $analyticsService;
    }

    /**
     * Display the Trip Tracking Dashboard
     */
    public function index(Request $request)
    {
        try {
            // Get filter parameters
            $filters = $request->only(['status', 'priority', 'date_range', 'region']);
            
            // Get active assignments for tracking
            $activeAssignments = $this->tripTrackingService->getActiveAssignments($filters);
            
            // Get tracking metrics
            $metrics = $this->tripTrackingService->getTrackingMetrics();
            
            // Get real-time data
            $realTimeData = $this->tripTrackingService->getRealTimeTrackingData();
            
            // Get tracking alerts
            $alerts = $this->tripTrackingService->getTrackingAlerts();

            return Inertia::render('Assignment/Tracking/Index', [
                'activeAssignments' => $activeAssignments,
                'metrics' => $metrics,
                'realTimeData' => $realTimeData,
                'alerts' => $alerts,
                'filters' => $filters,
            ]);
        } catch (\Exception $e) {
            return back()->withErrors(['error' => 'Failed to load tracking dashboard: ' . $e->getMessage()]);
        }
    }

    /**
     * Get active assignments for tracking
     */
    public function getActiveAssignments(Request $request)
    {
        try {
            $filters = $request->only(['status', 'priority', 'region', 'vehicle_type']);
            
            $assignments = $this->tripTrackingService->getActiveAssignments($filters);

            return response()->json([
                'success' => true,
                'assignments' => $assignments
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get active assignments: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update assignment status
     */
    public function updateStatus(Request $request, Assignment $assignment)
    {
        $request->validate([
            'status' => 'required|in:en_route,arrived,in_progress,completed,delayed,cancelled',
            'notes' => 'nullable|string|max:1000',
            'location' => 'nullable|array',
            'location.latitude' => 'nullable|numeric|between:-90,90',
            'location.longitude' => 'nullable|numeric|between:-180,180',
        ]);

        try {
            $result = $this->tripTrackingService->updateAssignmentStatus(
                $assignment,
                $request->status,
                $request->notes,
                $request->location
            );

            if ($result['success']) {
                return response()->json([
                    'success' => true,
                    'message' => 'Status updated successfully',
                    'assignment' => $result['assignment']
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => $result['message']
                ], 400);
            }
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update status: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update assignment location
     */
    public function updateLocation(Request $request, Assignment $assignment)
    {
        $request->validate([
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'accuracy' => 'nullable|numeric|min:0',
            'timestamp' => 'nullable|date',
        ]);

        try {
            $result = $this->tripTrackingService->updateLocation(
                $assignment,
                $request->latitude,
                $request->longitude,
                $request->accuracy,
                $request->timestamp
            );

            if ($result['success']) {
                return response()->json([
                    'success' => true,
                    'message' => 'Location updated successfully'
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => $result['message']
                ], 400);
            }
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update location: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get assignment route data
     */
    public function getRoute(Request $request, Assignment $assignment)
    {
        try {
            $route = $this->tripTrackingService->getAssignmentRoute($assignment);

            return response()->json([
                'success' => true,
                'route' => $route
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get route: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get real-time tracking data
     */
    public function getRealTimeData(Request $request)
    {
        try {
            $filters = $request->only(['assignment_ids', 'region', 'status']);
            
            $realTimeData = $this->tripTrackingService->getRealTimeTrackingData($filters);

            return response()->json([
                'success' => true,
                'data' => $realTimeData
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get real-time data: ' . $e->getMessage()
            ], 500);
        }
    }
}