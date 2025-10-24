<?php

namespace App\Services;

use App\Models\DriverDuty;
use App\Models\Driver;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class DriverDutyService
{
    /**
     * Create a new driver duty assignment
     */
    public function createDuty(array $data, User $assignedBy): DriverDuty
    {
        return DB::transaction(function () use ($data, $assignedBy) {
            $duty = DriverDuty::create([
                'driver_id' => $data['driver_id'],
                'vehicle_assignment_id' => $data['vehicle_assignment_id'] ?? null,
                'duty_type' => $data['duty_type'],
                'scheduled_start_time' => $data['scheduled_start_time'],
                'scheduled_end_time' => $data['scheduled_end_time'] ?? null,
                'expected_return_time' => $data['expected_return_time'] ?? null,
                'location' => $data['location'] ?? null,
                'destination' => $data['destination'] ?? null,
                'purpose' => $data['purpose'] ?? null,
                'instructions' => $data['instructions'] ?? null,
                'assigned_by' => $assignedBy->id,
                'notes' => $data['notes'] ?? null,
            ]);

            // Validate the duty
            $errors = $duty->validateDuty();
            if (!empty($errors)) {
                throw new \Exception('Duty validation failed: ' . implode(', ', $errors));
            }

            Log::info('Driver duty created', [
                'duty_id' => $duty->id,
                'driver_id' => $duty->driver_id,
                'duty_type' => $duty->duty_type,
                'assigned_by' => $assignedBy->id,
            ]);

            return $duty;
        });
    }

    /**
     * Check in driver for duty
     */
    public function checkInDriver(DriverDuty $duty, User $officer): bool
    {
        if (!$duty->checkIn($officer)) {
            throw new \Exception('Driver cannot be checked in for this duty');
        }

        Log::info('Driver checked in for duty', [
            'duty_id' => $duty->id,
            'driver_id' => $duty->driver_id,
            'checked_in_by' => $officer->id,
        ]);

        return true;
    }

    /**
     * Check out driver from duty
     */
    public function checkOutDriver(DriverDuty $duty, User $officer, ?string $notes = null): bool
    {
        if (!$duty->checkOut($officer, $notes)) {
            throw new \Exception('Driver cannot be checked out from this duty');
        }

        Log::info('Driver checked out from duty', [
            'duty_id' => $duty->id,
            'driver_id' => $duty->driver_id,
            'checked_out_by' => $officer->id,
        ]);

        return true;
    }

    /**
     * Flag overdue duties and send notifications
     */
    public function flagOverdueDuties(): array
    {
        $overdueDuties = DriverDuty::where('status', DriverDuty::STATUS_ACTIVE)
            ->where('expected_return_time', '<', now())
            ->whereNull('overdue_flagged_at')
            ->with(['driver', 'assignedBy'])
            ->get();

        $flaggedCount = 0;
        $notifications = [];

        foreach ($overdueDuties as $duty) {
            $duty->flagAsOverdue();
            $flaggedCount++;

            // Prepare notification data
            $notifications[] = [
                'duty_id' => $duty->id,
                'driver_name' => $duty->driver->name,
                'driver_id' => $duty->driver->personal_number,
                'duty_type' => $duty->duty_type,
                'expected_return' => $duty->expected_return_time,
                'overdue_hours' => $duty->getOverdueHours(),
                'location' => $duty->location,
                'destination' => $duty->destination,
                'assigned_by' => $duty->assignedBy->name,
            ];

            Log::warning('Driver duty flagged as overdue', [
                'duty_id' => $duty->id,
                'driver_id' => $duty->driver_id,
                'overdue_hours' => $duty->getOverdueHours(),
            ]);
        }

        return [
            'flagged_count' => $flaggedCount,
            'notifications' => $notifications,
        ];
    }

    /**
     * Get duty roster for today
     */
    public function getTodayRoster(): array
    {
        $duties = DriverDuty::with(['driver', 'vehicleAssignment.vehicle'])
            ->today()
            ->orderBy('scheduled_start_time')
            ->get();

        return [
            'total_duties' => $duties->count(),
            'scheduled' => $duties->where('status', DriverDuty::STATUS_SCHEDULED)->count(),
            'active' => $duties->where('status', DriverDuty::STATUS_ACTIVE)->count(),
            'completed' => $duties->where('status', DriverDuty::STATUS_COMPLETED)->count(),
            'overdue' => $duties->where('status', DriverDuty::STATUS_OVERDUE)->count(),
            'duties' => $duties->toArray(),
        ];
    }

    /**
     * Get overdue duties requiring attention
     */
    public function getOverdueDuties(): array
    {
        return DriverDuty::overdue()
            ->with(['driver', 'vehicleAssignment.vehicle', 'assignedBy'])
            ->orderBy('expected_return_time')
            ->get()
            ->map(function ($duty) {
                return [
                    'id' => $duty->id,
                    'driver' => [
                        'name' => $duty->driver->name,
                        'personal_number' => $duty->driver->personal_number,
                        'phone' => $duty->driver->phone,
                    ],
                    'vehicle' => $duty->vehicleAssignment?->vehicle ? [
                        'registration' => $duty->vehicleAssignment->vehicle->registration_number,
                        'make_model' => $duty->vehicleAssignment->vehicle->make_model,
                    ] : null,
                    'duty_type' => $duty->duty_type,
                    'location' => $duty->location,
                    'destination' => $duty->destination,
                    'expected_return_time' => $duty->expected_return_time,
                    'overdue_hours' => $duty->getOverdueHours(),
                    'assigned_by' => $duty->assignedBy->name,
                    'status' => $duty->status,
                ];
            })
            ->toArray();
    }

    /**
     * Get driver availability status
     */
    public function getDriverAvailabilityStatus(): array
    {
        $totalDrivers = Driver::where('is_active', true)->count();
        $onDuty = DriverDuty::active()->distinct('driver_id')->count();
        $available = $totalDrivers - $onDuty;

        return [
            'total_drivers' => $totalDrivers,
            'on_duty' => $onDuty,
            'available' => $available,
            'on_leave' => Driver::where('status', 'on_leave')->count(),
            'suspended' => Driver::where('status', 'suspended')->count(),
        ];
    }

    /**
     * Get duty statistics
     */
    public function getDutyStatistics(int $days = 30): array
    {
        $startDate = now()->subDays($days);

        return [
            'total_duties' => DriverDuty::where('created_at', '>=', $startDate)->count(),
            'completed_duties' => DriverDuty::where('status', DriverDuty::STATUS_COMPLETED)
                ->where('created_at', '>=', $startDate)->count(),
            'overdue_duties' => DriverDuty::where('status', DriverDuty::STATUS_OVERDUE)
                ->where('created_at', '>=', $startDate)->count(),
            'average_duty_hours' => DriverDuty::where('status', DriverDuty::STATUS_COMPLETED)
                ->where('created_at', '>=', $startDate)
                ->whereNotNull('actual_start_time')
                ->whereNotNull('actual_end_time')
                ->get()
                ->avg(function ($duty) {
                    return $duty->getDurationHours();
                }),
            'field_duties' => DriverDuty::where('duty_type', DriverDuty::TYPE_FIELD_DUTY)
                ->where('created_at', '>=', $startDate)->count(),
            'emergency_duties' => DriverDuty::where('duty_type', DriverDuty::TYPE_EMERGENCY_DUTY)
                ->where('created_at', '>=', $startDate)->count(),
        ];
    }

    /**
     * Get driver duty history
     */
    public function getDriverDutyHistory(int $driverId, int $limit = 20): array
    {
        return DriverDuty::forDriver($driverId)
            ->with(['vehicleAssignment.vehicle', 'assignedBy', 'checkedInBy', 'checkedOutBy'])
            ->orderBy('scheduled_start_time', 'desc')
            ->limit($limit)
            ->get()
            ->toArray();
    }

    /**
     * Update duty status and send notifications if needed
     */
    public function updateDutyStatus(DriverDuty $duty, string $status, ?string $notes = null): bool
    {
        $oldStatus = $duty->status;
        
        $updated = $duty->update([
            'status' => $status,
            'notes' => $notes ? ($duty->notes ? $duty->notes . "\n" . $notes : $notes) : $duty->notes,
        ]);

        if ($updated) {
            Log::info('Driver duty status updated', [
                'duty_id' => $duty->id,
                'old_status' => $oldStatus,
                'new_status' => $status,
                'driver_id' => $duty->driver_id,
            ]);
        }

        return $updated;
    }
}