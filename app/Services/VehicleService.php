<?php

namespace App\Services;

use App\Models\Vehicle;
use App\Repositories\Contracts\VehicleRepositoryInterface;
use App\Repositories\Contracts\DriverRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

class VehicleService
{
    public function __construct(
        private VehicleRepositoryInterface $vehicleRepository,
        private DriverRepositoryInterface $driverRepository
    ) {}

    /**
     * Create a new vehicle
     */
    public function createVehicle(array $data): Vehicle
    {
        // Validate unique registration number
        if ($this->vehicleRepository->findByRegistrationNumber($data['registration_number'])) {
            throw ValidationException::withMessages([
                'registration_number' => 'Registration number already exists.'
            ]);
        }

        $vehicle = $this->vehicleRepository->create($data);
        
        // Calculate initial financial values
        $this->updateVehicleFinancials($vehicle->id);
        
        return $vehicle;
    }

    /**
     * Update vehicle
     */
    public function updateVehicle(int $id, array $data): Vehicle
    {
        $vehicle = $this->vehicleRepository->findOrFail($id);

        // Validate unique registration number (excluding current vehicle)
        if (isset($data['registration_number']) && $data['registration_number'] !== $vehicle->registration_number) {
            if ($this->vehicleRepository->findByRegistrationNumber($data['registration_number'])) {
                throw ValidationException::withMessages([
                    'registration_number' => 'Registration number already exists.'
                ]);
            }
        }

        $updatedVehicle = $this->vehicleRepository->update($id, $data);
        
        // Recalculate financial values if relevant fields changed
        if (isset($data['amount']) || isset($data['depreciation_rate']) || isset($data['year_of_purchase'])) {
            $this->updateVehicleFinancials($id);
        }
        
        return $updatedVehicle;
    }

    /**
     * Assign driver to vehicle
     */
    public function assignDriver(int $vehicleId, int $driverId): Vehicle
    {
        $vehicle = $this->vehicleRepository->findOrFail($vehicleId);
        $driver = $this->driverRepository->findOrFail($driverId);

        // Check if driver has valid license
        if (!$driver->hasValidLicense()) {
            throw ValidationException::withMessages([
                'driver_id' => 'Driver does not have a valid license.'
            ]);
        }

        // Check if driver is already assigned to another vehicle
        if ($driver->vehicles()->exists()) {
            throw ValidationException::withMessages([
                'driver_id' => 'Driver is already assigned to another vehicle.'
            ]);
        }

        return $this->vehicleRepository->update($vehicleId, ['driver_id' => $driverId]);
    }

    /**
     * Unassign driver from vehicle
     */
    public function unassignDriver(int $vehicleId): Vehicle
    {
        return $this->vehicleRepository->update($vehicleId, ['driver_id' => null]);
    }

    /**
     * Update vehicle condition
     */
    public function updateCondition(int $id, string $condition, ?string $notes = null): Vehicle
    {
        $data = ['asset_condition' => $condition];
        
        if ($notes) {
            $data['notes'] = $notes;
        }

        return $this->vehicleRepository->update($id, $data);
    }

    /**
     * Mark vehicle for disposal
     */
    public function markForDisposal(int $id, ?float $disposalValue = null): Vehicle
    {
        $data = [
            'asset_condition' => Vehicle::CONDITION_MARKED_FOR_DISPOSAL,
            'date_of_disposal' => now(),
        ];

        if ($disposalValue !== null) {
            $data['disposal_value'] = $disposalValue;
        }

        // Unassign driver if assigned
        $vehicle = $this->vehicleRepository->findOrFail($id);
        if ($vehicle->driver_id) {
            $data['driver_id'] = null;
        }

        return $this->vehicleRepository->update($id, $data);
    }

    /**
     * Update vehicle financial values
     */
    public function updateVehicleFinancials(int $id): Vehicle
    {
        $vehicle = $this->vehicleRepository->findOrFail($id);
        $vehicle->updateFinancialValues();
        
        return $vehicle->fresh();
    }

    /**
     * Get vehicle statistics
     */
    public function getVehicleStatistics(): array
    {
        return [
            'total_vehicles' => $this->vehicleRepository->count(),
            'available_vehicles' => $this->vehicleRepository->getAvailableVehicles()->count(),
            'assigned_vehicles' => $this->vehicleRepository->getAssignedVehicles()->count(),
            'by_condition' => [
                'serviceable' => $this->vehicleRepository->getByCondition(Vehicle::CONDITION_SERVICEABLE)->count(),
                'unserviceable' => $this->vehicleRepository->getByCondition(Vehicle::CONDITION_UNSERVICEABLE)->count(),
                'marked_for_disposal' => $this->vehicleRepository->getMarkedForDisposal()->count(),
                'unknown' => $this->vehicleRepository->getByCondition(Vehicle::CONDITION_UNKNOWN)->count(),
            ],
            'requiring_maintenance' => $this->vehicleRepository->getRequiringMaintenance()->count(),
        ];
    }

    /**
     * Search vehicles
     */
    public function searchVehicles(string $query): Collection
    {
        return $this->vehicleRepository->search($query);
    }

    /**
     * Get vehicles by availability status
     */
    public function getVehiclesByAvailability(bool $available = true): Collection
    {
        return $available 
            ? $this->vehicleRepository->getAvailableVehicles()
            : $this->vehicleRepository->getAssignedVehicles();
    }

    /**
     * Get fleet utilization rate
     */
    public function getFleetUtilizationRate(): float
    {
        $totalVehicles = $this->vehicleRepository->count();
        
        if ($totalVehicles === 0) {
            return 0;
        }

        $assignedVehicles = $this->vehicleRepository->getAssignedVehicles()->count();
        
        return ($assignedVehicles / $totalVehicles) * 100;
    }
}