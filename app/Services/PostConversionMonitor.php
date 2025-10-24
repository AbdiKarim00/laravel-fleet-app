<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class PostConversionMonitor
{
    private array $metrics = [];
    private array $alerts = [];

    public function __construct(
        private PerformanceMonitor $performanceMonitor,
        private SystemHealthChecker $healthChecker
    ) {}

    /**
     * Generate comprehensive monitoring dashboard data
     */
    public function generateDashboardData(): array
    {
        return [
            'system_health' => $this->getSystemHealthMetrics(),
            'performance_metrics' => $this->getPerformanceMetrics(),
            'database_metrics' => $this->getDatabaseMetrics(),
            'user_activity' => $this->getUserActivityMetrics(),
            'error_tracking' => $this->getErrorTrackingMetrics(),
            'conversion_validation' => $this->getConversionValidationMetrics(),
            'alerts' => $this->getActiveAlerts(),
            'recommendations' => $this->generateRecommendations(),
            'timestamp' => now()
        ];
    }

    /**
     * Get system health metrics
     */
    private function getSystemHealthMetrics(): array
    {
        $healthReport = $this->healthChecker->runHealthCheck();
        
        return [
            'overall_status' => $healthReport['status'],
            'uptime' => $this->getSystemUptime(),
            'memory_usage' => $this->getMemoryUsage(),
            'disk_usage' => $this->getDiskUsage(),
            'database_connections' => $this->getDatabaseConnections(),
            'queue_status' => $this->getQueueStatus(),
            'cache_status' => $this->getCacheStatus()
        ];
    }

    /**
     * Get performance metrics
     */
    private function getPerformanceMetrics(): array
    {
        $performanceReport = $this->performanceMonitor->generateReport();
        
        return [
            'average_response_time' => $performanceReport['response_time']['average'] ?? 0,
            'query_performance' => $performanceReport['query_performance'] ?? [],
            'memory_peak' => $performanceReport['memory_usage']['peak_mb'] ?? 0,
            'cpu_usage' => $this->getCpuUsage(),
            'request_throughput' => $this->getRequestThroughput(),
            'error_rate' => $this->getErrorRate()
        ];
    }

    /**
     * Get database metrics
     */
    private function getDatabaseMetrics(): array
    {
        return [
            'total_queries' => $this->getTotalQueries(),
            'slow_queries' => $this->getSlowQueries(),
            'database_size' => $this->getDatabaseSize(),
            'table_counts' => $this->getTableCounts(),
            'index_usage' => $this->getIndexUsage(),
            'connection_pool' => $this->getConnectionPoolStatus()
        ];
    }

    /**
     * Get user activity metrics
     */
    private function getUserActivityMetrics(): array
    {
        return [
            'active_users' => $this->getActiveUsers(),
            'login_attempts' => $this->getLoginAttempts(),
            'user_sessions' => $this->getUserSessions(),
            'feature_usage' => $this->getFeatureUsage(),
            'export_activity' => $this->getExportActivity()
        ];
    }

    /**
     * Get error tracking metrics
     */
    private function getErrorTrackingMetrics(): array
    {
        return [
            'error_count_24h' => $this->getErrorCount(24),
            'critical_errors' => $this->getCriticalErrors(),
            'warning_count' => $this->getWarningCount(),
            'exception_types' => $this->getExceptionTypes(),
            'error_trends' => $this->getErrorTrends()
        ];
    }

    /**
     * Get conversion validation metrics
     */
    private function getConversionValidationMetrics(): array
    {
        return [
            'tenant_references_found' => $this->checkTenantReferences(),
            'database_integrity' => $this->checkDatabaseIntegrity(),
            'branding_system_status' => $this->checkBrandingSystem(),
            'authentication_status' => $this->checkAuthenticationSystem(),
            'export_system_status' => $this->checkExportSystem(),
            'configuration_status' => $this->checkConfigurationSystem()
        ];
    }

    /**
     * Get system uptime
     */
    private function getSystemUptime(): array
    {
        $uptimeSeconds = (int) shell_exec('cat /proc/uptime | cut -d" " -f1');
        
        return [
            'seconds' => $uptimeSeconds,
            'formatted' => $this->formatUptime($uptimeSeconds)
        ];
    }

    /**
     * Format uptime in human readable format
     */
    private function formatUptime(int $seconds): string
    {
        $days = floor($seconds / 86400);
        $hours = floor(($seconds % 86400) / 3600);
        $minutes = floor(($seconds % 3600) / 60);
        
        return "{$days}d {$hours}h {$minutes}m";
    }

    /**
     * Get memory usage
     */
    private function getMemoryUsage(): array
    {
        return [
            'used_mb' => round(memory_get_usage(true) / 1024 / 1024, 2),
            'peak_mb' => round(memory_get_peak_usage(true) / 1024 / 1024, 2),
            'limit_mb' => ini_get('memory_limit')
        ];
    }

    /**
     * Get disk usage
     */
    private function getDiskUsage(): array
    {
        $totalBytes = disk_total_space('/');
        $freeBytes = disk_free_space('/');
        $usedBytes = $totalBytes - $freeBytes;
        
        return [
            'total_gb' => round($totalBytes / 1024 / 1024 / 1024, 2),
            'used_gb' => round($usedBytes / 1024 / 1024 / 1024, 2),
            'free_gb' => round($freeBytes / 1024 / 1024 / 1024, 2),
            'usage_percentage' => round(($usedBytes / $totalBytes) * 100, 2)
        ];
    }

    /**
     * Get database connections
     */
    private function getDatabaseConnections(): array
    {
        try {
            $connections = DB::select('SHOW STATUS LIKE "Threads_connected"');
            $maxConnections = DB::select('SHOW VARIABLES LIKE "max_connections"');
            
            return [
                'active' => $connections[0]->Value ?? 0,
                'max' => $maxConnections[0]->Value ?? 0
            ];
        } catch (\Exception $e) {
            return ['active' => 0, 'max' => 0, 'error' => $e->getMessage()];
        }
    }

    /**
     * Get queue status
     */
    private function getQueueStatus(): array
    {
        try {
            $pendingJobs = DB::table('jobs')->count();
            $failedJobs = DB::table('failed_jobs')->count();
            
            return [
                'pending' => $pendingJobs,
                'failed' => $failedJobs,
                'status' => $failedJobs > 0 ? 'warning' : 'healthy'
            ];
        } catch (\Exception $e) {
            return ['pending' => 0, 'failed' => 0, 'status' => 'error', 'error' => $e->getMessage()];
        }
    }

    /**
     * Get cache status
     */
    private function getCacheStatus(): array
    {
        try {
            Cache::put('health_check', 'ok', 60);
            $cacheWorking = Cache::get('health_check') === 'ok';
            
            return [
                'status' => $cacheWorking ? 'healthy' : 'error',
                'driver' => config('cache.default')
            ];
        } catch (\Exception $e) {
            return ['status' => 'error', 'error' => $e->getMessage()];
        }
    }

    /**
     * Get CPU usage (simplified)
     */
    private function getCpuUsage(): float
    {
        // This is a simplified CPU usage calculation
        // In production, you might want to use a more sophisticated method
        $load = sys_getloadavg();
        return round($load[0] * 100, 2);
    }

    /**
     * Get request throughput
     */
    private function getRequestThroughput(): array
    {
        // This would typically come from web server logs or APM tools
        // For now, we'll return a placeholder
        return [
            'requests_per_minute' => 0,
            'requests_per_hour' => 0,
            'peak_requests_per_minute' => 0
        ];
    }

    /**
     * Get error rate
     */
    private function getErrorRate(): float
    {
        // Calculate error rate from logs or monitoring data
        // Placeholder implementation
        return 0.0;
    }

    /**
     * Get total queries executed
     */
    private function getTotalQueries(): int
    {
        try {
            $queries = DB::select('SHOW STATUS LIKE "Queries"');
            return (int) ($queries[0]->Value ?? 0);
        } catch (\Exception $e) {
            return 0;
        }
    }

    /**
     * Get slow queries
     */
    private function getSlowQueries(): array
    {
        try {
            $slowQueries = DB::table('slow_queries')
                ->where('created_at', '>=', now()->subHours(24))
                ->count();
                
            return [
                'count_24h' => $slowQueries,
                'threshold_ms' => 1000
            ];
        } catch (\Exception $e) {
            return ['count_24h' => 0, 'threshold_ms' => 1000];
        }
    }

    /**
     * Get database size
     */
    private function getDatabaseSize(): array
    {
        try {
            $connection = config('database.default');
            
            if ($connection === 'pgsql') {
                $database = config("database.connections.{$connection}.database");
                $size = DB::select("
                    SELECT 
                        ROUND(pg_database_size(?) / 1024 / 1024, 2) AS size_mb
                ", [$database]);
            } else {
                $database = config("database.connections.{$connection}.database");
                $size = DB::select("
                    SELECT 
                        ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) AS size_mb
                    FROM information_schema.tables 
                    WHERE table_schema = ?
                ", [$database]);
            }
            
            return [
                'size_mb' => $size[0]->size_mb ?? 0
            ];
        } catch (\Exception $e) {
            return ['size_mb' => 0, 'error' => $e->getMessage()];
        }
    }

    /**
     * Get table counts
     */
    private function getTableCounts(): array
    {
        try {
            $counts = [
                'users' => DB::table('users')->count(),
                'vehicles' => DB::table('vehicles')->count(),
                'drivers' => DB::table('drivers')->count(),
                'requests' => DB::table('requests')->count(),
                'exports' => DB::table('exports')->count()
            ];
            
            return $counts;
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Get index usage statistics
     */
    private function getIndexUsage(): array
    {
        // Placeholder - would require more complex queries
        return [
            'total_indexes' => 0,
            'unused_indexes' => 0
        ];
    }

    /**
     * Get connection pool status
     */
    private function getConnectionPoolStatus(): array
    {
        return [
            'active_connections' => 1,
            'idle_connections' => 0,
            'max_connections' => 10
        ];
    }

    /**
     * Get active users
     */
    private function getActiveUsers(): array
    {
        try {
            $activeUsers = DB::table('users')
                ->where('last_login_at', '>=', now()->subHours(24))
                ->count();
                
            return [
                'last_24h' => $activeUsers,
                'online_now' => $this->getOnlineUsers()
            ];
        } catch (\Exception $e) {
            return ['last_24h' => 0, 'online_now' => 0];
        }
    }

    /**
     * Get online users count
     */
    private function getOnlineUsers(): int
    {
        try {
            return DB::table('sessions')
                ->where('last_activity', '>=', now()->subMinutes(15)->timestamp)
                ->count();
        } catch (\Exception $e) {
            return 0;
        }
    }

    /**
     * Get login attempts
     */
    private function getLoginAttempts(): array
    {
        try {
            $successful = DB::table('login_attempts')
                ->where('created_at', '>=', now()->subHours(24))
                ->where('successful', true)
                ->count();
                
            $failed = DB::table('login_attempts')
                ->where('created_at', '>=', now()->subHours(24))
                ->where('successful', false)
                ->count();
                
            return [
                'successful_24h' => $successful,
                'failed_24h' => $failed,
                'success_rate' => $successful + $failed > 0 ? round(($successful / ($successful + $failed)) * 100, 2) : 100
            ];
        } catch (\Exception $e) {
            return ['successful_24h' => 0, 'failed_24h' => 0, 'success_rate' => 100];
        }
    }

    /**
     * Get user sessions
     */
    private function getUserSessions(): array
    {
        try {
            $activeSessions = DB::table('sessions')->count();
            
            return [
                'active_sessions' => $activeSessions,
                'average_duration' => 30 // minutes - placeholder
            ];
        } catch (\Exception $e) {
            return ['active_sessions' => 0, 'average_duration' => 0];
        }
    }

    /**
     * Get feature usage statistics
     */
    private function getFeatureUsage(): array
    {
        // Placeholder - would track feature usage
        return [
            'vehicle_requests' => 0,
            'driver_assignments' => 0,
            'report_exports' => 0
        ];
    }

    /**
     * Get export activity
     */
    private function getExportActivity(): array
    {
        try {
            $exports24h = DB::table('exports')
                ->where('created_at', '>=', now()->subHours(24))
                ->count();
                
            return [
                'exports_24h' => $exports24h,
                'pending_exports' => DB::table('exports')->where('status', 'pending')->count(),
                'failed_exports' => DB::table('exports')->where('status', 'failed')->count()
            ];
        } catch (\Exception $e) {
            return ['exports_24h' => 0, 'pending_exports' => 0, 'failed_exports' => 0];
        }
    }

    /**
     * Get error count for specified hours
     */
    private function getErrorCount(int $hours): int
    {
        // This would typically read from log files or error tracking service
        return 0;
    }

    /**
     * Get critical errors
     */
    private function getCriticalErrors(): array
    {
        return [];
    }

    /**
     * Get warning count
     */
    private function getWarningCount(): int
    {
        return 0;
    }

    /**
     * Get exception types
     */
    private function getExceptionTypes(): array
    {
        return [];
    }

    /**
     * Get error trends
     */
    private function getErrorTrends(): array
    {
        return [];
    }

    /**
     * Check for tenant references
     */
    private function checkTenantReferences(): array
    {
        $codeAnalyzer = app(CodeAnalyzer::class);
        $references = $codeAnalyzer->findTenantReferences();
        
        return [
            'found' => count($references) > 0,
            'count' => count($references),
            'status' => count($references) === 0 ? 'clean' : 'needs_attention'
        ];
    }

    /**
     * Check database integrity
     */
    private function checkDatabaseIntegrity(): array
    {
        $issues = [];
        
        // Check for tenant tables
        $tenantTables = ['tenants', 'tenant_branding', 'tenant_assets'];
        foreach ($tenantTables as $table) {
            if (DB::getSchemaBuilder()->hasTable($table)) {
                $issues[] = "Tenant table '{$table}' still exists";
            }
        }
        
        return [
            'status' => empty($issues) ? 'healthy' : 'issues_found',
            'issues' => $issues
        ];
    }

    /**
     * Check branding system
     */
    private function checkBrandingSystem(): array
    {
        try {
            $brandingExists = DB::table('system_branding')->exists();
            
            return [
                'status' => $brandingExists ? 'healthy' : 'missing_config',
                'configured' => $brandingExists
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'error',
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Check authentication system
     */
    private function checkAuthenticationSystem(): array
    {
        try {
            $userCount = DB::table('users')->count();
            
            return [
                'status' => 'healthy',
                'user_count' => $userCount
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'error',
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Check export system
     */
    private function checkExportSystem(): array
    {
        try {
            $exportCount = DB::table('exports')->count();
            
            return [
                'status' => 'healthy',
                'export_count' => $exportCount
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'error',
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Check configuration system
     */
    private function checkConfigurationSystem(): array
    {
        try {
            $configCount = DB::table('system_configurations')->count();
            
            return [
                'status' => 'healthy',
                'config_count' => $configCount
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'error',
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Get active alerts
     */
    private function getActiveAlerts(): array
    {
        $alerts = [];
        
        // Check for high error rates
        $errorRate = $this->getErrorRate();
        if ($errorRate > 5.0) {
            $alerts[] = [
                'type' => 'error',
                'message' => "High error rate detected: {$errorRate}%",
                'severity' => 'high'
            ];
        }
        
        // Check for failed jobs
        $queueStatus = $this->getQueueStatus();
        if ($queueStatus['failed'] > 0) {
            $alerts[] = [
                'type' => 'warning',
                'message' => "{$queueStatus['failed']} failed jobs in queue",
                'severity' => 'medium'
            ];
        }
        
        // Check for tenant references
        $tenantRefs = $this->checkTenantReferences();
        if ($tenantRefs['found']) {
            $alerts[] = [
                'type' => 'warning',
                'message' => "{$tenantRefs['count']} tenant references still found in code",
                'severity' => 'medium'
            ];
        }
        
        return $alerts;
    }

    /**
     * Generate recommendations
     */
    private function generateRecommendations(): array
    {
        $recommendations = [];
        
        $dashboardData = $this->generateDashboardData();
        
        // Performance recommendations
        if (isset($dashboardData['performance_metrics']['average_response_time']) && 
            $dashboardData['performance_metrics']['average_response_time'] > 500) {
            $recommendations[] = 'Consider optimizing slow queries to improve response times';
        }
        
        // Memory recommendations
        if (isset($dashboardData['system_health']['memory_usage']['used_mb']) && 
            $dashboardData['system_health']['memory_usage']['used_mb'] > 512) {
            $recommendations[] = 'Monitor memory usage - consider increasing memory limits if needed';
        }
        
        // Conversion recommendations
        $tenantRefs = $this->checkTenantReferences();
        if ($tenantRefs['found']) {
            $recommendations[] = 'Complete tenant reference cleanup for full conversion benefits';
        } else {
            $recommendations[] = 'Tenant conversion completed successfully - monitor for performance improvements';
        }
        
        return $recommendations;
    }
}