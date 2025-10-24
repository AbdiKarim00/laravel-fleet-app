<?php

namespace App\Services;

use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class VehicleMetricsService
{
    /**
     * Cache duration in seconds (5 minutes)
     */
    private const CACHE_DURATION = 300;

    /**
     * Cache key prefixes for consistent cache management
     */
    private const CACHE_PREFIX_METRICS = 'vehicle_metrics';
    private const CACHE_PREFIX_STATUS = 'vehicle_status_breakdown';
    private const CACHE_PREFIX_ASSIGNMENT = 'assignment_metrics';
    private const CACHE_PREFIX_CONDITION = 'condition_metrics';

    /**
     * Cache tags for tagged cache stores
     */
    private const CACHE_TAGS = ['vehicle_metrics', 'dashboard_data'];

    /**
     * Get comprehensive vehicle metrics with optional filters
     */
    public function getVehicleMetrics(array $filters = []): array
    {
        $cacheKey = $this->generateCacheKey(self::CACHE_PREFIX_METRICS, $filters);
        
        return $this->cacheRemember($cacheKey, function () use ($filters, $cacheKey) {
            $startTime = microtime(true);
            
            try {
                $query = $this->buildFilteredQuery($filters);
                $metrics = $this->calculateMetricsFromQuery($query);
                
                $calculationTime = round((microtime(true) - $startTime) * 1000, 2);
                
                // Validate metrics consistency
                if (!$this->validateMetricsConsistency($metrics)) {
                    Log::warning('Metrics consistency validation failed, attempting recalculation', [
                        'original_metrics' => $metrics,
                        'filters' => $filters
                    ]);
                    
                    // Attempt one recalculation
                    $query = $this->buildFilteredQuery($filters);
                    $metrics = $this->calculateMetricsFromQuery($query);
                }
                
                // Log calculation details for debugging
                Log::info('Vehicle metrics calculated', [
                    'total_vehicles' => $metrics['total'],
                    'breakdown' => [
                        'serviceable' => $metrics['serviceable'],
                        'unserviceable' => $metrics['unserviceable'],
                        'maintenance' => $metrics['maintenance'],
                        'marked_for_disposal' => $metrics['marked_for_disposal'],
                        'unknown' => $metrics['unknown']
                    ],
                    'filters' => $filters,
                    'cache_key' => $cacheKey,
                    'calculation_time_ms' => $calculationTime
                ]);
                
                return array_merge($metrics, [
                    'filters_applied' => $filters,
                    'last_updated' => now()->toISOString(),
                    'cache_key' => $cacheKey,
                    'calculation_time_ms' => $calculationTime
                ]);
                
            } catch (\Exception $e) {
                Log::error('Vehicle metrics calculation failed', [
                    'filters' => $filters,
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ]);
                
                // Return fallback values
                return $this->getFallbackMetrics($filters, $e->getMessage());
            }
        }, ['filters' => $filters]);
    }

    /**
     * Get vehicle status breakdown (legacy method for backward compatibility)
     */
    public function getVehicleStatusBreakdown(array $filters = []): array
    {
        return $this->getVehicleMetrics($filters);
    }

    /**
     * Build filtered query based on provided filters
     * Uses the standardized Vehicle model scopes for consistency
     */
    private function buildFilteredQuery(array $filters): Builder
    {
        return Vehicle::withFilters($filters);
    }

    /**
     * Calculate metrics from the given query
     * Uses the standardized Vehicle model scope for consistency
     */
    private function calculateMetricsFromQuery(Builder $query): array
    {
        return $query->getMetrics();
    }

    /**
     * Normalize condition counts to consistent field names
     * Uses the standardized Vehicle model method for consistency
     */
    private function normalizeConditionCounts(array $counts): array
    {
        return Vehicle::normalizeConditionCounts($counts);
    }

    /**
     * Generate consistent cache key for metrics
     */
    private function generateCacheKey(string $prefix, array $filters): string
    {
        // Sort filters to ensure consistent cache keys regardless of filter order
        ksort($filters);
        
        // Remove empty values to normalize cache keys
        $normalizedFilters = array_filter($filters, function($value) {
            return $value !== null && $value !== '' && $value !== [];
        });
        
        $filterString = empty($normalizedFilters) ? 'no_filters' : md5(serialize($normalizedFilters));
        return "{$prefix}_{$filterString}";
    }

    /**
     * Get all possible cache keys for invalidation
     */
    private function getAllCacheKeys(): array
    {
        return [
            // Base cache keys without filters
            self::CACHE_PREFIX_METRICS . '_no_filters',
            self::CACHE_PREFIX_STATUS . '_no_filters',
            self::CACHE_PREFIX_ASSIGNMENT . '_no_filters',
            
            // Legacy cache keys for backward compatibility
            'vehicle_metrics_no_filters',
            'vehicle_status_breakdown_no_filters',
            'assignment_metrics_no_filters',
        ];
    }

    /**
     * Execute cache operation with fallback handling
     */
    private function cacheRemember(string $cacheKey, callable $callback, array $context = [])
    {
        try {
            // Try to use tagged cache if available
            if (method_exists(cache()->getStore(), 'tags')) {
                return cache()->tags(self::CACHE_TAGS)->remember($cacheKey, self::CACHE_DURATION, $callback);
            }
            
            // Fallback to regular cache
            return cache()->remember($cacheKey, self::CACHE_DURATION, $callback);
            
        } catch (\Exception $e) {
            Log::warning('Cache operation failed, executing callback directly', [
                'cache_key' => $cacheKey,
                'error' => $e->getMessage(),
                'context' => $context
            ]);
            
            // Execute callback directly if cache fails
            return $callback();
        }
    }

    /**
     * Invalidate all vehicle metrics cache
     */
    public function invalidateMetricsCache(): void
    {
        try {
            $clearedKeys = [];
            
            // Clear cache tags if using tagged cache (Redis, Memcached)
            if (method_exists(cache()->getStore(), 'tags')) {
                cache()->tags(self::CACHE_TAGS)->flush();
                $clearedKeys[] = 'Tagged cache flushed: ' . implode(', ', self::CACHE_TAGS);
            }
            
            // Clear specific cache keys for non-tagged cache stores
            $specificKeys = $this->getAllCacheKeys();
            foreach ($specificKeys as $key) {
                try {
                    cache()->forget($key);
                    $clearedKeys[] = $key;
                } catch (\Exception $keyError) {
                    Log::warning('Failed to clear specific cache key', [
                        'key' => $key,
                        'error' => $keyError->getMessage()
                    ]);
                }
            }
            
            // Clear pattern-based cache keys if possible
            $this->clearPatternBasedCache();
            
            Log::info('Vehicle metrics cache invalidated', [
                'cleared_keys' => $clearedKeys,
                'cache_store' => get_class(cache()->getStore()),
                'supports_tags' => method_exists(cache()->getStore(), 'tags'),
                'timestamp' => now()->toISOString()
            ]);
            
        } catch (\Exception $e) {
            Log::error('Failed to invalidate vehicle metrics cache', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            // Attempt fallback cache clearing
            $this->fallbackCacheClear();
        }
    }

    /**
     * Clear pattern-based cache keys for stores that support it
     */
    private function clearPatternBasedCache(): void
    {
        try {
            $patterns = [
                self::CACHE_PREFIX_METRICS . '_*',
                self::CACHE_PREFIX_STATUS . '_*',
                self::CACHE_PREFIX_ASSIGNMENT . '_*',
                self::CACHE_PREFIX_CONDITION . '_*'
            ];
            
            // This would work with Redis
            if (config('cache.default') === 'redis') {
                $redis = app('redis')->connection();
                foreach ($patterns as $pattern) {
                    $keys = $redis->keys($pattern);
                    if (!empty($keys)) {
                        $redis->del($keys);
                    }
                }
            }
        } catch (\Exception $e) {
            Log::debug('Pattern-based cache clearing not available or failed', [
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Fallback cache clearing method
     */
    private function fallbackCacheClear(): void
    {
        try {
            // Last resort: clear all cache (only in development)
            if (config('app.env') === 'local') {
                cache()->flush();
                Log::warning('Performed full cache flush as fallback in development environment');
            }
        } catch (\Exception $e) {
            Log::error('Fallback cache clear also failed', [
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Get fallback metrics when calculation fails
     */
    private function getFallbackMetrics(array $filters, string $errorMessage = 'Calculation failed'): array
    {
        // Attempt to get basic count as fallback
        $fallbackTotal = 0;
        try {
            $fallbackTotal = Vehicle::withFilters($filters)->count();
        } catch (\Exception $e) {
            Log::error('Even fallback count calculation failed', [
                'error' => $e->getMessage(),
                'filters' => $filters
            ]);
        }

        return [
            'total' => $fallbackTotal,
            'serviceable' => 0,
            'unserviceable' => 0,
            'maintenance' => 0,
            'marked_for_disposal' => 0,
            'unknown' => $fallbackTotal, // Put all in unknown if we can't calculate breakdown
            'filters_applied' => $filters,
            'last_updated' => now()->toISOString(),
            'cache_key' => 'fallback',
            'calculation_time_ms' => 0,
            'error' => $errorMessage,
            'is_fallback' => true
        ];
    }

    /**
     * Validate metrics consistency
     */
    public function validateMetricsConsistency(array $metrics): bool
    {
        $calculatedTotal = $metrics['serviceable'] + $metrics['unserviceable'] + 
                          $metrics['marked_for_disposal'] + $metrics['unknown'];
        
        $isConsistent = $calculatedTotal === $metrics['total'];
        
        if (!$isConsistent) {
            Log::warning('Vehicle metrics consistency validation failed', [
                'calculated_total' => $calculatedTotal,
                'reported_total' => $metrics['total'],
                'breakdown' => [
                    'serviceable' => $metrics['serviceable'],
                    'unserviceable' => $metrics['unserviceable'],
                    'marked_for_disposal' => $metrics['marked_for_disposal'],
                    'unknown' => $metrics['unknown']
                ]
            ]);
        }
        
        return $isConsistent;
    }

    /**
     * Get metrics for specific vehicle conditions
     */
    public function getConditionMetrics(string $condition, array $filters = []): array
    {
        $filters['condition'] = $condition;
        $cacheKey = $this->generateCacheKey(self::CACHE_PREFIX_CONDITION, $filters);
        
        return $this->cacheRemember($cacheKey, function () use ($filters) {
            return $this->getVehicleMetrics($filters);
        }, ['condition' => $condition, 'filters' => $filters]);
    }

    /**
     * Get assignment-based metrics
     * Uses the standardized Vehicle model scope for consistency
     */
    public function getAssignmentMetrics(array $filters = []): array
    {
        $cacheKey = $this->generateCacheKey(self::CACHE_PREFIX_ASSIGNMENT, $filters);
        
        return $this->cacheRemember($cacheKey, function () use ($filters) {
            try {
                $query = $this->buildFilteredQuery($filters);
                $metrics = $query->getAssignmentMetrics();
                
                return array_merge($metrics, [
                    'filters_applied' => $filters,
                    'last_updated' => now()->toISOString()
                ]);
                
            } catch (\Exception $e) {
                Log::error('Assignment metrics calculation failed', [
                    'filters' => $filters,
                    'error' => $e->getMessage()
                ]);
                
                return [
                    'total' => 0,
                    'assigned' => 0,
                    'unassigned' => 0,
                    'assignment_rate' => 0,
                    'filters_applied' => $filters,
                    'last_updated' => now()->toISOString(),
                    'error' => 'Calculation failed',
                    'is_fallback' => true
                ];
            }
        }, ['filters' => $filters]);
    }

    /**
     * Warm up cache with commonly used metrics
     */
    public function warmUpCache(): void
    {
        try {
            Log::info('Starting vehicle metrics cache warmup');
            
            // Common filter combinations to pre-cache
            $commonFilters = [
                [], // No filters
                ['condition' => Vehicle::CONDITION_SERVICEABLE],
                ['condition' => Vehicle::CONDITION_UNSERVICEABLE],
                ['condition' => Vehicle::CONDITION_MARKED_FOR_DISPOSAL],
            ];
            
            foreach ($commonFilters as $filters) {
                $this->getVehicleMetrics($filters);
                $this->getAssignmentMetrics($filters);
            }
            
            Log::info('Vehicle metrics cache warmup completed');
            
        } catch (\Exception $e) {
            Log::error('Cache warmup failed', [
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Get cache statistics for monitoring
     */
    public function getCacheStatistics(): array
    {
        $stats = [
            'cache_store' => get_class(cache()->getStore()),
            'supports_tags' => method_exists(cache()->getStore(), 'tags'),
            'cache_keys_checked' => 0,
            'cache_hits' => 0,
            'cache_misses' => 0
        ];
        
        try {
            $testKeys = $this->getAllCacheKeys();
            $stats['cache_keys_checked'] = count($testKeys);
            
            foreach ($testKeys as $key) {
                if (cache()->has($key)) {
                    $stats['cache_hits']++;
                } else {
                    $stats['cache_misses']++;
                }
            }
            
        } catch (\Exception $e) {
            $stats['error'] = $e->getMessage();
        }
        
        return $stats;
    }
}