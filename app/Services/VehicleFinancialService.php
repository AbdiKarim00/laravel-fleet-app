<?php

namespace App\Services;

use App\Models\Vehicle;
use App\Models\VehicleFinancial;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class VehicleFinancialService
{
    /**
     * Calculate depreciation for a vehicle
     */
    public function calculateDepreciation(Vehicle $vehicle, ?Carbon $asOfDate = null): array
    {
        $asOfDate = $asOfDate ?? Carbon::now();
        
        if (!$vehicle->amount || !$vehicle->depreciation_rate) {
            return [
                'annual_depreciation' => 0,
                'accumulated_depreciation' => 0,
                'net_book_value' => $vehicle->amount ?? 0,
                'years_owned' => 0,
                'months_owned' => 0,
            ];
        }

        $purchaseDate = Carbon::create($vehicle->year_of_purchase, 1, 1);
        $yearsOwned = $purchaseDate->diffInYears($asOfDate);
        $monthsOwned = $purchaseDate->diffInMonths($asOfDate);
        
        // Calculate annual depreciation
        $annualDepreciation = $vehicle->amount * ($vehicle->depreciation_rate / 100);
        
        // Calculate accumulated depreciation (straight-line method)
        $accumulatedDepreciation = min(
            $annualDepreciation * $yearsOwned,
            $vehicle->amount // Cannot depreciate more than original value
        );
        
        // Calculate net book value
        $netBookValue = max(0, $vehicle->amount - $accumulatedDepreciation);

        return [
            'annual_depreciation' => round($annualDepreciation, 2),
            'accumulated_depreciation' => round($accumulatedDepreciation, 2),
            'net_book_value' => round($netBookValue, 2),
            'years_owned' => $yearsOwned,
            'months_owned' => $monthsOwned,
            'depreciation_rate' => $vehicle->depreciation_rate,
            'original_value' => $vehicle->amount,
        ];
    }

    /**
     * Calculate declining balance depreciation
     */
    public function calculateDecliningBalanceDepreciation(Vehicle $vehicle, ?Carbon $asOfDate = null): array
    {
        $asOfDate = $asOfDate ?? Carbon::now();
        
        if (!$vehicle->amount || !$vehicle->depreciation_rate) {
            return $this->calculateDepreciation($vehicle, $asOfDate);
        }

        $purchaseDate = Carbon::create($vehicle->year_of_purchase, 1, 1);
        $yearsOwned = $purchaseDate->diffInYears($asOfDate);
        
        $currentValue = $vehicle->amount;
        $totalDepreciation = 0;
        
        for ($year = 1; $year <= $yearsOwned; $year++) {
            $yearlyDepreciation = $currentValue * ($vehicle->depreciation_rate / 100);
            $totalDepreciation += $yearlyDepreciation;
            $currentValue -= $yearlyDepreciation;
        }
        
        return [
            'annual_depreciation' => $vehicle->amount * ($vehicle->depreciation_rate / 100),
            'accumulated_depreciation' => round($totalDepreciation, 2),
            'net_book_value' => round(max(0, $currentValue), 2),
            'years_owned' => $yearsOwned,
            'method' => 'declining_balance',
        ];
    }

    /**
     * Update vehicle financial values
     */
    public function updateVehicleFinancials(Vehicle $vehicle): Vehicle
    {
        $financials = $this->calculateDepreciation($vehicle);
        
        $vehicle->update([
            'annual_depreciation' => $financials['annual_depreciation'],
            'accumulated_depreciation' => $financials['accumulated_depreciation'],
            'net_book_value' => $financials['net_book_value'],
        ]);

        // Log financial update
        $this->logFinancialUpdate($vehicle, $financials);

        return $vehicle->fresh();
    }

    /**
     * Log financial update
     */
    private function logFinancialUpdate(Vehicle $vehicle, array $financials): void
    {
        VehicleFinancial::create([
            'vehicle_id' => $vehicle->id,
            'calculation_date' => Carbon::now(),
            'original_value' => $vehicle->amount,
            'depreciation_rate' => $vehicle->depreciation_rate,
            'annual_depreciation' => $financials['annual_depreciation'],
            'accumulated_depreciation' => $financials['accumulated_depreciation'],
            'net_book_value' => $financials['net_book_value'],
            'years_owned' => $financials['years_owned'],
            'calculation_method' => 'straight_line',
        ]);
    }

    /**
     * Calculate disposal gain/loss
     */
    public function calculateDisposalGainLoss(Vehicle $vehicle, float $disposalValue): array
    {
        $financials = $this->calculateDepreciation($vehicle, $vehicle->date_of_disposal);
        $netBookValue = $financials['net_book_value'];
        
        $gainLoss = $disposalValue - $netBookValue;
        
        return [
            'disposal_value' => $disposalValue,
            'net_book_value' => $netBookValue,
            'gain_loss' => round($gainLoss, 2),
            'is_gain' => $gainLoss > 0,
            'percentage' => $netBookValue > 0 ? round(($gainLoss / $netBookValue) * 100, 2) : 0,
        ];
    }

    /**
     * Get vehicle financial history
     */
    public function getFinancialHistory(Vehicle $vehicle): Collection
    {
        return VehicleFinancial::where('vehicle_id', $vehicle->id)
            ->orderBy('calculation_date', 'desc')
            ->get();
    }

    /**
     * Generate depreciation schedule
     */
    public function generateDepreciationSchedule(Vehicle $vehicle, int $years = 10): array
    {
        if (!$vehicle->amount || !$vehicle->depreciation_rate) {
            return [];
        }

        $schedule = [];
        $purchaseDate = Carbon::create($vehicle->year_of_purchase, 1, 1);
        $annualDepreciation = $vehicle->amount * ($vehicle->depreciation_rate / 100);
        $accumulatedDepreciation = 0;

        for ($year = 0; $year <= $years; $year++) {
            $currentDate = $purchaseDate->copy()->addYears($year);
            
            if ($year > 0) {
                $accumulatedDepreciation += $annualDepreciation;
            }
            
            $netBookValue = max(0, $vehicle->amount - $accumulatedDepreciation);
            
            $schedule[] = [
                'year' => $year,
                'date' => $currentDate->format('Y-m-d'),
                'beginning_value' => $year === 0 ? $vehicle->amount : $schedule[$year - 1]['ending_value'],
                'depreciation' => $year === 0 ? 0 : $annualDepreciation,
                'accumulated_depreciation' => round($accumulatedDepreciation, 2),
                'ending_value' => round($netBookValue, 2),
            ];
            
            // Stop if fully depreciated
            if ($netBookValue <= 0) {
                break;
            }
        }

        return $schedule;
    }

    /**
     * Get fleet financial summary
     */
    public function getFleetFinancialSummary(): array
    {
        $vehicles = Vehicle::whereNull('date_of_disposal')->get();
        
        $totalOriginalValue = 0;
        $totalCurrentValue = 0;
        $totalDepreciation = 0;
        $vehiclesByCondition = [];
        $vehiclesByAge = [];

        foreach ($vehicles as $vehicle) {
            $financials = $this->calculateDepreciation($vehicle);
            
            $totalOriginalValue += $vehicle->amount ?? 0;
            $totalCurrentValue += $financials['net_book_value'];
            $totalDepreciation += $financials['accumulated_depreciation'];
            
            // Group by condition
            $condition = $vehicle->asset_condition;
            if (!isset($vehiclesByCondition[$condition])) {
                $vehiclesByCondition[$condition] = [
                    'count' => 0,
                    'original_value' => 0,
                    'current_value' => 0,
                ];
            }
            $vehiclesByCondition[$condition]['count']++;
            $vehiclesByCondition[$condition]['original_value'] += $vehicle->amount ?? 0;
            $vehiclesByCondition[$condition]['current_value'] += $financials['net_book_value'];
            
            // Group by age
            $ageGroup = $this->getAgeGroup($financials['years_owned']);
            if (!isset($vehiclesByAge[$ageGroup])) {
                $vehiclesByAge[$ageGroup] = [
                    'count' => 0,
                    'original_value' => 0,
                    'current_value' => 0,
                ];
            }
            $vehiclesByAge[$ageGroup]['count']++;
            $vehiclesByAge[$ageGroup]['original_value'] += $vehicle->amount ?? 0;
            $vehiclesByAge[$ageGroup]['current_value'] += $financials['net_book_value'];
        }

        return [
            'total_vehicles' => $vehicles->count(),
            'total_original_value' => round($totalOriginalValue, 2),
            'total_current_value' => round($totalCurrentValue, 2),
            'total_depreciation' => round($totalDepreciation, 2),
            'depreciation_percentage' => $totalOriginalValue > 0 ? round(($totalDepreciation / $totalOriginalValue) * 100, 2) : 0,
            'by_condition' => $vehiclesByCondition,
            'by_age' => $vehiclesByAge,
        ];
    }

    /**
     * Get age group for vehicle
     */
    private function getAgeGroup(int $years): string
    {
        if ($years <= 2) return '0-2 years';
        if ($years <= 5) return '3-5 years';
        if ($years <= 10) return '6-10 years';
        return '10+ years';
    }

    /**
     * Calculate total cost of ownership
     */
    public function calculateTotalCostOfOwnership(Vehicle $vehicle): array
    {
        $financials = $this->calculateDepreciation($vehicle);
        
        // Get maintenance costs
        $maintenanceCosts = $vehicle->maintenances()->sum('cost') ?? 0;
        
        // Get fuel costs
        $fuelCosts = $vehicle->fuelLogs()->sum('cost') ?? 0;
        
        // Calculate insurance and other costs (placeholder - would come from other tables)
        $insuranceCosts = 0; // Would be calculated from insurance records
        $registrationCosts = 0; // Would be calculated from registration records
        
        $totalCosts = $financials['accumulated_depreciation'] + $maintenanceCosts + $fuelCosts + $insuranceCosts + $registrationCosts;
        
        return [
            'depreciation' => $financials['accumulated_depreciation'],
            'maintenance' => round($maintenanceCosts, 2),
            'fuel' => round($fuelCosts, 2),
            'insurance' => round($insuranceCosts, 2),
            'registration' => round($registrationCosts, 2),
            'total_cost' => round($totalCosts, 2),
            'cost_per_year' => $financials['years_owned'] > 0 ? round($totalCosts / $financials['years_owned'], 2) : 0,
        ];
    }

    /**
     * Bulk update all vehicle financials
     */
    public function bulkUpdateFinancials(): array
    {
        $vehicles = Vehicle::whereNull('date_of_disposal')->get();
        $updated = 0;
        $errors = [];

        foreach ($vehicles as $vehicle) {
            try {
                $this->updateVehicleFinancials($vehicle);
                $updated++;
            } catch (\Exception $e) {
                $errors[] = "Vehicle {$vehicle->registration_number}: " . $e->getMessage();
            }
        }

        return [
            'updated' => $updated,
            'errors' => $errors,
            'total' => $vehicles->count(),
        ];
    }
}