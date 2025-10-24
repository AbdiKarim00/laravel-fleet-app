<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;

class QueryOptimizationService
{
    private array $slowQueries = [];
    private float $slowQueryThreshold = 1000; // milliseconds
    
    /**
     * Monitor and log slow queries
     */
    public function enableQueryMonitoring(): void
    {
        DB::listen(function ($query) {
            if ($query->time > $this->slowQueryThreshold) {
                $this->logSlowQuery($query);
            }
        });
    }

    /**
     * Log slow query for analysis
     */
    private function logSlowQuery($query): void
    {
        $slowQuery = [
            'sql' => $query->sql,
            'bindings' => $query->bindings,
            'time' => $query->time,
            'timestamp' => now()->toISOString(),
            'connection' => $query->connectionName,
        ];

        $this->slowQueries[] = $slowQuery;

        Log::warning('Slow Query Detected', $slowQuery);

        // Store in cache for dashboard
        $cacheKey = 'slow_queries_' . now()->format('Y-m-d');
        $existingQueries = Cache::get($cacheKey, []);
        $existingQueries[] = $slowQuery;
        Cache::put($cacheKey, $existingQueries, now()->addDays(7));
    }

    /**
     * Get slow queries from cache
     */
    public function getSlowQueries(int $days = 7): array
    {
        $queries = [];
        
        for ($i = 0; $i < $days; $i++) {
            $date = now()->subDays($i)->format('Y-m-d');
            $cacheKey = 'slow_queries_' . $date;
            $dayQueries = Cache::get($cacheKey, []);
            $queries = array_merge($queries, $dayQueries);
        }

        return collect($queries)
            ->sortByDesc('time')
            ->take(100)
            ->values()
            ->toArray();
    }

    /**
     * Analyze query patterns and suggest optimizations
     */
    public function analyzeQueryPatterns(): array
    {
        $slowQueries = $this->getSlowQueries();
        $analysis = [
            'total_slow_queries' => count($slowQueries),
            'average_execution_time' => 0,
            'most_frequent_tables' => [],
            'query_types' => [],
            'optimization_suggestions' => [],
        ];

        if (empty($slowQueries)) {
            return $analysis;
        }

        // Calculate average execution time
        $totalTime = array_sum(array_column($slowQueries, 'time'));
        $analysis['average_execution_time'] = round($totalTime / count($slowQueries), 2);

        // Analyze table usage
        $tableUsage = [];
        $queryTypes = [];

        foreach ($slowQueries as $query) {
            // Extract table names from SQL
            $tables = $this->extractTablesFromQuery($query['sql']);
            foreach ($tables as $table) {
                $tableUsage[$table] = ($tableUsage[$table] ?? 0) + 1;
            }

            // Categorize query types
            $type = $this->categorizeQuery($query['sql']);
            $queryTypes[$type] = ($queryTypes[$type] ?? 0) + 1;
        }

        arsort($tableUsage);
        arsort($queryTypes);

        $analysis['most_frequent_tables'] = array_slice($tableUsage, 0, 10, true);
        $analysis['query_types'] = $queryTypes;
        $analysis['optimization_suggestions'] = $this->generateOptimizationSuggestions($slowQueries, $tableUsage);

        return $analysis;
    }

    /**
     * Extract table names from SQL query
     */
    private function extractTablesFromQuery(string $sql): array
    {
        $tables = [];
        
        // Common patterns for table extraction
        $patterns = [
            '/FROM\s+`?(\w+)`?/i',
            '/JOIN\s+`?(\w+)`?/i',
            '/UPDATE\s+`?(\w+)`?/i',
            '/INSERT\s+INTO\s+`?(\w+)`?/i',
            '/DELETE\s+FROM\s+`?(\w+)`?/i',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match_all($pattern, $sql, $matches)) {
                $tables = array_merge($tables, $matches[1]);
            }
        }

        return array_unique($tables);
    }

    /**
     * Categorize query by type
     */
    private function categorizeQuery(string $sql): string
    {
        $sql = strtoupper(trim($sql));
        
        if (strpos($sql, 'SELECT') === 0) return 'SELECT';
        if (strpos($sql, 'INSERT') === 0) return 'INSERT';
        if (strpos($sql, 'UPDATE') === 0) return 'UPDATE';
        if (strpos($sql, 'DELETE') === 0) return 'DELETE';
        
        return 'OTHER';
    }

    /**
     * Generate optimization suggestions based on analysis
     */
    private function generateOptimizationSuggestions(array $slowQueries, array $tableUsage): array
    {
        $suggestions = [];

        // Suggest indexes for frequently queried tables
        foreach ($tableUsage as $table => $count) {
            if ($count > 5) {
                $suggestions[] = [
                    'type' => 'index',
                    'priority' => 'high',
                    'table' => $table,
                    'suggestion' => "Consider adding indexes to frequently queried table: {$table}",
                    'query_count' => $count,
                ];
            }
        }

        // Analyze specific query patterns
        foreach ($slowQueries as $query) {
            $sql = $query['sql'];
            
            // Check for missing WHERE clauses
            if (stripos($sql, 'SELECT') === 0 && stripos($sql, 'WHERE') === false) {
                $suggestions[] = [
                    'type' => 'where_clause',
                    'priority' => 'medium',
                    'suggestion' => 'Query without WHERE clause detected - consider adding filters',
                    'sql' => substr($sql, 0, 100) . '...',
                    'time' => $query['time'],
                ];
            }

            // Check for SELECT *
            if (stripos($sql, 'SELECT *') !== false) {
                $suggestions[] = [
                    'type' => 'select_specific',
                    'priority' => 'low',
                    'suggestion' => 'SELECT * detected - consider selecting specific columns',
                    'sql' => substr($sql, 0, 100) . '...',
                    'time' => $query['time'],
                ];
            }

            // Check for N+1 query patterns
            if (stripos($sql, 'SELECT') === 0 && $query['time'] < 100) {
                // This might be part of N+1 pattern if many fast queries
                $suggestions[] = [
                    'type' => 'n_plus_one',
                    'priority' => 'high',
                    'suggestion' => 'Potential N+1 query pattern - consider eager loading',
                    'sql' => substr($sql, 0, 100) . '...',
                ];
            }
        }

        return array_unique($suggestions, SORT_REGULAR);
    }

    /**
     * Optimize common Eloquent queries with eager loading
     */
    public function getOptimizedQueries(): array
    {
        return [
            'vehicles_with_relationships' => [
                'description' => 'Load vehicles with all relationships to prevent N+1',
                'optimized' => 'Vehicle::with([\'pool\', \'assignments.driver\', \'maintenances\', \'fuelLogs\'])->get()',
                'unoptimized' => 'Vehicle::all() // then accessing relationships in loop',
            ],
            'assignments_with_details' => [
                'description' => 'Load assignments with vehicle and driver details',
                'optimized' => 'Assignment::with([\'vehicle\', \'driver\', \'vehicleRequest\'])->where(\'status\', \'active\')->get()',
                'unoptimized' => 'Assignment::where(\'status\', \'active\')->get() // then accessing relationships',
            ],
            'budget_transactions_with_context' => [
                'description' => 'Load budget transactions with all context',
                'optimized' => 'BudgetTransaction::with([\'budget\', \'allocation\', \'department\', \'project\', \'vehicle\'])->latest()->get()',
                'unoptimized' => 'BudgetTransaction::latest()->get() // then accessing relationships',
            ],
            'drivers_with_performance' => [
                'description' => 'Load drivers with performance and compliance data',
                'optimized' => 'Driver::with([\'performanceRecords\', \'assignments\', \'driverCompliance\'])->get()',
                'unoptimized' => 'Driver::all() // then accessing performance data',
            ],
            'paginated_with_relationships' => [
                'description' => 'Paginate with relationships to avoid N+1',
                'optimized' => 'Vehicle::with([\'pool\', \'assignments\'])->paginate(20)',
                'unoptimized' => 'Vehicle::paginate(20) // then accessing relationships in view',
            ],
        ];
    }

    /**
     * Get database performance metrics
     */
    public function getDatabaseMetrics(): array
    {
        try {
            // Get connection info
            $connection = DB::connection();
            $pdo = $connection->getPdo();
            
            $metrics = [
                'connection_name' => $connection->getName(),
                'driver_name' => $connection->getDriverName(),
                'database_name' => $connection->getDatabaseName(),
                'slow_queries_count' => count($this->getSlowQueries()),
                'query_analysis' => $this->analyzeQueryPatterns(),
            ];

            // PostgreSQL specific metrics
            if ($connection->getDriverName() === 'pgsql') {
                $metrics['postgres_stats'] = $this->getPostgresStats();
            }

            return $metrics;
        } catch (\Exception $e) {
            Log::error('Failed to get database metrics: ' . $e->getMessage());
            return ['error' => 'Failed to retrieve database metrics'];
        }
    }

    /**
     * Get PostgreSQL specific statistics
     */
    private function getPostgresStats(): array
    {
        try {
            // Table sizes
            $tableSizes = DB::select("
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

            // Index usage
            $indexUsage = DB::select("
                SELECT 
                    schemaname,
                    tablename,
                    indexname,
                    idx_tup_read,
                    idx_tup_fetch
                FROM pg_stat_user_indexes 
                ORDER BY idx_tup_read DESC
                LIMIT 10
            ");

            return [
                'table_sizes' => $tableSizes,
                'index_usage' => $indexUsage,
            ];
        } catch (\Exception $e) {
            return ['error' => 'Failed to get PostgreSQL stats: ' . $e->getMessage()];
        }
    }

    /**
     * Run database maintenance tasks
     */
    public function runMaintenance(): array
    {
        $results = [];

        try {
            // Analyze tables (PostgreSQL)
            if (DB::connection()->getDriverName() === 'pgsql') {
                DB::statement('ANALYZE');
                $results[] = 'PostgreSQL ANALYZE completed';
            }

            // Clear old slow query logs
            $this->clearOldSlowQueryLogs();
            $results[] = 'Old slow query logs cleared';

            return [
                'success' => true,
                'results' => $results,
                'timestamp' => now()->toISOString(),
            ];
        } catch (\Exception $e) {
            Log::error('Database maintenance failed: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'timestamp' => now()->toISOString(),
            ];
        }
    }

    /**
     * Clear old slow query logs
     */
    private function clearOldSlowQueryLogs(): void
    {
        $cutoffDate = now()->subDays(30);
        
        for ($i = 30; $i <= 90; $i++) {
            $date = now()->subDays($i)->format('Y-m-d');
            $cacheKey = 'slow_queries_' . $date;
            Cache::forget($cacheKey);
        }
    }

    /**
     * Get query optimization recommendations
     */
    public function getOptimizationRecommendations(): array
    {
        return [
            'eager_loading' => [
                'title' => 'Implement Eager Loading',
                'description' => 'Use with() method to load relationships and prevent N+1 queries',
                'examples' => $this->getOptimizedQueries(),
                'priority' => 'high',
            ],
            'database_indexes' => [
                'title' => 'Add Database Indexes',
                'description' => 'Create indexes for frequently queried columns',
                'recommendations' => [
                    'Add composite indexes for common WHERE clause combinations',
                    'Index foreign key columns for JOIN operations',
                    'Create partial indexes for filtered queries',
                    'Index columns used in ORDER BY clauses',
                ],
                'priority' => 'high',
            ],
            'query_optimization' => [
                'title' => 'Optimize Query Structure',
                'description' => 'Improve query performance through better structure',
                'recommendations' => [
                    'Use specific column selection instead of SELECT *',
                    'Add WHERE clauses to limit result sets',
                    'Use LIMIT for large result sets',
                    'Avoid subqueries when JOINs are more efficient',
                ],
                'priority' => 'medium',
            ],
            'caching_strategy' => [
                'title' => 'Implement Caching',
                'description' => 'Cache frequently accessed data to reduce database load',
                'recommendations' => [
                    'Cache expensive query results',
                    'Use model caching for static data',
                    'Implement query result caching',
                    'Cache computed values and aggregations',
                ],
                'priority' => 'medium',
            ],
            'pagination' => [
                'title' => 'Use Pagination',
                'description' => 'Implement pagination for large datasets',
                'recommendations' => [
                    'Use Laravel pagination for list views',
                    'Implement cursor-based pagination for large datasets',
                    'Add pagination to API endpoints',
                    'Use lazy loading for infinite scroll',
                ],
                'priority' => 'low',
            ],
        ];
    }

    /**
     * Generate performance report
     */
    public function generatePerformanceReport(): array
    {
        $slowQueries = $this->getSlowQueries();
        $analysis = $this->analyzeQueryPatterns();
        $metrics = $this->getDatabaseMetrics();
        $recommendations = $this->getOptimizationRecommendations();

        return [
            'report_generated_at' => now()->toISOString(),
            'summary' => [
                'total_slow_queries' => count($slowQueries),
                'average_execution_time' => $analysis['average_execution_time'] ?? 0,
                'most_problematic_tables' => array_slice($analysis['most_frequent_tables'] ?? [], 0, 5, true),
                'optimization_suggestions_count' => count($analysis['optimization_suggestions'] ?? []),
            ],
            'detailed_analysis' => $analysis,
            'database_metrics' => $metrics,
            'optimization_recommendations' => $recommendations,
            'recent_slow_queries' => array_slice($slowQueries, 0, 10),
        ];
    }
}