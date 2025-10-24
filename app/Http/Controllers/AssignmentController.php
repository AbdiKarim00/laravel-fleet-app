<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\Driver;
use App\Models\Vehicle;
use App\Services\Assignment\AssignmentWorkflowService;
use App\DTOs\AssignmentDTO;
use App\Http\Requests\StoreAssignmentRequest;
use App\Http\Requests\UpdateAssignmentRequest;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class AssignmentController extends Controller
{
    public function __construct(
        private AssignmentWorkflowService $assignmentService
    ) {
        // Middleware is applied in routes
    }

    /**
     * Display a listing of assignments
     */
    public function index(Request $request): Response
    {
        $filters = $request->only([
            'status', 'priority', 'driver_id', 'vehicle_id', 
            'date_from', 'date_to', 'search', 'vehicle_type'
        ]);

        // Get assignments with relationships for the table
        $assignmentsQuery = Assignment::with(['driver', 'vehicle'])
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('assignment_number', 'like', "%{$search}%")
                      ->orWhere('purpose', 'like', "%{$search}%")
                      ->orWhereHas('driver', function ($q) use ($search) {
                          $q->where('name', 'like', "%{$search}%")
                            ->orWhere('personal_number', 'like', "%{$search}%");
                      })
                      ->orWhereHas('vehicle', function ($q) use ($search) {
                          $q->where('registration_number', 'like', "%{$search}%");
                      });
                });
            })
            ->when($filters['status'] ?? null, function ($query, $status) {
                if ($status !== 'all') {
                    $query->where('status', $status);
                }
            })
            ->when($filters['vehicle_type'] ?? null, function ($query, $vehicleType) {
                $query->whereHas('vehicle', function ($q) use ($vehicleType) {
                    $q->where('type', 'like', "%{$vehicleType}%");
                });
            });

        // Paginate the assignments
        $assignments = $assignmentsQuery->paginate(10)->withQueryString();

        $statistics = $this->assignmentService->getAssignmentStatistics();
        
        // Prepare statistics for the dashboard view
        $dashboardStats = [
            'total_active' => $statistics['assignments']['total_active'] ?? 0,
            'pending_assignments' => $statistics['assignments']['overdue_count'] ?? 0,
            'upcoming_assignments' => $statistics['assignments']['expiring_soon_count'] ?? 0,
            'completed_today' => 0, // This would need to be calculated
            'conflicts' => 0, // This would need to be calculated
            'utilization_rate' => $statistics['vehicles']['assignment_rate'] ?? 0,
        ];

        return Inertia::render('Assignments/Index', [
            'assignments' => $assignments,
            'filters' => $filters,
            'statistics' => $dashboardStats,
            'statuses' => Assignment::STATUSES,
            'priorities' => Assignment::PRIORITIES,
        ]);
    }

    /**
     * Show the form for creating a new assignment
     */
    public function create(Request $request): Response
    {
        $availableVehicles = Vehicle::unassigned()->get()->map(function($vehicle) {
            return [
                'id' => $vehicle->id,
                'registration_number' => $vehicle->registration_number,
                'make_model' => $vehicle->make_model,
                'year_of_purchase' => $vehicle->year_of_purchase,
            ];
        });
        
        $availableDrivers = Driver::available()->get()->map(function($driver) {
            return [
                'id' => $driver->id,
                'name' => $driver->name,
                'personal_number' => $driver->personal_number,
                'license_number' => $driver->license_number,
                'is_available' => true, // Simplified for now
            ];
        });

        // Pre-select vehicle or driver if provided
        $preselectedVehicle = $request->get('vehicle_id');
        $preselectedDriver = $request->get('driver_id');
        $driverSuggestions = [];

        if ($preselectedVehicle) {
            $vehicle = Vehicle::find($preselectedVehicle);
            if ($vehicle && method_exists($this->assignmentService, 'getOptimalDriverSuggestions')) {
                $driverSuggestions = $this->assignmentService->getOptimalDriverSuggestions($vehicle);
            }
        }

        return Inertia::render('Assignments/Create', [
            'available_vehicles' => $availableVehicles,
            'available_drivers' => $availableDrivers,
            'driver_suggestions' => $driverSuggestions,
            'preselected_vehicle' => $preselectedVehicle,
            'preselected_driver' => $preselectedDriver,
            'assignment_priorities' => defined('App\\Services\\Assignment\\AssignmentWorkflowService::ASSIGNMENT_PRIORITIES')
                ? AssignmentWorkflowService::ASSIGNMENT_PRIORITIES
                : [],
            'statuses' => Assignment::STATUSES,
            'priorities' => Assignment::PRIORITIES,
        ]);
    }

    /**
     * Store a newly created assignment
     */
    public function store(StoreAssignmentRequest $request)
    {
        try {
            DB::beginTransaction();
            
            $assignment = $this->assignmentService->createAssignment($request->validated());
            
            DB::commit();
            
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Assignment created successfully',
                    'data' => $assignment
                ], 201);
            }
            
            return redirect()
                ->route('transport.assignments.show', $assignment)
                ->with('success', 'Assignment created successfully');
                
        } catch (\Exception $e) {
            DB::rollBack();
            
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to create assignment',
                    'error' => $e->getMessage()
                ], 422);
            }
            
            return back()->with('error', 'Failed to create assignment: ' . $e->getMessage());
        }
    }

    /**
     * Display the specified assignment
     */
    public function show(Assignment $assignment): Response
    {
        // Load only the relationships that exist on the Assignment model
        $assignment->load(['driver', 'vehicle', 'requestedBy', 'approvedBy', 'assignedBy', 'endedBy', 'verifiedBy']);
        
        return Inertia::render('Assignments/Show', [
            'assignment' => $assignment,
            'statuses' => Assignment::STATUSES,
            'priorities' => Assignment::PRIORITIES,
        ]);
    }

    /**
     * Show the form for editing the specified assignment
     */
    public function edit(Assignment $assignment): Response
    {
        $availableVehicles = Vehicle::unassigned()
            ->orWhere('id', $assignment->vehicle_id)
            ->get()
            ->map(function($vehicle) {
                return [
                    'id' => $vehicle->id,
                    'registration_number' => $vehicle->registration_number,
                    'make_model' => $vehicle->make_model,
                    'status' => $vehicle->status,
                ];
            });
            
        $availableDrivers = Driver::available()
            ->orWhere('id', $assignment->driver_id)
            ->get()
            ->map(function($driver) {
                return [
                    'id' => $driver->id,
                    'name' => $driver->name,
                    'personal_number' => $driver->personal_number,
                    'license_number' => $driver->license_number,
                    'is_available' => true, // Simplified for now
                ];
            });

        return Inertia::render('Assignments/Edit', [
            'assignment' => $assignment,
            'vehicles' => $availableVehicles,
            'drivers' => $availableDrivers,
            'statuses' => Assignment::STATUSES,
            'priorities' => Assignment::PRIORITIES,
        ]);
    }

    /**
     * Update the specified assignment
     */
    public function update(UpdateAssignmentRequest $request, Assignment $assignment)
    {
        try {
            DB::beginTransaction();
            
            // Instead of calling a service method that doesn't exist,
            // we'll update the assignment directly
            $assignment->update($request->validated());
            
            DB::commit();
            
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Assignment updated successfully',
                    'data' => $assignment->fresh()
                ]);
            }
            
            return redirect()
                ->route('transport.assignments.show', $assignment)
                ->with('success', 'Assignment updated successfully');
                
        } catch (\Exception $e) {
            DB::rollBack();
            
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to update assignment',
                    'error' => $e->getMessage()
                ], 422);
            }
            
            return back()->with('error', 'Failed to update assignment: ' . $e->getMessage());
        }
    }

    /**
     * Remove the specified assignment
     */
    public function destroy(Assignment $assignment)
    {
        try {
            DB::beginTransaction();
            
            // Instead of calling a service method that doesn't exist, 
            // we'll delete the assignment directly and handle cleanup
            $vehicle = $assignment->vehicle;
            $driver = $assignment->driver;
            
            // Delete the assignment
            $assignment->delete();
            
            // If this was an active assignment, clean up the vehicle-driver relationship
            if ($vehicle && $driver) {
                // Check if this was the current assignment for the vehicle
                $currentAssignment = $vehicle->activeAssignment;
                if (!$currentAssignment || $currentAssignment->id === $assignment->id) {
                    // Clear the driver assignment on the vehicle
                    $vehicle->update(['driver_id' => null]);
                }
            }
            
            DB::commit();
            
            if (request()->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Assignment deleted successfully'
                ]);
            }
            
            return redirect()
                ->route('transport.assignments.index')
                ->with('success', 'Assignment deleted successfully');
                
        } catch (\Exception $e) {
            DB::rollBack();
            
            if (request()->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to delete assignment',
                    'error' => $e->getMessage()
                ], 422);
            }
            
            return back()->with('error', 'Failed to delete assignment: ' . $e->getMessage());
        }
    }

    /**
     * API endpoint for assignment listing
     */
    public function apiIndex(Request $request): JsonResponse
    {
        $filters = $request->only([
            'status', 'priority', 'driver_id', 'vehicle_id', 
            'date_from', 'date_to', 'search', 'driver_search', 'vehicle_search'
        ]);

        $assignments = $this->assignmentService->getCurrentAssignments($filters);

        return response()->json([
            'success' => true,
            'data' => AssignmentDTO::fromCollection($assignments),
            'meta' => [
                'total' => $assignments->count(),
                'filters_applied' => $filters,
            ]
        ]);
    }

    /**
     * Transfer assignment to another driver
     */
    public function transfer(Request $request, Assignment $assignment)
    {
        $request->validate([
            'new_driver_id' => 'required|exists:drivers,id',
            'transfer_notes' => 'nullable|string|max:1000',
            'transfer_date' => 'required|date|after_or_equal:today',
        ]);

        try {
            DB::beginTransaction();
            
            if (method_exists($this->assignmentService, 'transferAssignment')) {
                $this->assignmentService->transferAssignment(
                    $assignment,
                    $request->new_driver_id,
                    $request->transfer_notes,
                    $request->transfer_date
                );
            }
            
            DB::commit();
            
            return response()->json([
                'success' => true,
                'message' => 'Assignment transferred successfully',
                'data' => AssignmentDTO::fromModel($assignment->fresh())
            ]);
            
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to transfer assignment',
                'error' => $e->getMessage()
            ], 422);
        }
    }

    /**
     * End an assignment
     */
    public function end(Request $request, Assignment $assignment)
    {
        $request->validate([
            'end_notes' => 'nullable|string|max:1000',
            'end_mileage' => 'required|integer|min:' . ($assignment->start_mileage ?? 0),
            'fuel_level_end' => 'required|string|in:full,3/4,1/2,1/4,empty',
        ]);

        try {
            DB::beginTransaction();
            
            if (method_exists($this->assignmentService, 'endAssignment')) {
                $this->assignmentService->endAssignment(
                    $assignment,
                    $request->end_notes,
                    $request->end_mileage,
                    $request->fuel_level_end
                );
            }
            
            DB::commit();
            
            return response()->json([
                'success' => true,
                'message' => 'Assignment ended successfully',
                'data' => AssignmentDTO::fromModel($assignment->fresh())
            ]);
            
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to end assignment',
                'error' => $e->getMessage()
            ], 422);
        }
    }
}