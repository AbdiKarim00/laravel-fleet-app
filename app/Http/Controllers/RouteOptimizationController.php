<?php

namespace App\Http\Controllers;

use App\Services\RouteOptimizationService;
use App\Models\Assignment;
use App\Models\Vehicle;
use App\Models\Driver;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class RouteOptimizationController extends Controller
{
    public function __construct(
        private RouteOptimizationService $routeOptimizationService
    ) {}

    /**
     * Plan optimal routes for a set of assignments.
     */
    public function planRoutes(Request $request): JsonResponse
    {
        $request->validate([
            'assignment_ids' => 'required|array',
            'assignment_ids.*' => 'uuid|exists:assignments,id',
            'options' => 'nullable|array',
        ]);

        try {
            $assignments = Assignment::whereIn('id', $request->input('assignment_ids'))->get();
            if ($assignments->isEmpty()) {
                return response()->json(['message' => 'No valid assignments found.'], 404);
            }
            $optimizedRoutes = $this->routeOptimizationService->planRoutes($assignments, $request->input('options', []));
            return response()->json($optimizedRoutes);
        } catch (\Exception $e) {
            Log::error('Failed to plan routes', ['error' => $e->getMessage()]);
            return response()->json(['message' => 'Failed to plan routes.'], 500);
        }
    }

    /**
     * Match vehicles and drivers to pending assignments.
     */
    public function matchAssignments(Request $request): JsonResponse
    {
        $request->validate([
            'pending_assignment_ids' => 'required|array',
            'pending_assignment_ids.*' => 'uuid|exists:assignments,id',
            'available_vehicle_ids' => 'required|array',
            'available_vehicle_ids.*' => 'exists:vehicles,id',
            'available_driver_ids' => 'required|array',
            'available_driver_ids.*' => 'exists:drivers,id',
        ]);

        try {
            $pendingAssignments = Assignment::whereIn('id', $request->input('pending_assignment_ids'))->get();
            $availableVehicles = Vehicle::whereIn('id', $request->input('available_vehicle_ids'))->get();
            $availableDrivers = Driver::whereIn('id', $request->input('available_driver_ids'))->get();

            $matches = $this->routeOptimizationService->matchVehiclesToAssignments(
                $availableVehicles, 
                $availableDrivers, 
                $pendingAssignments
            );
            return response()->json($matches);
        } catch (\Exception $e) {
            Log::error('Failed to match assignments', ['error' => $e->getMessage()]);
            return response()->json(['message' => 'Failed to match assignments.'], 500);
        }
    }

    /**
     * Detect shared transportation opportunities.
     */
    public function detectOpportunities(Request $request): JsonResponse
    {
        $request->validate([
            'upcoming_assignment_ids' => 'required|array',
            'upcoming_assignment_ids.*' => 'uuid|exists:assignments,id',
        ]);

        try {
            $upcomingAssignments = Assignment::whereIn('id', $request->input('upcoming_assignment_ids'))->get();
            $opportunities = $this->routeOptimizationService->detectSharedOpportunities($upcomingAssignments);
            return response()->json($opportunities);
        } catch (\Exception $e) {
            Log::error('Failed to detect opportunities', ['error' => $e->getMessage()]);
            return response()->json(['message' => 'Failed to detect opportunities.'], 500);
        }
    }

    /**
     * Get efficiency metrics for route optimization.
     */
    public function getEfficiencyMetrics(Request $request): JsonResponse
    {
        $request->validate([
            'optimized_routes' => 'required|array',
        ]);

        try {
            $metrics = $this->routeOptimizationService->getEfficiencyMetrics($request->input('optimized_routes'));
            return response()->json($metrics);
        } catch (\Exception $e) {
            Log::error('Failed to get efficiency metrics', ['error' => $e->getMessage()]);
            return response()->json(['message' => 'Failed to get efficiency metrics.'], 500);
        }
    }
}
