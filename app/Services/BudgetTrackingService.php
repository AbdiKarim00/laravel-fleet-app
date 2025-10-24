<?php

namespace App\Services;

use App\Models\Budget;
use App\Models\BudgetAllocation;
use App\Models\BudgetTransaction;
use App\Models\Vehicle;
use App\Models\Pool;
use App\Models\Department;
use App\Models\Project;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

class BudgetTrackingService
{
    public function __construct(
        private AnalyticsService $analyticsService,
        private VehicleFinancialService $vehicleFinancialService
    ) {}

    /**
     * Create annual budget with allocations for Kenyan State Department
     */
    public function createAnnualBudget(array $budgetData): Budget
    {
        return DB::transaction(function () use ($budgetData) {
            // Create main budget
            $budget = Budget::create([
                'name' => $budgetData['name'],
                'fiscal_year' => $budgetData['fiscal_year'],
                'total_amount' => $budgetData['total_amount'],
                'currency' => $budgetData['currency'] ?? 'KES', // Kenyan Shilling
                'start_date' => $budgetData['start_date'],
                'end_date' => $budgetData['end_date'],
                'status' => 'draft',
                'created_by' => auth()->id(),
                'description' => $budgetData['description'] ?? null,
                'budget_type' => $budgetData['budget_type'] ?? 'operational', // operational, development, emergency
                'ministry_code' => $budgetData['ministry_code'] ?? 'STATE-DEPT',
                'vote_head' => $budgetData['vote_head'] ?? null,
                'program_code' => $budgetData['program_code'] ?? null,
            ]);

            // Create budget allocations for Kenyan government context
            foreach ($budgetData['allocations'] as $allocation) {
                BudgetAllocation::create([
                    'budget_id' => $budget->id,
                    'category' => $allocation['category'], // fuel, maintenance, vehicle_acquisition, insurance, etc.
                    'subcategory' => $allocation['subcategory'] ?? null,
                    'allocated_amount' => $allocation['amount'],
                    'department_id' => $allocation['department_id'] ?? null,
                    'pool_id' => $allocation['pool_id'] ?? null,
                    'project_id' => $allocation['project_id'] ?? null,
                    'vehicle_type' => $allocation['vehicle_type'] ?? null,
                    'quarter_1_amount' => $allocation['q1_amount'] ?? ($allocation['amount'] * 0.25),
                    'quarter_2_amount' => $allocation['q2_amount'] ?? ($allocation['amount'] * 0.25),
                    'quarter_3_amount' => $allocation['q3_amount'] ?? ($allocation['amount'] * 0.25),
                    'quarter_4_amount' => $allocation['q4_amount'] ?? ($allocation['amount'] * 0.25),
                    'economic_code' => $allocation['economic_code'] ?? null, // GoK economic classification
                    'item_code' => $allocation['item_code'] ?? null, // Specific item classification
                    'funding_source' => $allocation['funding_source'] ?? 'exchequer', // exchequer, donor, internally_generated
                ]);
            }

            return $budget->load('allocations');
        });
    }

    /**
     * Get comprehensive budget overview for State Department
     */
    public function getBudgetOverview(int $budgetId): array
    {
        $budget = Budget::with(['allocations.department', 'allocations.pool', 'allocations.project', 'transactions'])->findOrFail($budgetId);
        
        $overview = [
            'budget_info' => [
                'id' => $budget->id,
                'name' => $budget->name,
                'fiscal_year' => $budget->fiscal_year,
                'total_amount' => $budget->total_amount,
                'currency' => $budget->currency,
                'status' => $budget->status,
                'budget_type' => $budget->budget_type,
                'ministry_code' => $budget->ministry_code,
                'vote_head' => $budget->vote_head,
                'program_code' => $budget->program_code,
                'period' => [
                    'start_date' => $budget->start_date,
                    'end_date' => $budget->end_date,
                    'days_total' => $budget->start_date->diffInDays($budget->end_date),
                    'days_elapsed' => $budget->start_date->diffInDays(now()),
                    'days_remaining' => now()->diffInDays($budget->end_date),
                    'progress_percentage' => $this->calculateTimeProgress($budget),
                ],
            ],
            'financial_summary' => $this->calculateBudgetSummary($budget),
            'category_breakdown' => $this->getCategoryBreakdown($budget),
            'department_breakdown' => $this->getDepartmentBreakdown($budget),
            'project_breakdown' => $this->getProjectBreakdown($budget),
            'pool_breakdown' => $this->getPoolBreakdown($budget),
            'quarterly_analysis' => $this->getQuarterlyAnalysis($budget),
            'variance_analysis' => $this->calculateVarianceAnalysis($budget),
            'burn_rate_analysis' => $this->calculateBurnRateAnalysis($budget),
            'forecasting' => $this->generateBudgetForecast($budget),
            'compliance_status' => $this->checkGovernmentCompliance($budget),
            'alerts' => $this->generateBudgetAlerts($budget),
        ];

        return $overview;
    }

    /**
     * Record transaction with government compliance tracking
     */
    public function recordTransaction(array $transactionData): BudgetTransaction
    {
        // Find appropriate budget allocation
        $allocation = BudgetAllocation::where('budget_id', $transactionData['budget_id'])
            ->where('category', $transactionData['category'])
            ->when(isset($transactionData['department_id']), fn($q) => 
                $q->where('department_id', $transactionData['department_id']))
            ->when(isset($transactionData['pool_id']), fn($q) => 
                $q->where('pool_id', $transactionData['pool_id']))
            ->when(isset($transactionData['project_id']), fn($q) => 
                $q->where('project_id', $transactionData['project_id']))
            ->when(isset($transactionData['vehicle_type']), fn($q) => 
                $q->where('vehicle_type', $transactionData['vehicle_type']))
            ->first();

        if (!$allocation) {
            throw new \Exception('No matching budget allocation found for this transaction');
        }

        // Check if transaction exceeds allocation
        $newSpentAmount = $allocation->spent_amount + $transactionData['amount'];
        if ($newSpentAmount > $allocation->allocated_amount && !($transactionData['override_limit'] ?? false)) {
            throw new \Exception('Transaction exceeds allocated budget. Requires authorization override.');
        }

        $transaction = BudgetTransaction::create([
            'budget_id' => $transactionData['budget_id'],
            'budget_allocation_id' => $allocation->id,
            'transaction_type' => $transactionData['type'], // expense, adjustment, transfer, virement
            'category' => $transactionData['category'],
            'subcategory' => $transactionData['subcategory'] ?? null,
            'amount' => $transactionData['amount'],
            'transaction_date' => $transactionData['date'] ?? now(),
            'description' => $transactionData['description'],
            'reference_type' => $transactionData['reference_type'] ?? null,
            'reference_id' => $transactionData['reference_id'] ?? null,
            'department_id' => $transactionData['department_id'] ?? null,
            'pool_id' => $transactionData['pool_id'] ?? null,
            'project_id' => $transactionData['project_id'] ?? null,
            'vehicle_id' => $transactionData['vehicle_id'] ?? null,
            'vendor_name' => $transactionData['vendor_name'] ?? null,
            'invoice_number' => $transactionData['invoice_number'] ?? null,
            'lpo_number' => $transactionData['lpo_number'] ?? null, // Local Purchase Order
            'payment_voucher' => $transactionData['payment_voucher'] ?? null,
            'economic_code' => $transactionData['economic_code'] ?? $allocation->economic_code,
            'item_code' => $transactionData['item_code'] ?? $allocation->item_code,
            'funding_source' => $transactionData['funding_source'] ?? $allocation->funding_source,
            'approved_by' => $transactionData['approved_by'] ?? null,
            'created_by' => auth()->id(),
            'compliance_status' => 'pending_review',
        ]);

        // Update allocation spent amount
        $allocation->increment('spent_amount', $transactionData['amount']);

        // Check for budget alerts and compliance
        $this->checkBudgetThresholds($allocation);
        $this->checkComplianceRequirements($transaction);

        return $transaction;
    }

    /**
     * Get department-wise breakdown
     */
    private function getDepartmentBreakdown(Budget $budget): array
    {
        return $budget->allocations->groupBy('department_id')->map(function ($allocations, $departmentId) {
            $department = Department::find($departmentId);
            $allocated = $allocations->sum('allocated_amount');
            $spent = $allocations->sum('spent_amount');
            $remaining = $allocated - $spent;
            $spentPercentage = $allocated > 0 ? ($spent / $allocated) * 100 : 0;

            return [
                'department_id' => $departmentId,
                'department_name' => $department?->name ?? 'Unassigned',
                'allocated' => $allocated,
                'spent' => $spent,
                'remaining' => $remaining,
                'spent_percentage' => round($spentPercentage, 2),
                'status' => $this->getCategoryStatus($spentPercentage),
                'categories' => $allocations->groupBy('category')->map(function ($catAllocations, $category) {
                    $catAllocated = $catAllocations->sum('allocated_amount');
                    $catSpent = $catAllocations->sum('spent_amount');
                    return [
                        'category' => $category,
                        'allocated' => $catAllocated,
                        'spent' => $catSpent,
                        'remaining' => $catAllocated - $catSpent,
                        'spent_percentage' => $catAllocated > 0 ? round(($catSpent / $catAllocated) * 100, 2) : 0,
                    ];
                })->values(),
            ];
        })->values()->toArray();
    }

    /**
     * Get project-wise breakdown
     */
    private function getProjectBreakdown(Budget $budget): array
    {
        return $budget->allocations->groupBy('project_id')->map(function ($allocations, $projectId) {
            $project = Project::find($projectId);
            $allocated = $allocations->sum('allocated_amount');
            $spent = $allocations->sum('spent_amount');
            $remaining = $allocated - $spent;
            $spentPercentage = $allocated > 0 ? ($spent / $allocated) * 100 : 0;

            return [
                'project_id' => $projectId,
                'project_name' => $project?->name ?? 'General Operations',
                'project_code' => $project?->code ?? null,
                'allocated' => $allocated,
                'spent' => $spent,
                'remaining' => $remaining,
                'spent_percentage' => round($spentPercentage, 2),
                'status' => $this->getCategoryStatus($spentPercentage),
                'funding_sources' => $allocations->groupBy('funding_source')->map(function ($fundAllocations, $source) {
                    return [
                        'source' => $source,
                        'allocated' => $fundAllocations->sum('allocated_amount'),
                        'spent' => $fundAllocations->sum('spent_amount'),
                    ];
                })->values(),
            ];
        })->values()->toArray();
    }

    /**
     * Get pool-wise breakdown
     */
    private function getPoolBreakdown(Budget $budget): array
    {
        return $budget->allocations->groupBy('pool_id')->map(function ($allocations, $poolId) {
            $pool = Pool::find($poolId);
            $allocated = $allocations->sum('allocated_amount');
            $spent = $allocations->sum('spent_amount');
            $remaining = $allocated - $spent;
            $spentPercentage = $allocated > 0 ? ($spent / $allocated) * 100 : 0;

            return [
                'pool_id' => $poolId,
                'pool_name' => $pool?->name ?? 'General Pool',
                'pool_type' => $pool?->pool_type ?? null,
                'allocated' => $allocated,
                'spent' => $spent,
                'remaining' => $remaining,
                'spent_percentage' => round($spentPercentage, 2),
                'status' => $this->getCategoryStatus($spentPercentage),
                'vehicle_count' => $pool?->vehicles()->count() ?? 0,
                'utilization_rate' => $this->calculatePoolUtilizationRate($pool),
            ];
        })->values()->toArray();
    }

    /**
     * Get quarterly analysis for government reporting
     */
    private function getQuarterlyAnalysis(Budget $budget): array
    {
        $quarters = [];
        $currentQuarter = $this->getCurrentQuarter($budget);
        
        for ($q = 1; $q <= 4; $q++) {
            $quarterAllocated = $budget->allocations->sum("quarter_{$q}_amount");
            $quarterSpent = $this->getQuarterlySpending($budget, $q);
            $quarterRemaining = $quarterAllocated - $quarterSpent;
            $spentPercentage = $quarterAllocated > 0 ? ($quarterSpent / $quarterAllocated) * 100 : 0;
            
            $quarters[] = [
                'quarter' => $q,
                'is_current' => $q === $currentQuarter,
                'allocated' => $quarterAllocated,
                'spent' => $quarterSpent,
                'remaining' => $quarterRemaining,
                'spent_percentage' => round($spentPercentage, 2),
                'status' => $this->getQuarterStatus($q, $currentQuarter, $spentPercentage),
                'absorption_rate' => round($spentPercentage, 2), // Government term for spending rate
            ];
        }

        return [
            'quarters' => $quarters,
            'current_quarter' => $currentQuarter,
            'overall_absorption' => $this->calculateOverallAbsorptionRate($budget),
            'quarterly_targets' => $this->getQuarterlyTargets($budget),
        ];
    }

    /**
     * Check government compliance requirements
     */
    private function checkGovernmentCompliance(Budget $budget): array
    {
        $compliance = [
            'pfm_compliance' => $this->checkPFMCompliance($budget), // Public Financial Management
            'procurement_compliance' => $this->checkProcurementCompliance($budget),
            'audit_readiness' => $this->checkAuditReadiness($budget),
            'reporting_status' => $this->checkReportingStatus($budget),
            'variance_limits' => $this->checkVarianceLimits($budget),
            'virement_status' => $this->checkVirementStatus($budget), // Budget reallocation
        ];

        return $compliance;
    }

    /**
     * Generate budget forecast with seasonal adjustments for Kenya
     */
    public function generateBudgetForecast(Budget $budget): array
    {
        $historicalData = $this->getHistoricalSpendingPatterns($budget);
        $seasonalFactors = $this->calculateKenyanSeasonalFactors($budget);
        
        $remainingMonths = now()->diffInMonths($budget->end_date);
        $monthlyForecasts = [];
        
        for ($i = 1; $i <= $remainingMonths; $i++) {
            $forecastMonth = now()->addMonths($i);
            $baseSpend = $this->calculateBaseMonthlySpend($budget);
            
            // Adjust for Kenyan seasonal factors (dry season fuel costs, rainy season maintenance)
            $seasonalAdjustment = $seasonalFactors[$forecastMonth->month] ?? 1.0;
            
            // Adjust for government spending patterns (end of fiscal year rush)
            $governmentAdjustment = $this->getGovernmentSpendingAdjustment($forecastMonth, $budget);
            
            $forecastAmount = $baseSpend * $seasonalAdjustment * $governmentAdjustment;
            
            $monthlyForecasts[] = [
                'month' => $forecastMonth->format('Y-m'),
                'forecast_amount' => round($forecastAmount, 2),
                'confidence_level' => $this->calculateForecastConfidence($budget, $i),
                'seasonal_factor' => $seasonalAdjustment,
                'government_factor' => $governmentAdjustment,
                'absorption_target' => $this->getMonthlyAbsorptionTarget($forecastMonth, $budget),
            ];
        }

        return [
            'monthly_forecasts' => $monthlyForecasts,
            'total_forecast' => round(array_sum(array_column($monthlyForecasts, 'forecast_amount')), 2),
            'forecast_accuracy' => $this->calculateForecastAccuracy($budget),
            'risk_factors' => $this->identifyKenyanBudgetRisks($budget),
            'absorption_projection' => $this->projectAbsorptionRate($budget),
        ];
    }

    /**
     * Generate budget alerts specific to government requirements
     */
    private function generateBudgetAlerts(Budget $budget): array
    {
        $alerts = [];
        $timeProgress = $this->calculateTimeProgress($budget);
        $currentQuarter = $this->getCurrentQuarter($budget);

        foreach ($budget->allocations as $allocation) {
            $spentPercentage = $allocation->allocated_amount > 0 ? 
                ($allocation->spent_amount / $allocation->allocated_amount) * 100 : 0;

            // Over-spending alert
            if ($spentPercentage > 90) {
                $alerts[] = [
                    'type' => 'overspending',
                    'severity' => $spentPercentage > 100 ? 'critical' : 'high',
                    'category' => $allocation->category,
                    'department' => $allocation->department?->name,
                    'project' => $allocation->project?->name,
                    'message' => "Budget {$spentPercentage}% absorbed for {$allocation->category}",
                    'amount_over' => max(0, $allocation->spent_amount - $allocation->allocated_amount),
                    'recommendation' => 'Consider virement or supplementary budget request',
                    'compliance_impact' => 'May require Treasury approval for excess spending',
                ];
            }

            // Low absorption alert (government concern)
            $expectedAbsorption = $this->getExpectedAbsorptionRate($currentQuarter);
            if ($spentPercentage < ($expectedAbsorption - 15) && $timeProgress > 25) {
                $alerts[] = [
                    'type' => 'low_absorption',
                    'severity' => 'medium',
                    'category' => $allocation->category,
                    'department' => $allocation->department?->name,
                    'message' => "Low absorption rate: {$spentPercentage}% (expected {$expectedAbsorption}%)",
                    'recommendation' => 'Accelerate implementation or consider reallocation',
                    'compliance_impact' => 'May affect future budget allocations',
                ];
            }

            // Quarterly target alert
            $quarterlyTarget = $allocation->{"quarter_{$currentQuarter}_amount"};
            $quarterlySpent = $this->getQuarterlySpendingForAllocation($allocation, $currentQuarter);
            if ($quarterlySpent < ($quarterlyTarget * 0.7) && $this->isQuarterEndApproaching($currentQuarter)) {
                $alerts[] = [
                    'type' => 'quarterly_target',
                    'severity' => 'high',
                    'category' => $allocation->category,
                    'message' => "Q{$currentQuarter} target at risk: " . round(($quarterlySpent / $quarterlyTarget) * 100, 1) . "% achieved",
                    'recommendation' => 'Expedite pending procurements and payments',
                ];
            }

            // Compliance alert
            if ($this->hasComplianceIssues($allocation)) {
                $alerts[] = [
                    'type' => 'compliance',
                    'severity' => 'high',
                    'category' => $allocation->category,
                    'message' => 'Compliance issues detected in budget allocation',
                    'recommendation' => 'Review procurement and payment processes',
                    'compliance_impact' => 'May trigger audit queries',
                ];
            }
        }

        // Add fiscal year-end alerts
        if ($this->isFiscalYearEndApproaching($budget)) {
            $alerts[] = [
                'type' => 'fiscal_year_end',
                'severity' => 'high',
                'message' => 'Fiscal year ending soon - expedite pending expenditures',
                'recommendation' => 'Complete all commitments before year-end',
                'compliance_impact' => 'Unspent funds may lapse to Treasury',
            ];
        }

        return $alerts;
    }

    /**
     * Get budget performance dashboard for State Department
     */
    public function getBudgetDashboard(int $budgetId): array
    {
        $budget = Budget::with(['allocations', 'transactions'])->findOrFail($budgetId);
        
        return [
            'summary' => $this->calculateBudgetSummary($budget),
            'absorption_metrics' => $this->getAbsorptionMetrics($budget),
            'top_spending_categories' => $this->getTopSpendingCategories($budget),
            'department_performance' => $this->getDepartmentPerformance($budget),
            'project_performance' => $this->getProjectPerformance($budget),
            'monthly_trend' => $this->getMonthlySpendingTrend($budget),
            'quarterly_progress' => $this->getQuarterlyProgress($budget),
            'compliance_dashboard' => $this->getComplianceDashboard($budget),
            'recent_transactions' => $this->getRecentTransactions($budget, 10),
            'pending_approvals' => $this->getPendingApprovals($budget),
            'budget_health_score' => $this->calculateBudgetHealthScore($budget),
            'key_metrics' => [
                'days_remaining' => now()->diffInDays($budget->end_date),
                'current_quarter' => $this->getCurrentQuarter($budget),
                'absorption_rate' => $this->calculateOverallAbsorptionRate($budget),
                'variance_percentage' => $this->calculateOverallVariance($budget),
                'compliance_score' => $this->calculateComplianceScore($budget),
            ],
        ];
    }

    // Helper methods for Kenyan government context
    private function calculateKenyanSeasonalFactors(Budget $budget): array
    {
        // Kenyan seasonal patterns: dry seasons (Jan-Mar, Jul-Sep), rainy seasons (Apr-Jun, Oct-Dec)
        return [
            1 => 1.1,  // January - dry season, higher fuel costs
            2 => 1.1,  // February - dry season
            3 => 1.0,  // March - end of dry season
            4 => 1.2,  // April - long rains, higher maintenance
            5 => 1.2,  // May - long rains
            6 => 1.1,  // June - end of long rains
            7 => 1.0,  // July - dry season
            8 => 1.0,  // August - dry season
            9 => 1.0,  // September - dry season
            10 => 1.1, // October - short rains
            11 => 1.1, // November - short rains
            12 => 1.3, // December - end of fiscal year rush + short rains
        ];
    }

    private function getGovernmentSpendingAdjustment(Carbon $month, Budget $budget): float
    {
        // Government spending patterns - higher spending towards fiscal year end
        $fiscalYearEnd = Carbon::parse($budget->end_date);
        $monthsToEnd = $month->diffInMonths($fiscalYearEnd);
        
        if ($monthsToEnd <= 1) return 1.5; // Last month rush
        if ($monthsToEnd <= 3) return 1.3; // Last quarter acceleration
        if ($monthsToEnd <= 6) return 1.1; // Mid-year pickup
        return 1.0; // Normal spending
    }

    private function getCurrentQuarter(Budget $budget): int
    {
        $startDate = Carbon::parse($budget->start_date);
        $currentDate = now();
        $monthsElapsed = $startDate->diffInMonths($currentDate);
        
        return min(4, intval($monthsElapsed / 3) + 1);
    }

    private function getExpectedAbsorptionRate(int $quarter): float
    {
        // Expected absorption rates by quarter for government budgets
        return match($quarter) {
            1 => 20, // Q1: 20%
            2 => 45, // Q2: 45%
            3 => 70, // Q3: 70%
            4 => 95, // Q4: 95%
            default => 25,
        };
    }

    private function isFiscalYearEndApproaching(Budget $budget): bool
    {
        return now()->diffInDays($budget->end_date) <= 30;
    }

    private function isQuarterEndApproaching(int $quarter): bool
    {
        $currentMonth = now()->month;
        $quarterEndMonths = [3, 6, 9, 12];
        $quarterEndMonth = $quarterEndMonths[$quarter - 1] ?? 12;
        
        return abs($currentMonth - $quarterEndMonth) <= 1;
    }

    // Additional helper methods would be implemented here for full functionality
    private function calculateTimeProgress(Budget $budget): float
    {
        $totalDays = $budget->start_date->diffInDays($budget->end_date);
        $elapsedDays = $budget->start_date->diffInDays(now());
        return $totalDays > 0 ? min(100, ($elapsedDays / $totalDays) * 100) : 0;
    }

    private function calculateBudgetSummary(Budget $budget): array
    {
        $totalAllocated = $budget->allocations->sum('allocated_amount');
        $totalSpent = $budget->transactions->sum('amount');
        $totalRemaining = $totalAllocated - $totalSpent;
        $absorptionRate = $totalAllocated > 0 ? ($totalSpent / $totalAllocated) * 100 : 0;

        return [
            'total_allocated' => $totalAllocated,
            'total_spent' => $totalSpent,
            'total_remaining' => $totalRemaining,
            'absorption_rate' => round($absorptionRate, 2),
            'remaining_percentage' => round(100 - $absorptionRate, 2),
            'budget_status' => $this->getBudgetStatus($absorptionRate),
            'monthly_average_spend' => $this->calculateMonthlyAverageSpend($budget),
            'projected_total_spend' => $this->calculateProjectedSpend($budget),
        ];
    }

    private function getCategoryBreakdown(Budget $budget): array
    {
        return $budget->allocations->groupBy('category')->map(function ($allocations, $category) {
            $allocated = $allocations->sum('allocated_amount');
            $spent = $allocations->sum('spent_amount');
            $remaining = $allocated - $spent;
            $absorptionRate = $allocated > 0 ? ($spent / $allocated) * 100 : 0;

            return [
                'category' => $category,
                'allocated' => $allocated,
                'spent' => $spent,
                'remaining' => $remaining,
                'absorption_rate' => round($absorptionRate, 2),
                'status' => $this->getCategoryStatus($absorptionRate),
            ];
        })->values()->toArray();
    }

    private function calculateVarianceAnalysis(Budget $budget): array
    {
        $timeProgress = $this->calculateTimeProgress($budget);
        $variances = [];

        foreach ($budget->allocations as $allocation) {
            $expectedSpend = ($allocation->allocated_amount * $timeProgress) / 100;
            $actualSpend = $allocation->spent_amount;
            $variance = $actualSpend - $expectedSpend;
            $variancePercentage = $expectedSpend > 0 ? ($variance / $expectedSpend) * 100 : 0;

            $variances[] = [
                'category' => $allocation->category,
                'department' => $allocation->department?->name,
                'project' => $allocation->project?->name,
                'allocated' => $allocation->allocated_amount,
                'expected_spend' => round($expectedSpend, 2),
                'actual_spend' => $actualSpend,
                'variance_amount' => round($variance, 2),
                'variance_percentage' => round($variancePercentage, 2),
                'variance_status' => $this->getVarianceStatus($variancePercentage),
            ];
        }

        return $variances;
    }

    private function calculateBurnRateAnalysis(Budget $budget): array
    {
        $daysElapsed = max(1, $budget->start_date->diffInDays(now()));
        $totalSpent = $budget->transactions->sum('amount');
        $dailyBurnRate = $totalSpent / $daysElapsed;
        
        $daysRemaining = now()->diffInDays($budget->end_date);
        $projectedSpend = $totalSpent + ($dailyBurnRate * $daysRemaining);

        return [
            'daily_burn_rate' => round($dailyBurnRate, 2),
            'monthly_average_burn' => round($totalSpent / max(1, $daysElapsed / 30), 2),
            'projected_total_spend' => round($projectedSpend, 2),
            'projected_over_under' => round($projectedSpend - $budget->total_amount, 2),
            'optimal_daily_rate' => round($budget->total_amount / $budget->start_date->diffInDays($budget->end_date), 2),
        ];
    }

    // Placeholder methods for additional functionality
    private function getBudgetStatus(float $absorptionRate): string
    {
        if ($absorptionRate > 100) return 'over_budget';
        if ($absorptionRate > 90) return 'critical';
        if ($absorptionRate > 75) return 'warning';
        return 'on_track';
    }

    private function getCategoryStatus(float $absorptionRate): string
    {
        if ($absorptionRate > 100) return 'exceeded';
        if ($absorptionRate > 85) return 'high';
        if ($absorptionRate > 50) return 'moderate';
        return 'low';
    }

    private function getVarianceStatus(float $variancePercentage): string
    {
        if (abs($variancePercentage) > 20) return 'significant';
        if (abs($variancePercentage) > 10) return 'moderate';
        return 'minimal';
    }

    // Additional methods would be implemented for full functionality
    private function checkBudgetThresholds(BudgetAllocation $allocation): void {}
    private function checkComplianceRequirements(BudgetTransaction $transaction): void {}
    private function calculatePoolUtilizationRate(?Pool $pool): float { return 0; }
    private function getQuarterlySpending(Budget $budget, int $quarter): float { return 0; }
    private function getQuarterStatus(int $quarter, int $currentQuarter, float $spentPercentage): string { return 'on_track'; }
    private function calculateOverallAbsorptionRate(Budget $budget): float { return 0; }
    private function getQuarterlyTargets(Budget $budget): array { return []; }
    private function checkPFMCompliance(Budget $budget): array { return []; }
    private function checkProcurementCompliance(Budget $budget): array { return []; }
    private function checkAuditReadiness(Budget $budget): array { return []; }
    private function checkReportingStatus(Budget $budget): array { return []; }
    private function checkVarianceLimits(Budget $budget): array { return []; }
    private function checkVirementStatus(Budget $budget): array { return []; }
    private function getHistoricalSpendingPatterns(Budget $budget): array { return []; }
    private function calculateBaseMonthlySpend(Budget $budget): float { return 0; }
    private function calculateForecastConfidence(Budget $budget, int $monthsAhead): float { return 85.0; }
    private function getMonthlyAbsorptionTarget(Carbon $month, Budget $budget): float { return 0; }
    private function calculateForecastAccuracy(Budget $budget): float { return 90.0; }
    private function identifyKenyanBudgetRisks(Budget $budget): array { return []; }
    private function projectAbsorptionRate(Budget $budget): float { return 0; }
    private function getQuarterlySpendingForAllocation(BudgetAllocation $allocation, int $quarter): float { return 0; }
    private function hasComplianceIssues(BudgetAllocation $allocation): bool { return false; }
    private function getAbsorptionMetrics(Budget $budget): array { return []; }
    private function getTopSpendingCategories(Budget $budget): array { return []; }
    private function getDepartmentPerformance(Budget $budget): array { return []; }
    private function getProjectPerformance(Budget $budget): array { return []; }
    private function getMonthlySpendingTrend(Budget $budget): array { return []; }
    private function getQuarterlyProgress(Budget $budget): array { return []; }
    private function getComplianceDashboard(Budget $budget): array { return []; }
    private function getRecentTransactions(Budget $budget, int $limit): Collection { return collect(); }
    private function getPendingApprovals(Budget $budget): Collection { return collect(); }
    private function calculateBudgetHealthScore(Budget $budget): float { return 85.0; }
    private function calculateOverallVariance(Budget $budget): float { return 0; }
    private function calculateComplianceScore(Budget $budget): float { return 90.0; }
    private function calculateMonthlyAverageSpend(Budget $budget): float { return 0; }
    private function calculateProjectedSpend(Budget $budget): float { return 0; }
}