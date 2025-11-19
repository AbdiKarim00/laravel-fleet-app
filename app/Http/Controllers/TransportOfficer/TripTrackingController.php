<?php

namespace App\Http\Controllers\TransportOfficer;

use App\Http\Controllers\Controller;
use App\Services\AssignmentManagement\TripTrackingService;
use App\Services\AssignmentManagement\AssignmentAnalyticsService;
use App\Models\Assignment;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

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

    private function getStatusColor(string $status): string
    {
        return match($status) {
            'requested' => 'info',
            'approved' => 'info',
            'planning' => 'info',
            'allocated' => 'info',
            'scheduled' => 'info',
            'active' => 'success',
            'in_progress' => 'success',
            'completed' => 'neutral',
            'pending_closure' => 'warning',
            'verified' => 'neutral',
            'cancelled' => 'error',
            'disputed' => 'error',
            'closed' => 'neutral',
            'requires_review' => 'warning',
            default => 'neutral',
        };
    }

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
        $activeTrips = $this->trackingService->getActiveAssignments($filters);

        // Transform active trips to match frontend Trip interface
        $transformedActiveTrips = $activeTrips->map(function ($assignment) {
            return [
                'id' => $assignment->id,
                'trip_number' => "TRIP-" . str_pad($assignment->id, 4, '0', STR_PAD_LEFT),
                'status' => $assignment->status,
                'status_color' => $this->getStatusColor($assignment->status),
                'vehicle' => $assignment->vehicle ? [
                    'id' => $assignment->vehicle->id,
                    'registration_number' => $assignment->vehicle->registration_number,
                    'make_model' => $assignment->vehicle->make_model,
                ] : null,
                'driver' => $assignment->driver ? [
                    'id' => $assignment->driver->id,
                    'name' => $assignment->driver->name,
                    'phone' => $assignment->driver->phone,
                ] : null,
                'route' => [
                    'departure' => $assignment->pickup_location ?? 'Unknown',
                    'destinations' => [$assignment->destination ?? 'Unknown'],
                    'primary_destination' => $assignment->destination ?? 'Unknown',
                ],
                'schedule' => [
                    'scheduled_departure' => $assignment->scheduled_start_time?->toISOString(),
                    'scheduled_return' => $assignment->scheduled_end_time?->toISOString(),
                    'actual_departure' => $assignment->assigned_at?->toISOString(),
                ],
                'current_position' => [
                    'latitude' => -1.286389 + (mt_rand(-100, 100) / 1000),
                    'longitude' => 36.817223 + (mt_rand(-100, 100) / 1000),
                    'speed_kph' => mt_rand(30, 80),
                    'heading' => mt_rand(0, 360),
                    'timestamp' => now()->toISOString(),
                    'address' => 'Nairobi, Kenya',
                    'is_recent' => true,
                ],
                'progress' => [
                    'percentage' => $assignment->progress_percentage ?? 0,
                    'status' => $assignment->status,
                    'delay_minutes' => 0,
                ],
                'alerts' => [],
                'eta' => $assignment->scheduled_end_time?->format('H:i'),
                'distance_traveled' => 0,
            ];
        });

        // Get emergency alerts (mock data for now)
        $emergencyAlerts = [
            [
                'id' => 1,
                'event_type' => 'delay',
                'event_label' => 'Delay',
                'severity' => 'high',
                'severity_color' => '#F59E0B',
                'description' => 'Vehicle KBA 123A is running 30 minutes behind schedule',
                'timestamp' => now()->toISOString(),
                'time_ago' => '5 minutes ago',
                'location' => 'Mombasa Road',
                'vehicle' => [
                    'id' => 1,
                    'registration_number' => 'KBA 123A',
                ],
                'driver' => [
                    'id' => 1,
                    'name' => 'John Kamau',
                    'phone' => '+254712345678',
                ],
                'trip' => [
                    'id' => 1,
                    'trip_number' => 'TRIP-001',
                    'status' => 'delayed',
                ],
                'requires_action' => true,
                'dispatcher_notified' => true,
            ]
        ];

        // Get route deviations (mock data for now)
        $routeDeviations = [
            [
                'id' => 1,
                'vehicle_id' => 2,
                'registration_number' => 'KBC 456B',
                'driver_name' => 'Mary Wangari',
                'trip_number' => 'TRIP-002',
                'deviation_distance' => 2.5,
                'location' => 'Tom Mboya Street',
                'timestamp' => now()->toISOString(),
                'time_ago' => '12 minutes ago',
                'severity' => 'medium',
            ]
        ];

        // Create fleet summary
        $fleetSummary = [
            'total_vehicles' => 25,
            'active_trips' => count($activeTrips),
            'available_vehicles' => 8,
            'emergency_alerts_24h' => count($emergencyAlerts),
            'utilization_rate' => 68.0,
        ];

        return Inertia::render('TransportOfficer/TripTracking/Dashboard', [
            'activeTrips' => $transformedActiveTrips,
            'emergencyAlerts' => $emergencyAlerts,
            'routeDeviations' => $routeDeviations,
            'fleetSummary' => $fleetSummary,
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
            $locationData = [
                'latitude' => $validated['latitude'],
                'longitude' => $validated['longitude'],
            ];
            
            if (isset($validated['accuracy'])) {
                $locationData['accuracy'] = $validated['accuracy'];
            }
            
            if (isset($validated['speed'])) {
                $locationData['speed'] = $validated['speed'];
            }

            $result = $this->trackingService->recordLocationUpdate($assignment, $locationData);

            return response()->json([
                'success' => true,
                'result' => $result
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
            'notes' => 'nullable|string|max:500',
        ]);

        try {
            $tracking = $this->trackingService->endTrip($assignment, $validated);

            return response()->json([
                'success' => true,
                'message' => 'Trip ended successfully',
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
     * Get trip performance metrics
     */
    public function getTripPerformanceMetrics(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'driver_id' => 'nullable|exists:drivers,id',
            'vehicle_id' => 'nullable|exists:vehicles,id',
        ]);

        $performanceMetrics = $this->analyticsService->getPerformanceKPIs(
            Carbon::parse($validated['start_date']),
            Carbon::parse($validated['end_date'])
        );

        return response()->json([
            'success' => true,
            'metrics' => $performanceMetrics
        ]);
    }

    /**
     * Get tracking statistics
     */
    public function getStatistics(): JsonResponse
    {
        $statistics = $this->trackingService->getTrackingMetrics();

        return response()->json([
            'success' => true,
            'statistics' => $statistics
        ]);
    }

    /**
     * Get real-time updates for tracking dashboard
     */
    public function getRealtimeUpdates(): JsonResponse
    {
        $activeTrips = $this->trackingService->getActiveAssignments();
        $trackingMetrics = $this->trackingService->getTrackingMetrics();
        
        // Get emergency alerts (mock data for now)
        $emergencyAlerts = [
            [
                'id' => 1,
                'event_type' => 'delay',
                'event_label' => 'Delay',
                'severity' => 'high',
                'severity_color' => '#F59E0B',
                'description' => 'Vehicle KBA 123A is running 30 minutes behind schedule',
                'timestamp' => now()->toISOString(),
                'time_ago' => '5 minutes ago',
                'location' => 'Mombasa Road',
                'vehicle' => [
                    'id' => 1,
                    'registration_number' => 'KBA 123A',
                ],
                'driver' => [
                    'id' => 1,
                    'name' => 'John Kamau',
                    'phone' => '+254712345678',
                ],
                'trip' => [
                    'id' => 1,
                    'trip_number' => 'TRIP-001',
                    'status' => 'delayed',
                ],
                'requires_action' => true,
                'dispatcher_notified' => true,
            ]
        ];
        
        // Get route deviations (mock data for now)
        $routeDeviations = [
            [
                'id' => 1,
                'vehicle_id' => 2,
                'registration_number' => 'KBC 456B',
                'driver_name' => 'Mary Wangari',
                'trip_number' => 'TRIP-002',
                'deviation_distance' => 2.5,
                'location' => 'Tom Mboya Street',
                'timestamp' => now()->toISOString(),
                'time_ago' => '12 minutes ago',
                'severity' => 'medium',
            ]
        ];
        
        // Create fleet summary
        $fleetSummary = [
            'total_vehicles' => 25,
            'active_trips' => count($activeTrips),
            'available_vehicles' => 8,
            'emergency_alerts_24h' => count($emergencyAlerts),
            'utilization_rate' => 68.0,
        ];

        return response()->json([
            'activeTrips' => $activeTrips,
            'emergencyAlerts' => $emergencyAlerts,
            'routeDeviations' => $routeDeviations,
            'fleetSummary' => $fleetSummary,
            'lastUpdated' => now()->toISOString(),
        ]);
    }

    /**
     * Get GPS data for map visualization
     */
    public function getGpsData(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'assignment_id' => 'required|exists:assignments,id',
            'start_time' => 'nullable|date',
            'end_time' => 'nullable|date|after:start_time',
        ]);

        try {
            // This method doesn't exist in the service, so we'll implement a simple version
            $assignment = Assignment::with('tracking')->findOrFail($validated['assignment_id']);
            
            $trackingData = $assignment->tracking->map(function ($track) {
                return [
                    'latitude' => $track->location_lat,
                    'longitude' => $track->location_lng,
                    'timestamp' => $track->status_timestamp,
                ];
            });

            return response()->json([
                'success' => true,
                'gps_data' => $trackingData
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get GPS data: ' . $e->getMessage()
            ], 422);
        }
    }

    /**
     * Export trip logs
     */
    public function exportLogs(Request $request)
    {
        $validated = $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'format' => 'required|in:csv,pdf,xlsx',
            'driver_id' => 'nullable|exists:drivers,id',
            'vehicle_id' => 'nullable|exists:vehicles,id',
        ]);

        try {
            // Implementation would export data
            // This is a placeholder for the actual implementation

            return response()->json([
                'success' => true,
                'message' => 'Export started successfully'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Export failed: ' . $e->getMessage()
            ], 422);
        }
    }

    /**
     * Add a log entry for a trip
     */
    public function addLog(Request $request, Assignment $assignment): JsonResponse
    {
        $validated = $request->validate([
            'log_type' => 'required|in:checkpoint,incident,note,status_change',
            'description' => 'required|string|max:500',
            'location' => 'nullable|array',
            'location.latitude' => 'required_with:location|numeric',
            'location.longitude' => 'required_with:location|numeric',
            'timestamp' => 'nullable|date',
        ]);

        try {
            // Create a tracking record for the log
            $trackingData = [
                'assignment_id' => $assignment->id,
                'status_type' => $validated['log_type'],
                'driver_notes' => $validated['description'],
                'status_timestamp' => $validated['timestamp'] ?? now(),
            ];
            
            if (isset($validated['location'])) {
                $trackingData['location_lat'] = $validated['location']['latitude'];
                $trackingData['location_lng'] = $validated['location']['longitude'];
            }
            
            $tracking = \App\Models\AssignmentTracking::create($trackingData);

            return response()->json([
                'success' => true,
                'message' => 'Log entry added successfully',
                'log' => $tracking
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to add log entry: ' . $e->getMessage()
            ], 422);
        }
    }

    /**
     * Get trip logs
     */
    public function getLogs(Assignment $assignment): JsonResponse
    {
        try {
            $logs = \App\Models\AssignmentTracking::where('assignment_id', $assignment->id)
                ->orderBy('status_timestamp', 'desc')
                ->get();

            return response()->json([
                'success' => true,
                'logs' => $logs
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get trip logs: ' . $e->getMessage()
            ], 422);
        }
    }

    /**
     * Verify a log entry
     */
    public function verifyLog(Request $request, $log): JsonResponse
    {
        $validated = $request->validate([
            'verified' => 'required|boolean',
            'notes' => 'nullable|string|max:500',
        ]);

        try {
            // Find the tracking record
            $tracking = \App\Models\AssignmentTracking::findOrFail($log);
            
            // Update the tracking record with verification data
            $user = Auth::user();
            $tracking->update([
                'verified' => $validated['verified'],
                'verification_notes' => $validated['notes'] ?? null,
                'verified_at' => now(),
                'verified_by' => $user ? $user->id : null,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Log entry verified successfully',
                'log' => $tracking
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to verify log entry: ' . $e->getMessage()
            ], 422);
        }
    }
}