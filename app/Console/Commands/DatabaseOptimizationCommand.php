<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\QueryOptimizationService;
use Illuminate\Support\Facades\DB;

class DatabaseOptimizationCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'db:optimize 
                            {action=analyze : The action to perform (analyze, monitor, maintain, report)}
                            {--enable-monitoring : Enable query monitoring}
                            {--clear-cache : Clear optimization cache}
                            {--warm-cache : Warm up analytics cache}';

    /**
     * The console command description.
     */
    protected $description = 'Database optimization and monitoring tools';

    private QueryOptimizationService $optimizationService;

    public function __construct(QueryOptimizationService $optimizationService)
    {
        parent::__construct();
        $this->optimizationService = $optimizationService;
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $action = $this->argument('action');

        $this->info("🚀 Database Optimization Tool - Action: {$action}");
        $this->newLine();

        switch ($action) {
            case 'analyze':
                return $this->analyzeDatabase();
            case 'monitor':
                return $this->monitorQueries();
            case 'maintain':
                return $this->runMaintenance();
            case 'report':
                return $this->generateReport();
            default:
                $this->error("Unknown action: {$action}");
                return 1;
        }
    }

    /**
     * Analyze database performance
     */
    private function analyzeDatabase(): int
    {
        $this->info('📊 Analyzing database performance...');
        
        try {
            $metrics = $this->optimizationService->getDatabaseMetrics();
            $analysis = $this->optimizationService->analyzeQueryPatterns();

            $this->displayDatabaseInfo($metrics);
            $this->displayQueryAnalysis($analysis);
            $this->displayOptimizationRecommendations();

            $this->info('✅ Database analysis completed successfully!');
            return 0;
        } catch (\Exception $e) {
            $this->error('❌ Database analysis failed: ' . $e->getMessage());
            return 1;
        }
    }

    /**
     * Monitor database queries
     */
    private function monitorQueries(): int
    {
        if ($this->option('enable-monitoring')) {
            $this->info('🔍 Enabling query monitoring...');
            $this->optimizationService->enableQueryMonitoring();
            $this->info('✅ Query monitoring enabled. Slow queries will be logged.');
        }

        $this->info('📈 Recent slow queries:');
        $slowQueries = $this->optimizationService->getSlowQueries(7);

        if (empty($slowQueries)) {
            $this->info('🎉 No slow queries detected in the last 7 days!');
            return 0;
        }

        $this->table(
            ['Time', 'Duration (ms)', 'SQL', 'Connection'],
            collect($slowQueries)->take(10)->map(function ($query) {
                return [
                    $query['timestamp'],
                    $query['time'],
                    substr($query['sql'], 0, 80) . '...',
                    $query['connection'],
                ];
            })->toArray()
        );

        $this->info("📊 Total slow queries: " . count($slowQueries));
        return 0;
    }

    /**
     * Run database maintenance
     */
    private function runMaintenance(): int
    {
        $this->info('🔧 Running database maintenance...');

        try {
            $results = $this->optimizationService->runMaintenance();

            if ($results['success']) {
                $this->info('✅ Database maintenance completed successfully!');
                foreach ($results['results'] as $result) {
                    $this->line("  • {$result}");
                }
            } else {
                $this->error('❌ Database maintenance failed: ' . $results['error']);
                return 1;
            }

            // Clear cache if requested
            if ($this->option('clear-cache')) {
                $this->info('🧹 Clearing optimization cache...');
                // Clear analytics cache if OptimizedAnalyticsService is available
                if (class_exists(\App\Services\OptimizedAnalyticsService::class)) {
                    app(\App\Services\OptimizedAnalyticsService::class)->clearCache();
                    $this->info('✅ Analytics cache cleared');
                }
            }

            // Warm cache if requested
            if ($this->option('warm-cache')) {
                $this->info('🔥 Warming up analytics cache...');
                if (class_exists(\App\Services\OptimizedAnalyticsService::class)) {
                    $warmResults = app(\App\Services\OptimizedAnalyticsService::class)->warmUpCache();
                    if ($warmResults['success']) {
                        foreach ($warmResults['results'] as $result) {
                            $this->line("  • {$result}");
                        }
                        $this->info('✅ Cache warming completed');
                    } else {
                        $this->warn('⚠️ Cache warming failed: ' . $warmResults['error']);
                    }
                }
            }

            return 0;
        } catch (\Exception $e) {
            $this->error('❌ Database maintenance failed: ' . $e->getMessage());
            return 1;
        }
    }

    /**
     * Generate performance report
     */
    private function generateReport(): int
    {
        $this->info('📋 Generating performance report...');

        try {
            $report = $this->optimizationService->generatePerformanceReport();

            $this->displayPerformanceReport($report);

            // Save report to file
            $filename = 'database_performance_report_' . now()->format('Y-m-d_H-i-s') . '.json';
            $filepath = storage_path('logs/' . $filename);
            file_put_contents($filepath, json_encode($report, JSON_PRETTY_PRINT));

            $this->info("✅ Performance report generated and saved to: {$filepath}");
            return 0;
        } catch (\Exception $e) {
            $this->error('❌ Report generation failed: ' . $e->getMessage());
            return 1;
        }
    }

    /**
     * Display database information
     */
    private function displayDatabaseInfo(array $metrics): void
    {
        $this->info('🗄️ Database Information:');
        $this->line("  • Connection: {$metrics['connection_name']}");
        $this->line("  • Driver: {$metrics['driver_name']}");
        $this->line("  • Database: {$metrics['database_name']}");
        $this->line("  • Slow queries: {$metrics['slow_queries_count']}");
        $this->newLine();
    }

    /**
     * Display query analysis
     */
    private function displayQueryAnalysis(array $analysis): void
    {
        $this->info('🔍 Query Analysis:');
        $this->line("  • Total slow queries: {$analysis['total_slow_queries']}");
        $this->line("  • Average execution time: {$analysis['average_execution_time']}ms");
        
        if (!empty($analysis['most_frequent_tables'])) {
            $this->line('  • Most queried tables:');
            foreach (array_slice($analysis['most_frequent_tables'], 0, 5, true) as $table => $count) {
                $this->line("    - {$table}: {$count} queries");
            }
        }

        if (!empty($analysis['query_types'])) {
            $this->line('  • Query types:');
            foreach ($analysis['query_types'] as $type => $count) {
                $this->line("    - {$type}: {$count}");
            }
        }

        $this->newLine();
    }

    /**
     * Display optimization recommendations
     */
    private function displayOptimizationRecommendations(): void
    {
        $recommendations = $this->optimizationService->getOptimizationRecommendations();

        $this->info('💡 Optimization Recommendations:');
        
        foreach ($recommendations as $category => $recommendation) {
            $priority = strtoupper($recommendation['priority']);
            $this->line("  [{$priority}] {$recommendation['title']}");
            $this->line("    {$recommendation['description']}");
            
            if (isset($recommendation['recommendations'])) {
                foreach (array_slice($recommendation['recommendations'], 0, 3) as $rec) {
                    $this->line("    • {$rec}");
                }
            }
            $this->newLine();
        }
    }

    /**
     * Display performance report
     */
    private function displayPerformanceReport(array $report): void
    {
        $this->info('📊 Performance Report Summary:');
        $summary = $report['summary'];
        
        $this->line("  • Report generated: {$report['report_generated_at']}");
        $this->line("  • Total slow queries: {$summary['total_slow_queries']}");
        $this->line("  • Average execution time: {$summary['average_execution_time']}ms");
        $this->line("  • Optimization suggestions: {$summary['optimization_suggestions_count']}");
        
        if (!empty($summary['most_problematic_tables'])) {
            $this->line('  • Most problematic tables:');
            foreach ($summary['most_problematic_tables'] as $table => $count) {
                $this->line("    - {$table}: {$count} slow queries");
            }
        }

        $this->newLine();

        // Display recent slow queries
        if (!empty($report['recent_slow_queries'])) {
            $this->info('🐌 Recent Slow Queries:');
            $this->table(
                ['Time', 'Duration (ms)', 'SQL'],
                collect($report['recent_slow_queries'])->map(function ($query) {
                    return [
                        $query['timestamp'],
                        $query['time'],
                        substr($query['sql'], 0, 60) . '...',
                    ];
                })->toArray()
            );
        }
    }
}