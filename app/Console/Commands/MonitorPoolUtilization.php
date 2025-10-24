<?php

namespace App\Console\Commands;

use App\Models\Pool;
use App\Services\VehiclePoolService;
use Illuminate\Console\Command;

class MonitorPoolUtilization extends Command
{
    protected $signature = 'pools:monitor-utilization';
    protected $description = 'Monitor pool utilization and generate alerts for unassigned drivers and low utilization';

    public function __construct(
        private VehiclePoolService $poolService
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $this->info('Starting pool utilization monitoring...');

        $pools = Pool::where('is_active', true)->get();
        $alertsGenerated = 0;
        $logsCreated = 0;

        foreach ($pools as $pool) {
            $this->info("Processing pool: {$pool->name}");

            // Generate utilization log
            $logCreated = $this->poolService->logUtilization($pool->id);
            if ($logCreated) {
                $logsCreated++;
                $this->line("  ✓ Utilization log created");
            }

            // Check for unassigned drivers
            $unassignedAlerts = $this->poolService->checkUnassignedDrivers($pool->id);
            if ($unassignedAlerts > 0) {
                $alertsGenerated += $unassignedAlerts;
                $this->warn("  ⚠ Generated {$unassignedAlerts} unassigned driver alerts");
            }

            // Check utilization thresholds
            $utilizationAlerts = $this->poolService->checkUtilizationThresholds($pool->id);
            if ($utilizationAlerts > 0) {
                $alertsGenerated += $utilizationAlerts;
                $this->warn("  ⚠ Generated {$utilizationAlerts} utilization alerts");
            }

            // Auto-rebalance if configured
            if ($pool->configuration['auto_rebalance'] ?? false) {
                $rebalanceResult = $this->poolService->rebalancePool($pool->id);
                if ($rebalanceResult['success'] && !empty($rebalanceResult['changes'])) {
                    $changeCount = count($rebalanceResult['changes']);
                    $this->info("  ✓ Auto-rebalanced pool with {$changeCount} changes");
                }
            }
        }

        $this->info("Pool monitoring completed:");
        $this->line("  - Pools processed: {$pools->count()}");
        $this->line("  - Utilization logs created: {$logsCreated}");
        $this->line("  - Alerts generated: {$alertsGenerated}");

        return Command::SUCCESS;
    }
}