<?php

namespace App\Http\Controllers;

use App\Models\VehicleRequest;
use App\Models\Vehicle;
use App\Models\Driver;
use App\Models\Pool;
use App\Services\VehicleRequestService;
use App\Services\DriverQualificationService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class VehicleRequestController extends Controller
{
    public function __construct(
        private VehicleRequestService $requestService,
        private DriverQualificationService $qualificationService
    ) {}

    public function index(Request $request): Response
    {
        $query = VehicleRequest::vehicleRequests()
            ->with(['user', 'assignedVehicle', 'driver', 'pool', 'approvals.approver'])
            ->latest();

        // Apply filters
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('priority')) {
            $query->where('priority', $request->priority);
        }

        if ($request->filled('purpose')) {
            $query->byPurpose($request->purpose);
        }

        if ($request->filled('vehicle_type')) {
            $query->byVehicleType($request->vehicle_type);
        }

        if ($request->filled('date_from') && $request->filled('date_to')) {
            $query->byDateRange($request->date_from, $request->date_to);
        }

        // Role-based filtering
        $user = auth()->user();
        if (!$user->hasAnyRole(['system_admin', 'transport_officer'])) {
            $query->where('user_id', $user->id);
        }

        $requests = $query->paginate(15)->withQueryString();

        return Inertia::render('VehicleRequests/Index', [
            'requests' => $requests->through(fn($request) => [
                'id' => $request->id,
                'title' => $request->title,
                'description' => $request->description,
                'status' => $request->status,
                'status_label' => $request->status_label,
                'status_color' => $request->status_color,
                'priority' => $request->priority,
                'priority_label' => $request->priority_label,
                'priority_color' => $request->priority_color,
                'start_date' => $request->start_date,
                'end_date' => $request->end_date,
                'destination' => $request->destination,
                'purpose' => $request->purpose,
                'vehicle_type' => $request->vehicle_type,
                'passenger_count' => $request->passenger_count,
                'user' => $request->user ? [
                    'id' => $request->user->id,
                    'name' => $request->user->name,
                    'personal_number' => $request->user->personal_number,
                ] : null,
                'assigned_vehicle' => $request->assignedVehicle ? [
                    'id' => $request->assignedVehicle->id,
                    'make' => $request->assignedVehicle->make,
                    'model' => $request->assignedVehicle->model,
                    'license_plate' => $request->assignedVehicle->license_plate,
                ] : null,
                'is_overdue' => $request->is_overdue,
                'created_at' => $request->created_at,
                'due_date' => $request->due_date,
            ]),
            'filters' => $request->only(['status', 'priority', 'purpose', 'vehicle_type', 'date_from', 'date_to']),
            'statuses' => VehicleRequest::STATUSES,
            'priorities' => VehicleRequest::PRIORITIES,
            'purposes' => VehicleRequest::PURPOSES,
            'vehicleTypes' => VehicleRequest::VEHICLE_TYPES,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('VehicleRequests/Create', [
            'purposes' => VehicleRequest::PURPOSES,
            'vehicleTypes' => VehicleRequest::VEHICLE_TYPES,
            'priorities' => VehicleRequest::PRIORITIES,
            'pools' => Pool::where('is_active', true)->get(['id', 'name', 'location']),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'start_date' => 'required|date|after:today',
            'end_date' => 'required|date|after_or_equal:start_date',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i',
            'destination' => 'required|string|max:255',
            'purpose' => 'required|in:' . implode(',', array_keys(VehicleRequest::PURPOSES)),
            'vehicle_type' => 'required|in:' . implode(',', array_keys(VehicleRequest::VEHICLE_TYPES)),
            'passenger_count' => 'required|integer|min:1|max:50',
            'priority' => 'required|in:' . implode(',', array_keys(VehicleRequest::PRIORITIES)),
            'special_requirements' => 'nullable|array',
            'preferred_pool_id' => 'nullable|exists:pools,id',
            'return_location' => 'nullable|string|max:255',
            'estimated_distance' => 'nullable|numeric|min:0',
            'due_date' => 'nullable|date|after:today',
        ]);

        // Validate business rules
        $businessErrors = $this->requestService->validateBusinessRules($validated);
        if (!empty($businessErrors)) {
            return back()->withErrors($businessErrors);
        }

        $vehicleRequest = $this->requestService->createRequest($validated, auth()->id());

        return redirect()->route('vehicle-requests.show', $vehicleRequest)
            ->with('success', 'Vehicle request submitted successfully.');
    }

    public function show(VehicleRequest $vehicleRequest): Response
    {
        $vehicleRequest->load([
            'user',
            'assignedVehicle',
            'driver',
            'pool',
            'approvals.approver'
        ]);

        $availableVehicles = $this->requestService->getAvailableVehicles($vehicleRequest);
        $conflictingRequests = $this->requestService->getConflictingRequests($vehicleRequest);
        $qualifiedDrivers = $this->requestService->getQualifiedDriversForRequest($vehicleRequest);
        $workflowStatus = $this->requestService->getWorkflowStatus($vehicleRequest);

        return Inertia::render('VehicleRequests/Show', [
            'request' => [
                'id' => $vehicleRequest->id,
                'title' => $vehicleRequest->title,
                'description' => $vehicleRequest->description,
                'status' => $vehicleRequest->status,
                'status_label' => $vehicleRequest->status_label,
                'status_color' => $vehicleRequest->status_color,
                'priority' => $vehicleRequest->priority,
                'priority_label' => $vehicleRequest->priority_label,
                'priority_color' => $vehicleRequest->priority_color,
                'start_date' => $vehicleRequest->start_date,
                'end_date' => $vehicleRequest->end_date,
                'start_time' => $vehicleRequest->start_time,
                'end_time' => $vehicleRequest->end_time,
                'destination' => $vehicleRequest->destination,
                'purpose' => $vehicleRequest->purpose,
                'vehicle_type' => $vehicleRequest->vehicle_type,
                'passenger_count' => $vehicleRequest->passenger_count,
                'special_requirements' => $vehicleRequest->special_requirements,
                'return_location' => $vehicleRequest->return_location,
                'estimated_distance' => $vehicleRequest->estimated_distance,
                'duration_hours' => $vehicleRequest->getDurationInHours(),
                'is_multi_day' => $vehicleRequest->isMultiDay(),
                'requires_approval' => $vehicleRequest->requiresApproval(),
                'can_be_cancelled' => $vehicleRequest->canBeCancelled(),
                'has_conflicts' => $vehicleRequest->hasConflicts(),
                'user' => $vehicleRequest->user ? [
                    'id' => $vehicleRequest->user->id,
                    'name' => $vehicleRequest->user->name,
                    'personal_number' => $vehicleRequest->user->personal_number,
                ] : null,
                'assigned_vehicle' => $vehicleRequest->assignedVehicle ? [
                    'id' => $vehicleRequest->assignedVehicle->id,
                    'make' => $vehicleRequest->assignedVehicle->make,
                    'model' => $vehicleRequest->assignedVehicle->model,
                    'license_plate' => $vehicleRequest->assignedVehicle->license_plate,
                ] : null,
                'pool' => $vehicleRequest->pool ? [
                    'id' => $vehicleRequest->pool->id,
                    'name' => $vehicleRequest->pool->name,
                    'location' => $vehicleRequest->pool->location,
                ] : null,
                'approvals' => $vehicleRequest->approvals->map(fn($approval) => [
                    'id' => $approval->id,
                    'status' => $approval->status,
                    'notes' => $approval->notes,
                    'approval_level' => $approval->approval_level,
                    'approved_at' => $approval->approved_at,
                    'approver' => [
                        'id' => $approval->approver->id,
                        'name' => $approval->approver->name,
                    ],
                ]),
                'created_at' => $vehicleRequest->created_at,
                'updated_at' => $vehicleRequest->updated_at,
                'due_date' => $vehicleRequest->due_date,
            ],
            'availableVehicles' => $availableVehicles->map(fn($vehicle) => [
                'id' => $vehicle->id,
                'make_model' => $vehicle->make_model,
                'year' => $vehicle->year_of_purchase,
                'registration_number' => $vehicle->registration_number,
                'type' => $vehicle->type,
                'asset_condition' => $vehicle->asset_condition,
                'qualified_drivers_count' => $vehicle->qualified_drivers_count ?? 0,
                'has_qualified_drivers' => $vehicle->has_qualified_drivers ?? false,
                'sample_qualified_drivers' => $vehicle->sample_qualified_drivers ?? [],
                'required_license_classes' => $vehicle->required_license_classes,
                'requires_defensive_driving' => $vehicle->requires_defensive_driving,
                'requires_first_aid' => $vehicle->requires_first_aid,
                'minimum_age' => $vehicle->minimum_age,
                'minimum_experience_months' => $vehicle->minimum_experience_months,
                'pool' => $vehicle->pool ? [
                    'id' => $vehicle->pool->id,
                    'name' => $vehicle->pool->name,
                ] : null,
            ]),
            'conflictingRequests' => $conflictingRequests->map(fn($request) => [
                'id' => $request->id,
                'title' => $request->title,
                'start_date' => $request->start_date,
                'end_date' => $request->end_date,
                'user' => [
                    'name' => $request->user->name,
                ],
            ]),
            'qualifiedDrivers' => $qualifiedDrivers->map(fn($driver) => [
                'id' => $driver->id,
                'name' => $driver->name,
                'personal_number' => $driver->personal_number,
                'license_class' => $driver->license_class,
                'license_expiry' => $driver->license_expiry,
                'has_defensive_driving' => $driver->has_defensive_driving,
                'has_first_aid' => $driver->has_first_aid,
                'experience_months' => $driver->date_hired ? 
                    \Carbon\Carbon::parse($driver->date_hired)->diffInMonths(\Carbon\Carbon::now()) : 0,
                'qualification_status' => $driver->qualification_status ?? null,
            ]),
            'workflowStatus' => $workflowStatus,
            'purposes' => VehicleRequest::PURPOSES,
            'vehicleTypes' => VehicleRequest::VEHICLE_TYPES,
        ]);
    }

    public function edit(VehicleRequest $vehicleRequest): Response
    {
        // Only allow editing of pending requests by the owner or admin
        if (!$vehicleRequest->isPending() || 
            (!auth()->user()->hasAnyRole(['system_admin', 'transport_officer']) && 
             $vehicleRequest->user_id !== auth()->id())) {
            abort(403);
        }

        return Inertia::render('VehicleRequests/Edit', [
            'request' => [
                'id' => $vehicleRequest->id,
                'title' => $vehicleRequest->title,
                'description' => $vehicleRequest->description,
                'start_date' => $vehicleRequest->start_date,
                'end_date' => $vehicleRequest->end_date,
                'start_time' => $vehicleRequest->start_time,
                'end_time' => $vehicleRequest->end_time,
                'destination' => $vehicleRequest->destination,
                'purpose' => $vehicleRequest->purpose,
                'vehicle_type' => $vehicleRequest->vehicle_type,
                'passenger_count' => $vehicleRequest->passenger_count,
                'priority' => $vehicleRequest->priority,
                'special_requirements' => $vehicleRequest->special_requirements,
                'preferred_pool_id' => $vehicleRequest->preferred_pool_id,
                'return_location' => $vehicleRequest->return_location,
                'estimated_distance' => $vehicleRequest->estimated_distance,
                'due_date' => $vehicleRequest->due_date,
            ],
            'purposes' => VehicleRequest::PURPOSES,
            'vehicleTypes' => VehicleRequest::VEHICLE_TYPES,
            'priorities' => VehicleRequest::PRIORITIES,
            'pools' => Pool::where('is_active', true)->get(['id', 'name', 'location']),
        ]);
    }

    public function update(Request $request, VehicleRequest $vehicleRequest)
    {
        // Authorization check
        if (!$vehicleRequest->isPending() || 
            (!auth()->user()->hasAnyRole(['system_admin', 'transport_officer']) && 
             $vehicleRequest->user_id !== auth()->id())) {
            abort(403);
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'start_date' => 'required|date|after:today',
            'end_date' => 'required|date|after_or_equal:start_date',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i',
            'destination' => 'required|string|max:255',
            'purpose' => 'required|in:' . implode(',', array_keys(VehicleRequest::PURPOSES)),
            'vehicle_type' => 'required|in:' . implode(',', array_keys(VehicleRequest::VEHICLE_TYPES)),
            'passenger_count' => 'required|integer|min:1|max:50',
            'priority' => 'required|in:' . implode(',', array_keys(VehicleRequest::PRIORITIES)),
            'special_requirements' => 'nullable|array',
            'preferred_pool_id' => 'nullable|exists:pools,id',
            'return_location' => 'nullable|string|max:255',
            'estimated_distance' => 'nullable|numeric|min:0',
            'due_date' => 'nullable|date|after:today',
        ]);

        // Validate business rules
        $businessErrors = $this->requestService->validateBusinessRules($validated);
        if (!empty($businessErrors)) {
            return back()->withErrors($businessErrors);
        }

        $this->requestService->updateRequest($vehicleRequest, $validated);

        return redirect()->route('vehicle-requests.show', $vehicleRequest)
            ->with('success', 'Vehicle request updated successfully.');
    }

    public function assignVehicle(Request $request, VehicleRequest $vehicleRequest)
    {
        $this->authorize('manage', $vehicleRequest);

        $validated = $request->validate([
            'vehicle_id' => 'required|exists:vehicles,id',
            'driver_id' => 'nullable|exists:drivers,id',
        ]);

        $result = $this->requestService->assignVehicle(
            $vehicleRequest,
            $validated['vehicle_id'],
            $validated['driver_id'] ?? null
        );

        if ($result['success']) {
            return response()->json([
                'success' => true,
                'message' => $result['message'],
                'warnings' => $result['warnings'] ?? [],
            ]);
        }

        $statusCode = $result['type'] === 'qualification' ? 422 : 409;
        
        return response()->json([
            'success' => false,
            'message' => $result['message'],
            'type' => $result['type'],
            'qualification_details' => $result['qualification_details'] ?? null,
        ], $statusCode);
    }

    public function approve(Request $request, VehicleRequest $vehicleRequest)
    {
        $validated = $request->validate([
            'notes' => 'nullable|string|max:1000',
        ]);

        $result = $this->requestService->approveRequest(
            $vehicleRequest,
            auth()->id(),
            $validated['notes'] ?? null
        );

        return response()->json([
            'success' => $result['success'],
            'message' => $result['message'],
            'workflow_completed' => $result['workflow_completed'] ?? false,
        ], $result['success'] ? 200 : 422);
    }

    public function reject(Request $request, VehicleRequest $vehicleRequest)
    {
        $validated = $request->validate([
            'notes' => 'required|string|max:1000',
        ]);

        $result = $this->requestService->rejectRequest(
            $vehicleRequest,
            auth()->id(),
            $validated['notes']
        );

        return response()->json([
            'success' => $result['success'],
            'message' => $result['message'],
            'workflow_completed' => $result['workflow_completed'] ?? false,
        ], $result['success'] ? 200 : 422);
    }

    public function cancel(Request $request, VehicleRequest $vehicleRequest)
    {
        // Only allow cancellation by owner or admin
        if ($vehicleRequest->user_id !== auth()->id() && 
            !auth()->user()->hasAnyRole(['system_admin', 'transport_officer'])) {
            abort(403);
        }

        $validated = $request->validate([
            'reason' => 'nullable|string|max:1000',
        ]);

        $success = $this->requestService->cancelRequest(
            $vehicleRequest,
            $validated['reason'] ?? null
        );

        if ($success) {
            return response()->json([
                'success' => true,
                'message' => 'Request cancelled successfully.',
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Unable to cancel request.',
        ], 422);
    }

    public function analytics(): Response
    {
        $analytics = $this->requestService->getRequestAnalytics();

        return Inertia::render('VehicleRequests/Analytics', [
            'analytics' => $analytics,
        ]);
    }

    public function getQualifiedDrivers(Request $request, VehicleRequest $vehicleRequest)
    {
        $validated = $request->validate([
            'vehicle_id' => 'nullable|exists:vehicles,id',
        ]);

        if ($validated['vehicle_id']) {
            $vehicle = Vehicle::find($validated['vehicle_id']);
            $qualifiedDrivers = $this->qualificationService->getQualifiedDriversForVehicle($vehicle);
        } else {
            $qualifiedDrivers = $this->requestService->getQualifiedDriversForRequest($vehicleRequest);
        }

        return response()->json([
            'qualified_drivers' => $qualifiedDrivers->map(fn($driver) => [
                'id' => $driver->id,
                'name' => $driver->name,
                'personal_number' => $driver->personal_number,
                'license_class' => $driver->license_class,
                'license_expiry' => $driver->license_expiry,
                'has_defensive_driving' => $driver->has_defensive_driving,
                'has_first_aid' => $driver->has_first_aid,
                'experience_months' => $driver->date_hired ? 
                    \Carbon\Carbon::parse($driver->date_hired)->diffInMonths(\Carbon\Carbon::now()) : 0,
                'qualification_status' => $driver->qualification_status ?? null,
            ]),
        ]);
    }

    public function validateDriverQualification(Request $request, VehicleRequest $vehicleRequest)
    {
        $validated = $request->validate([
            'driver_id' => 'required|exists:drivers,id',
            'vehicle_id' => 'nullable|exists:vehicles,id',
        ]);

        if ($validated['vehicle_id']) {
            $result = $this->qualificationService->validateDriverAssignment(
                $validated['driver_id'],
                $validated['vehicle_id']
            );
        } else {
            $result = $this->requestService->validateDriverForRequest(
                $vehicleRequest,
                $validated['driver_id']
            );
        }

        return response()->json($result);
    }
}