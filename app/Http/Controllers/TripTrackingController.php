<?php

namespace App\Http\Controllers;

use App\Models\TelematicsData;
use App\Models\Trip;
use App\Models\Assignment;
use App\Models\Vehicle;
use App\Models\Driver;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;
use Carbon\Carbon;

class TripTrackingController extends Controller
{
    /**
     * Display the dispatcher dashboard
     */
    public function dashboard(): Response
    {
        return Inertia::render('Transport/TripTracking/Dashboard', [
            'activeTrips' => $this->getActiveTripsData(),
            'emergencyAlerts' => $this->getEmergencyAlertsData(),
            'routeDeviations' => $this->getRouteDeviationsData(),
            'fleetSummary' => $this->getFleetSummaryData(),
        ]);
    }

    /**
     * Get real-time tracking data for dispatcher dashboard
     */
    public function getTrackingData(): JsonResponse
    {
        return response()->json([
            'activeTrips' => $this->getActiveTripsData(),
            'emergencyAlerts' => $this->getEmergencyAlertsData(),
            'routeDeviations' => $this->getRouteDeviationsData(),
            'fleetSummary' => $this->getFleetSummaryData(),
            'lastUpdated' => now()->toISOString(),
        ]);
    }

    /**
     * Get active trips with latest positions
     */
    private function getActiveTripsData(): array
    {
        $activeTrips = Trip::with([
            'assignment.vehicle',
            'assignment.driver',
            'assignment.requestedBy'
        ])
        ->whereIn('status', [Trip::STATUS_DISPATCHED, Trip::STATUS_IN_TRANSIT])
        ->get();

        $tripsData = [];

        foreach ($activeTrips as $trip) {
            $latestPosition = TelematicsData::forVehicle($trip->assignment->vehicle_id)
                ->validGPS()
                ->latest('timestamp')
                ->first();

            $tripsData[] = [
                'id' => $trip->id,
                'trip_number' => $trip->trip_number,
                'status' => $trip->status,
                'status_color' => $trip->status_color,
                'vehicle' => [
                    'id' => $trip->assignment->vehicle->id,
                    'registration_number' => $trip->assignment->vehicle->registration_number,
                    'make_model' => $trip->assignment->vehicle->make_model,
                ],
                'driver' => [
                    'id' => $trip->assignment->driver->id,
                    'name' => $trip->assignment->driver->name,
                    'phone' => $trip->assignment->driver->phone,
                ],
                'route' => [
                    'departure' => $trip->departure_location,
                    'destinations' => $trip->destinations,
                    'primary_destination' => $trip->primary_destination,
                ],
                'schedule' => [
                    'scheduled_departure' => $trip->scheduled_departure?->toISOString(),
                    'scheduled_return' => $trip->scheduled_return?->toISOString(),
                    'actual_departure' => $trip->actual_departure?->toISOString(),
                ],
                'current_position' => $latestPosition ? [
                    'latitude' => $latestPosition->latitude,
                    'longitude' => $latestPosition->longitude,
                    'speed_kph' => $latestPosition->speed_kph,
                    'heading' => $latestPosition->heading,
                    'timestamp' => $latestPosition->timestamp->toISOString(),
                    'address' => $latestPosition->formatted_location,
                    'is_recent' => $latestPosition->is_recent,
                ] : null,
                'progress' => $this->calculateTripProgress($trip, $latestPosition),
                'alerts' => $this->getTripAlerts($trip),
                'eta' => $latestPosition?->eta_to_destination?->toISOString(),
                'distance_traveled' => $this->calculateDistanceTraveled($trip),
            ];
        }

        return $tripsData;
    }

    /**
     * Get emergency alerts requiring immediate attention
     */
    private function getEmergencyAlertsData(): array
    {
        $emergencyAlerts = TelematicsData::getEmergencyAlerts();

        return $emergencyAlerts->map(function ($alert) {
            return [
                'id' => $alert->id,
                'event_type' => $alert->event_type,
                'event_label' => $alert->event_label,
                'severity' => $alert->severity,
                'severity_color' => $alert->severity_color,
                'description' => $alert->event_description,
                'timestamp' => $alert->timestamp->toISOString(),
                'time_ago' => $alert->time_ago,
                'location' => $alert->formatted_location,
                'vehicle' => [
                    'id' => $alert->vehicle->id,
                    'registration_number' => $alert->vehicle->registration_number,
                ],
                'driver' => [
                    'id' => $alert->driver->id,
                    'name' => $alert->driver->name,
                    'phone' => $alert->driver->phone,
                ],
                'trip' => $alert->trip ? [
                    'id' => $alert->trip->id,
                    'trip_number' => $alert->trip->trip_number,
                    'status' => $alert->trip->status,
                ] : null,
                'requires_action' => $alert->requires_action,
                'dispatcher_notified' => $alert->dispatcher_notified,
            ];
        })->toArray();
    }

    /**
     * Get route deviations for monitoring
     */
    private function getRouteDeviationsData(): array
    {
        $deviations = TelematicsData::getRouteDeviations();

        return $deviations->map(function ($deviation) {
            return [
                'id' => $deviation->id,
                'vehicle_id' => $deviation->vehicle_id,
                'registration_number' => $deviation->vehicle->registration_number,
                'driver_name' => $deviation->driver->name,
                'trip_number' => $deviation->trip?->trip_number,
                'deviation_distance' => $deviation->distance_from_route,
                'location' => $deviation->formatted_location,
                'timestamp' => $deviation->timestamp->toISOString(),
                'time_ago' => $deviation->time_ago,
                'severity' => $deviation->hasSignificantDeviation() ? 'warning' : 'info',
            ];
        })->toArray();
    }

    /**
     * Get fleet summary statistics
     */
    private function getFleetSummaryData(): array
    {
        $totalVehicles = Vehicle::count();
        $activeTrips = Trip::active()->count();
        $availableVehicles = Vehicle::whereDoesntHave('assignments', function ($query) {
            $query->active();
        })->count();
        
        $emergencyCount = TelematicsData::emergencyEvents()
            ->where('timestamp', '>=', now()->subHours(24))
            ->count();

        return [
            'total_vehicles' => $totalVehicles,
            'active_trips' => $activeTrips,
            'available_vehicles' => $availableVehicles,
            'emergency_alerts_24h' => $emergencyCount,
            'utilization_rate' => $totalVehicles > 0 ? round(($activeTrips / $totalVehicles) * 100, 1) : 0,
        ];
    }

    /**
     * Calculate trip progress percentage
     */
    private function calculateTripProgress(Trip $trip, ?TelematicsData $currentPosition): array
    {
        if (!$currentPosition || !$trip->scheduled_departure || !$trip->scheduled_return) {
            return [
                'percentage' => 0,
                'status' => 'unknown',
                'time_elapsed' => 0,
                'estimated_completion' => null,
            ];
        }

        $totalDuration = $trip->scheduled_departure->diffInMinutes($trip->scheduled_return);
        $elapsedTime = $trip->scheduled_departure->diffInMinutes(now());
        $progressPercentage = min(100, max(0, ($elapsedTime / $totalDuration) * 100));

        $status = 'on_time';
        if ($progressPercentage > 100) {
            $status = 'overdue';
        } elseif ($progressPercentage > 90) {
            $status = 'approaching_deadline';
        }

        return [
            'percentage' => round($progressPercentage, 1),
            'status' => $status,
            'time_elapsed' => $elapsedTime,
            'estimated_completion' => $currentPosition->eta_to_destination?->toISOString(),
        ];
    }

    /**
     * Get alerts for a specific trip
     */
    private function getTripAlerts(Trip $trip): array
    {
        $alerts = TelematicsData::forTrip($trip->id)
            ->whereIn('severity', [TelematicsData::SEVERITY_WARNING, TelematicsData::SEVERITY_CRITICAL])
            ->where('timestamp', '>=', now()->subHours(2))
            ->latest('timestamp')
            ->limit(5)
            ->get();

        return $alerts->map(function ($alert) {
            return [
                'event_type' => $alert->event_type,
                'event_label' => $alert->event_label,
                'severity' => $alert->severity,
                'severity_color' => $alert->severity_color,
                'timestamp' => $alert->timestamp->toISOString(),
                'time_ago' => $alert->time_ago,
            ];
        })->toArray();
    }

    /**
     * Calculate distance traveled for a trip
     */
    private function calculateDistanceTraveled(Trip $trip): float
    {
        $positions = TelematicsData::forTrip($trip->id)
            ->validGPS()
            ->orderBy('timestamp')
            ->get(['latitude', 'longitude']);

        if ($positions->count() < 2) {
            return 0;
        }

        $totalDistance = 0;
        for ($i = 1; $i < $positions->count(); $i++) {
            $totalDistance += $this->calculateDistance(
                $positions[$i-1]->latitude,
                $positions[$i-1]->longitude,
                $positions[$i]->latitude,
                $positions[$i]->longitude
            );
        }

        return round($totalDistance, 2);
    }

    /**
     * Calculate distance between two GPS coordinates (Haversine formula)
     */
    private function calculateDistance(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371; // Earth's radius in kilometers

        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat/2) * sin($dLat/2) + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon/2) * sin($dLon/2);
        $c = 2 * atan2(sqrt($a), sqrt(1-$a));

        return $earthRadius * $c;
    }

    /**
     * Handle emergency alert acknowledgment
     */
    public function acknowledgeEmergencyAlert(Request $request, int $alertId): JsonResponse
    {
        $alert = TelematicsData::findOrFail($alertId);
        
        $alert->markDispatcherNotified();
        
        return response()->json([
            'success' => true,
            'message' => 'Emergency alert acknowledged',
        ]);
    }

    /**
     * Record dispatcher action on alert
     */
    public function recordAlertAction(Request $request, int $alertId): JsonResponse
    {
        $request->validate([
            'action' => 'required|string|max:255',
            'notes' => 'nullable|string|max:1000',
        ]);

        $alert = TelematicsData::findOrFail($alertId);
        
        $alert->recordAction($request->action, $request->notes);
        
        return response()->json([
            'success' => true,
            'message' => 'Action recorded successfully',
        ]);
    }

    /**
     * Get detailed trip tracking information
     */
    public function getTripDetails(int $tripId): JsonResponse
    {
        $trip = Trip::with([
            'assignment.vehicle',
            'assignment.driver',
            'assignment.requestedBy'
        ])->findOrFail($tripId);

        $trackingHistory = TelematicsData::forTrip($tripId)
            ->validGPS()
            ->latest('timestamp')
            ->limit(50)
            ->get();

        $events = TelematicsData::forTrip($tripId)
            ->whereNotNull('event_type')
            ->latest('timestamp')
            ->limit(20)
            ->get();

        return response()->json([
            'trip' => [
                'id' => $trip->id,
                'trip_number' => $trip->trip_number,
                'status' => $trip->status,
                'departure_location' => $trip->departure_location,
                'destinations' => $trip->destinations,
                'scheduled_departure' => $trip->scheduled_departure?->toISOString(),
                'scheduled_return' => $trip->scheduled_return?->toISOString(),
                'actual_departure' => $trip->actual_departure?->toISOString(),
                'vehicle' => $trip->assignment->vehicle,
                'driver' => $trip->assignment->driver,
            ],
            'tracking_history' => $trackingHistory->map(function ($position) {
                return [
                    'latitude' => $position->latitude,
                    'longitude' => $position->longitude,
                    'speed_kph' => $position->speed_kph,
                    'timestamp' => $position->timestamp->toISOString(),
                    'address' => $position->formatted_location,
                ];
            }),
            'events' => $events->map(function ($event) {
                return [
                    'event_type' => $event->event_type,
                    'event_label' => $event->event_label,
                    'description' => $event->event_description,
                    'severity' => $event->severity,
                    'timestamp' => $event->timestamp->toISOString(),
                    'location' => $event->formatted_location,
                ];
            }),
        ]);
    }

    /**
     * Send message to driver
     */
    public function sendDriverMessage(Request $request, int $tripId): JsonResponse
    {
        $request->validate([
            'message' => 'required|string|max:500',
            'priority' => 'required|in:normal,urgent,emergency',
        ]);

        $trip = Trip::findOrFail($tripId);
        
        // Here you would implement your messaging system
        // For now, we'll just log the message as a telematics event
        
        TelematicsData::create([
            'vehicle_id' => $trip->assignment->vehicle_id,
            'driver_id' => $trip->assignment->driver_id,
            'trip_id' => $trip->id,
            'timestamp' => now(),
            'event_type' => 'dispatcher_message',
            'event_description' => $request->message,
            'severity' => $request->priority === 'emergency' ? TelematicsData::SEVERITY_EMERGENCY : 
                         ($request->priority === 'urgent' ? TelematicsData::SEVERITY_WARNING : TelematicsData::SEVERITY_INFO),
            'requires_action' => $request->priority !== 'normal',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Message sent to driver',
        ]);
    }

    /**
     * Update trip status from dispatcher
     */
    public function updateTripStatus(Request $request, int $tripId): JsonResponse
    {
        $request->validate([
            'status' => 'required|in:dispatched,in_transit,delayed,incident,completed,cancelled',
            'notes' => 'nullable|string|max:1000',
        ]);

        $trip = Trip::findOrFail($tripId);
        
        $oldStatus = $trip->status;
        $trip->update([
            'status' => $request->status,
            'completion_notes' => $request->notes,
        ]);

        // Log status change as telematics event
        TelematicsData::create([
            'vehicle_id' => $trip->assignment->vehicle_id,
            'driver_id' => $trip->assignment->driver_id,
            'trip_id' => $trip->id,
            'timestamp' => now(),
            'event_type' => 'status_change',
            'event_description' => "Status changed from {$oldStatus} to {$request->status}",
            'severity' => TelematicsData::SEVERITY_INFO,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Trip status updated successfully',
        ]);
    }
}