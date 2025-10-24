<?php

namespace App\Http\Controllers;

use App\Models\Vehicle;
use App\Models\Driver;
use App\Models\Pool;
use App\Models\Project;
use App\Models\Assignment;
use Carbon\Carbon;
use App\Services\VehicleMetricsService;
use App\Traits\ExportsData;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class VehicleController extends Controller
{
    use ExportsData;

    protected VehicleMetricsService $metricsService;

    public function __construct(VehicleMetricsService $metricsService)
    {
        $this->metricsService = $metricsService;
        // Middleware is applied in routes
    }

    /**
     * Display a listing of vehicles
     */
    public function index(Request $request)
    {
        // Extract filters from request
        $filters = $request->only([
            'search', 'condition', 'project_id', 
            'assignment_status', 'disposal_status'
        ]);

        $vehicles = Vehicle::query()
            ->with(['driver', 'pool', 'project'])
            ->withFilters($filters)
            ->orderBy($request->sort ?? 'registration_number', $request->direction ?? 'asc')
            ->paginate(15)
            ->withQueryString();

        // Get metrics using the centralized service for consistency
        $vehicleMetrics = $this->metricsService->getVehicleMetrics($filters);
        $assignmentMetrics = $this->metricsService->getAssignmentMetrics($filters);

        // Combine metrics for backward compatibility with frontend
        $stats = [
            'total' => $vehicleMetrics['total'],
            'serviceable' => $vehicleMetrics['serviceable'],
            'unserviceable' => $vehicleMetrics['unserviceable'],
            'maintenance' => $vehicleMetrics['maintenance'],
            'marked_for_disposal' => $vehicleMetrics['marked_for_disposal'],
            'unknown' => $vehicleMetrics['unknown'],
            'assigned' => $assignmentMetrics['assigned'],
            'unassigned' => $assignmentMetrics['unassigned'],
        ];

        return Inertia::render('Vehicles/Index', [
            'vehicles' => $vehicles,
            'filters' => $filters,
            'conditions' => Vehicle::CONDITIONS,
            'pools' => Pool::select('id', 'name')->get(),
            'projects' => Project::select('id', 'name')->get(),
            'stats' => $stats
        ]);
    }

    /**
     * Get real-time vehicle metrics via API
     * This endpoint provides consistent metrics calculation for AJAX requests
     */
    public function getMetrics(Request $request): JsonResponse
    {
        // Validate filters
        $request->validate([
            'search' => 'nullable|string|max:255',
            'condition' => 'nullable|string|in:' . implode(',', array_keys(Vehicle::CONDITIONS)),
            'project_id' => 'nullable|exists:projects,id',
            'assignment_status' => 'nullable|string|in:assigned,unassigned',
            'disposal_status' => 'nullable|string|in:disposed,active',
        ]);

        // Extract filters from request
        $filters = $request->only([
            'search', 'condition', 'project_id', 
            'assignment_status', 'disposal_status'
        ]);

        try {
            // Get metrics using the centralized service
            $vehicleMetrics = $this->metricsService->getVehicleMetrics($filters);
            $assignmentMetrics = $this->metricsService->getAssignmentMetrics($filters);

            // Validate metrics consistency
            $isConsistent = $this->metricsService->validateMetricsConsistency($vehicleMetrics);

            return response()->json([
                'success' => true,
                'data' => [
                    'vehicle_metrics' => $vehicleMetrics,
                    'assignment_metrics' => $assignmentMetrics,
                    'combined_stats' => [
                        'total' => $vehicleMetrics['total'],
                        'serviceable' => $vehicleMetrics['serviceable'],
                        'unserviceable' => $vehicleMetrics['unserviceable'],
                        'maintenance' => $vehicleMetrics['maintenance'],
                        'marked_for_disposal' => $vehicleMetrics['marked_for_disposal'],
                        'unknown' => $vehicleMetrics['unknown'],
                        'assigned' => $assignmentMetrics['assigned'],
                        'unassigned' => $assignmentMetrics['unassigned'],
                    ]
                ],
                'meta' => [
                    'filters_applied' => $filters,
                    'is_consistent' => $isConsistent,
                    'last_updated' => $vehicleMetrics['last_updated'] ?? now()->toISOString(),
                    'calculation_time_ms' => $vehicleMetrics['calculation_time_ms'] ?? 0
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Failed to calculate vehicle metrics',
                'message' => config('app.debug') ? $e->getMessage() : 'An error occurred while calculating metrics'
            ], 500);
        }
    }

    /**
     * Show the form for creating a new vehicle
     */
    public function create()
    {
        return Inertia::render('Vehicles/Create', [
            'conditions' => Vehicle::CONDITIONS,
            'pools' => Pool::select('id', 'name')->get(),
            'projects' => Project::select('id', 'name')->get(),
            'drivers' => Driver::select('id', 'name', 'license_number')->get(),
        ]);
    }

    /**
     * Store a newly created vehicle
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'registration_number' => 'required|string|unique:vehicles|max:255',
            'engine_number' => 'required|string|unique:vehicles|max:255',
            'chassis_number' => 'required|string|unique:vehicles|max:255',
            'make_model' => 'required|string|max:255',
            'year_of_purchase' => 'required|integer|min:1900|max:' . (date('Y') + 1),
            'financed_by' => 'nullable|string|max:255',
            'tag_number' => 'nullable|string|max:255',
            'pv_number' => 'nullable|string|max:255',
            'original_location' => 'required|string|max:255',
            'current_location' => 'required|string|max:255',
            'replacement_date' => 'nullable|date',
            'amount' => 'required|numeric|min:0',
            'depreciation_rate' => 'required|numeric|min:0|max:100',
            'responsible_officer' => 'required|string|max:255',
            'asset_condition' => ['required', Rule::in(array_keys(Vehicle::CONDITIONS))],
            'has_log_book' => 'boolean',
            'notes' => 'nullable|string',
            'pool_id' => 'nullable|exists:pools,id',
            'driver_id' => 'nullable|exists:drivers,id',
            'project_id' => 'nullable|exists:projects,id',
        ]);

        $vehicle = Vehicle::create($validated);
        
        // Calculate financial values
        $vehicle->updateFinancialValues();

        return redirect()->route('transport.vehicles.index')
            ->with('success', 'Vehicle registered successfully.');
    }

    /**
     * Display the specified vehicle
     */
    public function show(Vehicle $vehicle)
    {
        $vehicle->load(['driver', 'pool', 'project', 'assignments.driver', 'maintenances', 'fuelLogs']);

        // Get current assignment
        $currentAssignment = $vehicle->assignments()
            ->active()
            ->with('driver')
            ->first();

        // Get previous assignment (most recent completed assignment)
        $previousAssignment = $vehicle->assignments()
            ->completed()
            ->with('driver')
            ->latest('end_date')
            ->first();

        return Inertia::render('Vehicles/Show', [
            'vehicle' => $vehicle,
            'currentAssignment' => $currentAssignment,
            'previousAssignment' => $previousAssignment,
            'recentAssignments' => $vehicle->assignments()
                ->with('driver')
                ->latest()
                ->limit(5)
                ->get(),
            'recentMaintenances' => $vehicle->maintenances()
                ->latest()
                ->limit(5)
                ->get(),
            'fuelConsumption' => $vehicle->fuelLogs()
                ->selectRaw('DATE(created_at) as date, SUM(amount) as total_liters, SUM(cost) as total_cost')
                ->groupByRaw('DATE(created_at)')
                ->orderByRaw('DATE(created_at) desc')
                ->limit(30)
                ->get(),
        ]);
    }

    /**
     * Show the form for editing the specified vehicle
     */
    public function edit(Vehicle $vehicle)
    {
        return Inertia::render('Vehicles/Edit', [
            'vehicle' => $vehicle,
            'conditions' => Vehicle::CONDITIONS,
            'pools' => Pool::select('id', 'name')->get(),
            'projects' => Project::select('id', 'name')->get(),
            'drivers' => Driver::select('id', 'name', 'license_number')->get(),
        ]);
    }

    /**
     * Update the specified vehicle
     */
    public function update(Request $request, Vehicle $vehicle)
    {
        $validated = $request->validate([
            'registration_number' => ['required', 'string', 'max:255', Rule::unique('vehicles')->ignore($vehicle->id)],
            'engine_number' => ['required', 'string', 'max:255', Rule::unique('vehicles')->ignore($vehicle->id)],
            'chassis_number' => ['required', 'string', 'max:255', Rule::unique('vehicles')->ignore($vehicle->id)],
            'make_model' => 'required|string|max:255',
            'year_of_purchase' => 'required|integer|min:1900|max:' . (date('Y') + 1),
            'financed_by' => 'nullable|string|max:255',
            'tag_number' => 'nullable|string|max:255',
            'pv_number' => 'nullable|string|max:255',
            'original_location' => 'required|string|max:255',
            'current_location' => 'required|string|max:255',
            'replacement_date' => 'nullable|date',
            'amount' => 'required|numeric|min:0',
            'depreciation_rate' => 'required|numeric|min:0|max:100',
            'date_of_disposal' => 'nullable|date',
            'disposal_value' => 'nullable|numeric|min:0',
            'responsible_officer' => 'required|string|max:255',
            'asset_condition' => ['required', Rule::in(array_keys(Vehicle::CONDITIONS))],
            'has_log_book' => 'boolean',
            'notes' => 'nullable|string',
            'pool_id' => 'nullable|exists:pools,id',
            'driver_id' => 'nullable|exists:drivers,id',
            'project_id' => 'nullable|exists:projects,id',
        ]);

        $vehicle->update($validated);
        
        // Recalculate financial values if relevant fields changed
        if ($request->hasAny(['amount', 'depreciation_rate', 'year_of_purchase'])) {
            $vehicle->updateFinancialValues();
        }

        return redirect()->route('transport.vehicles.show', $vehicle)
            ->with('success', 'Vehicle updated successfully.');
    }

    /**
     * Remove the specified vehicle
     */
    public function destroy(Vehicle $vehicle)
    {
        // Check if vehicle has active assignments
        if ($vehicle->assignments()->whereNull('end_date')->exists()) {
            return back()->withErrors([
                'vehicle' => 'Cannot delete vehicle with active assignments.'
            ]);
        }

        $vehicle->delete();

        return redirect()->route('transport.vehicles.index')
            ->with('success', 'Vehicle archived successfully.');
    }

    /**
     * Show archived vehicles
     */
    public function archived(Request $request)
    {
        $query = Vehicle::onlyTrashed();

        // Apply filters
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('registration_number', 'LIKE', "%{$search}%")
                  ->orWhere('make_model', 'LIKE', "%{$search}%")
                  ->orWhere('engine_number', 'LIKE', "%{$search}%")
                  ->orWhere('chassis_number', 'LIKE', "%{$search}%");
            });
        }

        if ($request->filled('condition')) {
            $query->where('asset_condition', $request->condition);
        }

        $vehicles = $query->with(['driver', 'pool', 'project'])
            ->orderBy('deleted_at', 'desc')
            ->paginate(15)
            ->withQueryString();

        $stats = [
            'total' => Vehicle::onlyTrashed()->count(),
            'serviceable' => Vehicle::onlyTrashed()->where('asset_condition', Vehicle::CONDITION_SERVICEABLE)->count(),
            'unserviceable' => Vehicle::onlyTrashed()->where('asset_condition', Vehicle::CONDITION_UNSERVICEABLE)->count(),
            'marked_for_disposal' => Vehicle::onlyTrashed()->where('asset_condition', Vehicle::CONDITION_MARKED_FOR_DISPOSAL)->count(),
            'unknown' => Vehicle::onlyTrashed()->where('asset_condition', Vehicle::CONDITION_UNKNOWN)->count(),
        ];

        return Inertia::render('Vehicles/Archived', [
            'vehicles' => $vehicles,
            'filters' => $request->only(['search', 'condition']),
            'stats' => $stats,
        ]);
    }

    /**
     * Restore archived vehicle
     */
    public function restore($id)
    {
        $vehicle = Vehicle::onlyTrashed()->findOrFail($id);
        $vehicle->restore();

        return redirect()->back()
            ->with('success', 'Vehicle restored successfully.');
    }

    /**
     * Permanently delete vehicle (admin only)
     */
    public function forceDelete($id)
    {
        $vehicle = Vehicle::onlyTrashed()->findOrFail($id);
        
        // Additional security check - only allow permanent deletion by admin
        if (!auth()->user()->hasRole('admin')) {
            abort(403, 'Only administrators can permanently delete vehicles.');
        }

        $vehicle->forceDelete();

        return redirect()->back()
            ->with('success', 'Vehicle permanently deleted.');
    }



    /**
     * Bulk operations
     */
    public function bulkAction(Request $request)
    {
        $request->validate([
            'action' => 'required|in:delete,update_condition,assign_pool,export',
            'vehicle_ids' => 'required|array|min:1',
            'vehicle_ids.*' => 'exists:vehicles,id',
            'condition' => 'required_if:action,update_condition|in:' . implode(',', array_keys(Vehicle::CONDITIONS)),
            'pool_id' => 'required_if:action,assign_pool|exists:pools,id',
        ]);

        $vehicles = Vehicle::whereIn('id', $request->vehicle_ids);

        switch ($request->action) {
            case 'delete':
                $count = $vehicles->count();
                $vehicles->delete();
                return back()->with('success', "Deleted {$count} vehicles successfully.");

            case 'update_condition':
                $count = $vehicles->update(['asset_condition' => $request->condition]);
                return back()->with('success', "Updated condition for {$count} vehicles.");

            case 'assign_pool':
                $count = $vehicles->update(['pool_id' => $request->pool_id]);
                return back()->with('success', "Assigned {$count} vehicles to pool.");

            case 'export':
                return $this->exportVehicles($request->vehicle_ids);
        }
    }

    /**
     * Export vehicles data
     */
    public function export(Request $request)
    {
        $vehicles = Vehicle::query()
            ->with(['driver', 'pool', 'project'])
            ->when($request->vehicle_ids, fn($query, $ids) => $query->whereIn('id', $ids))
            ->get();

        // Transform vehicles data for export
        $vehicleData = [
            'vehicles' => $vehicles->map(function ($vehicle) {
                return [
                    'registration_number' => $vehicle->registration_number,
                    'make_model' => $vehicle->make_model,
                    'year_of_purchase' => $vehicle->year_of_purchase,
                    'engine_number' => $vehicle->engine_number,
                    'chassis_number' => $vehicle->chassis_number,
                    'current_location' => $vehicle->current_location,
                    'condition' => $vehicle->condition_label,
                    'driver' => $vehicle->driver?->name ?? 'Unassigned',
                    'pool' => $vehicle->pool?->name ?? 'No Pool',
                    'project' => $vehicle->project?->name ?? 'No Project',
                    'amount' => $vehicle->amount,
                    'net_book_value' => $vehicle->net_book_value,
                    'notes' => $vehicle->notes,
                ];
            })->toArray(),
            'summary' => [
                'total_vehicles' => $vehicles->count(),
                'assigned_vehicles' => $vehicles->whereNotNull('driver_id')->count(),
                'unassigned_vehicles' => $vehicles->whereNull('driver_id')->count(),
                'total_value' => $vehicles->sum('amount'),
                'total_net_book_value' => $vehicles->sum('net_book_value'),
            ]
        ];

        return $this->handleSimpleExport(
            $request,
            $vehicleData,
            'vehicles',
            ['vehicle_ids' => $request->vehicle_ids]
        );
    }

    /**
     * Import vehicles from CSV
     */
    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:csv,txt|max:2048',
        ]);

        $file = $request->file('file');
        $path = $file->store('imports');
        
        try {
            $imported = 0;
            $errors = [];
            
            if (($handle = fopen(Storage::path($path), 'r')) !== false) {
                $header = fgetcsv($handle); // Skip header row
                
                while (($data = fgetcsv($handle)) !== false) {
                    try {
                        Vehicle::create([
                            'registration_number' => $data[0],
                            'make_model' => $data[1],
                            'year_of_purchase' => (int)$data[2],
                            'engine_number' => $data[3],
                            'chassis_number' => $data[4],
                            'current_location' => $data[5],
                            'original_location' => $data[5], // Default to current location
                            'asset_condition' => $data[6] ?? Vehicle::CONDITION_UNKNOWN,
                            'amount' => (float)($data[7] ?? 0),
                            'depreciation_rate' => (float)($data[8] ?? 10),
                            'responsible_officer' => $data[9] ?? 'Unknown',
                            'notes' => $data[10] ?? null,
                        ]);
                        $imported++;
                    } catch (\Exception $e) {
                        $errors[] = "Row " . ($imported + count($errors) + 2) . ": " . $e->getMessage();
                    }
                }
                
                fclose($handle);
            }
            
            Storage::delete($path);
            
            if ($imported > 0) {
                $message = "Successfully imported {$imported} vehicles.";
                if (!empty($errors)) {
                    $message .= " " . count($errors) . " rows had errors.";
                }
                return back()->with('success', $message);
            } else {
                return back()->withErrors(['file' => 'No vehicles were imported. Please check your file format.']);
            }
            
        } catch (\Exception $e) {
            Storage::delete($path);
            return back()->withErrors(['file' => 'Import failed: ' . $e->getMessage()]);
        }
    }

    /**
     * Assign a driver to a vehicle
     */
    public function assignDriver(Request $request, Vehicle $vehicle)
    {
        $validated = $request->validate([
            'driver_id' => 'required|exists:drivers,id',
            'start_date' => 'required|date',
            'expected_end_date' => 'nullable|date|after:start_date',
            'purpose' => 'nullable|string|max:255',
            'priority' => 'required|in:low,normal,high,urgent',
            'notes' => 'nullable|string|max:1000'
        ]);

        try {
            // End any existing active assignments for this vehicle
            $vehicle->assignments()
                ->active()
                ->update([
                    'status' => Assignment::STATUS_COMPLETED,
                    'end_date' => now(),
                    'unassigned_at' => now(),
                    'ended_by' => auth()->user()->id,
                    'end_reason' => 'New assignment created'
                ]);

            // Create new assignment
            $assignment = $vehicle->assignments()->create([
                'driver_id' => $validated['driver_id'],
                'start_date' => $validated['start_date'],
                'expected_end_date' => $validated['expected_end_date'],
                'purpose' => $validated['purpose'],
                'priority' => $validated['priority'],
                'notes' => $validated['notes'],
                'status' => Assignment::STATUS_ACTIVE,
                'assigned_by' => auth()->user()->id,
                'assigned_at' => now()
            ]);

            // Update vehicle's driver_id for quick access
            $vehicle->update(['driver_id' => $validated['driver_id']]);

            return redirect()->back()->with('success', 'Driver assigned successfully.');

        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['error' => 'Failed to assign driver: ' . $e->getMessage()]);
        }
    }

    /**
     * End a vehicle assignment
     */
    public function endAssignment(Request $request, Vehicle $vehicle)
    {
        $validated = $request->validate([
            'assignment_id' => 'required|exists:assignments,id',
            'end_date' => 'required|date',
            'end_reason' => 'required|string|max:255',
            'end_notes' => 'nullable|string|max:1000',
            'final_mileage' => 'nullable|numeric|min:0',
            'fuel_level_end' => 'nullable|string|in:full,3/4,1/2,1/4,empty',
            'condition_notes' => 'nullable|string|max:1000'
        ]);

        try {
            // Find the assignment
            $assignment = Assignment::findOrFail($validated['assignment_id']);
            
            // Verify this assignment belongs to this vehicle
            if ($assignment->vehicle_id !== $vehicle->id) {
                return redirect()->back()->withErrors(['error' => 'Assignment does not belong to this vehicle.']);
            }

            // Verify assignment is currently active
            if ($assignment->status !== Assignment::STATUS_ACTIVE) {
                return redirect()->back()->withErrors(['error' => 'Assignment is not currently active.']);
            }

            // Check if user has permission to end this assignment
            $user = auth()->user();
            if (!$user->hasAnyRole(['system_admin', 'transport_officer']) && 
                $assignment->assigned_by !== $user->id && 
                $assignment->driver->user_id !== $user->id) {
                return redirect()->back()->withErrors(['error' => 'You do not have permission to end this assignment.']);
            }

            // Real-world validations
            $endDate = Carbon::parse($validated['end_date']);
            $startDate = Carbon::parse($assignment->start_date);
            
            // Cannot end before start date
            if ($endDate->lt($startDate)) {
                return redirect()->back()->withErrors(['error' => 'End date cannot be before start date.']);
            }

            // Cannot end more than 30 days in the future (business rule)
            if ($endDate->gt(now()->addDays(30))) {
                return redirect()->back()->withErrors(['error' => 'End date cannot be more than 30 days in the future.']);
            }

            // Mileage validation
            if ($validated['final_mileage'] && $assignment->initial_mileage) {
                if ($validated['final_mileage'] < $assignment->initial_mileage) {
                    return redirect()->back()->withErrors(['error' => 'Final mileage cannot be less than initial mileage.']);
                }
            }

            // Update the assignment
            $assignment->update([
                'status' => Assignment::STATUS_COMPLETED,
                'end_date' => $validated['end_date'],
                'unassigned_at' => now(),
                'end_reason' => $validated['end_reason'],
                'end_notes' => $validated['end_notes'],
                'final_mileage' => $validated['final_mileage'],
                'fuel_level_end' => $validated['fuel_level_end'],
                'condition_notes' => $validated['condition_notes'],
                'ended_by' => auth()->user()->id
            ]);

            // Clear vehicle's current driver
            $vehicle->update(['driver_id' => null]);

            // Log the assignment end for audit trail
            \Log::info('Vehicle assignment ended', [
                'vehicle_id' => $vehicle->id,
                'assignment_id' => $assignment->id,
                'driver_id' => $assignment->driver_id,
                'ended_by' => auth()->user()->id,
                'end_reason' => $validated['end_reason']
            ]);

            // Check if vehicle needs maintenance based on condition notes
            if ($validated['condition_notes'] && 
                (str_contains(strtolower($validated['condition_notes']), 'damage') || 
                 str_contains(strtolower($validated['condition_notes']), 'issue') ||
                 str_contains(strtolower($validated['condition_notes']), 'problem'))) {
                
                // Auto-create maintenance request if Maintenance model exists
                try {
                    $vehicle->maintenances()->create([
                        'type' => 'inspection',
                        'priority' => 'high',
                        'description' => 'Vehicle inspection required due to condition notes from assignment end: ' . $validated['condition_notes'],
                        'scheduled_date' => now()->addDays(1),
                        'status' => 'scheduled',
                        'created_by' => auth()->user()->id
                    ]);

                    return redirect()->back()->with('success', 'Assignment ended successfully. Maintenance inspection has been automatically scheduled due to condition notes.');
                } catch (\Exception $e) {
                    // If maintenance creation fails, still complete the assignment
                    \Log::warning('Failed to create maintenance request after assignment end', ['error' => $e->getMessage()]);
                }
            }

            return redirect()->back()->with('success', 'Assignment ended successfully.');

        } catch (\Exception $e) {
            \Log::error('Failed to end assignment', [
                'vehicle_id' => $vehicle->id,
                'assignment_id' => $validated['assignment_id'] ?? null,
                'error' => $e->getMessage()
            ]);
            
            return redirect()->back()->withErrors(['error' => 'Failed to end assignment: ' . $e->getMessage()]);
        }
    }
}
