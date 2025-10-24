<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\ComplianceMonitoringService;
use Illuminate\Support\Facades\DB;

class OptimizeComplianceChecks extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'compliance:optimize {--benchmark} {--clear-cache}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Optimize compliance checks with performance improvements';

    /**
     * Execute the console command.
     */
    public function handle(ComplianceMonitoringService $complianceService)
    {
        if ($this->option('clear-cache')) {
            $this->call('cache:clear');
            $this->info('Cache cleared successfully!');
        }

        if ($this->option('benchmark')) {
            $this->benchmarkPerformance($complianceService);
        } else {
            $this->runOptimizedChecks($complianceService);
        }
    }

    /**
     * Run optimized compliance checks
     */
    private function runOptimizedChecks(ComplianceMonitoringService $complianceService)
    {
        $this->info('Running optimized compliance checks...');
        
        $startTime = microtime(true);
        $startMemory = memory_get_usage(true);
        
        $violations = $complianceService->checkAllCompliance(false); // Don't use cache for benchmarking
        
        $endTime = microtime(true);
        $endMemory = memory_get_usage(true);
        
        $executionTime = ($endTime - $startTime) * 1000; // Convert to milliseconds
        $memoryUsed = $endMemory - $startMemory;
        
        $this->info("Compliance check completed successfully!");
        $this->line("Execution time: " . number_format($executionTime, 2) . " ms");
        $this->line("Memory used: " . $this->formatBytes($memoryUsed));
        $this->line("Driver violations: " . count($violations['driver_violations']));
        $this->line("Vehicle violations: " . count($violations['vehicle_violations']));
        $this->line("Assignment violations: " . count($violations['assignment_violations']));
    }

    /**
     * Benchmark performance before and after optimizations
     */
    private function benchmarkPerformance(ComplianceMonitoringService $complianceService)
    {
        $this->info('Running performance benchmark...');
        
        // Warm up
        $complianceService->checkAllCompliance(false);
        
        // Benchmark optimized version
        $this->info('Testing optimized version...');
        $startTime = microtime(true);
        $startMemory = memory_get_usage(true);
        
        for ($i = 0; $i < 3; $i++) {
            $complianceService->checkAllCompliance(false);
        }
        
        $endTime = microtime(true);
        $endMemory = memory_get_usage(true);
        
        $avgExecutionTime = (($endTime - $startTime) * 1000) / 3; // Convert to milliseconds
        $avgMemoryUsed = ($endMemory - $startMemory) / 3;
        
        $this->info("=== PERFORMANCE BENCHMARK RESULTS ===");
        $this->line("Average execution time: " . number_format($avgExecutionTime, 2) . " ms");
        $this->line("Average memory used: " . $this->formatBytes($avgMemoryUsed));
        $queryLog = DB::getQueryLog();
        $this->line("Queries executed: " . ($queryLog ? count($queryLog) : 'Query log not enabled'));
    }

    /**
     * Format bytes to human readable format
     */
    private function formatBytes($bytes, $precision = 2)
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= pow(1024, $pow);
        
        return round($bytes, $precision) . ' ' . $units[$pow];
    }
}