<?php

namespace App\Repositories\Contracts;

use App\Models\Driver;
use Illuminate\Database\Eloquent\Collection;

interface DriverRepositoryInterface extends BaseRepositoryInterface
{
    /**
     * Find driver by personal number
     */
    public function findByPersonalNumber(string $personalNumber): ?Driver;

    /**
     * Find driver by license number
     */
    public function findByLicenseNumber(string $licenseNumber): ?Driver;

    /**
     * Get drivers with valid licenses
     */
    public function getWithValidLicenses(): Collection;

    /**
     * Get drivers with expired licenses
     */
    public function getWithExpiredLicenses(): Collection;

    /**
     * Get drivers with expiring licenses
     */
    public function getWithExpiringLicenses(int $days = 30): Collection;

    /**
     * Get available drivers (not assigned)
     */
    public function getAvailableDrivers(): Collection;

    /**
     * Get assigned drivers
     */
    public function getAssignedDrivers(): Collection;

    /**
     * Get drivers by project
     */
    public function getByProject(int $projectId): Collection;

    /**
     * Get drivers by department
     */
    public function getByDepartment(string $department): Collection;

    /**
     * Get drivers by license class
     */
    public function getByLicenseClass(string $licenseClass): Collection;

    /**
     * Search drivers by name or personal number
     */
    public function search(string $query): Collection;
}