<?php

namespace App\Services\Export;

use App\Models\Export;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;
use Carbon\Carbon;

class QueueMonitor
{
    protected array $queues = ['exports-high', 'exports-default', 'exports-low'];
    
    /**
     * Get comprehensive queue health status
     */
    public function getHealthStatus(): array
    {
        return [
            'overall_status' => $this->getOverallStatus(),
            'queue_sizes' => $this->getQueueSizes(),
            'processing_stats' => $this->getProcessingStats(),
            'error_rates' => $this->getErrorRates(),
            'performance_metrics' => $this->getPerformanceMetrics(),
            'worker_status' => $this->getWorkerStatus(),
            'recommendations' => $this->getRecommendations(),
        ];
    }

    /**
     * Get overall system status
     */
    public function getOverallStatus(): string
    {
        $queueSizes = $this->getQueueSizes();
        $errorRate = $this->getErrorRates()['overall_error_rate'];
        $processingCount = Export::where('status', 'processing')->count();
        
        // Critical: High error rate or too many stuck jobs
        if ($errorRate > 20 || $processingCount > 50) {
            return 'critical';
        }
        
        // Warning: Moderate issues
        if ($errorRate > 10 || $queueSizes['total'] > 100 || $processingCount > 20) {
            return 'warning';
        }
        
        // Healthy
        return 'healthy';
    }

    /**
     * Get queue sizes for all export queues
     */
    public function getQueueSizes(): array
    {
        $sizes = [];
        $total = 0;
        
        foreach ($this->queues as $queue) {
            $size = $this->getQueueSize($queue);
            $sizes[$queue] = $size;
            $total += $size;
        }
        
        $sizes['total'] = $total;
        $sizes['database_pending'] = Export::where('status', 'pending')->count();
        $sizes['database_processing'] = Export::where('status', 'processing')->count();
        
        return $sizes;
    }

    /**
     * Get processing statistics
     */
    public function getProcessingStats(): array
    {
        $now = Carbon::now();
        $last24h = $now->copy()->subDay();
        $lastHour = $now->copy()->subHour();
        
        return [
            'completed_last_hour' => Export::where('status', 'completed')
                ->where('completed_at', '>=', $lastHour)
                ->count(),
            'completed_last_24h' => Export::where('status', 'completed')
                ->where('completed_at', '>=', $last24h)
                ->count(),
            'failed_last_hour' => Export::where('status', 'failed')
                ->where('updated_at', '>=', $lastHour)
                ->count(),
            'failed_last_24h' => Export::where('status', 'failed')
                ->where('updated_at', '>=', $last24h)
                ->count(),
            'average_processing_time' => $this->getAverageProcessingTime(),
            'stuck_jobs' => $this->getStuckJobs(),
        ];
    }

    /**
     * Get error rates
     */
    public function getErrorRates(): array
    {
        $last24h = Carbon::now()->subDay();
        
        $totalJobs = Export::where('created_at', '>=', $last24h)->count();
        $failedJobs = Export::where('status', 'failed')
            ->where('updated_at', '>=', $last24h)
            ->count();
            
        $errorRate = $totalJobs > 0 ? ($failedJobs / $totalJobs) * 100 : 0;
        
        return [
            'overall_error_rate' => round($errorRate, 2),
            'failed_jobs_24h' => $failedJobs,
            'total_jobs_24h' => $totalJobs,
            'error_breakdown' => $this->getErrorBreakdown(),
        ];
    }

    /**
     * Get performance metrics
     */
    public function getPerformanceMetrics(): array
    {
        $cacheKey = 'export_queue_performance_metrics';
        
        return Cache::remember($cacheKey, 300, function () { // Cache for 5 minutes
            return [
                'throughput_per_hour' => $this->getThroughputPerHour(),
                'average_wait_time' => $this->getAverageWaitTime(),
                'queue_efficiency' => $this->getQueueEfficiency(),
                'resource_utilization' => $this->getResourceUtilization(),
            ];
        });
    }

    /**
     * Get worker status
     */
    public function getWorkerStatus(): array
    {
        // This would need to be implemented based on your deployment
        // For now, return basic information
        return [
            'active_workers' => $this->getActiveWorkerCount(),
            'worker_health' => 'unknown', // Would need process monitoring
            'last_heartbeat' => Cache::get('export_worker_heartbeat'),
            'recommended_workers' => $this->getRecommendedWorkerCount(),
        ];
    }

    /**
     * Get system recommendations
     */
    public function getRecommendations(): array
    {
        $recommendations = [];
        $queueSizes = $this->getQueueSizes();
        $errorRate = $this->getErrorRates()['overall_error_rate'];
        $stuckJobs = $this->getStuckJobs();
        
        // Queue size recommendations
        if ($queueSizes['total'] > 100) {
            $recommendations[] = [
                'type' => 'scaling',
                'priority' => 'high',
                'message' => 'Consider adding more queue workers to handle the backlog',
                'action' => 'scale_workers',
            ];
        }
        
        // Error rate recommendations
        if ($errorRate > 15) {
            $recommendations[] = [
                'type' => 'reliability',
                'priority' => 'critical',
                'message' => 'High error rate detected. Review failed jobs and system resources',
                'action' => 'investigate_errors',
            ];
        }
        
        // Stuck jobs recommendations
        if ($stuckJobs > 5) {
            $recommendations[] = [
                'type' => 'maintenance',
                'priority' => 'medium',
                'message' => 'Multiple jobs appear stuck. Consider restarting queue workers',
                'action' => 'restart_workers',
            ];
        }
        
        return $recommendations;
    }

    /**
     * Get individual queue size
     */
    protected function getQueueSize(string $queueName): int
    {
        try {
            if (config('queue.default') === 'redis') {
                return Redis::llen("queues:{$queueName}");
            }
            
            // For database queue, count jobs table
            if (config('queue.default') === 'database') {
                return \DB::table('jobs')
                    ->where('queue', $queueName)
                    ->count();
            }
            
            return 0;
        } catch (\Exception $e) {
            Log::warning('Could not get queue size', [
                'queue' => $queueName,
                'error' => $e->getMessage(),
            ]);
            
            return 0;
        }
    }

    /**
     * Get average processing time in seconds
     */
    protected function getAverageProcessingTime(): ?float
    {
        $completedJobs = Export::where('status', 'completed')
            ->whereNotNull('started_at')
            ->whereNotNull('completed_at')
            ->where('completed_at', '>=', Carbon::now()->subDay())
            ->get(['started_at', 'completed_at']);
            
        if ($completedJobs->isEmpty()) {
            return null;
        }
        
        $totalTime = 0;
        foreach ($completedJobs as $job) {
            $totalTime += $job->completed_at->diffInSeconds($job->started_at);
        }
        
        return $totalTime / $completedJobs->count();
    }

    /**
     * Get count of stuck jobs (processing for too long)
     */
    protected function getStuckJobs(): int
    {
        return Export::where('status', 'processing')
            ->where('started_at', '<', Carbon::now()->subHours(2))
            ->count();
    }

    /**
     * Get error breakdown by type
     */
    protected function getErrorBreakdown(): array
    {
        $errors = Export::where('status', 'failed')
            ->where('updated_at', '>=', Carbon::now()->subDay())
            ->whereNotNull('error_message')
            ->pluck('error_message')
            ->groupBy(function ($error) {
                // Categorize errors
                $error = strtolower($error);
                if (str_contains($error, 'memory')) return 'memory';
                if (str_contains($error, 'timeout')) return 'timeout';
                if (str_contains($error, 'connection')) return 'connection';
                if (str_contains($error, 'disk')) return 'storage';
                if (str_contains($error, 'permission')) return 'permission';
                return 'other';
            })
            ->map->count();
            
        return $errors->toArray();
    }

    /**
     * Get throughput per hour
     */
    protected function getThroughputPerHour(): float
    {
        $completedLastHour = Export::where('status', 'completed')
            ->where('completed_at', '>=', Carbon::now()->subHour())
            ->count();
            
        return $completedLastHour;
    }

    /**
     * Get average wait time before processing
     */
    protected function getAverageWaitTime(): ?float
    {
        $recentJobs = Export::whereNotNull('started_at')
            ->where('created_at', '>=', Carbon::now()->subDay())
            ->get(['created_at', 'started_at']);
            
        if ($recentJobs->isEmpty()) {
            return null;
        }
        
        $totalWaitTime = 0;
        foreach ($recentJobs as $job) {
            $totalWaitTime += $job->started_at->diffInSeconds($job->created_at);
        }
        
        return $totalWaitTime / $recentJobs->count();
    }

    /**
     * Get queue efficiency percentage
     */
    protected function getQueueEfficiency(): float
    {
        $last24h = Carbon::now()->subDay();
        $totalJobs = Export::where('created_at', '>=', $last24h)->count();
        $completedJobs = Export::where('status', 'completed')
            ->where('completed_at', '>=', $last24h)
            ->count();
            
        return $totalJobs > 0 ? ($completedJobs / $totalJobs) * 100 : 0;
    }

    /**
     * Get resource utilization metrics
     */
    protected function getResourceUtilization(): array
    {
        return [
            'cpu_usage' => $this->getCpuUsage(),
            'memory_usage' => $this->getMemoryUsage(),
            'disk_usage' => $this->getDiskUsage(),
        ];
    }

    /**
     * Get active worker count
     */
    protected function getActiveWorkerCount(): int
    {
        // This would need to be implemented based on your process management
        // For now, return a placeholder
        return Cache::get('export_active_workers', 0);
    }

    /**
     * Get recommended worker count based on queue size
     */
    protected function getRecommendedWorkerCount(): int
    {
        $queueSizes = $this->getQueueSizes();
        $totalQueued = $queueSizes['total'];
        
        // Basic recommendation: 1 worker per 10 queued jobs, minimum 2, maximum 10
        return max(2, min(10, ceil($totalQueued / 10)));
    }

    /**
     * Placeholder methods for system metrics
     */
    protected function getCpuUsage(): ?float
    {
        // Would need system monitoring integration
        return null;
    }

    protected function getMemoryUsage(): ?float
    {
        // Would need system monitoring integration
        return null;
    }

    protected function getDiskUsage(): ?float
    {
        // Would need system monitoring integration
        return null;
    }
}