<?php

namespace App\Http\Controllers\TransportOfficer;

use App\Http\Controllers\Controller;
use App\Models\Maintenance;
use App\Models\MaintenanceSchedule;
use App\Models\Vehicle;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class MaintenanceController extends Controller
{
    /**
     * Display the maintenance dashboard
     */
    public function index(Request $request): Response
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        // Ensure user is transport officer
        if (!$user || !$user->isTransportOfficer()) {
            abort(403, 'Access denied. Transport officer access required.');
        }

        try {
            // Get maintenance overview data
            $maintenanceOverview = $this->getMaintenanceOverview();
            
            // Get recent maintenance activities
            $recentMaintenance = $this->getRecentMaintenance();
            
            // Get upcoming maintenance
            $upcomingMaintenance = $this->getUpcomingMaintenance();
            
            // Get maintenance statistics
            $maintenanceStats = $this->getMaintenanceStats();

            return Inertia::render('TransportOfficer/Maintenance/Index', [
                'maintenanceOverview' => $maintenanceOverview,
                'recentMaintenance' => $recentMaintenance,
                'upcomingMaintenance' => $upcomingMaintenance,
                'maintenanceStats' => $maintenanceStats,
            ]);

        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Maintenance Dashboard Error: ' . $e->getMessage());

            return Inertia::render('TransportOfficer/Maintenance/Index', [
                'maintenanceOverview' => [
                    'maintenance_due' => 0,
                    'overdue' => 0,
                    'up_to_date' => 0,
                    'vehicles_requiring_maintenance' => [],
                ],
                'recentMaintenance' => [],
                'upcomingMaintenance' => [],
                'maintenanceStats' => [
                    'total_cost_this_month' => 0,
                    'average_cost_per_maintenance' => 0,
                    'total_maintenance_hours' => 0,
                    'completion_rate' => 0,
                ],
                'error' => 'Failed to load maintenance data: ' . $e->getMessage(),
            ]);
        }
    }

    /**
     * Get maintenance overview data
     */
    private function getMaintenanceOverview(): array
    {
        // Get maintenance due counts
        $maintenanceDue = MaintenanceSchedule::where('is_active', true)
            ->where(function ($query) {
                $query->where('next_due_date', '<=', now()->addDays(7))
                      ->orWhere('next_due_mileage', '<=', function ($subQuery) {
                          $subQuery->select('current_mileage')
                                   ->from('vehicles')
                                   ->whereColumn('vehicles.id', 'maintenance_schedules.vehicle_id')
                                   ->limit(1);
                      });
            })
            ->count();

        $overdue = MaintenanceSchedule::where('is_active', true)
            ->where(function ($query) {
                $query->where('next_due_date', '<', now())
                      ->orWhere('next_due_mileage', '<', function ($subQuery) {
                          $subQuery->select('current_mileage')
                                   ->from('vehicles')
                                   ->whereColumn('vehicles.id', 'maintenance_schedules.vehicle_id')
                                   ->limit(1);
                      });
            })
            ->count();

        $totalVehicles = Vehicle::count();
        $upToDate = $totalVehicles - $maintenanceDue - $overdue;

        // Get vehicles requiring immediate maintenance
        $vehiclesRequiringMaintenance = MaintenanceSchedule::with(['vehicle'])
            ->where('is_active', true)
            ->where(function ($query) {
                $query->where('next_due_date', '<=', now()->addDays(3))
                      ->orWhere('next_due_mileage', '<=', function ($subQuery) {
                          $subQuery->select('current_mileage')
                                   ->from('vehicles')
                                   ->whereColumn('vehicles.id', 'maintenance_schedules.vehicle_id')
                                   ->limit(1);
                      });
            })
            ->orderBy('next_due_date')
            ->limit(10)
            ->get()
            ->map(function ($schedule) {
                return [
                    'id' => $schedule->vehicle->id ?? null,
                    'registration_number' => $schedule->vehicle->registration_number ?? 'Unknown',
                    'make_model' => $schedule->vehicle->make_model ?? 'Unknown',
                    'maintenance_type' => $schedule->maintenance_type,
                    'due_date' => $schedule->next_due_date,
                    'due_mileage' => $schedule->next_due_mileage,
                    'current_mileage' => $schedule->vehicle->current_mileage ?? 0,
                    'priority' => $schedule->next_due_date && $schedule->next_due_date < now() ? 'overdue' : 'due_soon',
                ];
            });

        return [
            'maintenance_due' => $maintenanceDue,
            'overdue' => $overdue,
            'up_to_date' => max(0, $upToDate),
            'vehicles_requiring_maintenance' => $vehiclesRequiringMaintenance->toArray(),
        ];
    }

    /**
     * Get recent maintenance activities
     */
    private function getRecentMaintenance(): array
    {
        return Maintenance::with(['vehicle', 'createdBy', 'assignedTo'])
            ->orderBy('updated_at', 'desc')
            ->limit(10)
            ->get()
            ->map(function ($maintenance) {
                return [
                    'id' => $maintenance->id,
                    'title' => $maintenance->title,
                    'vehicle' => [
                        'id' => $maintenance->vehicle->id ?? null,
                        'registration_number' => $maintenance->vehicle->registration_number ?? 'Unknown',
                        'make_model' => $maintenance->vehicle->make_model ?? 'Unknown',
                    ],
                    'maintenance_type' => $maintenance->maintenance_type,
                    'status' => $maintenance->status,
                    'priority' => $maintenance->priority,
                    'scheduled_date' => $maintenance->scheduled_date,
                    'completed_date' => $maintenance->completed_date,
                    'actual_cost' => $maintenance->actual_cost,
                    'service_provider' => $maintenance->service_provider,
                    'assigned_to' => $maintenance->assignedTo->name ?? 'Unassigned',
                    'created_at' => $maintenance->created_at,
                ];
            })
            ->toArray();
    }

    /**
     * Get upcoming maintenance
     */
    private function getUpcomingMaintenance(): array
    {
        return Maintenance::with(['vehicle', 'assignedTo'])
            ->whereIn('status', ['pending', 'in_progress'])
            ->where('scheduled_date', '>=', now())
            ->orderBy('scheduled_date')
            ->limit(10)
            ->get()
            ->map(function ($maintenance) {
                return [
                    'id' => $maintenance->id,
                    'title' => $maintenance->title,
                    'vehicle' => [
                        'id' => $maintenance->vehicle->id ?? null,
                        'registration_number' => $maintenance->vehicle->registration_number ?? 'Unknown',
                        'make_model' => $maintenance->vehicle->make_model ?? 'Unknown',
                    ],
                    'maintenance_type' => $maintenance->maintenance_type,
                    'status' => $maintenance->status,
                    'priority' => $maintenance->priority,
                    'scheduled_date' => $maintenance->scheduled_date,
                    'estimated_cost' => $maintenance->estimated_cost,
                    'estimated_duration' => $maintenance->estimated_duration,
                    'service_provider' => $maintenance->service_provider,
                    'assigned_to' => $maintenance->assignedTo->name ?? 'Unassigned',
                ];
            })
            ->toArray();
    }

    /**
     * Get maintenance statistics
     */
    private function getMaintenanceStats(): array
    {
        $currentMonth = now()->startOfMonth();
        
        // Total cost this month
        $totalCostThisMonth = Maintenance::where('completed_date', '>=', $currentMonth)
            ->where('status', 'completed')
            ->sum('actual_cost') ?? 0;

        // Average cost per maintenance
        $completedMaintenance = Maintenance::where('status', 'completed')
            ->whereNotNull('actual_cost')
            ->get();
        
        $averageCost = $completedMaintenance->count() > 0 
            ? $completedMaintenance->avg('actual_cost') 
            : 0;

        // Total maintenance hours this month
        $totalHours = Maintenance::where('completed_date', '>=', $currentMonth)
            ->where('status', 'completed')
            ->sum('actual_duration') ?? 0;

        // Completion rate (completed vs scheduled)
        $scheduledThisMonth = Maintenance::where('scheduled_date', '>=', $currentMonth)->count();
        $completedThisMonth = Maintenance::where('completed_date', '>=', $currentMonth)
            ->where('status', 'completed')
            ->count();
        
        $completionRate = $scheduledThisMonth > 0 
            ? ($completedThisMonth / $scheduledThisMonth) * 100 
            : 0;

        return [
            'total_cost_this_month' => $totalCostThisMonth,
            'average_cost_per_maintenance' => $averageCost,
            'total_maintenance_hours' => $totalHours,
            'completion_rate' => $completionRate,
        ];
    }

    /**
     * Show specific maintenance record
     */
    public function show(Maintenance $maintenance): Response
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user || !$user->isTransportOfficer()) {
            abort(403, 'Access denied. Transport officer access required.');
        }

        $maintenance->load([
            'vehicle',
            'createdBy',
            'assignedTo',
            'approvedBy',
            'parts',
            'documents.uploadedBy'
        ]);

        return Inertia::render('TransportOfficer/Maintenance/Show', [
            'maintenance' => $maintenance,
        ]);
    }

    /**
     * Show maintenance scheduling form
     */
    public function schedule(Request $request): Response
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user || !$user->isTransportOfficer()) {
            abort(403, 'Access denied. Transport officer access required.');
        }

        // Get vehicle ID from query parameter if provided
        $vehicleId = $request->query('vehicle_id');
        $selectedVehicle = null;

        if ($vehicleId) {
            $selectedVehicle = Vehicle::find($vehicleId);
        }

        // Get all available vehicles
        $vehicles = Vehicle::where('asset_condition', '!=', Vehicle::CONDITION_MARKED_FOR_DISPOSAL)
            ->with(['maintenanceSchedules' => function ($query) {
                $query->where('is_active', true);
            }])
            ->orderBy('registration_number')
            ->get()
            ->map(function ($vehicle) {
                // Calculate maintenance urgency
                $urgentMaintenance = $vehicle->maintenanceSchedules->filter(function ($schedule) use ($vehicle) {
                    $dueDateUrgent = $schedule->next_due_date && $schedule->next_due_date <= now()->addDays(7);
                    $dueMileageUrgent = $schedule->next_due_mileage && 
                        $vehicle->current_mileage && 
                        $vehicle->current_mileage >= ($schedule->next_due_mileage - 500);
                    
                    return $dueDateUrgent || $dueMileageUrgent;
                });

                return [
                    'id' => $vehicle->id,
                    'registration_number' => $vehicle->registration_number,
                    'make_model' => $vehicle->make_model,
                    'current_mileage' => $vehicle->current_mileage,
                    'asset_condition' => $vehicle->asset_condition,
                    'urgent_maintenance_count' => $urgentMaintenance->count(),
                    'next_maintenance' => $vehicle->maintenanceSchedules->sortBy('next_due_date')->first(),
                ];
            });

        // Get available users for assignment
        $users = User::whereHas('role', function ($query) {
            $query->whereIn('name', ['transport_officer', 'operational_admin', 'mechanic']);
        })
        ->orderBy('name')
        ->get(['id', 'name', 'email']);

        // Get service providers from previous maintenance records
        $serviceProviders = Maintenance::select('service_provider', 'contact_person', 'contact_phone', 'location')
            ->whereNotNull('service_provider')
            ->where('service_provider', '!=', '')
            ->groupBy('service_provider', 'contact_person', 'contact_phone', 'location')
            ->orderBy('service_provider')
            ->get()
            ->map(function ($provider) {
                return [
                    'name' => $provider->service_provider,
                    'contact_person' => $provider->contact_person,
                    'contact_phone' => $provider->contact_phone,
                    'location' => $provider->location,
                ];
            });

        return Inertia::render('TransportOfficer/Maintenance/Schedule', [
            'vehicles' => $vehicles,
            'selectedVehicle' => $selectedVehicle,
            'users' => $users,
            'serviceProviders' => $serviceProviders,
            'maintenanceTypes' => Maintenance::MAINTENANCE_TYPES,
            'priorities' => Maintenance::PRIORITIES,
        ]);
    }

    /**
     * Show form for creating new maintenance
     */
    public function create(): Response
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user || !$user->isTransportOfficer()) {
            abort(403, 'Access denied. Transport officer access required.');
        }

        $vehicles = Vehicle::where('asset_condition', '!=', Vehicle::CONDITION_MARKED_FOR_DISPOSAL)
            ->orderBy('registration_number')
            ->get(['id', 'registration_number', 'make_model', 'current_mileage']);

        $users = User::whereHas('role', function ($query) {
            $query->whereIn('name', ['transport_officer', 'operational_admin']);
        })
        ->orderBy('name')
        ->get(['id', 'name']);

        return Inertia::render('TransportOfficer/Maintenance/Create', [
            'vehicles' => $vehicles,
            'users' => $users,
            'maintenanceTypes' => Maintenance::MAINTENANCE_TYPES,
            'priorities' => Maintenance::PRIORITIES,
        ]);
    }

    /**
     * Show form for editing maintenance
     */
    public function edit(Maintenance $maintenance): Response
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user || !$user->isTransportOfficer()) {
            abort(403, 'Access denied. Transport officer access required.');
        }

        $maintenance->load([
            'vehicle',
            'createdBy',
            'assignedTo',
            'approvedBy'
        ]);

        $vehicles = Vehicle::where('asset_condition', '!=', Vehicle::CONDITION_MARKED_FOR_DISPOSAL)
            ->orderBy('registration_number')
            ->get(['id', 'registration_number', 'make_model', 'current_mileage']);

        $users = User::whereHas('role', function ($query) {
            $query->whereIn('name', ['transport_officer', 'operational_admin']);
        })
        ->orderBy('name')
        ->get(['id', 'name']);

        return Inertia::render('TransportOfficer/Maintenance/Edit', [
            'maintenance' => $maintenance,
            'vehicles' => $vehicles,
            'users' => $users,
            'maintenanceTypes' => Maintenance::MAINTENANCE_TYPES,
            'priorities' => Maintenance::PRIORITIES,
            'statuses' => Maintenance::STATUSES,
        ]);
    }

    /**
     * Store new maintenance record
     */
    public function store(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user || !$user->isTransportOfficer()) {
            abort(403, 'Access denied. Transport officer access required.');
        }

        $validated = $request->validate([
            'vehicle_id' => 'required|exists:vehicles,id',
            'maintenance_type' => 'required|string|in:' . implode(',', array_keys(Maintenance::MAINTENANCE_TYPES)),
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'scheduled_date' => 'required|date|after_or_equal:today',
            'priority' => 'required|string|in:' . implode(',', array_keys(Maintenance::PRIORITIES)),
            'estimated_cost' => 'nullable|numeric|min:0',
            'estimated_duration' => 'nullable|numeric|min:0',
            'service_provider' => 'nullable|string|max:255',
            'location' => 'nullable|string|max:255',
            'contact_person' => 'nullable|string|max:255',
            'contact_phone' => 'nullable|string|max:20',
            'assigned_to' => 'nullable|exists:users,id',
        ]);

        $validated['created_by'] = $user->id;
        $validated['status'] = 'pending';

        $maintenance = Maintenance::create($validated);

        return redirect()->route('transport.maintenance.show', $maintenance)
            ->with('success', 'Maintenance scheduled successfully.');
    }

    /**
     * Show active maintenance records
     */
    public function active(): Response
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user || !$user->isTransportOfficer()) {
            abort(403, 'Access denied. Transport officer access required.');
        }

        try {
            $activeMaintenance = Maintenance::with(['vehicle', 'assignedTo'])
                ->whereIn('status', ['pending', 'in_progress'])
                ->orderBy('scheduled_date')
                ->paginate(15);

            return Inertia::render('TransportOfficer/Maintenance/Active', [
                'maintenance' => $activeMaintenance,
            ]);

        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Active Maintenance Error: ' . $e->getMessage());

            return Inertia::render('TransportOfficer/Maintenance/Active', [
                'maintenance' => [],
                'error' => 'Failed to load active maintenance: ' . $e->getMessage(),
            ]);
        }
    }

    /**
     * Show maintenance history
     */
    public function history(): Response
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user || !$user->isTransportOfficer()) {
            abort(403, 'Access denied. Transport officer access required.');
        }

        try {
            $maintenanceHistory = Maintenance::with(['vehicle', 'assignedTo', 'createdBy'])
                ->whereIn('status', ['completed', 'cancelled'])
                ->orderBy('completed_date', 'desc')
                ->orderBy('updated_at', 'desc')
                ->paginate(15);

            return Inertia::render('TransportOfficer/Maintenance/History', [
                'maintenance' => $maintenanceHistory,
            ]);

        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Maintenance History Error: ' . $e->getMessage());

            return Inertia::render('TransportOfficer/Maintenance/History', [
                'maintenance' => [],
                'error' => 'Failed to load maintenance history: ' . $e->getMessage(),
            ]);
        }
    }

    /**
     * Show service providers management
     */
    public function providers(): Response
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user || !$user->isTransportOfficer()) {
            abort(403, 'Access denied. Transport officer access required.');
        }

        try {
            // Get service providers from maintenance records
            $serviceProviders = Maintenance::select('service_provider', 'contact_person', 'contact_phone', 'location')
                ->whereNotNull('service_provider')
                ->where('service_provider', '!=', '')
                ->groupBy('service_provider', 'contact_person', 'contact_phone', 'location')
                ->get()
                ->map(function ($provider) {
                    // Get statistics for this provider
                    $stats = Maintenance::where('service_provider', $provider->service_provider)
                        ->selectRaw('
                            COUNT(*) as total_jobs,
                            AVG(quality_rating) as avg_rating,
                            AVG(actual_cost) as avg_cost,
                            COUNT(CASE WHEN status = \'completed\' THEN 1 END) as completed_jobs
                        ')
                        ->first();

                    return [
                        'name' => $provider->service_provider,
                        'contact_person' => $provider->contact_person,
                        'contact_phone' => $provider->contact_phone,
                        'location' => $provider->location,
                        'total_jobs' => $stats->total_jobs ?? 0,
                        'completed_jobs' => $stats->completed_jobs ?? 0,
                        'avg_rating' => $stats->avg_rating ? round($stats->avg_rating, 1) : null,
                        'avg_cost' => $stats->avg_cost ? round($stats->avg_cost, 2) : null,
                        'completion_rate' => $stats->total_jobs > 0 ? round(($stats->completed_jobs / $stats->total_jobs) * 100, 1) : 0,
                    ];
                })
                ->sortByDesc('total_jobs');

            return Inertia::render('TransportOfficer/Maintenance/Providers', [
                'providers' => $serviceProviders->values(),
            ]);

        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Service Providers Error: ' . $e->getMessage());

            return Inertia::render('TransportOfficer/Maintenance/Providers', [
                'providers' => [],
                'error' => 'Failed to load service providers: ' . $e->getMessage(),
            ]);
        }
    }

    /**
     * Update maintenance record
     */
    public function update(Request $request, Maintenance $maintenance)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user || !$user->isTransportOfficer()) {
            abort(403, 'Access denied. Transport officer access required.');
        }

        $validated = $request->validate([
            'status' => 'sometimes|string|in:' . implode(',', array_keys(Maintenance::STATUSES)),
            'priority' => 'sometimes|string|in:' . implode(',', array_keys(Maintenance::PRIORITIES)),
            'scheduled_date' => 'sometimes|date',
            'completed_date' => 'sometimes|nullable|date',
            'actual_cost' => 'sometimes|nullable|numeric|min:0',
            'actual_duration' => 'sometimes|nullable|numeric|min:0',
            'work_performed' => 'sometimes|nullable|string',
            'parts_replaced' => 'sometimes|nullable|string',
            'quality_rating' => 'sometimes|nullable|integer|min:1|max:5',
            'assigned_to' => 'sometimes|nullable|exists:users,id',
        ]);

        // If marking as completed, set completed date
        if (isset($validated['status']) && $validated['status'] === 'completed' && !$maintenance->completed_date) {
            $validated['completed_date'] = now();
        }

        $maintenance->update($validated);

        return redirect()->back()->with('success', 'Maintenance updated successfully.');
    }

    /**
     * Store parts for a maintenance record
     */
    public function storeParts(Request $request, Maintenance $maintenance)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        // Ensure user is transport officer
        if (!$user || !$user->isTransportOfficer()) {
            abort(403, 'Access denied. Transport officer access required.');
        }

        $validated = $request->validate([
            'parts' => 'required|array',
            'parts.*.part_name' => 'required|string|max:255',
            'parts.*.part_number' => 'nullable|string|max:100',
            'parts.*.quantity' => 'required|integer|min:1',
            'parts.*.unit_cost' => 'required|numeric|min:0',
            'parts.*.total_cost' => 'required|numeric|min:0',
            'parts.*.supplier' => 'nullable|string|max:255',
            'parts.*.warranty_period' => 'nullable|string|max:50',
        ]);

        try {
            // Delete existing parts for this maintenance
            $maintenance->parts()->delete();

            // Create new parts
            foreach ($validated['parts'] as $partData) {
                $maintenance->parts()->create([
                    'part_name' => $partData['part_name'],
                    'part_number' => $partData['part_number'] ?? null,
                    'quantity' => $partData['quantity'],
                    'unit_cost' => $partData['unit_cost'],
                    'total_cost' => $partData['total_cost'],
                    'supplier' => $partData['supplier'] ?? null,
                    'warranty_period' => $partData['warranty_period'] ?? null,
                ]);
            }

            return response()->json([
                'message' => 'Parts added successfully',
                'parts_count' => count($validated['parts'])
            ]);

        } catch (\Exception $e) {
            \Log::error('Error storing maintenance parts: ' . $e->getMessage());
            
            return response()->json([
                'message' => 'Error adding parts. Please try again.',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}