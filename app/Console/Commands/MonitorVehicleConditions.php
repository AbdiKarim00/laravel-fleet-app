<?php

namespace App\Console\Commands;

use App\Services\VehicleConditionService;
use Illuminate\Console\Command;

class MonitorVehicleConditions extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'vehicles:monitor-conditions {--alert-stale : Alert for vehicles with stale condition updates}';

    /**
     * The console command description.
     */
    protected $description = 'Monitor vehicle conditions and generate alerts for vehicles requiring attention';

    /**
     * Execute the console command.
     */
    public function handle(VehicleConditionService $conditionService): int
    {
        $this->info('Monitoring vehicle conditions...');

        // Get vehicles requiring attention
        $attention = $conditionService->getVehiclesRequiringAttention();
        
        $this->info('Vehicle Condition Summary:');
        $this->table(
            ['Category', 'Count'],
            [
                ['Unserviceable', $attention['unserviceable']->count()],
                ['Marked for Disposal', $attention['marked_for_disposal']->count()],
                ['Stale Conditions (90+ days)', $attention['stale_conditions']->count()],
                ['Total Requiring Attention', $attention['total_requiring_attention']],
            ]
        );

        // Show unserviceable vehicles
        if ($attention['unserviceable']->count() > 0) {
            $this->warn('Unserviceable Vehicles:');
            foreach ($attention['unserviceable'] as $vehicle) {
                $this->line("  - {$vehicle->registration_number} ({$vehicle->make_model})");
            }
        }

        // Show vehicles marked for disposal
        if ($attention['marked_for_disposal']->count() > 0) {
            $this->warn('Vehicles Marked for Disposal:');
            foreach ($attention['marked_for_disposal'] as $vehicle) {
                $this->line("  - {$vehicle->registration_number} ({$vehicle->make_model})");
            }
        }

        // Alert for stale conditions if requested
        if ($this->option('alert-stale') && $attention['stale_conditions']->count() > 0) {
            $this->warn('Vehicles with Stale Condition Updates (90+ days):');
            foreach ($attention['stale_conditions'] as $vehicle) {
                $this->line("  - {$vehicle->registration_number} ({$vehicle->make_model})");
            }
        }

        // Get condition statistics
        $statistics = $conditionService->getConditionStatistics();
        
        $this->info('');
        $this->info('Fleet Condition Distribution:');
        foreach ($statistics['by_condition'] as $condition => $data) {
            $this->line("  {$data['label']}: {$data['count']} vehicles ({$data['percentage']}%)");
        }

        // Show recent changes
        if ($statistics['recent_changes']->count() > 0) {
            $this->info('');
            $this->info('Recent Condition Changes (Last 30 days):');
            foreach ($statistics['recent_changes']->take(5) as $change) {
                $this->line("  {$change->vehicle->registration_number}: {$change->old_condition} → {$change->new_condition}");
            }
        }

        return Command::SUCCESS;
    }
}