<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class AuditLogService
{
    /**
     * Get audit logs with filtering and pagination
     */
    public function getAuditLogs(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = AuditLog::with('user')->orderBy('created_at', 'desc');

        // Apply filters
        if (isset($filters['user_id'])) {
            $query->byUser($filters['user_id']);
        }

        if (isset($filters['action'])) {
            $query->byAction($filters['action']);
        }

        if (isset($filters['resource'])) {
            $query->byResource($filters['resource']);
        }

        if (isset($filters['success'])) {
            if ($filters['success']) {
                $query->successful();
            } else {
                $query->failed();
            }
        }

        if (isset($filters['ip_address'])) {
            $query->byIpAddress($filters['ip_address']);
        }

        if (isset($filters['date_from'])) {
            $query->where('created_at', '>=', $filters['date_from']);
        }

        if (isset($filters['date_to'])) {
            $query->where('created_at', '<=', $filters['date_to']);
        }

        if (isset($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('action', 'ILIKE', "%{$search}%")
                  ->orWhere('resource', 'ILIKE', "%{$search}%")
                  ->orWhereHas('user', function ($userQuery) use ($search) {
                      $userQuery->where('name', 'ILIKE', "%{$search}%")
                               ->orWhere('email', 'ILIKE', "%{$search}%");
                  });
            });
        }

        return $query->paginate($perPage);
    }

    /**
     * Get audit statistics
     */
    public function getAuditStatistics(int $days = 30): array
    {
        $startDate = now()->subDays($days);

        return [
            'total_actions' => AuditLog::where('created_at', '>=', $startDate)->count(),
            'successful_actions' => AuditLog::where('created_at', '>=', $startDate)->successful()->count(),
            'failed_actions' => AuditLog::where('created_at', '>=', $startDate)->failed()->count(),
            'unique_users' => AuditLog::where('created_at', '>=', $startDate)
                                    ->distinct('user_id')
                                    ->count('user_id'),
            'actions_by_type' => $this->getActionsByType($days),
            'actions_by_resource' => $this->getActionsByResource($days),
            'actions_by_day' => $this->getActionsByDay($days),
            'top_users' => $this->getTopUsers($days),
        ];
    }

    /**
     * Get actions grouped by type
     */
    private function getActionsByType(int $days): array
    {
        return AuditLog::where('created_at', '>=', now()->subDays($days))
            ->select('action', DB::raw('count(*) as count'))
            ->groupBy('action')
            ->orderBy('count', 'desc')
            ->pluck('count', 'action')
            ->toArray();
    }

    /**
     * Get actions grouped by resource
     */
    private function getActionsByResource(int $days): array
    {
        return AuditLog::where('created_at', '>=', now()->subDays($days))
            ->whereNotNull('resource')
            ->select('resource', DB::raw('count(*) as count'))
            ->groupBy('resource')
            ->orderBy('count', 'desc')
            ->pluck('count', 'resource')
            ->toArray();
    }

    /**
     * Get actions grouped by day
     */
    private function getActionsByDay(int $days): array
    {
        return AuditLog::where('created_at', '>=', now()->subDays($days))
            ->select(DB::raw('DATE(created_at) as date'), DB::raw('count(*) as count'))
            ->groupBy(DB::raw('DATE(created_at)'))
            ->orderBy('date')
            ->pluck('count', 'date')
            ->toArray();
    }

    /**
     * Get top users by activity
     */
    private function getTopUsers(int $days): array
    {
        return AuditLog::where('created_at', '>=', now()->subDays($days))
            ->with('user:id,name,email')
            ->select('user_id', DB::raw('count(*) as count'))
            ->groupBy('user_id')
            ->orderBy('count', 'desc')
            ->limit(10)
            ->get()
            ->map(function ($log) {
                return [
                    'user' => $log->user,
                    'count' => $log->count,
                ];
            })
            ->toArray();
    }

    /**
     * Get user activity timeline
     */
    public function getUserActivity(int $userId, int $days = 30): Collection
    {
        return AuditLog::byUser($userId)
            ->where('created_at', '>=', now()->subDays($days))
            ->orderBy('created_at', 'desc')
            ->limit(100)
            ->get();
    }

    /**
     * Get resource activity timeline
     */
    public function getResourceActivity(string $resource, int $resourceId, int $days = 30): Collection
    {
        return AuditLog::byResource($resource)
            ->where('details->model_id', $resourceId)
            ->where('created_at', '>=', now()->subDays($days))
            ->with('user:id,name,email')
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Clean up old audit logs
     */
    public function cleanupOldLogs(int $daysToKeep = 365): int
    {
        $cutoffDate = now()->subDays($daysToKeep);
        
        return AuditLog::where('created_at', '<', $cutoffDate)->delete();
    }

    /**
     * Export audit logs to CSV
     */
    public function exportToCsv(array $filters = []): string
    {
        $logs = $this->getAuditLogs($filters, 10000)->items();
        
        $csvData = [];
        $csvData[] = ['Date', 'User', 'Action', 'Resource', 'Success', 'IP Address', 'Details'];
        
        foreach ($logs as $log) {
            $csvData[] = [
                $log->created_at->format('Y-m-d H:i:s'),
                $log->user ? $log->user->name : 'System',
                $log->action_label,
                $log->resource_label ?? 'N/A',
                $log->success ? 'Yes' : 'No',
                $log->ip_address ?? 'N/A',
                json_encode($log->details),
            ];
        }
        
        $filename = 'audit_logs_' . now()->format('Y_m_d_H_i_s') . '.csv';
        $filepath = storage_path('app/exports/' . $filename);
        
        // Ensure directory exists
        if (!file_exists(dirname($filepath))) {
            mkdir(dirname($filepath), 0755, true);
        }
        
        $file = fopen($filepath, 'w');
        foreach ($csvData as $row) {
            fputcsv($file, $row);
        }
        fclose($file);
        
        return $filepath;
    }

    /**
     * Get security alerts based on audit logs
     */
    public function getSecurityAlerts(): array
    {
        $alerts = [];
        
        // Multiple failed login attempts
        $failedLogins = AuditLog::where('action', AuditLog::ACTION_LOGIN)
            ->failed()
            ->where('created_at', '>=', now()->subHours(1))
            ->select('ip_address', DB::raw('count(*) as count'))
            ->groupBy('ip_address')
            ->having('count', '>=', 5)
            ->get();
            
        foreach ($failedLogins as $login) {
            $alerts[] = [
                'type' => 'multiple_failed_logins',
                'message' => "Multiple failed login attempts from IP: {$login->ip_address}",
                'severity' => 'high',
                'count' => $login->count,
            ];
        }
        
        // Unusual activity patterns
        $unusualActivity = AuditLog::where('created_at', '>=', now()->subHours(1))
            ->select('user_id', DB::raw('count(*) as count'))
            ->groupBy('user_id')
            ->having('count', '>=', 100)
            ->with('user:id,name,email')
            ->get();
            
        foreach ($unusualActivity as $activity) {
            $alerts[] = [
                'type' => 'unusual_activity',
                'message' => "Unusual high activity from user: {$activity->user->name}",
                'severity' => 'medium',
                'count' => $activity->count,
            ];
        }
        
        return $alerts;
    }
}