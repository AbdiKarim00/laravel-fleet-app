<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Artisan;

class DatabaseOptimizationService
{
    /**
     * Analyze and provide recommendations for slow queries
     */
    public function analyzeSlowQueries(): array
    {
        $recommendations = [];
        
        // Check for missing indexes
        $recommendations['missing_indexes'] = $this->findMissingIndexes();
        
        // Check for unused indexes
        $recommendations['unused_indexes'] = $this->findUnusedIndexes();
        
        // Check for table statistics
        $recommendations['table_stats'] = $this->analyzeTableStatistics();
        
        // Check for query patterns
        $recommendations['query_patterns'] = $this->analyzeQueryPatterns();
        
        return $recommendations;
    }

    /**
     * Find tables that might need indexes
     */
    private function findMissingIndexes(): array
    {
        try {
            // Check for tables with sequential scans
            $sequentialScans = DB::select("
                SELECT 
                    schemaname,
                    tablename,
                    seq_scan,
                    seq_tup_read,
                    idx_scan,
                    idx_tup_fetch,
                    CASE 
                        WHEN seq_scan > 0 THEN seq_tup_read / seq_scan 
                        ELSE 0 
                    END as avg_seq_read
                FROM pg_stat_user_tables 
                WHERE seq_scan > idx_scan 
                AND seq_tup_read > 1000
                ORDER BY seq_tup_read DESC
                LIMIT 10
            ");

            $recommendations = [];
            foreach ($sequentialScans as $scan) {
                $recommendations[] = [
                    'table' => $scan->tablename,
                    'issue' => 'High sequential scan ratio',
                    'seq_scans' => $scan->seq_scan,
                    'index_scans' => $scan->idx_scan,
                    'avg_rows_read' => round($scan->avg_seq_read),
                    'recommendation' => 'Consider adding indexes on frequently queried columns'
                ];
            }

            return $recommendations;
        } catch (\Exception $e) {
            Log::error('Failed to analyze missing indexes', ['error' => $e->getMessage()]);
            return [];
        }
    }

    /**
     * Find unused indexes that can be dropped
     */
    private function findUnusedIndexes(): array
    {
        try {
            $unusedIndexes = DB::select("
                SELECT 
                    schemaname,
                    tablename,
                    indexname,
                    idx_scan,
                    idx_tup_read,
                    idx_tup_fetch
                FROM pg_stat_user_indexes 
                WHERE idx_scan < 10
                AND schemaname = 'public'
                ORDER BY idx_scan ASC
                LIMIT 10
            ");

            $recommendations = [];
            foreach ($unusedIndexes as $index) {
                $recommendations[] = [
                    'table' => $index->tablename,
                    'index' => $index->indexname,
                    'scans' => $index->idx_scan,
                    'recommendation' => 'Consider dropping this rarely used index'
                ];
            }

            return $recommendations;
        } catch (\Exception $e) {
            Log::error('Failed to analyze unused indexes', ['error' => $e->getMessage()]);
            return [];
        }
    }

    /**
     * Analyze table statistics for optimization opportunities
     */
    private function analyzeTableStatistics(): array
    {
        try {
            $tableStats = DB::select("
                SELECT 
                    schemaname,
                    tablename,
                    n_live_tup,
                    n_dead_tup,
                    last_vacuum,
                    last_autovacuum,
                    last_analyze,
                    last_autoanalyze,
                    CASE 
                        WHEN n_live_tup > 0 THEN (n_dead_tup::float / n_live_tup::float) * 100 
                        ELSE 0 
                    END as dead_tuple_ratio
                FROM pg_stat_user_tables 
                WHERE n_live_tup > 100
                ORDER BY dead_tuple_ratio DESC
                LIMIT 10
            ");

            $recommendations = [];
            foreach ($tableStats as $stat) {
                if ($stat->dead_tuple_ratio > 20) {
                    $recommendations[] = [
                        'table' => $stat->tablename,
                        'live_tuples' => $stat->n_live_tup,
                        'dead_tuples' => $stat->n_dead_tup,
                        'dead_ratio' => round($stat->dead_tuple_ratio, 2) . '%',
                        'last_vacuum' => $stat->last_vacuum,
                        'recommendation' => 'Table needs VACUUM - high dead tuple ratio'
                    ];
                }
            }

            return $recommendations;
        } catch (\Exception $e) {
            Log::error('Failed to analyze table statistics', ['error' => $e->getMessage()]);
            return [];
        }
    }

    /**
     * Analyze common query patterns that might be slow
     */
    private function analyzeQueryPatterns(): array
    {
        $patterns = [];

        // Check for N+1 query patterns by looking at similar queries
        try {
            // This would require query log analysis
            // For now, provide common Laravel optimization patterns
            $patterns = [
                [
                    'pattern' => 'N+1 Query Problem',
                    'description' => 'Multiple similar queries executed in loops',
                    'solution' => 'Use eager loading with ->with() or ->load()',
                    'example' => 'User::with("roles")->get() instead of foreach($users as $user) { $user->roles }'
                ],
                [
                    'pattern' => 'Missing WHERE Indexes',
                    'description' => 'Queries filtering on non-indexed columns',
                    'solution' => 'Add indexes on frequently filtered columns',
                    'example' => 'Add index on created_at, status, user_id columns'
                ],
                [
                    'pattern' => 'Large OFFSET Queries',
                    'description' => 'Pagination with large OFFSET values',
                    'solution' => 'Use cursor-based pagination or limit OFFSET size',
                    'example' => 'Use ->simplePaginate() or cursor pagination'
                ]
            ];
        } catch (\Exception $e) {
            Log::error('Failed to analyze query patterns', ['error' => $e->getMessage()]);
        }

        return $patterns;
    }

    /**
     * Get optimization recommendations
     */
    public function getOptimizationRecommendations(): array
    {
        return [
            'immediate_actions' => [
                'Enable pg_stat_statements extension for real-time monitoring',
                'Add indexes on frequently queried columns (created_at, updated_at, status)',
                'Use eager loading to prevent N+1 queries',
                'Implement database query caching for repeated queries'
            ],
            'monitoring_setup' => [
                'Set log_min_duration_statement = 100 (log queries > 100ms)',
                'Enable query statistics collection',
                'Set up regular VACUUM and ANALYZE schedules',
                'Monitor index usage statistics'
            ],
            'laravel_optimizations' => [
                'Use select() to limit columns returned',
                'Implement proper pagination limits',
                'Use database transactions for bulk operations',
                'Cache frequently accessed data with Redis/Memcached'
            ],
            'database_maintenance' => [
                'Run VACUUM ANALYZE regularly on large tables',
                'Update table statistics with ANALYZE',
                'Monitor and clean up unused indexes',
                'Set up connection pooling for high traffic'
            ]
        ];
    }

    /**
     * Execute database maintenance tasks
     */
    public function performMaintenance(): array
    {
        $results = [];

        try {
            // Update table statistics
            DB::statement('ANALYZE');
            $results['analyze'] = 'Table statistics updated successfully';

            // Get vacuum recommendations
            $vacuumNeeded = DB::select("
                SELECT tablename 
                FROM pg_stat_user_tables 
                WHERE n_dead_tup > n_live_tup * 0.2 
                AND n_live_tup > 100
            ");

            if (!empty($vacuumNeeded)) {
                $results['vacuum_needed'] = array_column($vacuumNeeded, 'tablename');
                $results['vacuum_recommendation'] = 'Consider running VACUUM on tables with high dead tuple ratio';
            } else {
                $results['vacuum'] = 'No tables require immediate vacuuming';
            }

        } catch (\Exception $e) {
            $results['error'] = 'Maintenance failed: ' . $e->getMessage();
            Log::error('Database maintenance failed', ['error' => $e->getMessage()]);
        }

        return $results;
    }
}