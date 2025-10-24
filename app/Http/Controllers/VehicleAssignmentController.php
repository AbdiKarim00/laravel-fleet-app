<?php

namespace App\Http\Controllers;

use App\Models\VehicleAssignment;
use App\Models\Vehicle;
use App\Models\Driver;
use App\Services\VehicleAssignmentService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class VehicleAssignmentController extends Controller
{
    public function __construct(
        private VehicleAssignmentService $assignmentService
    ) {}

    /**
     * Display assignment management dashboard
     */
    public function index(): Response
    {
        $assignments = VehicleAssignment::with(['vehicle', 'driver', 'assignedBy'])
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        $statistics = $this->assignmentService->getAssignmentStatistics();
        $pendingAssignments = $this->assignmentService->getPendingAssignments();
        $expiringAssignments = $this->assignmentService->getExpiringAssignments();

        return Inertia::render('VehicleAssignments/Index', [
            'assignments' => $assignments,
            'statistics' => $statistics,
            'pendingAssignments' => $pendingAssignments,
            'expiringAssignments' => $expiringAssignments,
            'assignmentTypes' => VehicleAssignment::TYPES,
            'assignmentStatuses' => VehicleAssignment::STATUSES,
        ]);
    }

    /**
     * Show assignment creation form
     */
    public function create(): Response
    {
        $availableVehicles = Vehicle::where('status', 'available')
            ->select('id', 'registration_number', 'make_model', 'vehicle_type')
            ->orderBy('registration_number')
            ->get();

        $availableDrivers = Driver::where('status', 'available')
            ->select('id', 'name', 'personal_number', 'license_classes', 'license_expiry_date')
            ->orderBy('name')
            ->get();

        return Inertia::render('VehicleAssignments/Create', [
            'availableVehicles' => $availableVehicles,
            'availableDrivers' => $availableDrivers,
            'assignmentTypes' => VehicleAssignment::TYPES,
            'terminationReasons' => VehicleAssignment::TERMINATION_REASONS,
        ]);
    }

    /**
     * Store new assignment
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'vehicle_id' => 'required|exists:vehicles,id',
            'driver_id' => 'required|exists:drivers,id',
            'assignment_type' => 'required|in:' . implode(',', array_keys(VehicleAssignment::TYPES)),
            'start_date' => 'required|date|after_or_equal:today',
            'end_date' => 'nullable|date|after:start_date',
            'purpose' => 'nullable|string|max:1000',
            'conditions' => 'nullable|string|max:2000',
            'mileage_limit_km' => 'nullable|integer|min:0',
            'fuel_allocation_monthly' => 'nullable|numeric|min:0',
            'authorized_routes' => 'nullable|array',
            'restrictions' => 'nullable|array',
            'approval_required' => 'boolean',
            'notes' => 'nullable|string|max:1000',
            'vehicle_condition_start' => 'nullable|array',
        ]);

        try {
            $assignment = $this->assignmentService->createAssignment($validated, auth()->user());

            return redirect()
                ->route('transport.vehicle-assignments.show', $assignment)
                ->with('success', 'Vehicle assignment created successfully.');

        } catch (\Exception $e) {
            return back()
                ->withInput()
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Show assignment details
     */
    public function show(VehicleAssignment $vehicleAssignment): Response
    {
        $vehicleAssignment->load([
            'vehicle',
            'driver',
            'assignedBy',
            'terminatedBy',
            'approvedBy'
        ]);

        return Inertia::render('VehicleAssignments/Show', [
            'assignment' => $vehicleAssignment,
            'canApprove' => $this->canUserApprove($vehicleAssignment),
            'canTerminate' => $this->canUserTerminate($vehicleAssignment),
            'canTransfer' => $this->canUserTransfer($vehicleAssignment),
            'terminationReasons' => VehicleAssignment::TERMINATION_REASONS,
        ]);
    }

    /**
     * Approve assignment
     */
    public function approve(Request $request, VehicleAssignment $vehicleAssignment)
    {
        if (!$this->canUserApprove($vehicleAssignment)) {
            return back()->with('error', 'You do not have permission to approve this assignment.');
        }

        try {
            $this->assignmentService->approveAssignment($vehicleAssignment, auth()->user());

            return back()->with('success', 'Assignment approved successfully.');

        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Terminate assignment
     */
    public function terminate(Request $request, VehicleAssignment $vehicleAssignment)
    {
        $validated = $request->validate([
            'termination_reason' => 'required|in:' . implode(',', array_keys(VehicleAssignment::TERMINATION_REASONS)),
            'termination_notes' => 'nullable|string|max:1000',
            'vehicle_condition_end' => 'nullable|array',
        ]);

        if (!$this->canUserTerminate($vehicleAssignment)) {
            return back()->with('error', 'You do not have permission to terminate this assignment.');
        }

        try {
            $this->assignmentService->terminateAssignment(
                $vehicleAssignment,
                auth()->user(),
                $validated['termination_reason'],
                $validated['termination_notes'] ?? null,
                $validated['vehicle_condition_end'] ?? null
            );

            return back()->with('success', 'Assignment terminated successfully.');

        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Transfer assignment to another driver
     */
    public function transfer(Request $request, VehicleAssignment $vehicleAssignment)
    {
        $validated = $request->validate([
            'new_driver_id' => 'required|exists:drivers,id',
            'transfer_reason' => 'nullable|string|max:1000',
        ]);

        if (!$this->canUserTransfer($vehicleAssignment)) {
            return back()->with('error', 'You do not have permission to transfer this assignment.');
        }

        try {
            $newAssignment = $this->assignmentService->transferAssignment(
                $vehicleAssignment,
                $validated['new_driver_id'],
                auth()->user(),
                $validated['transfer_reason'] ?? null
            );

            return redirect()
                ->route('transport.vehicle-assignments.show', $newAssignment)
                ->with('success', 'Assignment transferred successfully.');

        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Get assignment history for a vehicle
     */
    public function vehicleHistory(Vehicle $vehicle)
    {
        $history = $this->assignmentService->getVehicleAssignmentHistory($vehicle->id);

        return response()->json([
            'vehicle' => $vehicle,
            'assignments' => $history,
        ]);
    }

    /**
     * Get assignment history for a driver
     */
    public function driverHistory(Driver $driver)
    {
        $history = $this->assignmentService->getDriverAssignmentHistory($driver->id);

        return response()->json([
            'driver' => $driver,
            'assignments' => $history,
        ]);
    }

    /**
     * Check if user can approve assignment
     */
    private function canUserApprove(VehicleAssignment $assignment): bool
    {
        return $assignment->canBeApproved() && 
               auth()->user()->hasAnyRole(['transport_officer', 'operational_admin', 'system_admin']);
    }

    /**
     * Check if user can terminate assignment
     */
    private function canUserTerminate(VehicleAssignment $assignment): bool
    {
        return $assignment->canBeTerminated() && 
               auth()->user()->hasAnyRole(['transport_officer', 'operational_admin', 'system_admin']);
    }

    /**
     * Check if user can transfer assignment
     */
    private function canUserTransfer(VehicleAssignment $assignment): bool
    {
        return $assignment->isActive() && 
               auth()->user()->hasAnyRole(['transport_officer', 'operational_admin', 'system_admin']);
    }
}