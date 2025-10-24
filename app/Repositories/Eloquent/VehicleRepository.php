<?php

namespace App\Repositories\Eloquent;

use App\Models\Vehicle;
use App\Repositories\Contracts\VehicleRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class VehicleRepository extends BaseRepository implements VehicleRepositoryInterface
{
    public function __construct(Vehicle $model)
    {
        parent::__construct($model);
    }

    /**
     * Find vehicle by registration number
     */
    public function findByRegistrationNumber(string $registrationNumber): ?Vehicle
    {
        return $this->model->where('registration_number', $registrationNumber)->first();
    }

    /**
     * Get vehicles by condition
     */
    public function getByCondition(string $condition): Collection
    {
        return $this->model->where('asset_condition', $condition)->get();
    }

    /**
     * Get available vehicles (not assigned)
     */
    public function getAvailableVehicles(): Collection
    {
        return $this->model->unassigned()->notDisposed()->get();
    }

    /**
     * Get assigned vehicles
     */
    public function getAssignedVehicles(): Collection
    {
        return $this->model->assigned()->notDisposed()->get();
    }

    /**
     * Get vehicles by project
     */
    public function getByProject(int $projectId): Collection
    {
        return $this->model->byProject($projectId)->get();
    }

    /**
     * Get vehicles by pool
     */
    public function getByPool(int $poolId): Collection
    {
        return $this->model->byPool($poolId)->get();
    }

    /**
     * Get vehicles requiring maintenance
     */
    public function getRequiringMaintenance(): Collection
    {
        return $this->model
            ->where('asset_condition', Vehicle::CONDITION_UNSERVICEABLE)
            ->orWhereHas('alerts', function ($query) {
                $query->where('type', 'maintenance_due')
                      ->where('status', 'active');
            })
            ->get();
    }

    /**
     * Get vehicles marked for disposal
     */
    public function getMarkedForDisposal(): Collection
    {
        return $this->model->markedForDisposal()->get();
    }

    /**
     * Search vehicles by registration, make, or model
     */
    public function search(string $query): Collection
    {
        return $this->model
            ->where('registration_number', 'ILIKE', "%{$query}%")
            ->orWhere('make_model', 'ILIKE', "%{$query}%")
            ->orWhere('engine_number', 'ILIKE', "%{$query}%")
            ->orWhere('chassis_number', 'ILIKE', "%{$query}%")
            ->get();
    }

    /**
     * Get vehicles with financial data
     */
    public function getWithFinancialData(): Collection
    {
        return $this->model
            ->whereNotNull('amount')
            ->with('vehicleFinancials')
            ->get();
    }
}