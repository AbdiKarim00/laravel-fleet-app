<?php

namespace App\Services;

use App\Models\SlowQuery;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SlowQueryMonitorService
{
    private float $slowQueryThreshold;

    public function __construct(float $slowQueryThreshold = 1.0)
    {
        $this->slowQueryThreshold = $slowQueryThreshold;
    }

    public function startMonitoring(): void
    {
        DB::listen(function ($query) {
            if ($query->time > ($this->slowQueryThreshold * 1000)) { // Convert to milliseconds
                $this->logSlowQuery($query);
            }
        });
    }

    private function logSlowQuery($query): void
    {
        try {
            SlowQuery::logSlowQuery([
                'query_sql' => $query->sql,
                'execution_time' => $query->time / 1000, // Convert to seconds
                'database_name' => config('database.connections.' . config('database.default') . '.database'),
                'user_name' => auth()->user()->email ?? 'system',
                'host' => request()->ip() ?? 'localhost',
                'query_time' => now(),
                'bindings' => $query->bindings
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to log slow query: ' . $e->getMessage());
        }
    }

    public function getSlowQueries(int $hours = 24): array
    {
        $startTime = now()->subHours($hours);
        
        return SlowQuery::byTimeRange($startTime, now())
            ->groupedByHash()
            ->orderBy('avg_execution_time', 'desc')
            ->limit(50)
            ->get()
            ->toArray();
    }

    public function getSlowQueryStats(int $hours = 24): array
    {
        $startTime = now()->subHours($hours);
        
        $stats = SlowQuery::byTimeRange($startTime, now())
            ->selectRaw('
                COUNT(*) as total_slow_queries,
                AVG(execution_time) as avg_execution_time,
                MAX(execution_time) as max_execution_time,
                COUNT(DISTINCT query_hash) as unique_queries
            ')
            ->first();

        return [
            'total_slow_queries' => $stats->total_slow_queries ?? 0,
            'avg_execution_time' => round($stats->avg_execution_time ?? 0, 4),
            'max_execution_time' => round($stats->max_execution_time ?? 0, 4),
            'unique_queries' => $stats->unique_queries ?? 0,
            'period_hours' => $hours
        ];
    }

    public function cleanupOldQueries(int $daysToKeep = 30): int
    {
        $cutoffDate = now()->subDays($daysToKeep);
        
        return SlowQuery::where('query_time', '<', $cutoffDate)->delete();
    }
}