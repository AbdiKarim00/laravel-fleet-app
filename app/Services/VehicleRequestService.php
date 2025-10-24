<?php

namespace App\Services;

use App\Models\VehicleRequest;
use App\Models\RequestApproval;
use App\Models\Vehicle;
use App\Models\Driver;
use App\Models\Pool;
use App\Models\User;
use App\Services\DriverQualificationService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class VehicleRequestService
{
    public function __construct(
        private DriverQualificationService $qualificationService
    ) {}
    public function createRequest(array $data, int $userId): VehicleRequest
    {
        return DB::transaction(function () use ($data, $userId) {
            $request = VehicleRequest::create([
                'user_id' => $userId,
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'priority' => $data['priority'] ?? VehicleRequest::PRIORITY_MEDIUM,
                'due_date' => $data['due_date'] ?? null,
                'payload' => [
                    'start_date' => $data['start_date'],
                    'end_date' => $data['end_date'],
                    'start_time' => $data['start_time'] ?? '08:00',
                    'end_time' => $data['end_time'] ?? '17:00',
                    'destination' => $data['destination'],
                    'purpose' => $data['purpose'],
                    'vehicle_type' => $data['vehicle_type'] ?? VehicleRequest::VEHICLE_TYPE_ANY,
                    'passenger_count' => $data['passenger_count'] ?? 1,
                    'special_requirements' => $data['special_requirements'] ?? [],
                    'preferred_pool_id' => $data['preferred_pool_id'] ?? null,
                    'return_location' => $data['return_location'] ?? null,
                    'estimated_distance' => $data['estimated_distance'] ?? null,
                ],
            ]);

            // Simplified workflow - requests start as pending
            // No complex workflow initialization needed

            return $request;
        });
    }

    public function updateRequest(VehicleRequest $request, array $data): VehicleRequest
    {
        return DB::transaction(function () use ($request, $data) {
            $request->update([
                'title' => $data['title'] ?? $request->title,
                'description' => $data['description'] ?? $request->description,
                'priority' => $data['priority'] ?? $request->priority,
                'due_date' => $data['due_date'] ?? $request->due_date,
            ]);

            // Update payload data
            $payload = array_merge($request->payload ?? [], [
                'start_date' => $data['start_date'] ?? $request->start_date,
                'end_date' => $data['end_date'] ?? $request->end_date,
                'start_time' => $data['start_time'] ?? $request->start_time,
                'end_time' => $data['end_time'] ?? $request->end_time,
                'destination' => $data['destination'] ?? $request->destination,
                'purpose' => $data['purpose'] ?? $request->purpose,
                'vehicle_type' => $data['vehicle_type'] ?? $request->vehicle_type,
                'passenger_count' => $data['passenger_count'] ?? $request->passenger_count,
                'special_requirements' => $data['special_requirements'] ?? $request->special_requirements,
                'preferred_pool_id' => $data['preferred_pool_id'] ?? $request->preferred_pool_id,
                'return_location' => $data['return_location'] ?? $request->return_location,
                'estimated_distance' => $data['estimated_distance'] ?? $request->estimated_distance,
            ]);

            $request->update(['payload' => $payload]);

            return $request->fresh();
        });
    }

    public function assignVehicle(VehicleRequest $request, int $vehicleId, int $driverId = null): array
    {
        // Check for conflicts
        if ($this->hasVehicleConflict($vehicleId, $request->start_date, $request->end_date, $request->id)) {
            return [
                'success' => false,
                'message' => 'Vehicle has conflicting bookings for the requested time period',
                'type' => 'conflict'
            ];
        }

        // Check driver qualification if driver is specified
        if ($driverId) {
            $vehicle = Vehicle::find($vehicleId);
            $qualificationCheck = $this->qualificationService->validateDriverAssignment($driverId, $vehicleId);
            
            if (!$qualificationCheck['valid']) {
                return [
                    'success' => false,
                    'message' => 'Driver is not qualified for this vehicle: ' . implode(', ', $qualificationCheck['issues']),
                    'type' => 'qualification',
                    'qualification_details' => $qualificationCheck['qualification_details'] ?? null
                ];
            }

            // Add warnings if any
            $warnings = $qualificationCheck['warnings'] ?? [];
        }

        $payload = $request->payload ?? [];
        $payload['assigned_vehicle_id'] = $vehicleId;
        
        if ($driverId) {
            $payload['driver_id'] = $driverId;
        }

        $success = $request->update([
            'payload' => $payload,
            'status' => VehicleRequest::STATUS_APPROVED,
        ]);

        return [
            'success' => $success,
            'message' => $success ? 'Vehicle assigned successfully' : 'Failed to assign vehicle',
            'warnings' => $warnings ?? []
        ];
    }

    public function approveRequest(VehicleRequest $request, int $approverId, string $notes = null): array
    {
        // Simplified approval - directly approve the request
        $success = $request->update([
            'status' => VehicleRequest::STATUS_APPROVED,
            'admin_notes' => $notes,
        ]);
        
        if ($success) {
            // Try to auto-assign vehicle
            $this->tryAutoAssignVehicle($request);
        }

        return [
            'success' => $success,
            'message' => $success ? 'Request approved successfully' : 'Failed to approve request',
        ];
    }

    public function rejectRequest(VehicleRequest $request, int $approverId, string $notes = null): array
    {
        // Simplified rejection - directly reject the request
        $success = $request->update([
            'status' => VehicleRequest::STATUS_REJECTED,
            'admin_notes' => $notes,
        ]);

        return [
            'success' => $success,
            'message' => $success ? 'Request rejected successfully' : 'Failed to reject request',
        ];
    }

    public function cancelRequest(VehicleRequest $request, string $reason = null): bool
    {
        if (!$request->canBeCancelled()) {
            return false;
        }

        return $request->update([
            'status' => VehicleRequest::STATUS_CANCELLED,
            'admin_notes' => $reason,
        ]);
    }

    public function getAvailableVehicles(VehicleRequest $request): Collection
    {
        $query = Vehicle::where('asset_condition', Vehicle::CONDITION_SERVICEABLE);

        // Filter by vehicle type if specified
        if ($request->vehicle_type !== VehicleRequest::VEHICLE_TYPE_ANY) {
            $query->where('type', $request->vehicle_type);
        }

        // Filter by pool if specified
        if ($request->preferred_pool_id) {
            $query->where('pool_id', $request->preferred_pool_id);
        }

        // Check for conflicts
        $conflictingVehicleIds = $this->getConflictingVehicleIds(
            $request->start_date,
            $request->end_date,
            $request->id
        );

        if ($conflictingVehicleIds->isNotEmpty()) {
            $query->whereNotIn('id', $conflictingVehicleIds);
        }

        $vehicles = $query->with(['pool', 'assignments' => function ($q) {
            $q->where('status', 'active');
        }])->get();

        // Add qualification information for each vehicle
        return $vehicles->map(function ($vehicle) use ($request) {
            $qualifiedDrivers = $this->qualificationService->getQualifiedDriversForVehicle($vehicle);
            $vehicle->qualified_drivers_count = $qualifiedDrivers->count();
            $vehicle->has_qualified_drivers = $qualifiedDrivers->isNotEmpty();
            
            // Add sample qualified drivers (top 3)
            $vehicle->sample_qualified_drivers = $qualifiedDrivers->take(3)->map(function ($driver) {
                return [
                    'id' => $driver->id,
                    'name' => $driver->name,
                    'license_class' => $driver->license_class,
                    'experience_months' => $driver->date_hired ? 
                        \Carbon\Carbon::parse($driver->date_hired)->diffInMonths(\Carbon\Carbon::now()) : 0,
                ];
            });

            return $vehicle;
        });
    }

    public function getRequestAnalytics(array $filters = []): array
    {
        $query = VehicleRequest::vehicleRequests();

        // Apply date filter
        if (isset($filters['start_date']) && isset($filters['end_date'])) {
            $query->byDateRange($filters['start_date'], $filters['end_date']);
        }

        $totalRequests = $query->count();
        $pendingRequests = (clone $query)->pending()->count();
        $approvedRequests = (clone $query)->approved()->count();
        $rejectedRequests = (clone $query)->rejected()->count();

        // Request by status
        $statusBreakdown = $query->select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        // Request by priority
        $priorityBreakdown = $query->select('priority', DB::raw('count(*) as count'))
            ->groupBy('priority')
            ->pluck('count', 'priority')
            ->toArray();

        // Request by purpose
        $purposeBreakdown = $query->select(DB::raw("JSON_UNQUOTE(JSON_EXTRACT(payload, '$.purpose')) as purpose"), DB::raw('count(*) as count'))
            ->whereNotNull(DB::raw("JSON_EXTRACT(payload, '$.purpose')"))
            ->groupBy('purpose')
            ->pluck('count', 'purpose')
            ->toArray();

        // Average approval time
        $avgApprovalTime = $query->approved()
            ->whereNotNull('updated_at')
            ->selectRaw('AVG(TIMESTAMPDIFF(HOUR, created_at, updated_at)) as avg_hours')
            ->value('avg_hours');

        return [
            'total_requests' => $totalRequests,
            'pending_requests' => $pendingRequests,
            'approved_requests' => $approvedRequests,
            'rejected_requests' => $rejectedRequests,
            'approval_rate' => $totalRequests > 0 ? ($approvedRequests / $totalRequests) * 100 : 0,
            'status_breakdown' => $statusBreakdown,
            'priority_breakdown' => $priorityBreakdown,
            'purpose_breakdown' => $purposeBreakdown,
            'avg_approval_time_hours' => round($avgApprovalTime ?? 0, 2),
        ];
    }

    public function getConflictingRequests(VehicleRequest $request): Collection
    {
        if (!$request->assigned_vehicle_id) {
            return collect();
        }

        return VehicleRequest::vehicleRequests()
            ->where('id', '!=', $request->id)
            ->where('payload->assigned_vehicle_id', $request->assigned_vehicle_id)
            ->where('status', '!=', VehicleRequest::STATUS_REJECTED)
            ->where('status', '!=', VehicleRequest::STATUS_CANCELLED)
            ->byDateRange($request->start_date, $request->end_date)
            ->with(['user', 'assignedVehicle'])
            ->get();
    }

    public function validateBusinessRules(array $data): array
    {
        $errors = [];

        // Check date logic
        if (isset($data['start_date']) && isset($data['end_date'])) {
            $startDate = Carbon::parse($data['start_date']);
            $endDate = Carbon::parse($data['end_date']);

            if ($startDate->isFuture() === false) {
                $errors['start_date'] = 'Start date must be in the future';
            }

            if ($endDate->isBefore($startDate)) {
                $errors['end_date'] = 'End date must be after start date';
            }

            // Check for maximum booking period (e.g., 30 days)
            if ($startDate->diffInDays($endDate) > 30) {
                $errors['end_date'] = 'Booking period cannot exceed 30 days';
            }
        }

        // Check time logic
        if (isset($data['start_time']) && isset($data['end_time']) && 
            isset($data['start_date']) && isset($data['end_date']) &&
            $data['start_date'] === $data['end_date']) {
            
            $startTime = Carbon::parse($data['start_time']);
            $endTime = Carbon::parse($data['end_time']);

            if ($endTime->isBefore($startTime)) {
                $errors['end_time'] = 'End time must be after start time';
            }
        }

        // Check passenger count
        if (isset($data['passenger_count']) && $data['passenger_count'] < 1) {
            $errors['passenger_count'] = 'Passenger count must be at least 1';
        }

        return $errors;
    }

    public function getQualifiedDriversForRequest(VehicleRequest $request): Collection
    {
        return $this->qualificationService->getQualifiedDriversForRequest($request);
    }

    public function validateDriverForRequest(VehicleRequest $request, int $driverId): array
    {
        if (!$request->assigned_vehicle_id) {
            return [
                'valid' => false,
                'message' => 'No vehicle assigned to request',
                'issues' => ['Vehicle must be assigned before validating driver'],
            ];
        }

        return $this->qualificationService->validateDriverAssignment($driverId, $request->assigned_vehicle_id);
    }

    public function getWorkflowStatus(VehicleRequest $request): array
    {
        // Simplified workflow status - just return current status
        return [
            'current_status' => $request->status,
            'is_pending' => $request->status === VehicleRequest::STATUS_PENDING,
            'is_approved' => $request->status === VehicleRequest::STATUS_APPROVED,
            'is_rejected' => $request->status === VehicleRequest::STATUS_REJECTED,
        ];
    }

    private function createApprovalWorkflow(VehicleRequest $request): void
    {
        // Get approvers based on request priority and type
        $approvers = $this->getRequiredApprovers($request);

        foreach ($approvers as $level => $approverId) {
            RequestApproval::create([
                'request_id' => $request->id,
                'approver_id' => $approverId,
                'approval_level' => $level,
                'status' => RequestApproval::STATUS_PENDING,
            ]);
        }
    }

    private function getRequiredApprovers(VehicleRequest $request): array
    {
        $approvers = [];

        // Level 1: Transport Officer (always required for high priority)
        if ($request->priority === VehicleRequest::PRIORITY_HIGH || 
            $request->priority === VehicleRequest::PRIORITY_URGENT) {
            
            $transportOfficer = User::whereHas('roles', function ($q) {
                $q->where('name', 'transport_officer');
            })->first();

            if ($transportOfficer) {
                $approvers[1] = $transportOfficer->id;
            }
        }

        // Level 2: System Admin (for urgent requests or multi-day requests)
        if ($request->priority === VehicleRequest::PRIORITY_URGENT || 
            $request->isMultiDay()) {
            
            $systemAdmin = User::whereHas('roles', function ($q) {
                $q->where('name', 'system_admin');
            })->first();

            if ($systemAdmin) {
                $approvers[2] = $systemAdmin->id;
            }
        }

        return $approvers;
    }

    private function autoApproveRequest(VehicleRequest $request): void
    {
        $request->update(['status' => VehicleRequest::STATUS_APPROVED]);
        $this->tryAutoAssignVehicle($request);
    }

    private function tryAutoAssignVehicle(VehicleRequest $request): void
    {
        $availableVehicles = $this->getAvailableVehicles($request);

        if ($availableVehicles->isNotEmpty()) {
            // Use simple allocation strategy - first available
            $vehicle = $availableVehicles->first();
            
            $payload = $request->payload ?? [];
            $payload['assigned_vehicle_id'] = $vehicle->id;
            
            $request->update(['payload' => $payload]);
        }
    }

    private function hasVehicleConflict(int $vehicleId, string $startDate, string $endDate, string $excludeRequestId = null): bool
    {
        $query = VehicleRequest::vehicleRequests()
            ->where('payload->assigned_vehicle_id', $vehicleId)
            ->where('status', '!=', VehicleRequest::STATUS_REJECTED)
            ->where('status', '!=', VehicleRequest::STATUS_CANCELLED)
            ->byDateRange($startDate, $endDate);

        if ($excludeRequestId) {
            $query->where('id', '!=', $excludeRequestId);
        }

        return $query->exists();
    }

    private function getConflictingVehicleIds(string $startDate, string $endDate, string $excludeRequestId = null): Collection
    {
        $query = VehicleRequest::vehicleRequests()
            ->where('status', '!=', VehicleRequest::STATUS_REJECTED)
            ->where('status', '!=', VehicleRequest::STATUS_CANCELLED)
            ->whereNotNull('payload->assigned_vehicle_id')
            ->byDateRange($startDate, $endDate);

        if ($excludeRequestId) {
            $query->where('id', '!=', $excludeRequestId);
        }

        return $query->pluck(DB::raw("JSON_UNQUOTE(JSON_EXTRACT(payload, '$.assigned_vehicle_id'))"));
    }
}