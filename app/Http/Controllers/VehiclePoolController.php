<?php

namespace App\Http\Controllers;

use App\Models\Pool;
use App\Models\PoolAlert;
use App\Services\VehiclePoolService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class VehiclePoolController extends Controller
{
    public function __construct(
        private VehiclePoolService $poolService
    ) {}

    public function index(): Response
    {
        $pools = Pool::with(['vehicles', 'alerts' => fn($q) => $q->unresolved()])
            ->withCount(['vehicles', 'assignments'])
            ->get()
            ->map(function ($pool) {
                return [
                    'id' => $pool->id,
                    'name' => $pool->name,
                    'location' => $pool->location,
                    'pool_type' => $pool->pool_type,
                    'capacity' => $pool->capacity,
                    'allocation_strategy' => $pool->allocation_strategy,
                    'priority_level' => $pool->priority_level,
                    'is_active' => $pool->is_active,
                    'vehicle_count' => $pool->vehicle_count,
                    'available_vehicles_count' => $pool->available_vehicles_count,
                    'assigned_vehicles_count' => $pool->assigned_vehicles_count,
                    'utilization_rate' => $pool->utilization_rate,
                    'unresolved_alerts_count' => $pool->alerts->count(),
                    'created_at' => $pool->created_at,
                ];
            });

        return Inertia::render('Pools/Index', [
            'pools' => $pools,
            'poolTypes' => Pool::POOL_TYPES,
            'allocationStrategies' => Pool::ALLOCATION_STRATEGIES,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Pools/Create', [
            'poolTypes' => Pool::POOL_TYPES,
            'allocationStrategies' => Pool::ALLOCATION_STRATEGIES,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'location' => 'nullable|string|max:255',
            'pool_type' => 'required|in:' . implode(',', array_keys(Pool::POOL_TYPES)),
            'capacity' => 'nullable|integer|min:1',
            'allocation_strategy' => 'required|in:' . implode(',', array_keys(Pool::ALLOCATION_STRATEGIES)),
            'priority_level' => 'required|integer|min:1|max:10',
            'is_active' => 'boolean',
            'notes' => 'nullable|string',
            'configuration' => 'nullable|array',
        ]);

        $pool = Pool::create($validated);

        return redirect()->route('pools.show', $pool)
            ->with('success', 'Pool created successfully.');
    }

    public function show(Pool $pool): Response
    {
        $pool->load([
            'vehicles.assignments' => fn($q) => $q->active(),
            'alerts' => fn($q) => $q->unresolved()->latest(),
            'utilizationLogs' => fn($q) => $q->latest()->limit(30),
        ]);

        $dashboard = $this->poolService->getPoolDashboard($pool->id);
        $utilization = $this->poolService->getUtilizationReport($pool->id, 30);

        return Inertia::render('Pools/Show', [
            'pool' => [
                'id' => $pool->id,
                'name' => $pool->name,
                'location' => $pool->location,
                'pool_type' => $pool->pool_type,
                'capacity' => $pool->capacity,
                'allocation_strategy' => $pool->allocation_strategy,
                'priority_level' => $pool->priority_level,
                'is_active' => $pool->is_active,
                'notes' => $pool->notes,
                'configuration' => $pool->configuration,
                'created_at' => $pool->created_at,
                'updated_at' => $pool->updated_at,
            ],
            'dashboard' => $dashboard,
            'utilization' => $utilization,
            'vehicles' => $pool->vehicles->map(fn($vehicle) => [
                'id' => $vehicle->id,
                'make' => $vehicle->make,
                'model' => $vehicle->model,
                'year' => $vehicle->year,
                'license_plate' => $vehicle->license_plate,
                'status' => $vehicle->status,
                'current_assignment' => $vehicle->assignments->first(),
            ]),
            'alerts' => $pool->alerts->map(fn($alert) => [
                'id' => $alert->id,
                'alert_type' => $alert->alert_type,
                'title' => $alert->title,
                'message' => $alert->message,
                'severity' => $alert->severity,
                'created_at' => $alert->created_at,
            ]),
        ]);
    }

    public function edit(Pool $pool): Response
    {
        return Inertia::render('Pools/Edit', [
            'pool' => $pool,
            'poolTypes' => Pool::POOL_TYPES,
            'allocationStrategies' => Pool::ALLOCATION_STRATEGIES,
        ]);
    }

    public function update(Request $request, Pool $pool)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'location' => 'nullable|string|max:255',
            'pool_type' => 'required|in:' . implode(',', array_keys(Pool::POOL_TYPES)),
            'capacity' => 'nullable|integer|min:1',
            'allocation_strategy' => 'required|in:' . implode(',', array_keys(Pool::ALLOCATION_STRATEGIES)),
            'priority_level' => 'required|integer|min:1|max:10',
            'is_active' => 'boolean',
            'notes' => 'nullable|string',
            'configuration' => 'nullable|array',
        ]);

        $pool->update($validated);

        return redirect()->route('pools.show', $pool)
            ->with('success', 'Pool updated successfully.');
    }

    public function destroy(Pool $pool)
    {
        if ($pool->vehicles()->count() > 0) {
            return back()->withErrors([
                'pool' => 'Cannot delete pool with assigned vehicles. Please reassign vehicles first.'
            ]);
        }

        $pool->delete();

        return redirect()->route('pools.index')
            ->with('success', 'Pool deleted successfully.');
    }

    public function dashboard(): Response
    {
        $overview = $this->poolService->getOverviewStats();
        $alerts = $this->poolService->getUnassignedDriverAlerts();
        $utilization = $this->poolService->getSystemUtilizationReport();

        return Inertia::render('Pools/Dashboard', [
            'overview' => $overview,
            'alerts' => $alerts,
            'utilization' => $utilization,
        ]);
    }

    public function allocateVehicle(Request $request, Pool $pool)
    {
        $validated = $request->validate([
            'driver_id' => 'required|exists:drivers,id',
            'requirements' => 'nullable|array',
        ]);

        $allocation = $this->poolService->allocateVehicle(
            $pool->id,
            $validated['driver_id'],
            $validated['requirements'] ?? []
        );

        if ($allocation['success']) {
            return response()->json([
                'success' => true,
                'message' => 'Vehicle allocated successfully.',
                'allocation' => $allocation,
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => $allocation['message'],
        ], 422);
    }

    public function rebalance(Pool $pool)
    {
        $result = $this->poolService->rebalancePool($pool->id);

        return response()->json([
            'success' => $result['success'],
            'message' => $result['message'],
            'changes' => $result['changes'] ?? [],
        ]);
    }

    public function resolveAlert(PoolAlert $alert)
    {
        $alert->resolve(auth()->id());

        return response()->json([
            'success' => true,
            'message' => 'Alert resolved successfully.',
        ]);
    }
}