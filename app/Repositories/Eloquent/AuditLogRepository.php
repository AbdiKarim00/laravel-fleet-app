<?php

namespace App\Repositories\Eloquent;

use App\Models\AuditLog;
use App\Repositories\Contracts\AuditLogRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class AuditLogRepository extends BaseRepository implements AuditLogRepositoryInterface
{
    public function __construct(AuditLog $model)
    {
        parent::__construct($model);
    }

    /**
     * Get audit logs by user
     */
    public function getByUser(int $userId): Collection
    {
        return $this->model->byUser($userId)->orderBy('created_at', 'desc')->get();
    }

    /**
     * Get audit logs by action
     */
    public function getByAction(string $action): Collection
    {
        return $this->model->byAction($action)->orderBy('created_at', 'desc')->get();
    }

    /**
     * Get audit logs by resource
     */
    public function getByResource(string $resource): Collection
    {
        return $this->model->byResource($resource)->orderBy('created_at', 'desc')->get();
    }

    /**
     * Get successful audit logs
     */
    public function getSuccessful(): Collection
    {
        return $this->model->successful()->orderBy('created_at', 'desc')->get();
    }

    /**
     * Get failed audit logs
     */
    public function getFailed(): Collection
    {
        return $this->model->failed()->orderBy('created_at', 'desc')->get();
    }

    /**
     * Get recent audit logs
     */
    public function getRecent(int $days = 30): Collection
    {
        return $this->model->recent($days)->orderBy('created_at', 'desc')->get();
    }

    /**
     * Get audit logs by IP address
     */
    public function getByIpAddress(string $ipAddress): Collection
    {
        return $this->model->byIpAddress($ipAddress)->orderBy('created_at', 'desc')->get();
    }

    /**
     * Search audit logs
     */
    public function search(string $query): Collection
    {
        return $this->model
            ->where('action', 'ILIKE', "%{$query}%")
            ->orWhere('resource', 'ILIKE', "%{$query}%")
            ->orWhereHas('user', function ($userQuery) use ($query) {
                $userQuery->where('name', 'ILIKE', "%{$query}%")
                         ->orWhere('email', 'ILIKE', "%{$query}%");
            })
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Get audit logs for a specific model
     */
    public function getForModel(string $modelType, int $modelId): Collection
    {
        return $this->model
            ->where('details->model_type', $modelType)
            ->where('details->model_id', $modelId)
            ->orderBy('created_at', 'desc')
            ->get();
    }
}