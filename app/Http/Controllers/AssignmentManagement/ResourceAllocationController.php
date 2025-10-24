<?php

namespace App\Http\Controllers\AssignmentManagement;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\Vehicle;
use App\Models\Driver;
use App\Services\AssignmentManagement\ResourceAllocationService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Resource Allocation Controller
 * 
 * Handles the Resource Allocation & Optimization component (Component 4)
 * Following the driver page template pattern with SAP UI components.
 */
class ResourceAllocationController extends Controller
{
    public function __construct(
        private ResourceAllocationService $allocationService
    ) {}

    /**
     * Display the resource allocation dashboard
     */
    public function index(Request $request): Response
    {
        // Get filters
        $filters = $request->only([
            'status', 'priority', 'department_id', 'driver_id', 
            'vehicle_id', 'date_from', 'date_to', 'search'
        ]);

        // Get active assignments
        $activeAssignments = $this->allocationService->getActiveAssignments($filters);

        // Get available resources
        $availableVehicles = $this->allocationService->getAvailableVehicles();
        $availableDrivers = $this->allocationService->getAvailableDrivers();

        // Get allocation statistics
        $statistics = $this->allocationService->getAllocationStatistics();

        // Get optimization suggestions
        $optimizationSuggestions = $this->allocationService->getOptimizationSuggestions();

        return Inertia::render('Assignment/Allocation/Index', [
            'activeAssignments' => $activeAssignments,
            'availableVehicles' => $availableVehicles,
            'availableDrivers' => $availableDrivers,
            'statistics' => $statistics,
            'optimizationSuggestions' => $optimizationSuggestions,
            'filters' => $filters,
            'statusOptions' => Assignment::STATUSES,
            'priorityOptions' => Assignment::PRIORITIES,
        ]);
    }

    /**
     * Get resource availability for a specific date range
     */
    public function getAvailability(Request $request)
    {
        $validated = $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'resource_type' => 'required|in:vehicle,driver,both',
        ]);

        try {
            $availability = $this->allocationService->getResourceAvailability(
                $validated['start_date'],
                $validated['end_date'],
                $validated['resource_type']
            );

            return response()->json([
                'success' => true,
                'availability' => $availability
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get resource availability: ' . $e->getMessage()
            ], 422);
        }
    }

    /**
     * Optimize resource allocation
     */
    public function optimize(Request $request)
    {
        $validated = $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'optimization_criteria' => 'array',
            'optimization_criteria.*' => 'string|in:cost,equipment,distance,time,driver_preference',
        ]);

        try {
            $optimizationResult = $this->allocationService->optimizeAllocation(
                $validated['start_date'],
                $validated['end_date'],
                $validated['optimization_criteria'] ?? []
            );

            return response()->json([
                'success' => true,
                'result' => $optimizationResult
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to optimize allocation: ' . $e->getMessage()
            ], 422);
        }
    }

    /**
     * Reallocate resources between assignments
     */
    public function reallocate(Request $request)
    {
        $validated = $request->validate([
            'assignment_id' => 'required|exists:assignments,id',
            'new_resource_type' => 'required|in:vehicle,driver',
            'new_resource_id' => 'required|integer',
            'reason' => 'required|string|max:500',
        ]);

        try {
            $reallocatedAssignment = $this->allocationService->reallocateResource(
                $validated['assignment_id'],
                $validated['new_resource_type'],
                $validated['new_resource_id'],
                $validated['reason'],
                auth()->user()
            );

            return response()->json([
                'success' => true,
                'message' => 'Resource reallocated successfully',
                'assignment' => $reallocatedAssignment
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to reallocate resource: ' . $e->getMessage()
            ], 422);
        }
    }

    /**
     * Swap resources between two assignments
     */
    public function swap(Request $request)
    {
        $validated = $request->validate([
            'assignment_1_id' => 'required|exists:assignments,id',
            'assignment_2_id' => 'required|exists:assignments,id',
            'resource_type' => 'required|in:vehicle,driver',
            'reason' => 'required|string|max:500',
        ]);

        try {
            $result = $this->allocationService->swapResources(
                $validated['assignment_1_id'],
                $validated['assignment_2_id'],
                $validated['resource_type'],
                $validated['reason'],
                auth()->user()
            );

            // Log the swap
            return response()->json([
                'success' => true,
                'message' => 'Resources swapped successfully',
                'result' => $result
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to swap resources: ' . $e->getMessage()
            ], 422);
        }
    }

    /**
     * Calculate efficiency metrics for the period
     */
    private function calculateEfficiencyMetrics($startDate, $endDate): array
    {
        // This would calculate various efficiency metrics
        return [
            'resource_utilization_rate' => 75.5,
            'allocation_accuracy' => 92.3,
            'optimization_score' => 88.7,
            'cost_efficiency' => 85.2
        ];
    }

    /**
     * Calculate allocation success rate
     */
    private function calculateAllocationSuccessRate($startDate, $endDate): float
    {
        $totalAllocations = Assignment::whereBetween('created_at', [$startDate, $endDate])
            ->whereIn('status', [Assignment::STATUS_ALLOCATED, Assignment::STATUS_ACTIVE, Assignment::STATUS_COMPLETED])
            ->count();

        if ($totalAllocations === 0) {
            return 0;
        }

        $successfulAllocations = Assignment::whereBetween('created_at', [$startDate, $endDate])
            ->where('status', '!=', Assignment::STATUS_CANCELLED)
            ->whereIn('status', [Assignment::STATUS_ALLOCATED, Assignment::STATUS_ACTIVE, Assignment::STATUS_COMPLETED])
            ->count();

        return round(($successfulAllocations / $totalAllocations) * 100, 2);
    }
}