<?php

namespace App\Repositories\Eloquent;

use App\Models\Driver;
use App\Repositories\Contracts\DriverRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class DriverRepository extends BaseRepository implements DriverRepositoryInterface
{
    public function __construct(Driver $model)
    {
        parent::__construct($model);
    }

    /**
     * Find driver by personal number
     */
    public function findByPersonalNumber(string $personalNumber): ?Driver
    {
        return $this->model->where('personal_number', $personalNumber)->first();
    }

    /**
     * Find driver by license number
     */
    public function findByLicenseNumber(string $licenseNumber): ?Driver
    {
        return $this->model->where('license_number', $licenseNumber)->first();
    }

    /**
     * Get drivers with valid licenses
     */
    public function getWithValidLicenses(): Collection
    {
        return $this->model->withValidLicense()->get();
    }

    /**
     * Get drivers with expired licenses
     */
    public function getWithExpiredLicenses(): Collection
    {
        return $this->model->withExpiredLicense()->get();
    }

    /**
     * Get drivers with expiring licenses
     */
    public function getWithExpiringLicenses(int $days = 30): Collection
    {
        return $this->model->withExpiringSoonLicense($days)->get();
    }

    /**
     * Get available drivers (not assigned)
     */
    public function getAvailableDrivers(): Collection
    {
        return $this->model->available()->active()->get();
    }

    /**
     * Get assigned drivers
     */
    public function getAssignedDrivers(): Collection
    {
        return $this->model->assigned()->active()->get();
    }

    /**
     * Get drivers by project
     */
    public function getByProject(int $projectId): Collection
    {
        return $this->model->byProject($projectId)->get();
    }

    /**
     * Get drivers by department
     */
    public function getByDepartment(string $department): Collection
    {
        return $this->model->byDepartment($department)->get();
    }

    /**
     * Get drivers by license class
     */
    public function getByLicenseClass(string $licenseClass): Collection
    {
        return $this->model->byLicenseClass($licenseClass)->get();
    }

    /**
     * Search drivers by name or personal number
     */
    public function search(string $query): Collection
    {
        return $this->model
            ->where('name', 'ILIKE', "%{$query}%")
            ->orWhere('personal_number', 'ILIKE', "%{$query}%")
            ->orWhere('license_number', 'ILIKE', "%{$query}%")
            ->orWhere('email', 'ILIKE', "%{$query}%")
            ->get();
    }
}