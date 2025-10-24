<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use App\Services\VehicleFinancialService;
use App\Services\VehicleSearchReportingService;
use App\Services\BudgetTrackingService;
use App\Models\Budget;
use App\Models\BudgetTransaction;
use App\Models\Vehicle;

class FleetAnalyticsService
{
    protected $vehicleFinancialService;

    protected $vehicleSearchReportingService;

    protected $budgetTrackingService;

    public function __construct(VehicleFinancialService $vehicleFinancialService, VehicleSearchReportingService $vehicleSearchReportingService, BudgetTrackingService $budgetTrackingService)
    {
        $this->vehicleFinancialService = $vehicleFinancialService;
        $this->vehicleSearchReportingService = $vehicleSearchReportingService;
        $this->budgetTrackingService = $budgetTrackingService;
    }

    public function getCostAnalysis(): array
    {
        try {
            $startDate = Carbon::now()->startOfMonth();
            $endDate = Carbon::now()->endOfMonth();

            // Get overall cost summary from VehicleSearchReportingService
            $costSummary = $this->vehicleSearchReportingService->generateCostAnalysisReport(['start_date' => $startDate->toDateString(), 'end_date' => $endDate->toDateString()])['summary'] ?? [];

            // Get a list of all vehicles to calculate total cost of ownership for each
            $vehicles = \App\Models\Vehicle::all();
            $totalFuelCost = 0;
            $totalMaintenanceCost = 0;
            $totalDepreciation = 0;

            foreach ($vehicles as $vehicle) {
                $tco = $this->vehicleFinancialService->calculateTotalCostOfOwnership($vehicle);
                $totalFuelCost += $tco['fuel'];
                $totalMaintenanceCost += $tco['maintenance'];
                $totalDepreciation += $tco['depreciation'];
            }

            $totalCosts = $totalFuelCost + $totalMaintenanceCost + $totalDepreciation; // Placeholder for other costs if any
            $averageCostPerKm = $costSummary['avg_cost_per_km'] ?? 0;

            return [
                'total_fuel_cost_month' => round($totalFuelCost, 2),
                'total_maintenance_cost_month' => round($totalMaintenanceCost, 2),
                'average_cost_per_km' => round($averageCostPerKm, 2),
                'cost_breakdown' => [
                    'fuel' => $totalCosts > 0 ? round(($totalFuelCost / $totalCosts) * 100, 2) : 0,
                    'maintenance' => $totalCosts > 0 ? round(($totalMaintenanceCost / $totalCosts) * 100, 2) : 0,
                    'depreciation' => $totalCosts > 0 ? round(($totalDepreciation / $totalCosts) * 100, 2) : 0,
                    'other' => 100 - (
                        ($totalCosts > 0 ? round(($totalFuelCost / $totalCosts) * 100, 2) : 0) +
                        ($totalCosts > 0 ? round(($totalMaintenanceCost / $totalCosts) * 100, 2) : 0) +
                        ($totalCosts > 0 ? round(($totalDepreciation / $totalCosts) * 100, 2) : 0)
                    ),
                ],
                'cost_trends_7_days' => [], // This would require historical data and a more complex implementation
            ];
        } catch (\Exception $e) {
            Log::error('Failed to get cost analysis', ['error' => $e->getMessage()]);
            return [
                'total_fuel_cost_month' => 0,
                'total_maintenance_cost_month' => 0,
                'average_cost_per_km' => 0,
                'cost_breakdown' => [],
                'cost_trends_7_days' => [],
            ];
        }
    }

    public function getBudgetMonitoring(): array
    {
        try {
            // For simplicity, we'll assume there's an active main fleet budget.
            // In a real application, you might pass a budget ID or determine it dynamically.
            $activeBudget = \App\Models\Budget::active()->first();

            if (!$activeBudget) {
                return [
                    'monthly_budget' => 0,
                    'spent_this_month' => 0,
                    'remaining_budget' => 0,
                    'budget_variance_percent' => 0,
                    'over_budget_alerts' => ['No active budget found for monitoring.'],
                ];
            }

            $budgetOverview = $this->budgetTrackingService->getBudgetOverview($activeBudget->id);
            $financialSummary = $budgetOverview['financial_summary'];
            $varianceAnalysis = $budgetOverview['variance_analysis'];
            $alerts = $budgetOverview['alerts'];

            // Calculate monthly spent amount (sum of transactions for the current month)
            $spentThisMonth = \App\Models\BudgetTransaction::where('budget_id', $activeBudget->id)
                ->whereBetween('transaction_date', [Carbon::now()->startOfMonth(), Carbon::now()->endOfMonth()])
                ->sum('amount');

            return [
                'monthly_budget' => round($financialSummary['total_allocated'] ?? 0, 2),
                'spent_this_month' => round($spentThisMonth, 2),
                'remaining_budget' => round(($financialSummary['total_allocated'] ?? 0) - $spentThisMonth, 2),
                'budget_variance_percent' => round($varianceAnalysis['overall_variance_percentage'] ?? 0, 2),
                'over_budget_alerts' => array_column($alerts, 'message'),
            ];
        } catch (\Exception $e) {
            Log::error('Failed to get budget monitoring', ['error' => $e->getMessage()]);
            return [
                'monthly_budget' => 0,
                'spent_this_month' => 0,
                'remaining_budget' => 0,
                'budget_variance_percent' => 0,
                'over_budget_alerts' => [],
            ];
        }
    }

    public function getDepreciationCalculations(): array
    {
        try {
            $vehicles = \App\Models\Vehicle::all();
            $totalDepreciationValue = 0;
            $totalNetBookValue = 0;
            $vehiclesApproachingZeroValue = 0;
            $depreciationByVehicleType = [];

            foreach ($vehicles as $vehicle) {
                $depreciationData = $this->vehicleFinancialService->calculateDepreciation($vehicle);
                $totalDepreciationValue += $depreciationData['accumulated_depreciation'];
                $totalNetBookValue += $depreciationData['current_net_book_value'];

                if (($depreciationData['current_net_book_value'] / $depreciationData['purchase_price']) < 0.10) { // Less than 10% of purchase price
                    $vehiclesApproachingZeroValue++;
                }

                $vehicleType = $vehicle->type ?? 'other';
                if (!isset($depreciationByVehicleType[$vehicleType])) {
                    $depreciationByVehicleType[$vehicleType] = 0;
                }
                $depreciationByVehicleType[$vehicleType] += $depreciationData['accumulated_depreciation'];
            }

            $averageDepreciationRate = count($vehicles) > 0
                ? ($totalDepreciationValue / array_sum(array_column($vehicles->toArray(), 'amount'))) * 100
                : 0;

            return [
                'total_depreciation_value' => round($totalDepreciationValue, 2),
                'total_net_book_value' => round($totalNetBookValue, 2),
                'average_depreciation_rate' => round($averageDepreciationRate, 2),
                'vehicles_approaching_zero_value' => $vehiclesApproachingZeroValue,
                'depreciation_by_vehicle_type' => $depreciationByVehicleType,
            ];
        } catch (\Exception $e) {
            Log::error('Failed to get depreciation calculations', ['error' => $e->getMessage()]);
            return [
                'total_depreciation_value' => 0,
                'average_depreciation_rate' => 0,
                'vehicles_approaching_zero_value' => 0,
                'depreciation_by_vehicle_type' => [],
            ];
        }
    }

    public function getFinancialReporting(): array
    {
        try {
            // For simplicity, we'll use the same active budget logic as for budget monitoring.
            $activeBudget = \App\Models\Budget::active()->first();

            if (!$activeBudget) {
                return [
                    'profit_loss_statement' => ['message' => 'No active budget found.'],
                    'balance_sheet_summary' => ['message' => 'No active budget found.'],
                    'cash_flow_summary' => ['message' => 'No active budget found.'],
                    'forecasting' => ['message' => 'No active budget found.'],
                ];
            }

            $budgetOverview = $this->budgetTrackingService->getBudgetOverview($activeBudget->id);
            $financialSummary = $budgetOverview['financial_summary'];
            $forecast = $this->budgetTrackingService->generateBudgetForecast($activeBudget);

            // For profit/loss, balance sheet, and cash flow, we'd typically need more detailed accounting data.
            // For now, we'll use aggregated data from budget and vehicle financials.
            $totalRevenue = 0; // Assuming no direct revenue tracking in this context yet
            $totalExpenses = ($financialSummary['total_spent'] ?? 0)
                + $this->getSumOfAllVehicleCostsForPeriod(Carbon::now()->startOfYear(), Carbon::now()->endOfYear());
            $netProfit = $totalRevenue - $totalExpenses;

            $totalAssets = $this->getTotalFleetAssetValue();
            $totalLiabilities = 0; // Placeholder
            $equity = $totalAssets - $totalLiabilities;

            return [
                'profit_loss_statement' => [
                    'revenue' => round($totalRevenue, 2),
                    'expenses' => round($totalExpenses, 2),
                    'net_profit' => round($netProfit, 2),
                    'period' => 'Year to Date',
                ],
                'balance_sheet_summary' => [
                    'assets' => round($totalAssets, 2),
                    'liabilities' => round($totalLiabilities, 2),
                    'equity' => round($equity, 2),
                    'as_of_date' => Carbon::now()->format('Y-m-d'),
                ],
                'cash_flow_summary' => [
                    'operating_activities' => 0, // Requires detailed transaction type tracking
                    'investing_activities' => 0, // Requires detailed transaction type tracking
                    'financing_activities' => 0, // Requires detailed transaction type tracking
                    'summary_available' => false,
                ],
                'forecasting' => $forecast,
            ];
        } catch (\Exception $e) {
            Log::error('Failed to get financial reporting', ['error' => $e->getMessage()]);
            return [
                'profit_loss_statement' => [],
                'balance_sheet_summary' => [],
                'cash_flow_summary' => [],
            ];
        }
    }

    /**
     * Helper to get total costs for all vehicles over a period.
     */
    private function getSumOfAllVehicleCostsForPeriod(Carbon $startDate, Carbon $endDate): float
    {
        $totalCost = 0;
        $vehicles = \App\Models\Vehicle::all();

        foreach ($vehicles as $vehicle) {
            $tco = $this->vehicleFinancialService->calculateTotalCostOfOwnership($vehicle);
            // This simple sum might not perfectly align with a specific period for all cost types
            // For fuel and maintenance, we'd need to filter logs/maintenances by date
            // For this iteration, we use the total accumulated for TCO.
            $totalCost += $tco['total_cost'];
        }

        return $totalCost;
    }

    /**
     * Helper to get the total asset value of the fleet.
     */
    private function getTotalFleetAssetValue(): float
    {
        $totalAssetValue = 0;
        $vehicles = \App\Models\Vehicle::all();

        foreach ($vehicles as $vehicle) {
            $depreciationData = $this->vehicleFinancialService->calculateDepreciation($vehicle);
            $totalAssetValue += $depreciationData['current_net_book_value'];
        }

        return $totalAssetValue;
    }
}
