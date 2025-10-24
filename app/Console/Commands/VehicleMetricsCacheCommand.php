<?php

namespace App\Console\Commands;

use App\Services\VehicleMetricsService;
use Illuminate\Console\Command;

class VehicleMetricsCacheCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'vehicle-metrics:cache 
                            {action : The action to perform (clear|warm|stats)}
                            {--force : Force the operation without confirmation}';

    /**
     * The console command description.
     */
    protected $description = 'Manage vehicle metrics cache (clear, warm up, or show statistics)';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $action = $this->argument('action');
        $vehicleMetricsService = app(VehicleMetricsService::class);

        switch ($action) {
            case 'clear':
                return $this->clearCache($vehicleMetricsService);
            
            case 'warm':
                return $this->warmCache($vehicleMetricsService);
            
            case 'stats':
                return $this->showStats($vehicleMetricsService);
            
            default:
                $this->error("Invalid action: {$action}");
                $this->info('Available actions: clear, warm, stats');
                return 1;
        }
    }

    /**
     * Clear vehicle metrics cache
     */
    private function clearCache(VehicleMetricsService $service): int
    {
        if (!$this->option('force') && !$this->confirm('Are you sure you want to clear the vehicle metrics cache?')) {
            $this->info('Cache clear cancelled.');
            return 0;
        }

        $this->info('Clearing vehicle metrics cache...');
        
        try {
            $service->invalidateMetricsCache();
            $this->info('✅ Vehicle metrics cache cleared successfully.');
            return 0;
        } catch (\Exception $e) {
            $this->error("❌ Failed to clear cache: {$e->getMessage()}");
            return 1;
        }
    }

    /**
     * Warm up vehicle metrics cache
     */
    private function warmCache(VehicleMetricsService $service): int
    {
        $this->info('Warming up vehicle metrics cache...');
        
        try {
            $service->warmUpCache();
            $this->info('✅ Vehicle metrics cache warmed up successfully.');
            return 0;
        } catch (\Exception $e) {
            $this->error("❌ Failed to warm cache: {$e->getMessage()}");
            return 1;
        }
    }

    /**
     * Show cache statistics
     */
    private function showStats(VehicleMetricsService $service): int
    {
        $this->info('Vehicle Metrics Cache Statistics');
        $this->info('================================');
        
        try {
            $stats = $service->getCacheStatistics();
            
            $this->table(
                ['Metric', 'Value'],
                [
                    ['Cache Store', $stats['cache_store']],
                    ['Supports Tags', $stats['supports_tags'] ? 'Yes' : 'No'],
                    ['Keys Checked', $stats['cache_keys_checked']],
                    ['Cache Hits', $stats['cache_hits']],
                    ['Cache Misses', $stats['cache_misses']],
                    ['Hit Rate', $stats['cache_keys_checked'] > 0 ? 
                        round(($stats['cache_hits'] / $stats['cache_keys_checked']) * 100, 2) . '%' : 'N/A'
                    ]
                ]
            );
            
            if (isset($stats['error'])) {
                $this->warn("⚠️  Error during stats collection: {$stats['error']}");
            }
            
            return 0;
        } catch (\Exception $e) {
            $this->error("❌ Failed to get cache stats: {$e->getMessage()}");
            return 1;
        }
    }
}