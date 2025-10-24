<?php

namespace App\Services\Assignment;

use App\Models\Assignment;
use App\Models\Driver;
use App\Models\Alert;
use App\Events\AssignmentCreated;
use App\Events\AssignmentEnded;
use App\Events\AssignmentTransferred;
use Illuminate\Support\Facades\Log;

/**
 * Assignment Notification Service
 * 
 * Handles all notification and event dispatching for assignment operations
 */
class AssignmentNotificationService
{
    /**
     * Notify when assignment is created
     */
    public function notifyAssignmentCreated(Assignment $assignment): void
    {
        // Create system alert
        $this->createAssignmentAlert(
            $assignment->vehicle,
            $assignment->driver,
            'assigned',
            "Vehicle {$assignment->vehicle->registration_number} assigned to {$assignment->driver->name}"
        );

        // Dispatch event for listeners
        event(new AssignmentCreated($assignment));

        // Log notification
        Log::info('Assignment creation notification sent', [
            'assignment_id' => $assignment->id,
            'vehicle_id' => $assignment->vehicle_id,
            'driver_id' => $assignment->driver_id,
        ]);
    }

    /**
     * Notify when assignment is ended
     */
    public function notifyAssignmentEnded(Assignment $assignment): void
    {
        // Create system alert
        $this->createAssignmentAlert(
            $assignment->vehicle,
            $assignment->driver,
            'unassigned',
            "Vehicle {$assignment->vehicle->registration_number} unassigned from {$assignment->driver->name}",
            $assignment->end_reason
        );

        // Dispatch event for listeners
        event(new AssignmentEnded($assignment));

        // Log notification
        Log::info('Assignment end notification sent', [
            'assignment_id' => $assignment->id,
            'vehicle_id' => $assignment->vehicle_id,
            'driver_id' => $assignment->driver_id,
            'end_reason' => $assignment->end_reason,
        ]);
    }

    /**
     * Notify when assignment is transferred
     */
    public function notifyAssignmentTransferred(Assignment $assignment, Driver $oldDriver, Driver $newDriver): void
    {
        // Create system alert for transfer
        $this->createAssignmentAlert(
            $assignment->vehicle,
            $newDriver,
            'transferred',
            "Vehicle {$assignment->vehicle->registration_number} transferred from {$oldDriver->name} to {$newDriver->name}"
        );

        // Dispatch event for listeners
        event(new AssignmentTransferred($assignment, $oldDriver, $newDriver));

        // Log notification
        Log::info('Assignment transfer notification sent', [
            'assignment_id' => $assignment->id,
            'vehicle_id' => $assignment->vehicle_id,
            'from_driver_id' => $oldDriver->id,
            'to_driver_id' => $newDriver->id,
        ]);
    }

    /**
     * Notify about assignment conflicts
     */
    public function notifyAssignmentConflicts(array $conflicts, $vehicleId = null, $driverId = null): void
    {
        if (empty($conflicts)) {
            return;
        }

        $message = 'Assignment conflicts detected: ' . implode(', ', $conflicts);

        Alert::create([
            'vehicle_id' => $vehicleId,
            'type' => 'assignment_conflict',
            'severity' => 'high',
            'message' => $message,
            'data' => [
                'conflicts' => $conflicts,
                'driver_id' => $driverId,
                'detected_at' => now(),
            ],
            'is_resolved' => false,
        ]);

        Log::warning('Assignment conflicts detected', [
            'conflicts' => $conflicts,
            'vehicle_id' => $vehicleId,
            'driver_id' => $driverId,
        ]);
    }

    /**
     * Notify about overdue assignments
     */
    public function notifyOverdueAssignments(): void
    {
        $overdueAssignments = Assignment::where('status', Assignment::STATUS_ACTIVE)
            ->whereNotNull('expected_end_date')
            ->where('expected_end_date', '<', now())
            ->with(['vehicle', 'driver'])
            ->get();

        foreach ($overdueAssignments as $assignment) {
            $this->createAssignmentAlert(
                $assignment->vehicle,
                $assignment->driver,
                'overdue',
                "Assignment for vehicle {$assignment->vehicle->registration_number} is overdue (expected return: {$assignment->expected_end_date->format('Y-m-d')})"
            );
        }

        if ($overdueAssignments->isNotEmpty()) {
            Log::info('Overdue assignment notifications sent', [
                'count' => $overdueAssignments->count(),
                'assignment_ids' => $overdueAssignments->pluck('id')->toArray(),
            ]);
        }
    }

    /**
     * Notify about upcoming assignment expirations
     */
    public function notifyUpcomingExpirations(int $daysAhead = 7): void
    {
        $upcomingExpirations = Assignment::where('status', Assignment::STATUS_ACTIVE)
            ->whereNotNull('expected_end_date')
            ->whereBetween('expected_end_date', [now(), now()->addDays($daysAhead)])
            ->with(['vehicle', 'driver'])
            ->get();

        foreach ($upcomingExpirations as $assignment) {
            $daysRemaining = now()->diffInDays($assignment->expected_end_date);
            
            $this->createAssignmentAlert(
                $assignment->vehicle,
                $assignment->driver,
                'expiring_soon',
                "Assignment for vehicle {$assignment->vehicle->registration_number} expires in {$daysRemaining} day(s) (expected return: {$assignment->expected_end_date->format('Y-m-d')})"
            );
        }

        if ($upcomingExpirations->isNotEmpty()) {
            Log::info('Upcoming expiration notifications sent', [
                'count' => $upcomingExpirations->count(),
                'days_ahead' => $daysAhead,
                'assignment_ids' => $upcomingExpirations->pluck('id')->toArray(),
            ]);
        }
    }

    /**
     * Create assignment alert
     */
    private function createAssignmentAlert($vehicle, $driver, string $action, string $message, ?string $reason = null): void
    {
        $alertData = [
            'action' => $action,
            'driver_id' => $driver->id,
            'driver_name' => $driver->name,
            'vehicle_registration' => $vehicle->registration_number,
            'timestamp' => now(),
        ];

        if ($reason) {
            $alertData['reason'] = $reason;
            $message .= ". Reason: {$reason}";
        }

        $severity = match($action) {
            'assigned', 'transferred' => 'medium',
            'unassigned' => 'low',
            'overdue' => 'high',
            'expiring_soon' => 'medium',
            default => 'medium',
        };

        Alert::create([
            'vehicle_id' => $vehicle->id,
            'type' => 'assignment_change',
            'severity' => $severity,
            'message' => $message,
            'data' => $alertData,
            'is_resolved' => false,
        ]);
    }
}