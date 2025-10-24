<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\PerformanceMetricsService;

class CollectPerformanceMetrics extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'metrics:collect {--cleanup : Also cleanup old metrics}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Collect current system performance metrics';

    /**
     * Execute the console command.
     */
    public function handle(PerformanceMetricsService $metricsService)
    {
        $this->info('Collecting performance metrics...');
        
        try {
            $metricsService->recordCurrentMetrics();
            $this->info('✓ Performance metrics collected successfully');
            
            if ($this->option('cleanup')) {
                $this->info('Cleaning up old metrics...');
                $deleted = $metricsService->cleanupOldMetrics();
                $this->info("✓ Cleaned up {$deleted} old metric records");
            }
            
        } catch (\Exception $e) {
            $this->error('Failed to collect metrics: ' . $e->getMessage());
            return 1;
        }
        
        return 0;
    }
}
