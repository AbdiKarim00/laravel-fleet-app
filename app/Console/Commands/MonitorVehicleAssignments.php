<?php

namespace App\Console\Commands;

use App\Services\VehicleAssignmentService;
use Illuminate\Console\Command;

class MonitorVehicleAssignments extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'vehicles:monitor-assignments {--show-conflicts : Show potential assignment conflicts}';

    /**
     * The console command description.
     */
    protected $description = 'Monitor vehicle assignments and generate utilization reports';

    /**
     * Execute the console command.
     */
    public function handle(VehicleAssignmentService $assignmentService): int
    {
        $this->info('Monitoring vehicle assignments...');

        // Get assignment statistics
        $statistics = $assignmentService->getAssignmentStatistics();
        
        $this->info('Assignment Statistics:');
        $this->table(
            ['Category', 'Count', 'Percentage'],
            [
                ['Total Vehicles', $statistics['vehicles']['total'], '100%'],
                ['Assigned Vehicles', $statistics['vehicles']['assigned'], $statistics['vehicles']['assignment_rate'] . '%'],
                ['Unassigned Vehicles', $statistics['vehicles']['unassigned'], (100 - $statistics['vehicles']['assignment_rate']) . '%'],
                ['Total Drivers', $statistics['drivers']['total'], '100%'],
                ['Drivers with Assignments', $statistics['drivers']['with_assignments'], $statistics['drivers']['utilization_rate'] . '%'],
                ['Available Drivers', $statistics['drivers']['without_assignments'], (100 - $statistics['drivers']['utilization_rate']) . '%'],
                ['Active Assignments', $statistics['assignments']['total_active'], '-'],
                ['Completed Assignments', $statistics['assignments']['total_completed'], '-'],
            ]
        );

        // Show utilization rates
        $this->info('');
        $this->info('Utilization Summary:');
        $this->line("  Vehicle Utilization: {$statistics['vehicles']['assignment_rate']}%");
        $this->line("  Driver Utilization: {$statistics['drivers']['utilization_rate']}%");
        $this->line("  Average Assignment Duration: {$statistics['assignments']['avg_duration_days']} days");

        // Show available resources
        $availableVehicles = $assignmentService->getAvailableVehicles();
        $availableDrivers = $assignmentService->getAvailableDrivers();

        if ($availableVehicles->count() > 0) {
            $this->info('');
            $this->info('Available Vehicles for Assignment:');
            foreach ($availableVehicles->take(10) as $vehicle) {
                $this->line("  - {$vehicle->registration_number} ({$vehicle->make_model})");
            }
            if ($availableVehicles->count() > 10) {
                $this->line("  ... and " . ($availableVehicles->count() - 10) . " more");
            }
        }

        if ($availableDrivers->count() > 0) {
            $this->info('');
            $this->info('Available Drivers for Assignment:');
            foreach ($availableDrivers->take(10) as $driver) {
                $this->line("  - {$driver->name} ({$driver->license_number})");
            }
            if ($availableDrivers->count() > 10) {
                $this->line("  ... and " . ($availableDrivers->count() - 10) . " more");
            }
        }

        // Show recent assignments
        if ($statistics['recent_assignments']->count() > 0) {
            $this->info('');
            $this->info('Recent Assignment Activity:');
            foreach ($statistics['recent_assignments']->take(5) as $assignment) {
                $status = $assignment->status === 'active' ? '✓' : '○';
                $this->line("  {$status} {$assignment->vehicle->registration_number} → {$assignment->driver->name} ({$assignment->purpose})");
            }
        }

        // Show potential conflicts if requested
        if ($this->option('show-conflicts')) {
            $this->info('');
            $this->info('Checking for potential assignment conflicts...');
            
            // Check for drivers with expired licenses
            $driversWithExpiredLicenses = \App\Models\Driver::where('is_active', true)
                ->whereNotNull('license_expiry')
                ->where('license_expiry', '<', now())
                ->whereHas('activeAssignments')
                ->get();

            if ($driversWithExpiredLicenses->count() > 0) {
                $this->warn('Drivers with Expired Licenses (Active Assignments):');
                foreach ($driversWithExpiredLicenses as $driver) {
                    $this->line("  - {$driver->name}: License expired on {$driver->license_expiry}");
                }
            }

            // Check for unserviceable vehicles with assignments
            $unserviceableAssigned = \App\Models\Vehicle::where('asset_condition', 'UNSERVICEABLE')
                ->whereNotNull('driver_id')
                ->with('driver')
                ->get();

            if ($unserviceableAssigned->count() > 0) {
                $this->warn('Unserviceable Vehicles with Active Assignments:');
                foreach ($unserviceableAssigned as $vehicle) {
                    $this->line("  - {$vehicle->registration_number} assigned to {$vehicle->driver->name}");
                }
            }
        }

        // Recommendations
        $this->info('');
        $this->info('Recommendations:');
        
        if ($statistics['vehicles']['assignment_rate'] < 70) {
            $this->line("  • Vehicle utilization is low ({$statistics['vehicles']['assignment_rate']}%). Consider reviewing assignment policies.");
        }
        
        if ($statistics['drivers']['utilization_rate'] < 80) {
            $this->line("  • Driver utilization is low ({$statistics['drivers']['utilization_rate']}%). Consider optimizing driver assignments.");
        }
        
        if ($availableVehicles->count() > 0 && $availableDrivers->count() > 0) {
            $this->line("  • {$availableVehicles->count()} vehicles and {$availableDrivers->count()} drivers are available for new assignments.");
        }

        return Command::SUCCESS;
    }
}