<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use App\Models\User;
use App\Models\SystemConfiguration;
use App\Models\SystemBranding;

class PerformanceMonitor
{
    private array $benchmarks = [];
    private array $baselines = [];
    
    /**
     * Run comprehensive performance benchmarks
     */
    public function runPerformanceBenchmarks(): array
    {
        $this->benchmarks = [];
        
        // Query performance benchmarks
        $this->benchmarkQueryPerformance();
        
        // Memory usage benchmarks
        $this->benchmarkMemoryUsage();
        
        // Application startup benchmarks
        $this->benchmarkApplicationStartup();
        
        // Database join analysis
        $this->analyzeDatabaseJoins();
        
        // Cache performance
        $this->benchmarkCachePerformance();
        
        return $this->benchmarks;
    }
    
    /**
     * Track performance improvements over time
     */
    public function trackPerformanceImprovements(): array
    {
        $currentBenchmarks = $this->runPerformanceBenchmarks();
        $previousBenchmarks = $this->loadPreviousBenchmarks();
        
        $improvements = [];
        
        foreach ($currentBenchmarks as $metric => $current) {
            if (isset($previousBenchmarks[$metric])) {
                $previous = $previousBenchmarks[$metric];
                $improvement = $this->calculateImprovement($previous, $current);
                
                $improvements[$metric] = [
                    'previous' => $previous,
                    'current' => $current,
                    'improvement_percentage' => $improvement,
                    'status' => $improvement > 0 ? 'improved' : ($improvement < -5 ? 'degraded' : 'stable')
                ];
            }
        }
        
        // Save current benchmarks for future comparison
        $this->saveBenchmarks($currentBenchmarks);
        
        return $improvements;
    }
    
    /**
     * Detect performance regressions
     */
    public function detectRegressions(): array
    {
        $improvements = $this->trackPerformanceImprovements();
        $regressions = [];
        
        foreach ($improvements as $metric => $data) {
            if ($data['status'] === 'degraded') {
                $regressions[$metric] = [
                    'metric' => $metric,
                    'degradation_percentage' => abs($data['improvement_percentage']),
                    'previous_value' => $data['previous'],
                    'current_value' => $data['current'],
                    'severity' => $this->calculateRegressionSeverity($data['improvement_percentage'])
                ];
            }
        }
        
        return $regressions;
    }
    
    /**
     * Benchmark query performance without tenant scoping
     */
    private function benchmarkQueryPerformance(): void
    {
        // User queries
        $this->benchmarks['user_count_query'] = $this->measureQueryTime(function() {
            return User::count();
        });
        
        $this->benchmarks['user_list_query'] = $this->measureQueryTime(function() {
            return User::limit(100)->get();
        });
        
        $this->benchmarks['user_with_role_query'] = $this->measureQueryTime(function() {
            return User::with('role')->limit(50)->get();
        });
        
        // Configuration queries
        $this->benchmarks['config_retrieval_query'] = $this->measureQueryTime(function() {
            return SystemConfiguration::all();
        });
        
        $this->benchmarks['config_search_query'] = $this->measureQueryTime(function() {
            return SystemConfiguration::where('key', 'like', 'email.%')->get();
        });
        
        // Branding queries
        $this->benchmarks['branding_retrieval_query'] = $this->measureQueryTime(function() {
            return SystemBranding::first();
        });
        
        // Complex queries that would have been tenant-scoped
        $this->benchmarks['complex_user_query'] = $this->measureQueryTime(function() {
            return User::with(['role'])
                ->where('is_active', true)
                ->orderBy('created_at', 'desc')
                ->limit(20)
                ->get();
        });
        
        // Aggregate queries
        $this->benchmarks['aggregate_query'] = $this->measureQueryTime(function() {
            return DB::table('users')
                ->select(DB::raw('COUNT(*) as total, is_active'))
                ->groupBy('is_active')
                ->get();
        });
    }
    
    /**
     * Benchmark memory usage
     */
    private function benchmarkMemoryUsage(): void
    {
        $initialMemory = memory_get_usage(true);
        
        // Test memory usage for user operations
        $users = User::limit(100)->get();
        $userMemory = memory_get_usage(true) - $initialMemory;
        $this->benchmarks['user_operations_memory'] = $userMemory;
        
        // Reset memory baseline
        unset($users);
        gc_collect_cycles();
        $resetMemory = memory_get_usage(true);
        
        // Test memory usage for configuration operations
        $configs = SystemConfiguration::all();
        $configMemory = memory_get_usage(true) - $resetMemory;
        $this->benchmarks['config_operations_memory'] = $configMemory;
        
        // Test memory usage for branding operations
        unset($configs);
        gc_collect_cycles();
        $brandingBaseline = memory_get_usage(true);
        
        $branding = SystemBranding::first();
        $brandingMemory = memory_get_usage(true) - $brandingBaseline;
        $this->benchmarks['branding_operations_memory'] = $brandingMemory;
        
        // Peak memory usage
        $this->benchmarks['peak_memory_usage'] = memory_get_peak_usage(true);
        
        // Current memory usage
        $this->benchmarks['current_memory_usage'] = memory_get_usage(true);
    }
    
    /**
     * Benchmark application startup time
     */
    private function benchmarkApplicationStartup(): void
    {
        $iterations = 5;
        $startupTimes = [];
        
        for ($i = 0; $i < $iterations; $i++) {
            $start = microtime(true);
            
            // Simulate application bootstrap operations
            $this->simulateApplicationBootstrap();
            
            $end = microtime(true);
            $startupTimes[] = $end - $start;
        }
        
        $this->benchmarks['average_startup_time'] = array_sum($startupTimes) / count($startupTimes);
        $this->benchmarks['min_startup_time'] = min($startupTimes);
        $this->benchmarks['max_startup_time'] = max($startupTimes);
    }
    
    /**
     * Analyze database joins for tenant-related overhead
     */
    private function analyzeDatabaseJoins(): void
    {
        // Enable query logging
        DB::enableQueryLog();
        
        // Run queries that would have included tenant joins
        User::with('role')->limit(10)->get();
        SystemConfiguration::limit(10)->get();
        
        $queries = DB::getQueryLog();
        DB::disableQueryLog();
        
        $joinAnalysis = [];
        
        foreach ($queries as $query) {
            $sql = strtolower($query['query']);
            
            // Check for tenant-related joins (should not exist)
            $hasTenantJoin = strpos($sql, 'tenant') !== false;
            $joinCount = substr_count($sql, 'join');
            
            $joinAnalysis[] = [
                'sql' => $query['query'],
                'time' => $query['time'],
                'has_tenant_join' => $hasTenantJoin,
                'join_count' => $joinCount
            ];
        }
        
        $this->benchmarks['database_join_analysis'] = [
            'total_queries' => count($joinAnalysis),
            'queries_with_tenant_joins' => array_sum(array_column($joinAnalysis, 'has_tenant_join')),
            'average_query_time' => array_sum(array_column($joinAnalysis, 'time')) / count($joinAnalysis),
            'total_joins' => array_sum(array_column($joinAnalysis, 'join_count'))
        ];
    }
    
    /**
     * Benchmark cache performance
     */
    private function benchmarkCachePerformance(): void
    {
        $cacheKey = 'performance_test_' . time();
        $testData = ['test' => 'data', 'timestamp' => time()];
        
        // Cache write performance
        $writeStart = microtime(true);
        Cache::put($cacheKey, $testData, 60);
        $writeTime = microtime(true) - $writeStart;
        
        // Cache read performance
        $readStart = microtime(true);
        $cachedData = Cache::get($cacheKey);
        $readTime = microtime(true) - $readStart;
        
        // Cache delete performance
        $deleteStart = microtime(true);
        Cache::forget($cacheKey);
        $deleteTime = microtime(true) - $deleteStart;
        
        $this->benchmarks['cache_write_time'] = $writeTime;
        $this->benchmarks['cache_read_time'] = $readTime;
        $this->benchmarks['cache_delete_time'] = $deleteTime;
        $this->benchmarks['cache_data_integrity'] = $cachedData === $testData;
    }
    
    /**
     * Measure query execution time
     */
    private function measureQueryTime(callable $query): float
    {
        $iterations = 3;
        $times = [];
        
        for ($i = 0; $i < $iterations; $i++) {
            $start = microtime(true);
            $query();
            $end = microtime(true);
            $times[] = $end - $start;
        }
        
        return array_sum($times) / count($times);
    }
    
    /**
     * Simulate application bootstrap
     */
    private function simulateApplicationBootstrap(): void
    {
        try {
            // Simulate service provider registration
            app()->make('config');
            
            // Simulate database connection
            DB::connection()->getPdo();
            
            // Simulate model loading (with error handling)
            try {
                User::first();
            } catch (\Exception $e) {
                // Handle case where users table doesn't exist or is empty
            }
            
            try {
                SystemConfiguration::first();
            } catch (\Exception $e) {
                // Handle case where system_configurations table doesn't exist or is empty
            }
            
            try {
                SystemBranding::first();
            } catch (\Exception $e) {
                // Handle case where system_branding table doesn't exist or is empty
            }
        } catch (\Exception $e) {
            // Handle any bootstrap errors gracefully
        }
    }
    
    /**
     * Load previous benchmarks from storage
     */
    private function loadPreviousBenchmarks(): array
    {
        return Cache::get('performance_benchmarks', []);
    }
    
    /**
     * Save benchmarks to storage
     */
    private function saveBenchmarks(array $benchmarks): void
    {
        Cache::put('performance_benchmarks', $benchmarks, 60 * 24 * 7); // 1 week
    }
    
    /**
     * Calculate performance improvement percentage
     */
    private function calculateImprovement(float $previous, float $current): float
    {
        if ($previous == 0) {
            return 0;
        }
        
        // For time-based metrics, lower is better
        return (($previous - $current) / $previous) * 100;
    }
    
    /**
     * Calculate regression severity
     */
    private function calculateRegressionSeverity(float $degradationPercentage): string
    {
        $absPercentage = abs($degradationPercentage);
        
        if ($absPercentage > 50) {
            return 'critical';
        } elseif ($absPercentage > 25) {
            return 'high';
        } elseif ($absPercentage > 10) {
            return 'medium';
        } else {
            return 'low';
        }
    }
    
    /**
     * Generate performance report
     */
    public function generatePerformanceReport(): array
    {
        $benchmarks = $this->runPerformanceBenchmarks();
        $improvements = $this->trackPerformanceImprovements();
        $regressions = $this->detectRegressions();
        
        return [
            'timestamp' => now()->toISOString(),
            'benchmarks' => $benchmarks,
            'improvements' => $improvements,
            'regressions' => $regressions,
            'summary' => [
                'total_metrics' => count($benchmarks),
                'improved_metrics' => count(array_filter($improvements, fn($i) => $i['status'] === 'improved')),
                'degraded_metrics' => count($regressions),
                'stable_metrics' => count(array_filter($improvements, fn($i) => $i['status'] === 'stable')),
                'overall_status' => $this->calculateOverallStatus($improvements, $regressions)
            ]
        ];
    }
    
    /**
     * Calculate overall performance status
     */
    private function calculateOverallStatus(array $improvements, array $regressions): string
    {
        $criticalRegressions = array_filter($regressions, fn($r) => $r['severity'] === 'critical');
        $highRegressions = array_filter($regressions, fn($r) => $r['severity'] === 'high');
        
        if (!empty($criticalRegressions)) {
            return 'critical';
        } elseif (!empty($highRegressions)) {
            return 'warning';
        } elseif (count($regressions) > count($improvements) / 2) {
            return 'degraded';
        } else {
            return 'healthy';
        }
    }
}