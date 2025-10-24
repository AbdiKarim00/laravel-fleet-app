<?php

namespace App\Console\Commands;

use App\Services\VehicleFinancialService;
use Illuminate\Console\Command;

class UpdateVehicleFinancials extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'vehicles:update-financials {--vehicle=* : Specific vehicle IDs to update}';

    /**
     * The console command description.
     */
    protected $description = 'Update financial calculations for all vehicles or specific vehicles';

    /**
     * Execute the console command.
     */
    public function handle(VehicleFinancialService $financialService): int
    {
        $this->info('Updating vehicle financial calculations...');

        $vehicleIds = $this->option('vehicle');
        
        if (!empty($vehicleIds)) {
            // Update specific vehicles
            $updated = 0;
            $errors = [];
            
            foreach ($vehicleIds as $vehicleId) {
                try {
                    $vehicle = \App\Models\Vehicle::findOrFail($vehicleId);
                    $financialService->updateVehicleFinancials($vehicle);
                    $updated++;
                    $this->info("Updated vehicle: {$vehicle->registration_number}");
                } catch (\Exception $e) {
                    $errors[] = "Vehicle ID {$vehicleId}: " . $e->getMessage();
                    $this->error("Failed to update vehicle ID {$vehicleId}: " . $e->getMessage());
                }
            }
            
            $this->info("Updated {$updated} vehicles.");
            if (!empty($errors)) {
                $this->warn(count($errors) . " errors occurred.");
            }
        } else {
            // Update all vehicles
            $result = $financialService->bulkUpdateFinancials();
            
            $this->info("Updated {$result['updated']} out of {$result['total']} vehicles.");
            
            if (!empty($result['errors'])) {
                $this->warn(count($result['errors']) . " errors occurred:");
                foreach ($result['errors'] as $error) {
                    $this->error($error);
                }
            }
        }

        // Show fleet summary
        $this->info('');
        $this->info('Fleet Financial Summary:');
        $summary = $financialService->getFleetFinancialSummary();
        
        $this->table(
            ['Metric', 'Value'],
            [
                ['Total Vehicles', $summary['total_vehicles']],
                ['Total Original Value', 'KES ' . number_format($summary['total_original_value'], 2)],
                ['Total Current Value', 'KES ' . number_format($summary['total_current_value'], 2)],
                ['Total Depreciation', 'KES ' . number_format($summary['total_depreciation'], 2)],
                ['Depreciation Percentage', $summary['depreciation_percentage'] . '%'],
            ]
        );

        return Command::SUCCESS;
    }
}