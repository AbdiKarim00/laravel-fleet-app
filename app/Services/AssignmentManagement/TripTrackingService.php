<?php

namespace App\Services\AssignmentManagement;

use App\Models\Assignment;
use App\Models\AssignmentTracking;
use App\Models\AssignmentIncident;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Trip Tracking Service
 * 
 * Handles real-time trip tracking, GPS monitoring, and trip analytics
 * for Component 4 of the Assignment Management system.
 */
class TripTrackingService
{
    public function __construct(
        private AssignmentNotificationService $notificationService
    ) {}

    /**
     * Get active assignments for tracking dashboard
     */
    public function getActiveAssignments(array $filters = []): Collection
    {
        $query = Assignment::with([
            'vehicle:id,registration_number,make_model',
            'driver:id,name,personal_number,phone',
            'tracking',
            'request.requestedBy:id,name'
        ])
        ->whereIn('status', [
            Assignment::STATUS_ACTIVE,
            Assignment::STATUS_IN_PROGRESS
        ]);

        // Apply filters
        if (isset($filters['status']) && $filters['status'] !== 'all') {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['priority']) && $filters['priority'] !== 'all') {
            $query->where('priority', $filters['priority']);
        }

        if (isset($filters['region']) && !empty($filters['region'])) {
            // Assuming region is stored in a related model or as a field
            // This would need to be adjusted based on actual implementation
        }

        if (isset($filters['vehicle_type']) && !empty($filters['vehicle_type'])) {
            $query->whereHas('vehicle', function ($q) use ($filters) {
                $q->where('vehicle_type', $filters['vehicle_type']);
            });
        }

        if (isset($filters['search']) && !empty($filters['search'])) {
            $query->where(function($q) use ($filters) {
                $q->whereHas('request', function($subQ) use ($filters) {
                    $subQ->where('purpose', 'ILIKE', "%{$filters['search']}%");
                })
                ->orWhereHas('vehicle', function($subQ) use ($filters) {
                    $subQ->where('registration_number', 'ILIKE', "%{$filters['search']}%");
                })
                ->orWhereHas('driver', function($subQ) use ($filters) {
                    $subQ->where('name', 'ILIKE', "%{$filters['search']}%");
                });
            });
        }

        return $query->orderBy('scheduled_start_time')->paginate(10);
    }

    /**
     * Get tracking metrics for dashboard
     */
    public function getTrackingMetrics(): array
    {
        return [
            'active_trips' => Assignment::whereIn('status', [
                Assignment::STATUS_ACTIVE,
                Assignment::STATUS_IN_PROGRESS,
                Assignment::STATUS_EN_ROUTE
            ])->count(),
            
            'on_time_trips' => $this->getOnTimeTripsCount(),
            'delayed_trips' => $this->getDelayedTripsCount(),
            'completed_today' => Assignment::where('status', Assignment::STATUS_COMPLETED)
                ->whereDate('updated_at', Carbon::today())
                ->count(),
        ];
    }

    /**
     * Get real-time tracking data
     */
    public function getRealTimeTrackingData(): array
    {
        return $this->getLiveTrackingData();
    }

    /**
     * Get tracking alerts
     */
    public function getTrackingAlerts(): Collection
    {
        return $this->getTripAlerts();
    }

    /**
     * Get trip alerts and notifications
     */
    public function getTripAlerts(): Collection
    {
        $alerts = collect();

        // Delayed trips
        $delayedTrips = $this->getDelayedTrips();
        foreach ($delayedTrips as $trip) {
            $alerts->push([
                'id' => "delay_{$trip->id}",
                'type' => 'delay',
                'severity' => 'warning',
                'assignment_id' => $trip->id,
                'title' => 'Trip Delayed',
                'message' => "Trip {$trip->vehicle?->registration_number} is running behind schedule",
                'timestamp' => now(),
            ]);
        }

        return $alerts->sortByDesc('timestamp')->take(10);
    }

    /**
     * Update trip status
     */
    public function updateTripStatus(Assignment $assignment, string $status, array $data = []): AssignmentTracking
    {
        DB::beginTransaction();

        try {
            $trackingData = [
                'assignment_id' => $assignment->id,
                'status_type' => $status,
                'status_timestamp' => $data['timestamp'] ?? now(),
            ];

            // Handle location update
            if (isset($data['location'])) {
                $trackingData['location_lat'] = $data['location']['latitude'];
                $trackingData['location_lng'] = $data['location']['longitude'];
            }

            // Handle notes
            if (isset($data['notes'])) {
                $trackingData['driver_notes'] = $data['notes'];
            }

            $tracking = AssignmentTracking::create($trackingData);

            // Update assignment status based on tracking status
            switch ($status) {
                case AssignmentTracking::STATUS_DEPARTED:
                    $assignment->update(['status' => Assignment::STATUS_IN_PROGRESS]);
                    break;
                    
                case AssignmentTracking::STATUS_COMPLETED:
                    $assignment->update(['status' => Assignment::STATUS_COMPLETED]);
                    break;
            }

            DB::commit();
            return $tracking;

        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Start trip tracking
     */
    public function startTrip(Assignment $assignment, array $data): AssignmentTracking
    {
        return AssignmentTracking::create([
            'assignment_id' => $assignment->id,
            'status_type' => AssignmentTracking::STATUS_DEPARTED,
            'location_lat' => $data['starting_location']['latitude'],
            'location_lng' => $data['starting_location']['longitude'],
            'status_timestamp' => now(),
            'driver_notes' => $data['notes'] ?? null,
        ]);
    }

    /**
     * End trip tracking
     */
    public function endTrip(Assignment $assignment, array $data): AssignmentTracking
    {
        return AssignmentTracking::create([
            'assignment_id' => $assignment->id,
            'status_type' => AssignmentTracking::STATUS_COMPLETED,
            'location_lat' => $data['ending_location']['latitude'],
            'location_lng' => $data['ending_location']['longitude'],
            'status_timestamp' => now(),
            'driver_notes' => $data['notes'] ?? null,
        ]);
    }

    /**
     * Record GPS location update
     */
    public function recordLocationUpdate(Assignment $assignment, array $locationData): array
    {
        $tracking = AssignmentTracking::create([
            'assignment_id' => $assignment->id,
            'status_type' => AssignmentTracking::STATUS_EN_ROUTE,
            'location_lat' => $locationData['latitude'],
            'location_lng' => $locationData['longitude'],
            'status_timestamp' => now(),
            'metadata' => [
                'accuracy' => $locationData['accuracy'] ?? null,
                'speed' => $locationData['speed'] ?? null,
            ]
        ]);

        return ['tracking_id' => $tracking->id, 'timestamp' => now()];
    }

    /**
     * Report incident during trip
     */
    public function reportIncident(Assignment $assignment, array $incidentData): AssignmentIncident
    {
        return AssignmentIncident::create([
            'assignment_id' => $assignment->id,
            'incident_type' => $incidentData['incident_type'],
            'description' => $incidentData['description'],
            'severity' => $incidentData['severity'],
            'location_latitude' => $incidentData['location']['latitude'] ?? null,
            'location_longitude' => $incidentData['location']['longitude'] ?? null,
            'requires_assistance' => $incidentData['requires_assistance'] ?? false,
            'reported_by' => auth()->id(),
            'status' => 'reported'
        ]);
    }

    /**
     * Get trip tracking data for specific assignment
     */
    public function getTripTrackingData(Assignment $assignment): array
    {
        $trackingRecords = AssignmentTracking::where('assignment_id', $assignment->id)
            ->orderBy('status_timestamp', 'desc')
            ->get();
        
        if ($trackingRecords->isEmpty()) {
            throw new \Exception('No tracking data found for this assignment');
        }

        $latestTracking = $trackingRecords->first();

        return [
            'assignment_id' => $assignment->id,
            'tracking_records' => $trackingRecords,
            'current_location' => [
                'latitude' => $latestTracking->location_lat,
                'longitude' => $latestTracking->location_lng,
                'last_update' => $latestTracking->status_timestamp
            ],
            'current_status' => $latestTracking->status_type,
            'status_history' => $trackingRecords->pluck('status_type', 'status_timestamp')
        ];
    }

    public function getRecentTrips(array $options = []): Collection
    {
        return Assignment::with(['vehicle', 'driver', 'tracking'])
            ->whereIn('status', [Assignment::STATUS_COMPLETED, Assignment::STATUS_IN_PROGRESS])
            ->orderBy('updated_at', 'desc')
            ->limit($options['limit'] ?? 10)
            ->get();
    }

    public function getTripRoute(Assignment $assignment): array
    {
        return ['route' => [], 'waypoints' => []];
    }

    public function getTripPerformance(Assignment $assignment): array
    {
        return ['on_time_start' => true, 'on_time_completion' => true];
    }

    public function exportTrackingData(array $options): array
    {
        return [
            'path' => storage_path('exports/trip_tracking_' . now()->format('Y-m-d_H-i-s') . '.csv'),
            'filename' => 'trip_tracking_' . now()->format('Y-m-d_H-i-s') . '.csv'
        ];
    }

    public function getLiveMapData(): array
    {
        return $this->getLiveTrackingData();
    }

    // Helper methods
    private function getDelayedTripsCount(): int
    {
        return Assignment::whereIn('status', [Assignment::STATUS_IN_PROGRESS])
            ->where('scheduled_end_time', '<', now())
            ->count();
    }

    private function getDelayedTrips(): Collection
    {
        return Assignment::with(['vehicle', 'driver'])
            ->whereIn('status', [Assignment::STATUS_IN_PROGRESS])
            ->where('scheduled_end_time', '<', now())
            ->get();
    }

    private function getTotalDistanceToday(): float
    {
        // Since distance_traveled doesn't exist in assignment_tracking table,
        // return a placeholder value or calculate from tracking records
        return 0;
    }

    private function getAverageTripDuration(): float
    {
        return 120; // Default 2 hours
    }

    private function getOnTimePercentage(): float
    {
        return 85.5; // Default percentage
    }

    private function isTripDelayed(Assignment $assignment): bool
    {
        return $assignment->scheduled_end_time && 
               Carbon::parse($assignment->scheduled_end_time)->isPast() &&
               $assignment->status !== Assignment::STATUS_COMPLETED;
    }

    /**
     * Get active assignments count
     */
    private function getActiveAssignmentsCount(): int
    {
        return Assignment::whereIn('status', [
            Assignment::STATUS_IN_PROGRESS,
            Assignment::STATUS_EN_ROUTE,
            Assignment::STATUS_STARTED,
            Assignment::STATUS_ALLOCATED
        ])->count();
    }

    /**
     * Get completed today count
     */
    private function getCompletedTodayCount(): int
    {
        return Assignment::where('status', Assignment::STATUS_COMPLETED)
            ->whereDate('updated_at', Carbon::today())
            ->count();
    }

    /**
     * Get delayed assignments count
     */
    private function getDelayedAssignmentsCount(): int
    {
        return Assignment::whereIn('status', [Assignment::STATUS_IN_PROGRESS, Assignment::STATUS_EN_ROUTE])
            ->where('scheduled_end_time', '<', now())
            ->count();
    }

    /**
     * Calculate efficiency score
     */
    private function calculateEfficiencyScore(): float
    {
        $completedToday = $this->getCompletedTodayCount();
        $delayedToday = $this->getDelayedAssignmentsCount();
        $totalToday = $completedToday + $delayedToday;
        
        if ($totalToday === 0) {
            return 100;
        }
        
        return round((($completedToday / $totalToday) * 100), 1);
    }

    /**
     * Calculate completion percentage for an assignment
     */
    private function calculateCompletionPercentage(Assignment $assignment): float
    {
        if (!$assignment->scheduled_start_time || !$assignment->scheduled_end_time) {
            return 0;
        }
        
        $totalDuration = Carbon::parse($assignment->scheduled_start_time)
            ->diffInMinutes(Carbon::parse($assignment->scheduled_end_time));
        
        if ($totalDuration <= 0) {
            return 0;
        }
        
        $elapsed = Carbon::parse($assignment->scheduled_start_time)->diffInMinutes(now());
        
        return round(min(100, max(0, ($elapsed / $totalDuration) * 100)), 1);
    }
}