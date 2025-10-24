<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class CacheManagementService
{
    // Cache TTL constants (in seconds)
    const CACHE_TTL_SHORT = 300;      // 5 minutes - real-time data
    const CACHE_TTL_MEDIUM = 900;     // 15 minutes - analytics data
    const CACHE_TTL_LONG = 3600;      // 1 hour - static data
    const CACHE_TTL_EXTENDED = 86400; // 24 hours - rarely changing data

    // Cache tags for organized invalidation
    const TAG_ANALYTICS = 'analytics';
    const TAG_VEHICLES = 'vehicles';
    const TAG_DRIVERS = 'drivers';
    const TAG_BUDGETS = 'budgets';
    const TAG_ASSIGNMENTS = 'assignments';
    const TAG_REQUESTS = 'requests';
    const TAG_DASHBOARD = 'dashboard';
    const TAG_REPORTS = 'reports';

    private array $cacheMetrics = [];

    /**
     * Get cache configuration and status
     */
    public function getCacheStatus(): array
    {
        try {
            $defaultStore = config('cache.default');
            $redisConnection = $this->testRedisConnection();
            
            return [
                'default_store' => $defaultStore,
                'redis_available' => $redisConnection['available'],
                'redis_info' => $redisConnection['info'],
                'cache_stores' => array_keys(config('cache.stores')),
                'memory_usage' => $this->getMemoryUsage(),
                'cache_metrics' => $this->getCacheMetrics(),
                'status' => $redisConnection['available'] ? 'healthy' : 'degraded',
            ];
        } catch (\Exception $e) {
            Log::error('Cache status check failed: ' . $e->getMessage());
            return [
                'status' => 'error',
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Test Redis connection
     */
    private function testRedisConnection(): array
    {
        try {
            $redis = Redis::connection();
            $info = $redis->info();
            
            return [
                'available' => true,
                'info' => [
                    'version' => $info['redis_version'] ?? 'unknown',
                    'memory_used' => $info['used_memory_human'] ?? 'unknown',
                    'connected_clients' => $info['connected_clients'] ?? 0,
                    'total_commands_processed' => $info['total_commands_processed'] ?? 0,
                    'keyspace_hits' => $info['keyspace_hits'] ?? 0,
                    'keyspace_misses' => $info['keyspace_misses'] ?? 0,
                ],
            ];
        } catch (\Exception $e) {
            return [
                'available' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Get memory usage information
     */
    private function getMemoryUsage(): array
    {
        try {
            $redis = Redis::connection();
            $info = $redis->info('memory');
            
            return [
                'used_memory' => $info['used_memory'] ?? 0,
                'used_memory_human' => $info['used_memory_human'] ?? '0B',
                'used_memory_peak' => $info['used_memory_peak'] ?? 0,
                'used_memory_peak_human' => $info['used_memory_peak_human'] ?? '0B',
                'memory_fragmentation_ratio' => $info['mem_fragmentation_ratio'] ?? 0,
            ];
        } catch (\Exception $e) {
            return ['error' => $e->getMessage()];
        }
    }

    /**
     * Get cache metrics (hit/miss ratios)
     */
    public function getCacheMetrics(): array
    {
        try {
            $redis = Redis::connection();
            $info = $redis->info('stats');
            
            $hits = $info['keyspace_hits'] ?? 0;
            $misses = $info['keyspace_misses'] ?? 0;
            $total = $hits + $misses;
            
            return [
                'hits' => $hits,
                'misses' => $misses,
                'total_requests' => $total,
                'hit_ratio' => $total > 0 ? round(($hits / $total) * 100, 2) : 0,
                'miss_ratio' => $total > 0 ? round(($misses / $total) * 100, 2) : 0,
            ];
        } catch (\Exception $e) {
            return ['error' => $e->getMessage()];
        }
    }

    /**
     * Cache data with tags for organized invalidation
     */
    public function cacheWithTags(string $key, $data, array $tags, int $ttl = self::CACHE_TTL_MEDIUM): bool
    {
        try {
            if (config('cache.default') === 'redis') {
                // Use Redis with tags
                Cache::tags($tags)->put($key, $data, $ttl);
            } else {
                // Fallback to regular cache without tags
                Cache::put($key, $data, $ttl);
            }
            
            $this->recordCacheOperation('set', $key, $tags);
            return true;
        } catch (\Exception $e) {
            Log::error("Cache set failed for key {$key}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get cached data with tags
     */
    public function getCachedData(string $key, array $tags = []): mixed
    {
        try {
            if (config('cache.default') === 'redis' && !empty($tags)) {
                $data = Cache::tags($tags)->get($key);
            } else {
                $data = Cache::get($key);
            }
            
            $this->recordCacheOperation($data !== null ? 'hit' : 'miss', $key, $tags);
            return $data;
        } catch (\Exception $e) {
            Log::error("Cache get failed for key {$key}: " . $e->getMessage());
            $this->recordCacheOperation('error', $key, $tags);
            return null;
        }
    }

    /**
     * Remember data with tags
     */
    public function rememberWithTags(string $key, callable $callback, array $tags, int $ttl = self::CACHE_TTL_MEDIUM): mixed
    {
        try {
            if (config('cache.default') === 'redis') {
                return Cache::tags($tags)->remember($key, $ttl, $callback);
            } else {
                return Cache::remember($key, $ttl, $callback);
            }
        } catch (\Exception $e) {
            Log::error("Cache remember failed for key {$key}: " . $e->getMessage());
            return $callback();
        }
    }

    /**
     * Invalidate cache by tags
     */
    public function invalidateByTags(array $tags): bool
    {
        try {
            if (config('cache.default') === 'redis') {
                Cache::tags($tags)->flush();
                Log::info('Cache invalidated for tags: ' . implode(', ', $tags));
            } else {
                // For non-Redis stores, we need to track keys manually
                $this->invalidateByPattern($tags);
            }
            
            $this->recordCacheOperation('invalidate', 'tags:' . implode(',', $tags), $tags);
            return true;
        } catch (\Exception $e) {
            Log::error('Cache invalidation failed for tags ' . implode(', ', $tags) . ': ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Invalidate cache by pattern (fallback for non-Redis stores)
     */
    private function invalidateByPattern(array $tags): void
    {
        foreach ($tags as $tag) {
            $pattern = "*{$tag}*";
            $keys = $this->getKeysByPattern($pattern);
            foreach ($keys as $key) {
                Cache::forget($key);
            }
        }
    }

    /**
     * Get cache keys by pattern
     */
    private function getKeysByPattern(string $pattern): array
    {
        try {
            if (config('cache.default') === 'redis') {
                $redis = Redis::connection();
                return $redis->keys($pattern);
            }
            return [];
        } catch (\Exception $e) {
            Log::error("Failed to get keys by pattern {$pattern}: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Warm up critical cache data
     */
    public function warmUpCache(): array
    {
        $results = [];
        $startTime = microtime(true);

        try {
            // Warm up dashboard data
            $this->warmUpDashboardCache();
            $results[] = 'Dashboard cache warmed';

            // Warm up analytics data
            $this->warmUpAnalyticsCache();
            $results[] = 'Analytics cache warmed';

            // Warm up vehicle data
            $this->warmUpVehicleCache();
            $results[] = 'Vehicle cache warmed';

            // Warm up budget data
            $this->warmUpBudgetCache();
            $results[] = 'Budget cache warmed';

            // Warm up driver data
            $this->warmUpDriverCache();
            $results[] = 'Driver cache warmed';

            $executionTime = round((microtime(true) - $startTime) * 1000, 2);

            return [
                'success' => true,
                'results' => $results,
                'execution_time_ms' => $executionTime,
                'timestamp' => now()->toISOString(),
            ];
        } catch (\Exception $e) {
            Log::error('Cache warming failed: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'results' => $results,
                'timestamp' => now()->toISOString(),
            ];
        }
    }

    /**
     * Warm up dashboard cache
     */
    private function warmUpDashboardCache(): void
    {
        // Cache current stats
        $this->cacheWithTags('dashboard_current_stats', [
            'active_assignments' => DB::table('assignments')->where('status', 'active')->count(),
            'pending_requests' => DB::table('requests')->where('status', 'pending')->count(),
            'available_vehicles' => DB::table('vehicles')->where('asset_condition', 'SERVICEABLE')->count(),
            'total_drivers' => DB::table('drivers')->count(),
        ], [self::TAG_DASHBOARD], self::CACHE_TTL_SHORT);

        // Cache today's stats
        $today = Carbon::today();
        $this->cacheWithTags('dashboard_today_stats', [
            'new_requests' => DB::table('requests')->whereDate('created_at', $today)->count(),
            'completed_assignments' => DB::table('assignments')
                ->whereDate('updated_at', $today)
                ->where('status', 'completed')
                ->count(),
        ], [self::TAG_DASHBOARD], self::CACHE_TTL_SHORT);
    }

    /**
     * Warm up analytics cache
     */
    private function warmUpAnalyticsCache(): void
    {
        // Cache fleet utilization data
        $utilizationData = DB::table('assignments')
            ->select(DB::raw('DATE(start_date) as date'), DB::raw('COUNT(DISTINCT vehicle_id) as vehicles_used'))
            ->where('start_date', '>=', now()->subDays(30))
            ->groupBy(DB::raw('DATE(start_date)'))
            ->get();

        $this->cacheWithTags('fleet_utilization_30d', $utilizationData, [self::TAG_ANALYTICS], self::CACHE_TTL_MEDIUM);

        // Cache cost analysis data
        $costData = DB::table('vehicles')
            ->select('make_model', DB::raw('COUNT(*) as count'), DB::raw('SUM(amount) as total_cost'))
            ->groupBy('make_model')
            ->get();

        $this->cacheWithTags('cost_analysis_by_type', $costData, [self::TAG_ANALYTICS, self::TAG_VEHICLES], self::CACHE_TTL_MEDIUM);
    }

    /**
     * Warm up vehicle cache
     */
    private function warmUpVehicleCache(): void
    {
        // Cache vehicle counts by condition
        $vehicleStats = DB::table('vehicles')
            ->select('asset_condition', DB::raw('COUNT(*) as count'))
            ->groupBy('asset_condition')
            ->get();

        $this->cacheWithTags('vehicle_stats_by_condition', $vehicleStats, [self::TAG_VEHICLES], self::CACHE_TTL_LONG);

        // Cache total serviceable vehicles
        $serviceableCount = DB::table('vehicles')->where('asset_condition', 'SERVICEABLE')->count();
        $this->cacheWithTags('total_serviceable_vehicles', $serviceableCount, [self::TAG_VEHICLES], self::CACHE_TTL_LONG);
    }

    /**
     * Warm up budget cache
     */
    private function warmUpBudgetCache(): void
    {
        // Cache current fiscal year budgets
        $currentYear = now()->year;
        $budgets = DB::table('budgets')
            ->where('fiscal_year', $currentYear)
            ->where('status', 'active')
            ->get();

        $this->cacheWithTags("budgets_fy_{$currentYear}", $budgets, [self::TAG_BUDGETS], self::CACHE_TTL_MEDIUM);

        // Cache budget summary
        if ($budgets->isNotEmpty()) {
            $budgetSummary = [
                'total_allocated' => $budgets->sum('total_amount'),
                'active_budgets' => $budgets->count(),
            ];
            $this->cacheWithTags('budget_summary_current', $budgetSummary, [self::TAG_BUDGETS], self::CACHE_TTL_MEDIUM);
        }
    }

    /**
     * Warm up driver cache
     */
    private function warmUpDriverCache(): void
    {
        // Cache driver statistics
        $driverStats = DB::table('drivers')
            ->select('employment_type', DB::raw('COUNT(*) as count'))
            ->groupBy('employment_type')
            ->get();

        $this->cacheWithTags('driver_stats_by_employment', $driverStats, [self::TAG_DRIVERS], self::CACHE_TTL_LONG);

        // Cache drivers with expiring licenses
        $expiringLicenses = DB::table('drivers')
            ->where('license_expiry', '<=', now()->addDays(30))
            ->count();

        $this->cacheWithTags('drivers_expiring_licenses_30d', $expiringLicenses, [self::TAG_DRIVERS], self::CACHE_TTL_MEDIUM);
    }

    /**
     * Clear all cache
     */
    public function clearAllCache(): array
    {
        try {
            $startTime = microtime(true);
            
            if (config('cache.default') === 'redis') {
                Redis::connection()->flushdb();
            } else {
                Cache::flush();
            }
            
            $executionTime = round((microtime(true) - $startTime) * 1000, 2);
            
            Log::info('All cache cleared');
            
            return [
                'success' => true,
                'message' => 'All cache cleared successfully',
                'execution_time_ms' => $executionTime,
                'timestamp' => now()->toISOString(),
            ];
        } catch (\Exception $e) {
            Log::error('Cache clear failed: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'timestamp' => now()->toISOString(),
            ];
        }
    }

    /**
     * Get cache size and key information
     */
    public function getCacheInfo(): array
    {
        try {
            if (config('cache.default') !== 'redis') {
                return ['error' => 'Cache info only available for Redis'];
            }

            $redis = Redis::connection();
            $info = $redis->info();
            $dbSize = $redis->dbsize();
            
            // Get sample keys by pattern
            $sampleKeys = [];
            $patterns = [
                'dashboard_*',
                'fleet_*',
                'budget_*',
                'vehicle_*',
                'driver_*',
                'analytics_*',
            ];

            foreach ($patterns as $pattern) {
                $keys = $redis->keys($pattern);
                $sampleKeys[$pattern] = array_slice($keys, 0, 5); // Get first 5 keys
            }

            return [
                'total_keys' => $dbSize,
                'memory_usage' => [
                    'used' => $info['used_memory_human'] ?? '0B',
                    'peak' => $info['used_memory_peak_human'] ?? '0B',
                ],
                'sample_keys' => $sampleKeys,
                'key_patterns' => array_keys($sampleKeys),
            ];
        } catch (\Exception $e) {
            return ['error' => $e->getMessage()];
        }
    }

    /**
     * Record cache operation for metrics
     */
    private function recordCacheOperation(string $operation, string $key, array $tags = []): void
    {
        $this->cacheMetrics[] = [
            'operation' => $operation,
            'key' => $key,
            'tags' => $tags,
            'timestamp' => microtime(true),
        ];

        // Keep only last 1000 operations in memory
        if (count($this->cacheMetrics) > 1000) {
            $this->cacheMetrics = array_slice($this->cacheMetrics, -1000);
        }
    }

    /**
     * Get recent cache operations
     */
    public function getRecentOperations(int $limit = 50): array
    {
        return array_slice($this->cacheMetrics, -$limit);
    }

    /**
     * Optimize cache performance
     */
    public function optimizeCache(): array
    {
        $results = [];
        
        try {
            // Clear expired keys (Redis handles this automatically, but we can force it)
            if (config('cache.default') === 'redis') {
                $redis = Redis::connection();
                
                // Get memory info before optimization
                $beforeInfo = $redis->info('memory');
                $beforeMemory = $beforeInfo['used_memory'] ?? 0;
                
                // Force garbage collection
                $redis->eval('return redis.call("MEMORY", "PURGE")', 0);
                
                // Get memory info after optimization
                $afterInfo = $redis->info('memory');
                $afterMemory = $afterInfo['used_memory'] ?? 0;
                
                $memorySaved = $beforeMemory - $afterMemory;
                
                $results[] = "Memory optimization completed";
                $results[] = "Memory saved: " . $this->formatBytes($memorySaved);
            }
            
            // Clean up old cache metrics
            $this->cacheMetrics = array_slice($this->cacheMetrics, -500);
            $results[] = "Cache metrics cleaned up";
            
            return [
                'success' => true,
                'results' => $results,
                'timestamp' => now()->toISOString(),
            ];
        } catch (\Exception $e) {
            Log::error('Cache optimization failed: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'results' => $results,
                'timestamp' => now()->toISOString(),
            ];
        }
    }

    /**
     * Format bytes to human readable format
     */
    private function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        
        $bytes /= pow(1024, $pow);
        
        return round($bytes, 2) . ' ' . $units[$pow];
    }

    /**
     * Event-driven cache invalidation
     */
    public function invalidateOnEvent(string $event, array $data = []): void
    {
        $tagsToInvalidate = [];

        switch ($event) {
            case 'vehicle.created':
            case 'vehicle.updated':
            case 'vehicle.deleted':
                $tagsToInvalidate = [self::TAG_VEHICLES, self::TAG_ANALYTICS, self::TAG_DASHBOARD];
                break;

            case 'assignment.created':
            case 'assignment.updated':
            case 'assignment.completed':
                $tagsToInvalidate = [self::TAG_ASSIGNMENTS, self::TAG_ANALYTICS, self::TAG_DASHBOARD];
                break;

            case 'budget.created':
            case 'budget.updated':
            case 'budget.transaction.created':
                $tagsToInvalidate = [self::TAG_BUDGETS, self::TAG_ANALYTICS];
                break;

            case 'driver.created':
            case 'driver.updated':
            case 'driver.license.updated':
                $tagsToInvalidate = [self::TAG_DRIVERS, self::TAG_ANALYTICS];
                break;

            case 'request.created':
            case 'request.approved':
            case 'request.rejected':
                $tagsToInvalidate = [self::TAG_REQUESTS, self::TAG_DASHBOARD];
                break;
        }

        if (!empty($tagsToInvalidate)) {
            $this->invalidateByTags($tagsToInvalidate);
            Log::info("Cache invalidated for event: {$event}", ['tags' => $tagsToInvalidate]);
        }
    }
}