<?php

namespace App\Http\Controllers;

use App\Models\Vehicle;
use App\Services\VehicleConditionService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class VehicleConditionController extends Controller
{
    public function __construct(
        private VehicleConditionService $conditionService
    ) {}

    /**
     * Display condition monitoring dashboard
     */
    public function index(Request $request)
    {
        $statistics = $this->conditionService->getConditionStatistics();
        $attention = $this->conditionService->getVehiclesRequiringAttention();
        
        $vehicles = Vehicle::with(['pool', 'driver', 'latestConditionChange.changedBy'])
            ->when($request->condition, fn($query, $condition) => 
                $query->where('asset_condition', $condition)
            )
            ->when($request->pool_id, fn($query, $poolId) => 
                $query->where('pool_id', $poolId)
            )
            ->when($request->search, fn($query, $search) => 
                $query->where('registration_number', 'ILIKE', "%{$search}%")
                     ->orWhere('make_model', 'ILIKE', "%{$search}%")
            )
            ->orderBy('registration_number')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Vehicles/Condition/Index', [
            'vehicles' => $vehicles,
            'statistics' => $statistics,
            'attention' => $attention,
            'filters' => $request->only(['condition', 'pool_id', 'search']),
            'conditions' => Vehicle::CONDITIONS,
            'pools' => \App\Models\Pool::select('id', 'name')->get(),
        ]);
    }

    /**
     * Show condition details for a specific vehicle
     */
    public function show(Vehicle $vehicle)
    {
        $history = $this->conditionService->getConditionHistory($vehicle);
        $recommendations = $this->conditionService->getMaintenanceRecommendations($vehicle);
        
        return Inertia::render('Vehicles/Condition/Show', [
            'vehicle' => $vehicle->load(['pool', 'driver', 'project']),
            'history' => $history,
            'recommendations' => $recommendations,
            'conditions' => Vehicle::CONDITIONS,
        ]);
    }

    /**
     * Update vehicle condition
     */
    public function update(Request $request, Vehicle $vehicle)
    {
        $request->validate([
            'condition' => 'required|in:' . implode(',', array_keys(Vehicle::CONDITIONS)),
            'reason' => 'nullable|string|max:500',
        ]);

        $this->conditionService->updateCondition(
            $vehicle,
            $request->condition,
            $request->reason,
            auth()->id()
        );

        return back()->with('success', 'Vehicle condition updated successfully.');
    }

    /**
     * Bulk update vehicle conditions
     */
    public function bulkUpdate(Request $request)
    {
        $request->validate([
            'vehicle_ids' => 'required|array|min:1',
            'vehicle_ids.*' => 'exists:vehicles,id',
            'condition' => 'required|in:' . implode(',', array_keys(Vehicle::CONDITIONS)),
            'reason' => 'required|string|max:500',
        ]);

        $result = $this->conditionService->bulkUpdateConditions(
            $request->vehicle_ids,
            $request->condition,
            $request->reason,
            auth()->id()
        );

        $message = "Updated {$result['updated']} out of {$result['total']} vehicles.";
        if (!empty($result['errors'])) {
            $message .= " " . count($result['errors']) . " errors occurred.";
        }

        return back()->with('success', $message);
    }

    /**
     * Generate condition monitoring report
     */
    public function report(Request $request)
    {
        $request->validate([
            'condition' => 'nullable|in:' . implode(',', array_keys(Vehicle::CONDITIONS)),
            'pool_id' => 'nullable|exists:pools,id',
            'last_updated_days' => 'nullable|integer|min:1|max:365',
        ]);

        $filters = $request->only(['condition', 'pool_id', 'last_updated_days']);
        $report = $this->conditionService->generateConditionReport($filters);

        return Inertia::render('Vehicles/Condition/Report', [
            'report' => $report,
            'filters' => $filters,
            'conditions' => Vehicle::CONDITIONS,
            'pools' => \App\Models\Pool::select('id', 'name')->get(),
        ]);
    }

    /**
     * Export condition data
     */
    public function export(Request $request)
    {
        $filters = $request->only(['condition', 'pool_id', 'last_updated_days']);
        $vehicles = $this->conditionService->getVehiclesByCondition($filters);

        $filename = 'vehicle_conditions_' . now()->format('Y-m-d_H-i-s') . '.csv';
        
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function() use ($vehicles) {
            $file = fopen('php://output', 'w');
            
            // CSV headers
            fputcsv($file, [
                'Registration Number', 'Make/Model', 'Current Condition', 
                'Pool', 'Driver', 'Last Updated', 'Updated By'
            ]);

            // CSV data
            foreach ($vehicles as $vehicle) {
                $latestChange = $vehicle->latestConditionChange;
                
                fputcsv($file, [
                    $vehicle->registration_number,
                    $vehicle->make_model,
                    Vehicle::CONDITIONS[$vehicle->asset_condition] ?? $vehicle->asset_condition,
                    $vehicle->pool?->name ?? 'No Pool',
                    $vehicle->driver?->name ?? 'Unassigned',
                    $latestChange?->changed_at?->format('Y-m-d H:i:s') ?? 'Never',
                    $latestChange?->changedBy?->name ?? 'System',
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Get condition trends data (AJAX)
     */
    public function trends(Request $request)
    {
        $days = $request->get('days', 90);
        $trends = $this->conditionService->getConditionTrends($days);

        return response()->json($trends);
    }
}