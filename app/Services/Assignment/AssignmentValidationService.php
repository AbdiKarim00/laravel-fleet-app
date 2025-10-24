<?php

namespace App\Services\Assignment;

use App\Models\Driver;
use App\Models\Vehicle;
use App\Models\Assignment;
use Carbon\Carbon;

/**
 * Assignment Validation Service
 * 
 * Handles all validation logic for assignment operations
 */
class AssignmentValidationService
{
    /**
     * Validate assignment eligibility with comprehensive checks
     */
    public function validateAssignmentEligibility(Driver $driver, Vehicle $vehicle, array $data): void
    {
        $this->validateDriverEligibility($driver, $vehicle);
        $this->validateVehicleEligibility($vehicle);
        $this->validateAssignmentData($data);
        $this->validateConflicts($driver, $vehicle, $data);
    }

    /**
     * Validate driver eligibility for assignment
     */
    public function validateDriverEligibility(Driver $driver, Vehicle $vehicle): void
    {
        // Check if driver is active
        if (!$driver->is_active) {
            throw new \InvalidArgumentException("Driver {$driver->name} is not active");
        }

        // Check license compatibility
        if (!$this->checkLicenseCompatibility($driver, $vehicle)) {
            throw new \InvalidArgumentException("Driver license class not compatible with vehicle type");
        }

        // Check license expiry
        if ($driver->license_expiry && Carbon::parse($driver->license_expiry)->isPast()) {
            throw new \InvalidArgumentException("Driver's license has expired");
        }

        // Check for performance restrictions
        if ($this->hasPerformanceRestrictions($driver)) {
            throw new \InvalidArgumentException("Driver has performance restrictions preventing assignment");
        }

        // Check driver availability
        if (!$this->isDriverAvailable($driver)) {
            throw new \InvalidArgumentException("Driver is not available for assignment");
        }
    }

    /**
     * Validate vehicle eligibility for assignment
     */
    public function validateVehicleEligibility(Vehicle $vehicle): void
    {
        // Check vehicle condition
        if ($vehicle->asset_condition === Vehicle::CONDITION_UNSERVICEABLE) {
            throw new \InvalidArgumentException("Vehicle is marked as unserviceable");
        }

        if ($vehicle->asset_condition === Vehicle::CONDITION_MARKED_FOR_DISPOSAL) {
            throw new \InvalidArgumentException("Vehicle is marked for disposal");
        }

        // Check if vehicle is disposed
        if ($vehicle->date_of_disposal) {
            throw new \InvalidArgumentException("Vehicle has been disposed");
        }

        // Check for active maintenance
        if ($this->hasActiveMaintenance($vehicle)) {
            throw new \InvalidArgumentException("Vehicle is currently under maintenance");
        }
    }

    /**
     * Validate assignment data
     */
    public function validateAssignmentData(array $data): void
    {
        // Validate start date
        if (isset($data['start_date'])) {
            $startDate = Carbon::parse($data['start_date']);
            if ($startDate->isPast() && !$startDate->isToday()) {
                throw new \InvalidArgumentException("Assignment start date cannot be in the past");
            }
        }

        // Validate end date if provided
        if (isset($data['end_date']) && isset($data['start_date'])) {
            $startDate = Carbon::parse($data['start_date']);
            $endDate = Carbon::parse($data['end_date']);
            
            if ($endDate->lte($startDate)) {
                throw new \InvalidArgumentException("Assignment end date must be after start date");
            }
        }

        // Validate priority
        if (isset($data['priority'])) {
            $validPriorities = array_keys(\App\Services\Assignment\AssignmentWorkflowService::ASSIGNMENT_PRIORITIES);
            if (!in_array($data['priority'], $validPriorities)) {
                throw new \InvalidArgumentException("Invalid assignment priority");
            }
        }
    }

    /**
     * Validate assignment conflicts
     */
    public function validateConflicts(Driver $driver, Vehicle $vehicle, array $data): void
    {
        $startDate = isset($data['start_date']) ? Carbon::parse($data['start_date']) : Carbon::now();

        // Check if vehicle is already assigned
        $existingVehicleAssignment = Assignment::where('vehicle_id', $vehicle->id)
            ->where('status', Assignment::STATUS_ACTIVE)
            ->whereNull('end_date')
            ->first();

        if ($existingVehicleAssignment) {
            throw new \InvalidArgumentException("Vehicle is already assigned to {$existingVehicleAssignment->driver->name}");
        }

        // Check if driver has too many assignments
        $driverAssignments = Assignment::where('driver_id', $driver->id)
            ->where('status', Assignment::STATUS_ACTIVE)
            ->whereNull('end_date')
            ->count();

        $maxAssignments = config('fleet.max_assignments_per_driver', 1);
        if ($driverAssignments >= $maxAssignments) {
            throw new \InvalidArgumentException("Driver already has {$driverAssignments} active assignment(s)");
        }

        // Check for scheduling conflicts
        if (isset($data['end_date'])) {
            $endDate = Carbon::parse($data['end_date']);
            $conflictingAssignments = Assignment::where('driver_id', $driver->id)
                ->where('status', Assignment::STATUS_ACTIVE)
                ->where(function($query) use ($startDate, $endDate) {
                    $query->whereBetween('start_date', [$startDate, $endDate])
                          ->orWhereBetween('end_date', [$startDate, $endDate])
                          ->orWhere(function($subQuery) use ($startDate, $endDate) {
                              $subQuery->where('start_date', '<=', $startDate)
                                       ->where('end_date', '>=', $endDate);
                          });
                })
                ->exists();

            if ($conflictingAssignments) {
                throw new \InvalidArgumentException("Driver has conflicting assignments during the specified period");
            }
        }
    }

    /**
     * Check license compatibility between driver and vehicle
     */
    public function checkLicenseCompatibility(Driver $driver, Vehicle $vehicle): bool
    {
        // License compatibility matrix
        $vehicleRequirements = [
            'sedan' => ['C', 'B', 'A'],
            'suv' => ['C', 'B', 'A'],
            'hatchback' => ['C', 'B', 'A'],
            'pickup' => ['C', 'B', 'A'],
            'truck' => ['B', 'A'],
            'bus' => ['B', 'A'],
            'minibus' => ['B', 'A'],
            'motorcycle' => ['D'],
            'trailer' => ['E'],
            'tractor' => ['F'],
            'special' => ['G'],
        ];

        $vehicleType = strtolower($vehicle->type ?? 'sedan');
        $requiredLicenses = $vehicleRequirements[$vehicleType] ?? ['C'];

        return in_array($driver->license_class, $requiredLicenses);
    }

    /**
     * Check if driver is currently available
     */
    public function isDriverAvailable(Driver $driver, ?Carbon $date = null): bool
    {
        $checkDate = $date ?? Carbon::now();

        // Check if driver has any conflicting availability records
        return !$driver->driverAvailability()
            ->whereIn('status', ['on_leave', 'sick_leave', 'suspended', 'inactive'])
            ->where('start_date', '<=', $checkDate)
            ->where(function($q) use ($checkDate) {
                $q->whereNull('end_date')->orWhere('end_date', '>=', $checkDate);
            })
            ->exists();
    }

    /**
     * Check if vehicle is available for assignment
     */
    public function isVehicleAvailable(Vehicle $vehicle, ?Carbon $date = null): bool
    {
        $checkDate = $date ?? Carbon::now();

        // Check if vehicle has active assignment
        return !Assignment::where('vehicle_id', $vehicle->id)
            ->where('status', Assignment::STATUS_ACTIVE)
            ->where('start_date', '<=', $checkDate)
            ->whereNull('end_date')
            ->exists();
    }

    /**
     * Check if driver has performance restrictions
     */
    public function hasPerformanceRestrictions(Driver $driver): bool
    {
        // Check for recent serious performance issues
        // This would integrate with a performance management system
        return false; // Placeholder - implement based on performance tracking system
    }

    /**
     * Check if vehicle has active maintenance
     */
    public function hasActiveMaintenance(Vehicle $vehicle): bool
    {
        // Check for active maintenance records
        return $vehicle->maintenanceRecords()
            ->whereIn('status', ['scheduled', 'in_progress'])
            ->where('scheduled_date', '<=', Carbon::now()->addDays(7))
            ->exists();
    }

    /**
     * Get all assignment conflicts for a potential assignment
     */
    public function getAssignmentConflicts(Driver $driver, Vehicle $vehicle, array $data = []): array
    {
        $conflicts = [];
        $startDate = isset($data['start_date']) ? Carbon::parse($data['start_date']) : Carbon::now();

        try {
            $this->validateDriverEligibility($driver, $vehicle);
        } catch (\InvalidArgumentException $e) {
            $conflicts[] = $e->getMessage();
        }

        try {
            $this->validateVehicleEligibility($vehicle);
        } catch (\InvalidArgumentException $e) {
            $conflicts[] = $e->getMessage();
        }

        try {
            $this->validateConflicts($driver, $vehicle, $data);
        } catch (\InvalidArgumentException $e) {
            $conflicts[] = $e->getMessage();
        }

        return $conflicts;
    }

    /**
     * Validate assignment end data
     */
    public function validateAssignmentEndData(Assignment $assignment, array $data): void
    {
        // Validate end date
        if (isset($data['end_date'])) {
            $endDate = Carbon::parse($data['end_date']);
            $startDate = Carbon::parse($assignment->start_date);
            
            if ($endDate->lt($startDate)) {
                throw new \InvalidArgumentException("End date cannot be before assignment start date");
            }
        }

        // Validate end reason
        if (isset($data['end_reason']) && empty(trim($data['end_reason']))) {
            throw new \InvalidArgumentException("End reason is required");
        }

        // Validate mileage if provided
        if (isset($data['final_mileage']) && isset($assignment->initial_mileage)) {
            if ($data['final_mileage'] < $assignment->initial_mileage) {
                throw new \InvalidArgumentException("Final mileage cannot be less than initial mileage");
            }
        }
    }
}