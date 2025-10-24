<?php

namespace App\Repositories\Contracts;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Collection;

interface AuditLogRepositoryInterface extends BaseRepositoryInterface
{
    /**
     * Get audit logs by user
     */
    public function getByUser(int $userId): Collection;

    /**
     * Get audit logs by action
     */
    public function getByAction(string $action): Collection;

    /**
     * Get audit logs by resource
     */
    public function getByResource(string $resource): Collection;

    /**
     * Get successful audit logs
     */
    public function getSuccessful(): Collection;

    /**
     * Get failed audit logs
     */
    public function getFailed(): Collection;

    /**
     * Get recent audit logs
     */
    public function getRecent(int $days = 30): Collection;

    /**
     * Get audit logs by IP address
     */
    public function getByIpAddress(string $ipAddress): Collection;

    /**
     * Search audit logs
     */
    public function search(string $query): Collection;

    /**
     * Get audit logs for a specific model
     */
    public function getForModel(string $modelType, int $modelId): Collection;
}