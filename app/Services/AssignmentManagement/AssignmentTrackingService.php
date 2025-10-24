<?php

namespace App\Services\AssignmentManagement;

use App\Models\Assignment;
use App\Models\AssignmentTracking;
use App\Models\AssignmentAnalytic;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Assignment Tracking Service
 * 
 * Handles real-time tracking, location updates, and status monitoring
 * for active assignments following SOLID principles.
 */
class AssignmentTrackingService
{
    public function __construct(
        private AssignmentNotificationService $notificationService
    ) {}

    /**
     * Start tracking for an assignment
     */
    public function startTracking(Assignment $assignment, array $initialData = []): AssignmentTracking
    {
        return DB::transaction(function () use ($assignment, $initialData) {
            // Update assignment status
            $assignment->update(['status' => Assignment::STATUS_IN_PROGRESS]);

            // Create initial tracking record
            $tracking = AssignmentTracking::create([
                'assignment_id' => $assignment->id,
                'status_type' => AssignmentTracking::STATUS_DEPARTED,
                'location_lat' => $initialData['lat'] ?? null,
                'location_lng' => $initialData['lng'] ?? null,
                'location_name' => $initialData['location_name'] ?? $assignment->pickup_location,
                'status_timestamp' => now(),
                'odometer_reading' => $initialData['odometer_reading'] ?? null,
                'fuel_level' => $initialData['fuel_level'] ?? null,
                'driver_notes' => $initialData['driver_notes'] ?? 'Trip started',
                'metadata' => $initialData['metadata'] ?? null,
            ]);

            // Record workflow state
            $assignment->recordWorkflowState('tracking_active', auth()->user());

            // Send notifications
            $this->notificationService->notifyTrackingStarted($assignment);

            Log::info('Assignment tracking started', [
                'assignment_id' => $assignment->id,
                'tracking_id' => $tracking->id
            ]);

            return $tracking;
        });
    }

    /**
     * Update assignment location and status
     */
    public function updateTracking(Assignment $assignment, array $trackingData): AssignmentTracking
    {
        return DB::transaction(function () use ($assignment, $trackingData) {
            $tracking = AssignmentTracking::create([
                'assignment_id' => $assignment->id,
                'status_type' => $trackingData['status_type'],
                'location_lat' => $trackingData['lat'] ?? null,
                'location_lng' => $trackingData['lng'] ?? null,
                'location_name' => $trackingData['location_name'] ?? null,
                'status_timestamp' => $trackingData['timestamp'] ?? now(),
                'odometer_reading' => $trackingData['odometer_reading'] ?? null,
                'fuel_level' => $trackingData['fuel_level'] ?? null,
                'driver_notes' => $trackingData['driver_notes'] ?? null,
                'supervisor_notes' => $trackingData['supervisor_notes'] ?? null,
                'metadata' => $trackingData['metadata'] ?? null,
            ]);

            // Handle special status types
            $this->handleSpecialStatusTypes($assignment, $tracking);

            Log::info('Assignment tracking updated', [
                'assignment_id' => $assignment->id,
                'tracking_id' => $tracking->id,
                'status_type' => $tracking->status_type
            ]);

            return $tracking;
        });
    }

    /**
     * Complete assignment tracking
     */
    public function completeTracking(Assignment $assignment, array $completionData = []): AssignmentTracking
    {
        return DB::transaction(function () use ($assignment, $completionData) {
            // Create final tracking record
            $tracking = AssignmentTracking::create([
                'assignment_id' => $assignment->id,
                'status_type' => AssignmentTracking::STATUS_COMPLETED,
                'location_lat' => $completionData['lat'] ?? null,
                'location_lng' => $completionData['lng'] ?? null,
                'location_name' => $completionData['location_name'] ?? $assignment->destination,
                'status_timestamp' => now(),
                'odometer_reading' => $completionData['final_odometer'] ?? null,
                'fuel_level' => $completionData['final_fuel_level'] ?? null,
                'driver_notes' => $completionData['completion_notes'] ?? 'Trip completed',
                'metadata' => $completionData['metadata'] ?? null,
            ]);

            // Update assignment with completion data
            $assignment->update([
                'status' => Assignment::STATUS_COMPLETED,
                'unassigned_at' => now(),
                'final_mileage' => $completionData['final_odometer'] ?? null,
                'fuel_level_end' => $completionData['final_fuel_level'] ?? null,
                'completion_notes' => $completionData['completion_notes'] ?? null,
                'ended_by' => auth()->id(),
            ]);

            // Generate analytics
            $this->generateTrackingAnalytics($assignment);

            // Send notifications
            $this->notificationService->notifyAssignmentCompleted($assignment);

            Log::info('Assignment tracking completed', [
                'assignment_id' => $assignment->id,
                'tracking_id' => $tracking->id
            ]);

            return $tracking;
        });
    }

    /**
     * Get live tracking data for active assignments
     */
    public function getLiveTrackingData(array $filters = []): array
    {
        $query = Assignment::inProgress()
            ->with(['driver', 'vehicle', 'currentTracking']);

        // Apply filters
        if (isset($filters['driver_id'])) {
            $query->where('driver_id', $filters['driver_id']);
        }

        if (isset($filters['vehicle_id'])) {
            $query->where('vehicle_id', $filters['vehicle_id']);
        }

        if (isset($filters['priority'])) {
            $query->where('priority', $filters['priority']);
        }

        $assignments = $query->get();

        $trackingData = [];
        
        foreach ($assignments as $assignment) {
            $currentTracking = $assignment->currentTracking;
            
            $trackingData[] = [
                'assignment' => $assignment,
                'current_location' => $currentTracking ? [
                    'lat' => $currentTracking->location_lat,
                    'lng' => $currentTracking->location_lng,
                    'name' => $currentTracking->location_name,
                    'timestamp' => $currentTracking->status_timestamp
                ] : null,
                'status' => $currentTracking?->status_type ?? 'unknown',
                'last_update' => $currentTracking?->status_timestamp,
                'progress' => $this->calculateAssignmentProgress($assignment),
                'eta' => $this->calculateETA($assignment),
                'distance_covered' => $this->calculateDistanceCovered($assignment),
                'delays' => $this->calculateDelays($assignment),
            ];
        }

        return [
            'tracking_data' => $trackingData,
            'summary' => $this->generateTrackingSummary($trackingData),
            'alerts' => $this->getTrackingAlerts($assignments),
        ];
    }

    /**
     * Get tracking history for an assignment
     */
    public function getTrackingHistory(Assignment $assignment): Collection
    {
        return $assignment->tracking()
            ->orderBy('status_timestamp', 'desc')
            ->get()
            ->map(function ($tracking) {
                return [
                    'id' => $tracking->id,
                    'status_type' => $tracking->status_type,
                    'status_label' => $tracking->status_label,
                    'location' => [
                        'lat' => $tracking->location_lat,
                        'lng' => $tracking->location_lng,
                        'name' => $tracking->location_name,
                        'formatted' => $tracking->formatted_location
                    ],
                    'timestamp' => $tracking->status_timestamp,
                    'odometer_reading' => $tracking->odometer_reading,
                    'fuel_level' => $tracking->fuel_level,
                    'driver_notes' => $tracking->driver_notes,
                    'supervisor_notes' => $tracking->supervisor_notes,
                    'metadata' => $tracking->metadata,
                ];
            });
    }

    /**
     * Get assignments by current status
     */
    public function getAssignmentsByStatus(string $statusType): Collection
    {
        return Assignment::whereHas('currentTracking', function ($query) use ($statusType) {
            $query->where('status_type', $statusType);
        })->with(['driver', 'vehicle', 'currentTracking'])->get();
    }

    /**
     * Get delayed assignments
     */
    public function getDelayedAssignments(): Collection
    {
        return Assignment::inProgress()
            ->where('expected_end_date', '<', now())
            ->with(['driver', 'vehicle', 'currentTracking'])
            ->get()
            ->map(function ($assignment) {
                $assignment->delay_minutes = now()->diffInMinutes($assignment->expected_end_date);
                return $assignment;
            });
    }

    /**
     * Get off-route assignments
     */
    public function getOffRouteAssignments(): Collection
    {
        return $this->getAssignmentsByStatus(AssignmentTracking::STATUS_OFF_ROUTE);
    }

    /**
     * Get emergency assignments
     */
    public function getEmergencyAssignments(): Collection
    {
        return $this->getAssignmentsByStatus(AssignmentTracking::STATUS_EMERGENCY_STOP);
    }

    /**
     * Calculate ETA for assignment
     */
    public function calculateETA(Assignment $assignment): ?Carbon
    {
        $currentTracking = $assignment->currentTracking;
        
        if (!$currentTracking || !$currentTracking->hasLocation()) {
            return null;
        }

        // Calculate remaining distance (simplified calculation)
        $remainingDistance = $this->calculateRemainingDistance($assignment, $currentTracking);
        
        if ($remainingDistance <= 0) {
            return now();
        }

        // Average speed estimation (km/h)
        $averageSpeed = $this->calculateAverageSpeed($assignment) ?? 50;
        
        // Calculate ETA
        $remainingTime = ($remainingDistance / $averageSpeed) * 60; // minutes
        
        return now()->addMinutes($remainingTime);
    }

    /**
     * Get route optimization suggestions
     */
    public function getRouteOptimization(Assignment $assignment): array
    {
        // This would integrate with mapping services for real optimization
        // For now, return basic suggestions
        
        return [
            'current_route_efficiency' => $this->calculateRouteEfficiency($assignment),
            'suggested_improvements' => [
                'Avoid traffic congestion on main highway',
                'Take alternate route through downtown',
                'Consider fuel stop optimization'
            ],
            'estimated_time_savings' => 15, // minutes
            'estimated_fuel_savings' => 2.5, // liters
        ];
    }

    /**
     * Handle special status types
     */
    private function handleSpecialStatusTypes(Assignment $assignment, AssignmentTracking $tracking): void
    {
        switch ($tracking->status_type) {
            case AssignmentTracking::STATUS_DELAYED:
                $this->handleDelayedStatus($assignment, $tracking);
                break;
                
            case AssignmentTracking::STATUS_OFF_ROUTE:
                $this->handleOffRouteStatus($assignment, $tracking);
                break;
                
            case AssignmentTracking::STATUS_EMERGENCY_STOP:
                $this->handleEmergencyStatus($assignment, $tracking);
                break;
                
            case AssignmentTracking::STATUS_ARRIVED_DESTINATION:
                $this->handleArrivalStatus($assignment, $tracking);
                break;
        }
    }

    /**
     * Handle delayed status
     */
    private function handleDelayedStatus(Assignment $assignment, AssignmentTracking $tracking): void
    {
        // Create alert for delay
        Log::warning('Assignment delayed', [
            'assignment_id' => $assignment->id,
            'tracking_id' => $tracking->id,
            'delay_reason' => $tracking->driver_notes
        ]);

        // Could trigger notifications to stakeholders
    }

    /**
     * Handle off-route status
     */
    private function handleOffRouteStatus(Assignment $assignment, AssignmentTracking $tracking): void
    {
        Log::warning('Assignment off route', [
            'assignment_id' => $assignment->id,
            'tracking_id' => $tracking->id,
            'current_location' => $tracking->location_name
        ]);

        // Could trigger route recalculation
    }

    /**
     * Handle emergency status
     */
    private function handleEmergencyStatus(Assignment $assignment, AssignmentTracking $tracking): void
    {
        Log::critical('Assignment emergency stop', [
            'assignment_id' => $assignment->id,
            'tracking_id' => $tracking->id,
            'location' => $tracking->location_name,
            'emergency_notes' => $tracking->driver_notes
        ]);

        // Trigger immediate emergency notifications
        // This would integrate with emergency response systems
    }

    /**
     * Handle arrival status
     */
    private function handleArrivalStatus(Assignment $assignment, AssignmentTracking $tracking): void
    {
        // Update assignment status if arriving at final destination
        if ($tracking->location_name === $assignment->destination) {
            // Mark as ready for completion
            $assignment->update(['status' => Assignment::STATUS_COMPLETION_PENDING]);
        }
    }

    /**
     * Calculate assignment progress
     */
    private function calculateAssignmentProgress(Assignment $assignment): float
    {
        $startTime = $assignment->scheduled_start_time;
        $endTime = $assignment->scheduled_end_time ?? $assignment->expected_end_date;
        
        if (!$startTime || !$endTime) {
            return 0;
        }

        $totalDuration = $startTime->diffInMinutes($endTime);
        $elapsedDuration = $startTime->diffInMinutes(now());
        
        return min(100, max(0, ($elapsedDuration / $totalDuration) * 100));
    }

    /**
     * Calculate distance covered
     */
    private function calculateDistanceCovered(Assignment $assignment): float
    {
        $trackingPoints = $assignment->tracking()
            ->whereNotNull('location_lat')
            ->whereNotNull('location_lng')
            ->orderBy('status_timestamp')
            ->get();

        if ($trackingPoints->count() < 2) {
            return 0;
        }

        $totalDistance = 0;
        
        for ($i = 1; $i < $trackingPoints->count(); $i++) {
            $prev = $trackingPoints[$i - 1];
            $current = $trackingPoints[$i];
            
            $distance = $this->calculateHaversineDistance(
                $prev->location_lat, $prev->location_lng,
                $current->location_lat, $current->location_lng
            );
            
            $totalDistance += $distance;
        }

        return round($totalDistance, 2);
    }

    /**
     * Calculate delays
     */
    private function calculateDelays(Assignment $assignment): array
    {
        $delays = [];
        
        if ($assignment->expected_end_date && $assignment->expected_end_date->isPast()) {
            $delays[] = [
                'type' => 'schedule_delay',
                'duration_minutes' => now()->diffInMinutes($assignment->expected_end_date),
                'description' => 'Assignment is behind schedule'
            ];
        }

        // Check for status-specific delays
        $delayedTracking = $assignment->tracking()
            ->where('status_type', AssignmentTracking::STATUS_DELAYED)
            ->get();

        foreach ($delayedTracking as $tracking) {
            $delays[] = [
                'type' => 'reported_delay',
                'timestamp' => $tracking->status_timestamp,
                'description' => $tracking->driver_notes,
                'location' => $tracking->location_name
            ];
        }

        return $delays;
    }

    /**
     * Generate tracking summary
     */
    private function generateTrackingSummary(array $trackingData): array
    {
        $total = count($trackingData);
        $onTime = 0;
        $delayed = 0;
        $offRoute = 0;
        $emergency = 0;

        foreach ($trackingData as $data) {
            if (empty($data['delays'])) {
                $onTime++;
            } else {
                $delayed++;
            }

            if ($data['status'] === AssignmentTracking::STATUS_OFF_ROUTE) {
                $offRoute++;
            }

            if ($data['status'] === AssignmentTracking::STATUS_EMERGENCY_STOP) {
                $emergency++;
            }
        }

        return [
            'total_active' => $total,
            'on_time' => $onTime,
            'delayed' => $delayed,
            'off_route' => $offRoute,
            'emergency' => $emergency,
            'on_time_percentage' => $total > 0 ? round(($onTime / $total) * 100, 1) : 0
        ];
    }

    /**
     * Get tracking alerts
     */
    private function getTrackingAlerts(Collection $assignments): array
    {
        $alerts = [];

        foreach ($assignments as $assignment) {
            // Check for delays
            if ($assignment->expected_end_date && $assignment->expected_end_date->isPast()) {
                $alerts[] = [
                    'type' => 'delay',
                    'severity' => 'high',
                    'assignment_id' => $assignment->id,
                    'message' => "Assignment {$assignment->id} is {$assignment->expected_end_date->diffForHumans()} overdue",
                    'action_required' => 'Contact driver for status update'
                ];
            }

            // Check for emergency stops
            $emergencyTracking = $assignment->tracking()
                ->where('status_type', AssignmentTracking::STATUS_EMERGENCY_STOP)
                ->where('status_timestamp', '>=', now()->subHour())
                ->exists();

            if ($emergencyTracking) {
                $alerts[] = [
                    'type' => 'emergency',
                    'severity' => 'critical',
                    'assignment_id' => $assignment->id,
                    'message' => "Emergency stop reported for assignment {$assignment->id}",
                    'action_required' => 'Immediate response required'
                ];
            }
        }

        return $alerts;
    }

    /**
     * Calculate remaining distance to destination
     */
    private function calculateRemainingDistance(Assignment $assignment, AssignmentTracking $currentTracking): float
    {
        // This would use actual mapping services in production
        // For now, return a simplified calculation
        
        if (!$assignment->destination || !$currentTracking->hasLocation()) {
            return 0;
        }

        // Placeholder: return estimated remaining distance
        return 25.0; // km
    }

    /**
     * Calculate average speed for assignment
     */
    private function calculateAverageSpeed(Assignment $assignment): ?float
    {
        $trackingPoints = $assignment->tracking()
            ->whereNotNull('location_lat')
            ->whereNotNull('location_lng')
            ->orderBy('status_timestamp')
            ->get();

        if ($trackingPoints->count() < 2) {
            return null;
        }

        $totalDistance = $this->calculateDistanceCovered($assignment);
        $totalTime = $trackingPoints->first()->status_timestamp
            ->diffInHours($trackingPoints->last()->status_timestamp);

        return $totalTime > 0 ? $totalDistance / $totalTime : null;
    }

    /**
     * Calculate route efficiency
     */
    private function calculateRouteEfficiency(Assignment $assignment): float
    {
        // Placeholder implementation
        // Would calculate based on actual route vs optimal route
        return 85.5; // percentage
    }

    /**
     * Calculate Haversine distance between two points
     */
    private function calculateHaversineDistance(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371; // Earth's radius in kilometers

        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) * sin($dLat / 2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($dLon / 2) * sin($dLon / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadius * $c;
    }

    /**
     * Generate tracking analytics
     */
    private function generateTrackingAnalytics(Assignment $assignment): void
    {
        $trackingPoints = $assignment->tracking()->orderBy('status_timestamp')->get();
        
        if ($trackingPoints->isEmpty()) {
            return;
        }

        $startTracking = $trackingPoints->first();
        $endTracking = $trackingPoints->last();

        $analytics = [
            'planned_duration_hours' => $assignment->estimated_duration_hours,
            'actual_duration_hours' => $startTracking->status_timestamp->diffInHours($endTracking->status_timestamp),
            'actual_distance_km' => $this->calculateDistanceCovered($assignment),
            'delay_minutes' => $assignment->expected_end_date ? 
                max(0, $endTracking->status_timestamp->diffInMinutes($assignment->expected_end_date)) : 0,
            'completion_rate' => 100, // Completed successfully
            'efficiency_score' => $this->calculateEfficiencyScore($assignment, $trackingPoints),
        ];

        // Create or update analytics record
        AssignmentAnalytic::updateOrCreate(
            ['assignment_id' => $assignment->id],
            array_merge($analytics, ['analytics_date' => now()->toDateString()])
        );
    }

    /**
     * Calculate efficiency score based on tracking data
     */
    private function calculateEfficiencyScore(Assignment $assignment, Collection $trackingPoints): float
    {
        // Base score
        $score = 80;

        // Deduct for delays
        $delays = $trackingPoints->where('status_type', AssignmentTracking::STATUS_DELAYED)->count();
        $score -= ($delays * 5);

        // Deduct for off-route incidents
        $offRoute = $trackingPoints->where('status_type', AssignmentTracking::STATUS_OFF_ROUTE)->count();
        $score -= ($offRoute * 10);

        // Deduct for emergency stops
        $emergencies = $trackingPoints->where('status_type', AssignmentTracking::STATUS_EMERGENCY_STOP)->count();
        $score -= ($emergencies * 20);

        // Add points for on-time completion
        if ($assignment->expected_end_date && !$assignment->expected_end_date->isPast()) {
            $score += 10;
        }

        return max(0, min(100, $score));
    }
}