<?php

namespace App\Repositories\Contracts;

use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Collection;

interface VehicleRepositoryInterface extends BaseRepositoryInterface
{
    /**
     * Find vehicle by registration number
     */
    public function findByRegistrationNumber(string $registrationNumber): ?Vehicle;

    /**
     * Get vehicles by condition
     */
    public function getByCondition(string $condition): Collection;

    /**
     * Get available vehicles (not assigned)
     */
    public function getAvailableVehicles(): Collection;

    /**
     * Get assigned vehicles
     */
    public function getAssignedVehicles(): Collection;

    /**
     * Get vehicles by project
     */
    public function getByProject(int $projectId): Collection;

    /**
     * Get vehicles by pool
     */
    public function getByPool(int $poolId): Collection;

    /**
     * Get vehicles requiring maintenance
     */
    public function getRequiringMaintenance(): Collection;

    /**
     * Get vehicles marked for disposal
     */
    public function getMarkedForDisposal(): Collection;

    /**
     * Search vehicles by registration, make, or model
     */
    public function search(string $query): Collection;

    /**
     * Get vehicles with financial data
     */
    public function getWithFinancialData(): Collection;
}