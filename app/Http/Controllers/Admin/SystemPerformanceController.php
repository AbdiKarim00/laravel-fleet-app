<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Carbon\Carbon;
use App\Services\SlowQueryMonitorService;
use App\Services\PerformanceMetricsService;

class SystemPerformanceController extends Controller
{
    /**
     * Display the system performance dashboard
     */
    /**
     * Display the system performance dashboard
     */
    public function index()
    {
        $performanceMetrics = $this->getPerformanceMetrics();
        $databaseMetrics = $this->getDatabaseMetrics();
        $cacheMetrics = $this->getCacheMetrics();
        $systemResources = $this->getSystemResources();
        $historicalData = $this->getHistoricalPerformanceData();
        $slowQueries = $this->getSlowQueries();

        return Inertia::render('Admin/System/Performance/Index', [
            'performanceMetrics' => $performanceMetrics,
            'databaseMetrics' => $databaseMetrics,
            'cacheMetrics' => $cacheMetrics,
            'systemResources' => $systemResources,
            'historicalData' => $historicalData,
            'slowQueries' => $slowQueries,
            'lastUpdated' => now()->toISOString(),
        ]);
    }

    /**
     * API Endpoint: Get performance metrics
     */
    public function getPerformanceMetricsApi()
    {
        return response()->json([
            'status' => 'success',
            'data' => array_merge(
                $this->getPerformanceMetrics(),
                $this->getDatabaseMetrics(),
                $this->getCacheMetrics()
            )
        ]);
    }

    /**
     * API Endpoint: Get system resources
     */
    public function getSystemResourcesApi()
    {
        return response()->json([
            'status' => 'success',
            'data' => $this->getSystemResources()
        ]);
    }

    /**
     * Get comprehensive performance metrics
     */
    private function getPerformanceMetrics(): array
    {
        $metrics = [];

        // Response time test
        $start = microtime(true);
        DB::select('SELECT 1');
        $dbResponseTime = (microtime(true) - $start) * 1000;

        // Cache response time
        $start = microtime(true);
        Cache::get('performance_test_' . time(), 'default');
        $cacheResponseTime = (microtime(true) - $start) * 1000;

        // Memory usage
        $memoryUsage = memory_get_usage(true);
        $memoryPeak = memory_get_peak_usage(true);
        $memoryLimit = $this->parseMemoryLimit(ini_get('memory_limit'));

        // PHP performance
        $metrics = [
            'response_times' => [
                'database' => round($dbResponseTime, 2),
                'cache' => round($cacheResponseTime, 2),
                'average_page_load' => $this->getAveragePageLoadTime(),
            ],
            'memory' => [
                'current_usage' => $this->formatBytes($memoryUsage),
                'peak_usage' => $this->formatBytes($memoryPeak),
                'limit' => $this->formatBytes($memoryLimit),
                'usage_percentage' => round(($memoryUsage / $memoryLimit) * 100, 2),
            ],
            'php' => [
                'version' => PHP_VERSION,
                'max_execution_time' => ini_get('max_execution_time') . 's',
                'opcache_enabled' => extension_loaded('opcache') && ini_get('opcache.enable'),
                'xdebug_enabled' => extension_loaded('xdebug'),
            ]
        ];

        return $metrics;
    }

    /**
     * Get database performance metrics
     */
    private function getDatabaseMetrics(): array
    {
        $metrics = [];

        try {
            // Connection info
            $connection = DB::connection();
            $metrics['connection'] = [
                'driver' => $connection->getDriverName(),
                'database' => $connection->getDatabaseName(),
                'version' => $this->getDatabaseVersion(),
            ];

            // Query performance
            $start = microtime(true);
            $userCount = DB::table('users')->count();
            $queryTime = (microtime(true) - $start) * 1000;

            $metrics['performance'] = [
                'simple_query_time' => round($queryTime, 2) . 'ms',
                'total_users' => $userCount,
                'active_connections' => $this->getActiveConnections(),
            ];

            // Table sizes
            $metrics['storage'] = $this->getTableSizes();

        } catch (\Exception $e) {
            $metrics['error'] = $e->getMessage();
        }

        return $metrics;
    }

    /**
     * Get cache performance metrics
     */
    private function getCacheMetrics(): array
    {
        $metrics = [];

        try {
            $cacheDriver = config('cache.default');
            $metrics['driver'] = $cacheDriver;

            // Test cache operations
            $testKey = 'performance_test_' . time();
            
            // Write test
            $start = microtime(true);
            Cache::put($testKey, 'test_value', 60);
            $writeTime = (microtime(true) - $start) * 1000;

            // Read test
            $start = microtime(true);
            $value = Cache::get($testKey);
            $readTime = (microtime(true) - $start) * 1000;

            // Delete test
            $start = microtime(true);
            Cache::forget($testKey);
            $deleteTime = (microtime(true) - $start) * 1000;

            $metrics['performance'] = [
                'write_time' => round($writeTime, 2) . 'ms',
                'read_time' => round($readTime, 2) . 'ms',
                'delete_time' => round($deleteTime, 2) . 'ms',
                'test_successful' => $value === 'test_value',
            ];

            // Cache statistics (if available)
            if ($cacheDriver === 'redis') {
                $metrics['stats'] = $this->getRedisStats();
            }

        } catch (\Exception $e) {
            $metrics['error'] = $e->getMessage();
        }

        return $metrics;
    }

    /**
     * Get system resource usage
     */
    private function getSystemResources(): array
    {
        $resources = [];

        // Disk usage
        try {
            $diskFree = disk_free_space(storage_path());
            $diskTotal = disk_total_space(storage_path());
            $diskUsed = $diskTotal - $diskFree;
            $diskUsagePercent = ($diskUsed / $diskTotal) * 100;

            $resources['disk'] = [
                'total' => $this->formatBytes($diskTotal),
                'used' => $this->formatBytes($diskUsed),
                'free' => $this->formatBytes($diskFree),
                'usage_percentage' => round($diskUsagePercent, 2),
            ];
        } catch (\Exception $e) {
            $resources['disk'] = ['error' => $e->getMessage()];
        }

        // Load average (Unix systems)
        if (function_exists('sys_getloadavg')) {
            $load = sys_getloadavg();
            $resources['load_average'] = [
                '1_minute' => round($load[0], 2),
                '5_minutes' => round($load[1], 2),
                '15_minutes' => round($load[2], 2),
            ];
        }

        return $resources;
    }

    /**
     * Get historical performance data for charts
     */
    private function getHistoricalPerformanceData(): array
    {
        $metricsService = new PerformanceMetricsService();
        
        try {
            // Get real historical data from performance metrics
            $historicalData = $metricsService->getHistoricalMetrics(24);
            
            // Transform data for frontend consumption
            $chartData = [];
            $hours = 24;
            
            for ($i = $hours - 1; $i >= 0; $i--) {
                $time = now()->subHours($i);
                $timestamp = $time->toISOString();
                
                $dataPoint = [
                    'timestamp' => $timestamp,
                    'response_time' => $this->getMetricValueForHour($historicalData, 'response_time', $time, 150),
                    'memory_usage' => $this->getMetricValueForHour($historicalData, 'memory_usage', $time, 45),
                    'cpu_usage' => $this->getMetricValueForHour($historicalData, 'cpu_usage', $time, 25),
                    'active_users' => $this->getMetricValueForHour($historicalData, 'active_users', $time, 0),
                    'disk_usage' => $this->getMetricValueForHour($historicalData, 'disk_usage', $time, 60),
                ];
                
                $chartData[] = $dataPoint;
            }
            
            return $chartData;
            
        } catch (\Exception $e) {
            // Fallback to estimated data if metrics service fails
            return $this->getFallbackHistoricalData();
        }
    }

    /**
     * Get metric value for specific hour from historical data
     */
    private function getMetricValueForHour(array $historicalData, string $metricType, Carbon $time, float $fallback): float
    {
        if (!isset($historicalData[$metricType])) {
            return $fallback;
        }
        
        $targetHour = $time->format('Y-m-d H:00:00');
        
        foreach ($historicalData[$metricType] as $dataPoint) {
            $dataHour = Carbon::parse($dataPoint['timestamp'])->format('Y-m-d H:00:00');
            if ($dataHour === $targetHour) {
                return $dataPoint['avg_value'];
            }
        }
        
        return $fallback;
    }

    /**
     * Fallback historical data when metrics service is unavailable
     */
    private function getFallbackHistoricalData(): array
    {
        $data = [];
        $now = Carbon::now();

        for ($i = 23; $i >= 0; $i--) {
            $time = $now->copy()->subHours($i);
            $hourStart = $time->copy()->startOfHour();
            $hourEnd = $time->copy()->endOfHour();
            
            // Get real metrics for this hour from user activities
            $avgResponseTime = \App\Models\UserActivity::whereBetween('created_at', [$hourStart, $hourEnd])
                ->whereNotNull('duration_ms')
                ->avg('duration_ms') ?: 150;
                
            $activeUsers = \App\Models\UserActivity::whereBetween('created_at', [$hourStart, $hourEnd])
                ->distinct('user_id')
                ->count() ?: 0;
            
            $data[] = [
                'timestamp' => $time->toISOString(),
                'response_time' => round($avgResponseTime, 2),
                'memory_usage' => $this->getMemoryUsageForHour($hourStart),
                'cpu_usage' => $this->getCpuUsageForHour($hourStart),
                'active_users' => $activeUsers,
            ];
        }

        return $data;
    }

    /**
     * Get slow queries from real monitoring data
     */
    private function getSlowQueries(): array
    {
        $slowQueryService = new SlowQueryMonitorService();
        
        try {
            $slowQueries = $slowQueryService->getSlowQueries(24);
            
            return array_map(function($query) {
                return [
                    'query' => $this->truncateQuery($query['query_sql']),
                    'execution_time' => round($query['avg_execution_time'], 2) . 's',
                    'max_execution_time' => round($query['max_execution_time'], 2) . 's',
                    'occurrence_count' => $query['occurrence_count'],
                    'query_hash' => $query['query_hash']
                ];
            }, $slowQueries);
            
        } catch (\Exception $e) {
            Log::error('Failed to get slow queries: ' . $e->getMessage());
            
            // Fallback to empty array if monitoring fails
            return [];
        }
    }

    /**
     * Get slow query statistics
     */
    public function getSlowQueryStats()
    {
        $slowQueryService = new SlowQueryMonitorService();
        
        try {
            return response()->json([
                'status' => 'success',
                'data' => $slowQueryService->getSlowQueryStats(24)
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to get slow query stats'
            ], 500);
        }
    }

    /**
     * Truncate long queries for display
     */
    private function truncateQuery(string $query, int $maxLength = 100): string
    {
        $query = preg_replace('/\s+/', ' ', trim($query));
        
        if (strlen($query) > $maxLength) {
            return substr($query, 0, $maxLength) . '...';
        }
        
        return $query;
    }

    /**
     * Helper methods
     */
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

    private function formatBytes($bytes, $precision = 2): string
    {
        $units = array('B', 'KB', 'MB', 'GB', 'TB');

        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }

        return round($bytes, $precision) . ' ' . $units[$i];
    }

    private function getDatabaseVersion(): string
    {
        try {
            $result = DB::select('SELECT version()');
            return $result[0]->version ?? 'Unknown';
        } catch (\Exception $e) {
            return 'Unknown';
        }
    }

    private function getActiveConnections(): int
    {
        try {
            // PostgreSQL
            if (DB::connection()->getDriverName() === 'pgsql') {
                $result = DB::select("SELECT count(*) as count FROM pg_stat_activity WHERE state = 'active'");
                return $result[0]->count ?? 0;
            }
            // MySQL
            elseif (DB::connection()->getDriverName() === 'mysql') {
                $result = DB::select('SHOW STATUS LIKE "Threads_connected"');
                return $result[0]->Value ?? 0;
            }
        } catch (\Exception $e) {
            return 0;
        }

        return 0;
    }

    private function getTableSizes(): array
    {
        try {
            if (DB::connection()->getDriverName() === 'pgsql') {
                $tables = DB::select("
                    SELECT 
                        schemaname,
                        tablename,
                        pg_size_pretty(pg_total_relation_size(schemaname||'.'||tablename)) as size,
                        pg_total_relation_size(schemaname||'.'||tablename) as size_bytes
                    FROM pg_tables 
                    WHERE schemaname = 'public' 
                    ORDER BY pg_total_relation_size(schemaname||'.'||tablename) DESC 
                    LIMIT 10
                ");

                return array_map(function($table) {
                    return [
                        'name' => $table->tablename,
                        'size' => $table->size,
                        'size_bytes' => $table->size_bytes,
                    ];
                }, $tables);
            }
        } catch (\Exception $e) {
            return [];
        }

        return [];
    }

    private function getRedisStats(): array
    {
        try {
            // This would require Redis connection
            return [
                'connected_clients' => 'N/A',
                'used_memory' => 'N/A',
                'keyspace_hits' => 'N/A',
                'keyspace_misses' => 'N/A',
            ];
        } catch (\Exception $e) {
            return [];
        }
    }

    private function getAveragePageLoadTime(): float
    {
        // Get real page load time from user activities
        $avgDuration = \App\Models\UserActivity::where('activity_type', 'page_view')
            ->where('created_at', '>=', now()->subDay())
            ->whereNotNull('duration_ms')
            ->avg('duration_ms');
        
        return $avgDuration ? round($avgDuration / 1000, 2) : 0.15; // Convert to seconds
    }

    /**
     * Get memory usage for specific hour (estimated)
     */
    private function getMemoryUsageForHour(Carbon $hour): float
    {
        // Since we don't have historical memory data, estimate based on activity
        $activityCount = \App\Models\UserActivity::whereBetween('created_at', [
            $hour->copy()->startOfHour(),
            $hour->copy()->endOfHour()
        ])->count();
        
        // Base memory usage + activity-based usage
        $baseUsage = 45; // Base system usage
        $activityUsage = min($activityCount * 0.5, 40); // Max 40% from activity
        
        return round($baseUsage + $activityUsage, 2);
    }

    /**
     * Get CPU usage for specific hour (estimated)
     */
    private function getCpuUsageForHour(Carbon $hour): float
    {
        // Estimate CPU usage based on system events and activities
        $systemEvents = \App\Models\SystemEvent::whereBetween('created_at', [
            $hour->copy()->startOfHour(),
            $hour->copy()->endOfHour()
        ])->count();
        
        $activities = \App\Models\UserActivity::whereBetween('created_at', [
            $hour->copy()->startOfHour(),
            $hour->copy()->endOfHour()
        ])->count();
        
        // Base CPU + event-based usage
        $baseCpu = 25; // Base system CPU
        $eventCpu = min(($systemEvents + $activities) * 0.3, 45); // Max 45% from events
        
        return round($baseCpu + $eventCpu, 2);
    }

    /**
     * API endpoint to get real-time metrics
     */
    public function realTimeMetrics()
    {
        $metricsService = new PerformanceMetricsService();
        
        try {
            $realtimeMetrics = $metricsService->getRealtimeMetrics();
            
            return response()->json([
                'status' => 'success',
                'timestamp' => now()->toISOString(),
                'metrics' => $realtimeMetrics
            ]);
        } catch (\Exception $e) {
            // Fallback to basic metrics
            return response()->json([
                'status' => 'success',
                'timestamp' => now()->toISOString(),
                'metrics' => [
                    'memory_usage' => [
                        'value' => round((memory_get_usage(true) / $this->parseMemoryLimit(ini_get('memory_limit'))) * 100, 2),
                        'unit' => '%',
                        'timestamp' => now()->toISOString()
                    ],
                    'response_time' => [
                        'value' => $this->measureResponseTime(),
                        'unit' => 'ms',
                        'timestamp' => now()->toISOString()
                    ],
                    'active_users' => [
                        'value' => $this->getActiveSessions(),
                        'unit' => 'count',
                        'timestamp' => now()->toISOString()
                    ]
                ]
            ]);
        }
    }

    /**
     * API endpoint to trigger metrics collection
     */
    public function collectMetrics()
    {
        $metricsService = new PerformanceMetricsService();
        
        try {
            $metricsService->recordCurrentMetrics();
            
            return response()->json([
                'status' => 'success',
                'message' => 'Metrics collected successfully',
                'timestamp' => now()->toISOString()
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to collect metrics: ' . $e->getMessage()
            ], 500);
        }
    }

    private function measureResponseTime(): float
    {
        $start = microtime(true);
        DB::select('SELECT 1');
        return round((microtime(true) - $start) * 1000, 2);
    }

    private function getActiveSessions(): int
    {
        try {
            return DB::table('user_sessions')
                ->where('last_activity', '>', Carbon::now()->subMinutes(30))
                ->count();
        } catch (\Exception $e) {
            return 0;
        }
    }
}