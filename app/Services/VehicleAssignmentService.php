<?php

namespace App\Services;

use App\Models\VehicleAssignment;
use App\Models\Vehicle;
use App\Models\Driver;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class VehicleAssignmentService
{
    /**
     * Create a new vehicle assignment
     */
    public function createAssignment(array $data, User $assignedBy): VehicleAssignment
    {
        return DB::transaction(function () use ($data, $assignedBy) {
            // Validate the assignment
            $this->validateNewAssignment($data);
            
            // Create the assignment
            $assignment = VehicleAssignment::create([
                'vehicle_id' => $data['vehicle_id'],
                'driver_id' => $data['driver_id'],
                'assigned_by' => $assignedBy->id,
                'assignment_type' => $data['assignment_type'],
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'] ?? null,
                'purpose' => $data['purpose'] ?? null,
                'conditions' => $data['conditions'] ?? null,
                'mileage_limit_km' => $data['mileage_limit_km'] ?? null,
                'fuel_allocation_monthly' => $data['fuel_allocation_monthly'] ?? null,
                'authorized_routes' => $data['authorized_routes'] ?? null,
                'restrictions' => $data['restrictions'] ?? null,
                'approval_required' => $data['approval_required'] ?? true,
                'notes' => $data['notes'] ?? null,
                'vehicle_condition_start' => $data['vehicle_condition_start'] ?? null,
            ]);

            // Update vehicle status if assignment is active
            if (!$assignment->approval_required || ($data['auto_approve'] ?? false)) {
                $this->approveAssignment($assignment, $assignedBy);
            }

            // Log the assignment creation
            Log::info('Vehicle assignment created', [
                'assignment_id' => $assignment->id,
                'vehicle_id' => $assignment->vehicle_id,
                'driver_id' => $assignment->driver_id,
                'assigned_by' => $assignedBy->id,
            ]);

            return $assignment;
        });
    }

    /**
     * Approve a pending assignment
     */
    public function approveAssignment(VehicleAssignment $assignment, User $approver): VehicleAssignment
    {
        if (!$assignment->canBeApproved()) {
            throw new \Exception('Assignment cannot be approved in its current state');
        }

        return DB::transaction(function () use ($assignment, $approver) {
            // Terminate any existing active assignment for this vehicle
            $this->terminateExistingAssignments($assignment->vehicle_id, $approver, 'New assignment approved');

            // Update assignment status
            $assignment->update([
                'status' => VehicleAssignment::STATUS_ACTIVE,
                'approved_by' => $approver->id,
                'approved_at' => now(),
            ]);

            // Update vehicle status
            $assignment->vehicle->update([
                'status' => 'assigned',
                'current_driver_id' => $assignment->driver_id,
            ]);

            // Update driver status
            $assignment->driver->update([
                'status' => 'assigned',
                'current_vehicle_id' => $assignment->vehicle_id,
            ]);

            Log::info('Vehicle assignment approved', [
                'assignment_id' => $assignment->id,
                'approved_by' => $approver->id,
            ]);

            return $assignment->fresh();
        });
    }

    /**
     * Terminate an assignment
     */
    public function terminateAssignment(
        VehicleAssignment $assignment, 
        User $terminatedBy, 
        string $reason, 
        ?string $notes = null,
        ?array $vehicleConditionEnd = null
    ): VehicleAssignment {
        if (!$assignment->canBeTerminated()) {
            throw new \Exception('Assignment cannot be terminated in its current state');
        }

        return DB::transaction(function () use ($assignment, $terminatedBy, $reason, $notes, $vehicleConditionEnd) {
            // Update assignment
            $assignment->update([
                'status' => VehicleAssignment::STATUS_TERMINATED,
                'terminated_by' => $terminatedBy->id,
                'termination_date' => now()->toDateString(),
                'termination_reason' => $reason,
                'termination_notes' => $notes,
                'vehicle_condition_end' => $vehicleConditionEnd,
            ]);

            // Update vehicle status
            $assignment->vehicle->update([
                'status' => 'available',
                'current_driver_id' => null,
            ]);

            // Update driver status
            $assignment->driver->update([
                'status' => 'available',
                'current_vehicle_id' => null,
            ]);

            Log::info('Vehicle assignment terminated', [
                'assignment_id' => $assignment->id,
                'reason' => $reason,
                'terminated_by' => $terminatedBy->id,
            ]);

            return $assignment->fresh();
        });
    }

    /**
     * Transfer assignment to another driver
     */
    public function transferAssignment(
        VehicleAssignment $assignment,
        int $newDriverId,
        User $transferredBy,
        ?string $reason = null
    ): VehicleAssignment {
        return DB::transaction(function () use ($assignment, $newDriverId, $transferredBy, $reason) {
            // Validate new driver
            $newDriver = Driver::findOrFail($newDriverId);
            $this->validateDriverForVehicle($newDriver, $assignment->vehicle);

            // Terminate current assignment
            $this->terminateAssignment(
                $assignment, 
                $transferredBy, 
                VehicleAssignment::TERMINATION_TRANSFER,
                $reason
            );

            // Create new assignment
            $newAssignment = $this->createAssignment([
                'vehicle_id' => $assignment->vehicle_id,
                'driver_id' => $newDriverId,
                'assignment_type' => $assignment->assignment_type,
                'start_date' => now()->toDateString(),
                'end_date' => $assignment->end_date,
                'purpose' => $assignment->purpose,
                'conditions' => $assignment->conditions,
                'mileage_limit_km' => $assignment->mileage_limit_km,
                'fuel_allocation_monthly' => $assignment->fuel_allocation_monthly,
                'authorized_routes' => $assignment->authorized_routes,
                'restrictions' => $assignment->restrictions,
                'approval_required' => false, // Auto-approve transfers
                'notes' => "Transferred from driver {$assignment->driver->name}. Reason: {$reason}",
            ], $transferredBy);

            Log::info('Vehicle assignment transferred', [
                'old_assignment_id' => $assignment->id,
                'new_assignment_id' => $newAssignment->id,
                'old_driver_id' => $assignment->driver_id,
                'new_driver_id' => $newDriverId,
                'transferred_by' => $transferredBy->id,
            ]);

            return $newAssignment;
        });
    }

    /**
     * Get assignment history for a vehicle
     */
    public function getVehicleAssignmentHistory(int $vehicleId): array
    {
        return VehicleAssignment::with(['driver', 'assignedBy', 'terminatedBy', 'approvedBy'])
            ->where('vehicle_id', $vehicleId)
            ->orderBy('start_date', 'desc')
            ->get()
            ->toArray();
    }

    /**
     * Get assignment history for a driver
     */
    public function getDriverAssignmentHistory(int $driverId): array
    {
        return VehicleAssignment::with(['vehicle', 'assignedBy', 'terminatedBy', 'approvedBy'])
            ->where('driver_id', $driverId)
            ->orderBy('start_date', 'desc')
            ->get()
            ->toArray();
    }

    /**
     * Get pending assignments requiring approval
     */
    public function getPendingAssignments(): array
    {
        return VehicleAssignment::with(['vehicle', 'driver', 'assignedBy'])
            ->where('status', VehicleAssignment::STATUS_PENDING)
            ->where('approval_required', true)
            ->orderBy('created_at', 'asc')
            ->get()
            ->toArray();
    }

    /**
     * Get assignments expiring soon
     */
    public function getExpiringAssignments(int $daysAhead = 30): array
    {
        return VehicleAssignment::with(['vehicle', 'driver'])
            ->where('status', VehicleAssignment::STATUS_ACTIVE)
            ->whereNotNull('end_date')
            ->whereBetween('end_date', [now(), now()->addDays($daysAhead)])
            ->orderBy('end_date', 'asc')
            ->get()
            ->toArray();
    }

    /**
     * Get assignment statistics
     */
    public function getAssignmentStatistics(): array
    {
        return [
            'total_assignments' => VehicleAssignment::count(),
            'active_assignments' => VehicleAssignment::where('status', VehicleAssignment::STATUS_ACTIVE)->count(),
            'pending_assignments' => VehicleAssignment::where('status', VehicleAssignment::STATUS_PENDING)->count(),
            'expired_assignments' => VehicleAssignment::where('status', VehicleAssignment::STATUS_ACTIVE)
                ->whereNotNull('end_date')
                ->where('end_date', '<', now())
                ->count(),
            'vehicles_assigned' => Vehicle::where('status', 'assigned')->count(),
            'vehicles_available' => Vehicle::where('status', 'available')->count(),
            'drivers_assigned' => Driver::where('status', 'assigned')->count(),
            'drivers_available' => Driver::where('status', 'available')->count(),
        ];
    }

    /**
     * Validate new assignment data
     */
    private function validateNewAssignment(array $data): void
    {
        $vehicle = Vehicle::findOrFail($data['vehicle_id']);
        $driver = Driver::findOrFail($data['driver_id']);

        // Check if vehicle is available
        if ($vehicle->status === 'assigned' || $vehicle->status !== 'available') {
            $activeAssignment = VehicleAssignment::where('vehicle_id', $vehicle->id)
                ->where('status', VehicleAssignment::STATUS_ACTIVE)
                ->first();
            
            if ($activeAssignment) {
                throw new \Exception("Vehicle is already assigned to {$activeAssignment->driver->name}");
            }
        }

        // Check if driver is already assigned (check for active assignments)
        $existingAssignment = VehicleAssignment::where('driver_id', $driver->id)
            ->where('status', VehicleAssignment::STATUS_ACTIVE)
            ->first();
            
        if ($existingAssignment) {
            throw new \Exception("Driver is already assigned to vehicle {$existingAssignment->vehicle->registration_number}");
        }

        // Validate driver license for vehicle
        $this->validateDriverForVehicle($driver, $vehicle);
    }

    /**
     * Validate driver license for vehicle
     */
    private function validateDriverForVehicle(Driver $driver, Vehicle $vehicle): void
    {
        $requiredLicense = $vehicle->getRequiredLicenseClass();
        $driverLicenses = $driver->license_classes ?? [];

        if ($requiredLicense && !in_array($requiredLicense, $driverLicenses)) {
            throw new \Exception("Driver does not have required license class: {$requiredLicense}");
        }

        // Check license expiry
        if ($driver->license_expiry_date && $driver->license_expiry_date->isPast()) {
            throw new \Exception("Driver's license has expired");
        }
    }

    /**
     * Terminate existing assignments for a vehicle
     */
    private function terminateExistingAssignments(int $vehicleId, User $terminatedBy, string $reason): void
    {
        $existingAssignments = VehicleAssignment::where('vehicle_id', $vehicleId)
            ->where('status', VehicleAssignment::STATUS_ACTIVE)
            ->get();

        foreach ($existingAssignments as $assignment) {
            $assignment->update([
                'status' => VehicleAssignment::STATUS_TERMINATED,
                'terminated_by' => $terminatedBy->id,
                'termination_date' => now()->toDateString(),
                'termination_reason' => VehicleAssignment::TERMINATION_POLICY_CHANGE,
                'termination_notes' => $reason,
            ]);
        }
    }
}