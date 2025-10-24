<?php

namespace App\Http\Controllers;

use App\Models\Maintenance;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Validation\Rule;
use Carbon\Carbon;

class MaintenanceController extends Controller
{
    /**
     * Display a listing of maintenance records
     */
    public function index(Request $request)
    {
        $maintenances = Maintenance::query()
            ->with(['vehicle'])
            ->when($request->search, fn($query, $search) =>
                $query->whereHas('vehicle', fn($q) =>
                    $q->where('registration_number', 'ILIKE', "%{$search}%")
                      ->orWhere('make_model', 'ILIKE', "%{$search}%")
                )
                ->orWhere('maintenance_type', 'ILIKE', "%{$search}%")
                ->orWhere('description', 'ILIKE', "%{$search}%")
            )
            ->when($request->status, fn($query, $status) =>
                $query->where('status', $status)
            )
            ->when($request->type, fn($query, $type) =>
                $query->where('maintenance_type', $type)
            )
            ->when($request->vehicle_id, fn($query, $vehicleId) =>
                $query->where('vehicle_id', $vehicleId)
            )
            ->when($request->date_from, fn($query, $dateFrom) =>
                $query->where('scheduled_date', '>=', $dateFrom)
            )
            ->when($request->date_to, fn($query, $dateTo) =>
                $query->where('scheduled_date', '<=', $dateTo)
            )
            ->orderBy($request->sort ?? 'scheduled_date', $request->direction ?? 'desc')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Maintenance/Index', [
            'maintenances' => $maintenances,
            'filters' => $request->only([
                'search', 'status', 'type', 'vehicle_id',
                'date_from', 'date_to', 'sort', 'direction'
            ]),
            'vehicles' => Vehicle::select('id', 'registration_number', 'make_model')->get(),
            'maintenanceTypes' => Maintenance::MAINTENANCE_TYPES,
            'statuses' => Maintenance::STATUSES,
            'stats' => [
                'total' => Maintenance::count(),
                'pending' => Maintenance::where('status', 'pending')->count(),
                'in_progress' => Maintenance::where('status', 'in_progress')->count(),
                'completed' => Maintenance::where('status', 'completed')->count(),
                'overdue' => Maintenance::whereNotNull('scheduled_date')
                    ->where('scheduled_date', '<', now())
                    ->whereIn('status', ['pending', 'in_progress'])
                    ->count(),
            ]
        ]);
    }

    /**
     * Show the form for creating a new maintenance record
     */
    public function create()
    {
        return Inertia::render('Maintenance/Create', [
            'vehicles' => Vehicle::select('id', 'registration_number', 'make_model')
                ->orderBy('registration_number')
                ->get(),
            'maintenanceTypes' => Maintenance::MAINTENANCE_TYPES,
            'priorities' => Maintenance::PRIORITIES,
        ]);
    }

    /**
     * Store a newly created maintenance record
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'vehicle_id' => 'required|exists:vehicles,id',
            'maintenance_type' => 'required|string|max:255',
            'description' => 'required|string',
            'scheduled_date' => 'required|date|after_or_equal:today',
            'priority' => ['required', Rule::in(array_keys(Maintenance::PRIORITIES))],
            'estimated_cost' => 'nullable|numeric|min:0',
            'estimated_duration' => 'nullable|integer|min:1', // in hours
            'notes' => 'nullable|string',
            'service_provider' => 'nullable|string|max:255',
            'contact_person' => 'nullable|string|max:255',
            'contact_phone' => 'nullable|string|max:20',
        ]);

        $validated['status'] = 'pending';
        $validated['created_by'] = auth()->id();

        $maintenance = Maintenance::create($validated);

        return redirect()->route('transport-officer.maintenance.show', $maintenance)
            ->with('success', 'Maintenance record created successfully.');
    }

    /**
     * Display the specified maintenance record
     */
    public function show(Maintenance $maintenance)
    {
        $maintenance->load(['vehicle', 'createdBy']);

        return Inertia::render('Maintenance/Show', [
            'maintenance' => $maintenance,
            'vehicle' => $maintenance->vehicle,
            'maintenanceHistory' => Maintenance::where('vehicle_id', $maintenance->vehicle_id)
                ->where('id', '!=', $maintenance->id)
                ->with('createdBy')
                ->latest()
                ->limit(5)
                ->get(),
        ]);
    }

    /**
     * Show the form for editing the specified maintenance record
     */
    public function edit(Maintenance $maintenance)
    {
        $maintenance->load('vehicle');

        return Inertia::render('Maintenance/Edit', [
            'maintenance' => $maintenance,
            'vehicles' => Vehicle::select('id', 'registration_number', 'make_model')
                ->orderBy('registration_number')
                ->get(),
            'maintenanceTypes' => Maintenance::MAINTENANCE_TYPES,
            'priorities' => Maintenance::PRIORITIES,
            'statuses' => Maintenance::STATUSES,
        ]);
    }

    /**
     * Update the specified maintenance record
     */
    public function update(Request $request, Maintenance $maintenance)
    {
        $validated = $request->validate([
            'vehicle_id' => 'required|exists:vehicles,id',
            'maintenance_type' => 'required|string|max:255',
            'description' => 'required|string',
            'scheduled_date' => 'required|date',
            'priority' => ['required', Rule::in(array_keys(Maintenance::PRIORITIES))],
            'status' => ['required', Rule::in(array_keys(Maintenance::STATUSES))],
            'estimated_cost' => 'nullable|numeric|min:0',
            'actual_cost' => 'nullable|numeric|min:0',
            'estimated_duration' => 'nullable|integer|min:1',
            'actual_duration' => 'nullable|integer|min:1',
            'completed_date' => 'nullable|date',
            'notes' => 'nullable|string',
            'service_provider' => 'nullable|string|max:255',
            'contact_person' => 'nullable|string|max:255',
            'contact_phone' => 'nullable|string|max:20',
            'work_performed' => 'nullable|string',
            'parts_replaced' => 'nullable|string',
        ]);

        // If status is being changed to completed, set completed_date if not provided
        if ($validated['status'] === 'completed' && !$validated['completed_date']) {
            $validated['completed_date'] = now();
        }

        // If status is not completed, clear completed_date
        if ($validated['status'] !== 'completed') {
            $validated['completed_date'] = null;
        }

        $maintenance->update($validated);

        return redirect()->route('transport-officer.maintenance.show', $maintenance)
            ->with('success', 'Maintenance record updated successfully.');
    }

    /**
     * Remove the specified maintenance record
     */
    public function destroy(Maintenance $maintenance)
    {
        // Don't allow deletion of completed maintenance records
        if ($maintenance->status === 'completed') {
            return back()->withErrors([
                'maintenance' => 'Cannot delete completed maintenance records.'
            ]);
        }

        $maintenance->delete();

        return redirect()->route('transport-officer.maintenance.index')
            ->with('success', 'Maintenance record deleted successfully.');
    }

    /**
     * Mark maintenance as completed
     */
    public function complete(Request $request, Maintenance $maintenance)
    {
        $validated = $request->validate([
            'actual_cost' => 'nullable|numeric|min:0',
            'actual_duration' => 'nullable|integer|min:1',
            'work_performed' => 'nullable|string',
            'parts_replaced' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        $maintenance->update([
            'status' => 'completed',
            'completed_date' => now(),
            'actual_cost' => $validated['actual_cost'],
            'actual_duration' => $validated['actual_duration'],
            'work_performed' => $validated['work_performed'],
            'parts_replaced' => $validated['parts_replaced'],
            'notes' => $maintenance->notes . "\n\nCompletion Notes: " . ($validated['notes'] ?? ''),
        ]);

        return back()->with('success', 'Maintenance marked as completed.');
    }

    /**
     * Get upcoming maintenance for dashboard
     */
    public function upcoming()
    {
        $upcomingMaintenance = Maintenance::with(['vehicle'])
            ->where('scheduled_date', '>=', now())
            ->where('scheduled_date', '<=', now()->addDays(30))
            ->whereIn('status', ['pending', 'in_progress'])
            ->orderBy('scheduled_date')
            ->limit(10)
            ->get();

        return response()->json($upcomingMaintenance);
    }

    /**
     * Get overdue maintenance for dashboard
     */
    public function overdue()
    {
        $overdueMaintenance = Maintenance::with(['vehicle'])
            ->where('scheduled_date', '<', now())
            ->whereIn('status', ['pending', 'in_progress'])
            ->orderBy('scheduled_date')
            ->get();

        return response()->json($overdueMaintenance);
    }

    /**
     * Export maintenance data
     */
    public function export(Request $request)
    {
        $maintenances = Maintenance::query()
            ->with(['vehicle', 'createdBy'])
            ->when($request->status, fn($query, $status) => $query->where('status', $status))
            ->when($request->type, fn($query, $type) => $query->where('maintenance_type', $type))
            ->when($request->vehicle_id, fn($query, $vehicleId) => $query->where('vehicle_id', $vehicleId))
            ->orderBy('scheduled_date', 'desc')
            ->get();

        $maintenanceData = [
            'maintenances' => $maintenances->map(function ($maintenance) {
                return [
                    'vehicle' => $maintenance->vehicle->registration_number . ' - ' . $maintenance->vehicle->make_model,
                    'type' => $maintenance->maintenance_type,
                    'description' => $maintenance->description,
                    'scheduled_date' => $maintenance->scheduled_date->format('Y-m-d'),
                    'completed_date' => $maintenance->completed_date?->format('Y-m-d') ?? 'N/A',
                    'status' => ucfirst($maintenance->status),
                    'priority' => ucfirst($maintenance->priority),
                    'estimated_cost' => $maintenance->estimated_cost ?? 0,
                    'actual_cost' => $maintenance->actual_cost ?? 0,
                    'service_provider' => $maintenance->service_provider ?? 'N/A',
                    'created_by' => $maintenance->createdBy->name ?? 'System',
                ];
            })->toArray(),
            'summary' => [
                'total_maintenances' => $maintenances->count(),
                'completed' => $maintenances->where('status', 'completed')->count(),
                'pending' => $maintenances->where('status', 'pending')->count(),
                'total_estimated_cost' => $maintenances->sum('estimated_cost'),
                'total_actual_cost' => $maintenances->sum('actual_cost'),
            ]
        ];

        return response()->json($maintenanceData);
    }
}
