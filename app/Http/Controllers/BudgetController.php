<?php

namespace App\Http\Controllers;

use App\Models\Budget;
use App\Models\BudgetAllocation;
use App\Models\BudgetTransaction;
use App\Services\BudgetTrackingService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

class BudgetController extends Controller
{
    public function __construct(
        private BudgetTrackingService $budgetTrackingService
    ) {}

    /**
     * Display a listing of budgets
     */
    public function index(Request $request): JsonResponse
    {
        $query = Budget::with(['creator', 'approver'])
            ->when($request->fiscal_year, fn($q) => $q->forFiscalYear($request->fiscal_year))
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->budget_type, fn($q) => $q->byType($request->budget_type))
            ->when($request->ministry_code, fn($q) => $q->byMinistry($request->ministry_code));

        $budgets = $query->orderBy('fiscal_year', 'desc')
            ->orderBy('created_at', 'desc')
            ->paginate($request->per_page ?? 15);

        return response()->json([
            'success' => true,
            'data' => $budgets,
            'summary' => [
                'total_budgets' => Budget::count(),
                'active_budgets' => Budget::active()->count(),
                'current_fiscal_year' => now()->year,
                'total_allocated' => Budget::active()->sum('total_amount'),
            ]
        ]);
    }

    /**
     * Store a newly created budget
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'fiscal_year' => 'required|integer|min:2020|max:2050',
            'total_amount' => 'required|numeric|min:0',
            'currency' => 'sometimes|string|size:3',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'budget_type' => 'required|in:operational,development,emergency',
            'ministry_code' => 'sometimes|string|max:50',
            'vote_head' => 'sometimes|string|max:100',
            'program_code' => 'sometimes|string|max:50',
            'description' => 'sometimes|string',
            'allocations' => 'required|array|min:1',
            'allocations.*.category' => 'required|string',
            'allocations.*.amount' => 'required|numeric|min:0',
            'allocations.*.department_id' => 'sometimes|exists:departments,id',
            'allocations.*.pool_id' => 'sometimes|exists:pools,id',
            'allocations.*.project_id' => 'sometimes|exists:projects,id',
            'allocations.*.economic_code' => 'sometimes|string',
            'allocations.*.funding_source' => 'sometimes|in:exchequer,donor,internally_generated',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $budget = $this->budgetTrackingService->createAnnualBudget($request->all());

            return response()->json([
                'success' => true,
                'message' => 'Budget created successfully',
                'data' => $budget->load(['allocations.department', 'allocations.pool', 'allocations.project'])
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create budget: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified budget
     */
    public function show(Budget $budget): JsonResponse
    {
        try {
            $overview = $this->budgetTrackingService->getBudgetOverview($budget->id);

            return response()->json([
                'success' => true,
                'data' => $overview
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve budget overview: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update the specified budget
     */
    public function update(Request $request, Budget $budget): JsonResponse
    {
        if (!$budget->canBeModified()) {
            return response()->json([
                'success' => false,
                'message' => 'Budget cannot be modified in its current status'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|string|max:255',
            'total_amount' => 'sometimes|numeric|min:0',
            'start_date' => 'sometimes|date',
            'end_date' => 'sometimes|date|after:start_date',
            'description' => 'sometimes|string',
            'status' => 'sometimes|in:draft,active,closed,cancelled',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $budget->update($request->only([
                'name', 'total_amount', 'start_date', 'end_date', 'description', 'status'
            ]));

            return response()->json([
                'success' => true,
                'message' => 'Budget updated successfully',
                'data' => $budget->fresh()
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update budget: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified budget
     */
    public function destroy(Budget $budget): JsonResponse
    {
        if ($budget->status === 'active') {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete an active budget'
            ], 403);
        }

        try {
            $budget->delete();

            return response()->json([
                'success' => true,
                'message' => 'Budget deleted successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete budget: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get budget dashboard data
     */
    public function dashboard(Budget $budget): JsonResponse
    {
        try {
            $dashboard = $this->budgetTrackingService->getBudgetDashboard($budget->id);

            return response()->json([
                'success' => true,
                'data' => $dashboard
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve dashboard data: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Record a budget transaction
     */
    public function recordTransaction(Request $request, Budget $budget): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'type' => 'required|in:expense,adjustment,transfer,refund,virement',
            'category' => 'required|string',
            'amount' => 'required|numeric|min:0',
            'description' => 'required|string',
            'date' => 'sometimes|date',
            'department_id' => 'sometimes|exists:departments,id',
            'pool_id' => 'sometimes|exists:pools,id',
            'project_id' => 'sometimes|exists:projects,id',
            'vehicle_id' => 'sometimes|exists:vehicles,id',
            'vendor_name' => 'sometimes|string',
            'invoice_number' => 'sometimes|string',
            'lpo_number' => 'sometimes|string',
            'economic_code' => 'sometimes|string',
            'funding_source' => 'sometimes|in:exchequer,donor,internally_generated',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $transactionData = array_merge($request->all(), ['budget_id' => $budget->id]);
            $transaction = $this->budgetTrackingService->recordTransaction($transactionData);

            return response()->json([
                'success' => true,
                'message' => 'Transaction recorded successfully',
                'data' => $transaction->load(['allocation', 'department', 'pool', 'project', 'vehicle'])
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to record transaction: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get budget allocations
     */
    public function allocations(Budget $budget): JsonResponse
    {
        $allocations = $budget->allocations()
            ->with(['department', 'pool', 'project'])
            ->get()
            ->map(function ($allocation) {
                return [
                    'id' => $allocation->id,
                    'category' => $allocation->category,
                    'subcategory' => $allocation->subcategory,
                    'allocated_amount' => $allocation->allocated_amount,
                    'spent_amount' => $allocation->spent_amount,
                    'remaining_amount' => $allocation->remaining_amount,
                    'absorption_rate' => $allocation->absorption_rate,
                    'status' => $allocation->status,
                    'department' => $allocation->department?->name,
                    'pool' => $allocation->pool?->name,
                    'project' => $allocation->project?->name,
                    'funding_source' => $allocation->funding_source,
                    'economic_code' => $allocation->economic_code,
                    'quarterly_breakdown' => [
                        'q1' => $allocation->quarter_1_amount,
                        'q2' => $allocation->quarter_2_amount,
                        'q3' => $allocation->quarter_3_amount,
                        'q4' => $allocation->quarter_4_amount,
                    ],
                ];
            });

        return response()->json([
            'success' => true,
            'data' => $allocations
        ]);
    }

    /**
     * Get budget transactions
     */
    public function transactions(Request $request, Budget $budget): JsonResponse
    {
        $query = $budget->transactions()
            ->with(['allocation', 'department', 'pool', 'project', 'vehicle', 'creator', 'approver'])
            ->when($request->category, fn($q) => $q->byCategory($request->category))
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->department_id, fn($q) => $q->byDepartment($request->department_id))
            ->when($request->project_id, fn($q) => $q->byProject($request->project_id))
            ->when($request->start_date && $request->end_date, fn($q) => 
                $q->forPeriod($request->start_date, $request->end_date));

        $transactions = $query->orderBy('transaction_date', 'desc')
            ->paginate($request->per_page ?? 20);

        return response()->json([
            'success' => true,
            'data' => $transactions
        ]);
    }

    /**
     * Approve budget transaction
     */
    public function approveTransaction(BudgetTransaction $transaction): JsonResponse
    {
        if (!$transaction->canBeApproved()) {
            return response()->json([
                'success' => false,
                'message' => 'Transaction cannot be approved in its current status'
            ], 403);
        }

        try {
            $transaction->approve(auth()->id());

            return response()->json([
                'success' => true,
                'message' => 'Transaction approved successfully',
                'data' => $transaction->fresh()
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to approve transaction: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Reject budget transaction
     */
    public function rejectTransaction(Request $request, BudgetTransaction $transaction): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'reason' => 'required|string|max:500'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        if (!$transaction->canBeApproved()) {
            return response()->json([
                'success' => false,
                'message' => 'Transaction cannot be rejected in its current status'
            ], 403);
        }

        try {
            $transaction->reject(auth()->id(), $request->reason);

            return response()->json([
                'success' => true,
                'message' => 'Transaction rejected successfully',
                'data' => $transaction->fresh()
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to reject transaction: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get budget analytics
     */
    public function analytics(Budget $budget): JsonResponse
    {
        try {
            $analytics = [
                'absorption_trends' => $this->getAbsorptionTrends($budget),
                'category_performance' => $this->getCategoryPerformance($budget),
                'quarterly_analysis' => $this->getQuarterlyAnalysis($budget),
                'variance_analysis' => $this->getVarianceAnalysis($budget),
                'compliance_metrics' => $this->getComplianceMetrics($budget),
            ];

            return response()->json([
                'success' => true,
                'data' => $analytics
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve analytics: ' . $e->getMessage()
            ], 500);
        }
    }

    // Helper methods for analytics
    private function getAbsorptionTrends(Budget $budget): array
    {
        return DB::table('budget_transactions')
            ->where('budget_id', $budget->id)
            ->selectRaw('DATE_TRUNC(\'month\', transaction_date) as month')
            ->selectRaw('SUM(amount) as monthly_spending')
            ->selectRaw('COUNT(*) as transaction_count')
            ->groupBy(DB::raw('DATE_TRUNC(\'month\', transaction_date)'))
            ->orderBy('month')
            ->get()
            ->toArray();
    }

    private function getCategoryPerformance(Budget $budget): array
    {
        return $budget->allocations()
            ->selectRaw('category, SUM(allocated_amount) as allocated, SUM(spent_amount) as spent')
            ->selectRaw('ROUND((SUM(spent_amount) / SUM(allocated_amount)) * 100, 2) as absorption_rate')
            ->groupBy('category')
            ->get()
            ->toArray();
    }

    private function getQuarterlyAnalysis(Budget $budget): array
    {
        $quarters = [];
        for ($q = 1; $q <= 4; $q++) {
            $allocated = $budget->getQuarterlyAllocation($q);
            $spent = $budget->getQuarterlySpending($q);
            
            $quarters[] = [
                'quarter' => $q,
                'allocated' => $allocated,
                'spent' => $spent,
                'absorption_rate' => $allocated > 0 ? round(($spent / $allocated) * 100, 2) : 0,
            ];
        }
        return $quarters;
    }

    private function getVarianceAnalysis(Budget $budget): array
    {
        $timeProgress = $budget->progress_percentage;
        
        return $budget->allocations->map(function ($allocation) use ($timeProgress) {
            $expectedSpend = ($allocation->allocated_amount * $timeProgress) / 100;
            $variance = $allocation->spent_amount - $expectedSpend;
            
            return [
                'category' => $allocation->category,
                'allocated' => $allocation->allocated_amount,
                'expected' => round($expectedSpend, 2),
                'actual' => $allocation->spent_amount,
                'variance' => round($variance, 2),
                'variance_percentage' => $expectedSpend > 0 ? round(($variance / $expectedSpend) * 100, 2) : 0,
            ];
        })->toArray();
    }

    private function getComplianceMetrics(Budget $budget): array
    {
        $totalTransactions = $budget->transactions()->count();
        $compliantTransactions = $budget->transactions()->compliant()->count();
        $nonCompliantTransactions = $budget->transactions()->nonCompliant()->count();
        
        return [
            'total_transactions' => $totalTransactions,
            'compliant_transactions' => $compliantTransactions,
            'non_compliant_transactions' => $nonCompliantTransactions,
            'compliance_rate' => $totalTransactions > 0 ? round(($compliantTransactions / $totalTransactions) * 100, 2) : 0,
            'pending_approvals' => $budget->transactions()->pending()->count(),
        ];
    }
}