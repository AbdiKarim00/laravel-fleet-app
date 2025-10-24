<?php

namespace App\Services;

use App\Models\PerformanceMetric;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;

class PerformanceMetricsService
{
    public function recordCurrentMetrics(): void
    {
        $this->recordCpuUsage();
        $this->recordMemoryUsage();
        $this->recordDiskUsage();
        $this->recordResponseTime();
        $this->recordActiveUsers();
    }

    private function recordCpuUsage(): void
    {
        // Estimate CPU usage based on system load and activity
        $load = $this->getSystemLoad();
        $activityLoad = $this->getActivityBasedLoad();
        
        $cpuUsage = min($load + $activityLoad, 100);
        
        PerformanceMetric::record('cpu_usage', $cpuUsage, '%', [
            'system_load' => $load,
            'activity_load' => $activityLoad
        ]);
    }

    private function recordMemoryUsage(): void
    {
        $memoryUsage = memory_get_usage(true);
        $memoryLimit = $this->parseMemoryLimit(ini_get('memory_limit'));
        $memoryPercent = ($memoryUsage / $memoryLimit) * 100;
        
        PerformanceMetric::record('memory_usage', $memoryPercent, '%', [
            'bytes_used' => $memoryUsage,
            'bytes_limit' => $memoryLimit,
            'peak_usage' => memory_get_peak_usage(true)
        ]);
    }

    private function recordDiskUsage(): void
    {
        try {
            $diskFree = disk_free_space(storage_path());
            $diskTotal = disk_total_space(storage_path());
            $diskUsed = $diskTotal - $diskFree;
            $diskPercent = ($diskUsed / $diskTotal) * 100;
            
            PerformanceMetric::record('disk_usage', $diskPercent, '%', [
                'bytes_used' => $diskUsed,
                'bytes_total' => $diskTotal,
                'bytes_free' => $diskFree
            ]);
        } catch (\Exception $e) {
            // Skip if disk metrics unavailable
        }
    }

    private function recordResponseTime(): void
    {
        $start = microtime(true);
        DB::select('SELECT 1');
        $responseTime = (microtime(true) - $start) * 1000; // Convert to milliseconds
        
        PerformanceMetric::record('response_time', $responseTime, 'ms', [
            'query_type' => 'simple_select'
        ]);
    }

    private function recordActiveUsers(): void
    {
        try {
            $activeUsers = DB::table('user_sessions')
                ->where('last_activity', '>', Carbon::now()->subMinutes(30))
                ->count();
                
            PerformanceMetric::record('active_users', $activeUsers, 'count');
        } catch (\Exception $e) {
            // Skip if user sessions table doesn't exist
        }
    }

    public function getHistoricalMetrics(int $hours = 24): array
    {
        $metricTypes = ['cpu_usage', 'memory_usage', 'disk_usage', 'response_time', 'active_users'];
        
        $data = [];
        $startTime = now()->subHours($hours);
        
        // Get hourly averages for each metric type
        foreach ($metricTypes as $type) {
            $hourlyData = PerformanceMetric::hourlyAverage($type, $hours)->get();
            
            $data[$type] = $hourlyData->map(function ($item) {
                return [
                    'timestamp' => Carbon::parse($item->hour)->toISOString(),
                    'avg_value' => round($item->avg_value, 2),
                    'min_value' => round($item->min_value, 2),
                    'max_value' => round($item->max_value, 2),
                    'sample_count' => $item->sample_count
                ];
            })->toArray();
        }
        
        return $data;
    }

    public function getRealtimeMetrics(): array
    {
        // Get the latest metrics for each type
        $latestMetrics = PerformanceMetric::selectRaw('
            metric_type,
            value,
            unit,
            recorded_at,
            ROW_NUMBER() OVER (PARTITION BY metric_type ORDER BY recorded_at DESC) as rn
        ')
        ->havingRaw('ROW_NUMBER() OVER (PARTITION BY metric_type ORDER BY recorded_at DESC) = 1')
        ->where('recorded_at', '>', now()->subMinutes(5))
        ->get();
        
        $metrics = [];
        foreach ($latestMetrics as $metric) {
            $metrics[$metric->metric_type] = [
                'value' => $metric->value,
                'unit' => $metric->unit,
                'timestamp' => $metric->recorded_at->toISOString()
            ];
        }
        
        return $metrics;
    }

    private function getSystemLoad(): float
    {
        if (function_exists('sys_getloadavg')) {
            $load = sys_getloadavg();
            return min($load[0] * 20, 80); // Convert load to percentage (rough estimate)
        }
        
        return 25; // Default baseline
    }

    private function getActivityBasedLoad(): float
    {
        try {
            // Get recent activity count
            $recentActivity = \App\Models\UserActivity::where('created_at', '>', now()->subMinutes(5))->count();
            return min($recentActivity * 2, 20); // Max 20% from activity
        } catch (\Exception $e) {
            return 0;
        }
    }

    private function parseMemoryLimit(string $limit): int
    {
        $limit = trim($limit);
        $last = strtolower($limit[strlen($limit)-1]);
        $limit = (int) $limit;

        switch($last) {
            case 'g': $limit *= 1024;
            case 'm': $limit *= 1024;
            case 'k': $limit *= 1024;
        }

        return $limit;
    }

    public function cleanupOldMetrics(int $daysToKeep = 30): int
    {
        return PerformanceMetric::cleanup($daysToKeep);
    }
}