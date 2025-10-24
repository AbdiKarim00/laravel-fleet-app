<?php

namespace App\Services\AssignmentManagement;

use App\Models\AssignmentRequest;
use App\Models\Assignment;
use App\Models\User;
use App\Models\Driver;
use App\Models\Vehicle;
use App\Models\Department;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\Eloquent\Builder;

/**
 * Assignment Request Service
 * 
 * Handles the complete lifecycle of assignment requests from submission 
 * through approval and conversion to assignments.
 * 
 * Follows SOLID principles with single responsibility for request management.
 */
class AssignmentRequestService
{
    public function __construct(
        private AssignmentConflictService $conflictService,
        private AssignmentNotificationService $notificationService
    ) {}

    /**
     * Create a new assignment request with validation
     */
    public function createRequest(array $data, User $requester): AssignmentRequest
    {
        return DB::transaction(function () use ($data, $requester) {
            // Validate request data
            $this->validateRequestData($data);

            // Create request with enhanced data
            $request = AssignmentRequest::create([
                'requested_by' => $requester->id,
                'department_id' => $data['department_id'] ?? $requester->department_id,
                'driver_id' => $data['driver_id'] ?? null,
                'vehicle_id' => $data['vehicle_id'] ?? null,
                'requested_start_date' => $data['requested_start_date'],
                'requested_end_date' => $data['requested_end_date'] ?? null,
                'requested_end_time' => $data['requested_end_time'] ?? null,
                'purpose' => $data['purpose'],
                'priority' => $data['priority'] ?? AssignmentRequest::PRIORITY_NORMAL,
                'request_type' => $data['request_type'] ?? AssignmentRequest::TYPE_REGULAR,
                'urgency_level' => $data['urgency_level'] ?? AssignmentRequest::URGENCY_ROUTINE,
                'passenger_count' => $data['passenger_count'] ?? 1,
                'luggage_required' => $data['luggage_required'] ?? false,
                'pickup_address' => $data['pickup_address'] ?? null,
                'destination_address' => $data['destination_address'],
                'route_stops' => $data['route_stops'] ?? null,
                'special_instructions' => $data['special_instructions'] ?? null,
                'justification' => $data['justification'] ?? null,
                'business_justification' => $data['business_justification'] ?? null,
                'cost_center' => $data['cost_center'] ?? null,
                'status' => AssignmentRequest::STATUS_PENDING,
                'approval_status' => AssignmentRequest::APPROVAL_PENDING,
            ]);

            // Check for conflicts
            $conflicts = $this->conflictService->detectRequestConflicts($request);
            if (!empty($conflicts)) {
                Log::warning('Assignment request created with conflicts', [
                    'request_id' => $request->id,
                    'conflicts' => $conflicts
                ]);
            }

            // Send notifications
            $this->notificationService->notifyRequestCreated($request);

            // Auto-escalate emergency requests
            if ($request->isEmergency()) {
                $this->escalateEmergencyRequest($request);
            }

            Log::info('Assignment request created', [
                'request_id' => $request->id,
                'requester_id' => $requester->id,
                'priority' => $request->priority,
                'type' => $request->request_type
            ]);

            return $request->load(['requestedBy', 'department']);
        });
    }

    /**
     * Get inbox data for assignment requests with filtering and sorting
     */
    public function getInboxData(array $filters = []): array
    {
        $query = $this->buildRequestQuery($filters);

        // Get paginated requests
        $requests = $query->with([
            'requestedBy:id,name,email',
            'department:id,name',
            'driver:id,name,personal_number',
            'vehicle:id,registration_number,make_model',
            'approvedBy:id,name',
            'reviewedBy:id,name'
        ])->orderBy('created_at', 'desc')
          ->paginate(20);

        // Get summary statistics
        $statistics = $this->getInboxStatistics($filters);

        // Get priority breakdown
        $priorityBreakdown = $this->getPriorityBreakdown($filters);

        // Get department breakdown
        $departmentBreakdown = $this->getDepartmentBreakdown($filters);

        return [
            'requests' => $requests,
            'statistics' => $statistics,
            'priority_breakdown' => $priorityBreakdown,
            'department_breakdown' => $departmentBreakdown,
            'filters' => $filters
        ];
    }

    /**
     * Approve an assignment request
     */
    public function approveRequest(AssignmentRequest $request, User $approver, array $data = []): AssignmentRequest
    {
        Log::info('=== SERVICE APPROVE REQUEST DEBUG ===', [
            'request_id' => $request->id,
            'approver_id' => $approver->id,
            'can_be_approved' => $request->canBeApproved(),
            'current_status' => $request->status,
            'current_approval_status' => $request->approval_status,
            'data' => $data
        ]);
        
        return DB::transaction(function () use ($request, $approver, $data) {
            // Validate approval eligibility
            if (!$request->canBeApproved()) {
                Log::warning('Request cannot be approved in service', [
                    'request_id' => $request->id,
                    'current_status' => $request->status
                ]);
                throw new \InvalidArgumentException('Request cannot be approved in its current state.');
            }

            // Update request status
            $updatedRequest = $request->approve($approver, $data['notes'] ?? null);

            Log::info('Request approved in model', [
                'request_id' => $updatedRequest->id,
                'new_status' => $updatedRequest->status,
                'new_approval_status' => $updatedRequest->approval_status
            ]);

            // Auto-create assignment if configured
            if ($data['auto_create_assignment'] ?? false) {
                $this->createAssignmentFromRequest($updatedRequest, $data['assignment_data'] ?? []);
            }

            // Send notifications
            $this->notificationService->notifyRequestApproved($updatedRequest, $approver);

            Log::info('Assignment request approved in service', [
                'request_id' => $updatedRequest->id,
                'approver_id' => $approver->id,
                'auto_create_assignment' => $data['auto_create_assignment'] ?? false
            ]);

            return $updatedRequest;
        });
    }

    /**
     * Reject an assignment request
     */
    public function rejectRequest(AssignmentRequest $request, User $rejector, string $reason, array $data = []): AssignmentRequest
    {
        Log::info('=== SERVICE REJECT REQUEST DEBUG ===', [
            'request_id' => $request->id,
            'rejector_id' => $rejector->id,
            'reason' => $reason,
            'can_be_rejected' => $request->canBeRejected(),
            'current_status' => $request->status,
            'current_approval_status' => $request->approval_status,
            'data' => $data
        ]);
        
        return DB::transaction(function () use ($request, $rejector, $reason, $data) {
            // Validate rejection eligibility
            if (!$request->canBeRejected()) {
                Log::warning('Request cannot be rejected in service', [
                    'request_id' => $request->id,
                    'current_status' => $request->status
                ]);
                throw new \InvalidArgumentException('Request cannot be rejected in its current state.');
            }

            // Update request status
            $updatedRequest = $request->reject($rejector, $reason, $data['notes'] ?? null);

            Log::info('Request rejected in model', [
                'request_id' => $updatedRequest->id,
                'new_status' => $updatedRequest->status,
                'new_approval_status' => $updatedRequest->approval_status
            ]);

            // Send notifications
            $this->notificationService->notifyRequestRejected($updatedRequest, $rejector, $reason);

            Log::info('Assignment request rejected in service', [
                'request_id' => $updatedRequest->id,
                'rejector_id' => $rejector->id,
                'reason' => $reason
            ]);

            return $updatedRequest;
        });
    }

    /**
     * Mark request for review
     */
    public function markForReview(AssignmentRequest $request, User $reviewer, string $notes = null): AssignmentRequest
    {
        Log::info('=== SERVICE MARK FOR REVIEW DEBUG ===', [
            'request_id' => $request->id,
            'reviewer_id' => $reviewer->id,
            'notes' => $notes,
            'can_be_marked_for_review' => $request->canBeMarkedForReview(),
            'current_status' => $request->status,
            'current_approval_status' => $request->approval_status
        ]);
        
        return DB::transaction(function () use ($request, $reviewer, $notes) {
            // Validate review eligibility
            if (!$request->canBeMarkedForReview()) {
                Log::warning('Request cannot be marked for review in service', [
                    'request_id' => $request->id,
                    'current_status' => $request->status
                ]);
                throw new \InvalidArgumentException('Request cannot be marked for review in its current state.');
            }

            $updatedRequest = $request->review($reviewer, $notes);

            Log::info('Request marked for review in model', [
                'request_id' => $updatedRequest->id,
                'new_status' => $updatedRequest->status,
                'new_approval_status' => $updatedRequest->approval_status
            ]);

            // Send notifications
            $this->notificationService->notifyRequestNeedsReview($updatedRequest, $reviewer, $notes);

            Log::info('Assignment request marked for review in service', [
                'request_id' => $updatedRequest->id,
                'reviewer_id' => $reviewer->id,
                'notes' => $notes
            ]);

            return $updatedRequest;
        });
    }

    /**
     * Get overdue requests
     */
    public function getOverdueRequests(): Collection
    {
        return AssignmentRequest::pending()
            ->where('created_at', '<', now()->subHours(48)) // Default overdue time
            ->with([
                'requestedBy:id,name,email,department',
                'department:id,name',
                'driver:id,name,personal_number',
                'vehicle:id,registration_number,make_model'
            ])
            ->orderBy('created_at', 'asc')
            ->get();
    }

    /**
     * Get upcoming requests
     */
    public function getUpcomingRequests(int $days = 7): Collection
    {
        return AssignmentRequest::approved()
            ->whereBetween('requested_start_date', [now(), now()->addDays($days)])
            ->with([
                'requestedBy:id,name,email,department',
                'department:id,name',
                'driver:id,name,personal_number',
                'vehicle:id,registration_number,make_model'
            ])
            ->orderBy('requested_start_date', 'asc')
            ->get();
    }

    /**
     * Create assignment from approved request
     */
    public function createAssignmentFromRequest(AssignmentRequest $request, array $assignmentData = []): Assignment
    {
        if (!$request->isApproved()) {
            throw new \InvalidArgumentException('Only approved requests can be converted to assignments');
        }

        return $request->createAssignment($assignmentData);
    }

    /**
     * Cancel assignment request
     */
    public function cancelRequest(AssignmentRequest $request, string $reason = null): AssignmentRequest
    {
        return DB::transaction(function () use ($request, $reason) {
            // Validate cancellation eligibility
            if (!$request->canBeCancelled()) {
                throw new \InvalidArgumentException('Request cannot be cancelled in its current state.');
            }

            $updatedRequest = $request->cancel($reason);

            Log::info('Assignment request cancelled', [
                'request_id' => $updatedRequest->id,
                'reason' => $reason
            ]);

            return $updatedRequest;
        });
    }

    /**
     * Bulk approve requests
     */
    public function bulkApproveRequests(array $requestIds, User $approver, array $data = []): array
    {
        $results = [
            'successful' => 0,
            'failed' => 0,
            'errors' => []
        ];

        DB::transaction(function () use ($requestIds, $approver, $data, &$results) {
            foreach ($requestIds as $requestId) {
                try {
                    $request = AssignmentRequest::findOrFail($requestId);
                    
                    if ($request->canBeApproved()) {
                        $this->approveRequest($request, $approver, $data);
                        $results['successful']++;
                    } else {
                        $results['failed']++;
                        $results['errors'][] = "Request ID {$requestId} cannot be approved in its current state.";
                    }
                } catch (\Exception $e) {
                    $results['failed']++;
                    $results['errors'][] = "Failed to approve request ID {$requestId}: " . $e->getMessage();
                }
            }
        });

        return $results;
    }

    /**
     * Bulk reject requests
     */
    public function bulkRejectRequests(array $requestIds, User $rejector, string $reason, array $data = []): array
    {
        $results = [
            'successful' => 0,
            'failed' => 0,
            'errors' => []
        ];

        DB::transaction(function () use ($requestIds, $rejector, $reason, $data, &$results) {
            foreach ($requestIds as $requestId) {
                try {
                    $request = AssignmentRequest::findOrFail($requestId);
                    
                    if ($request->canBeRejected()) {
                        $this->rejectRequest($request, $rejector, $reason, $data);
                        $results['successful']++;
                    } else {
                        $results['failed']++;
                        $results['errors'][] = "Request ID {$requestId} cannot be rejected in its current state.";
                    }
                } catch (\Exception $e) {
                    $results['failed']++;
                    $results['errors'][] = "Failed to reject request ID {$requestId}: " . $e->getMessage();
                }
            }
        });

        return $results;
    }

    /**
     * Escalate request to higher authority
     */
    public function escalateRequest(AssignmentRequest $request, User $escalator, string $reason): AssignmentRequest
    {
        return DB::transaction(function () use ($request, $escalator, $reason) {
            // Update request with escalation information
            $request->update([
                'approval_status' => AssignmentRequest::APPROVAL_NEEDS_REVIEW,
                'reviewed_by' => $escalator->id,
                'reviewed_at' => now(),
                'notes' => ($request->notes ? $request->notes . "\n" : '') . "Escalated by {$escalator->name}: {$reason}"
            ]);

            // Send escalation notifications
            $this->notificationService->notifyRequestEscalated($request, $escalator, $reason);

            Log::info('Assignment request escalated', [
                'request_id' => $request->id,
                'escalator_id' => $escalator->id,
                'reason' => $reason
            ]);

            return $request->fresh();
        });
    }

    /**
     * Validate request data
     */
    private function validateRequestData(array $data): void
    {
        // Add validation logic here if needed
        // For now, this is handled by the controller validation
    }

    /**
     * Build request query with filters
     */
    private function buildRequestQuery(array $filters): Builder
    {
        $query = AssignmentRequest::query();

        // Apply filters
        if (!empty($filters['search'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('purpose', 'like', "%{$filters['search']}%")
                  ->orWhereHas('requestedBy', function ($subQuery) use ($filters) {
                      $subQuery->where('name', 'like', "%{$filters['search']}%");
                  });
            });
        }

        if (!empty($filters['status'])) {
            $query->byStatus($filters['status']);
        }

        if (!empty($filters['approval_status'])) {
            $query->byApprovalStatus($filters['approval_status']);
        }

        if (!empty($filters['priority'])) {
            $query->byPriority($filters['priority']);
        }

        if (!empty($filters['request_type'])) {
            $query->byRequestType($filters['request_type']);
        }

        if (!empty($filters['department_id'])) {
            $query->byDepartment($filters['department_id']);
        }

        if (!empty($filters['requester_id'])) {
            $query->byRequester($filters['requester_id']);
        }

        if (!empty($filters['start_date']) && !empty($filters['end_date'])) {
            $query->whereBetween('created_at', [
                Carbon::parse($filters['start_date'])->startOfDay(),
                Carbon::parse($filters['end_date'])->endOfDay()
            ]);
        }

        return $query;
    }

    /**
     * Get inbox statistics
     */
    private function getInboxStatistics(array $filters = []): array
    {
        $query = $this->buildRequestQuery($filters);

        return [
            'total' => $query->count(),
            'pending' => $query->pending()->count(),
            'approved' => $query->approved()->count(),
            'rejected' => $query->rejected()->count(),
            'overdue' => $query->pending()->where('created_at', '<', now()->subHours(48))->count(),
            'today' => $query->whereDate('created_at', today())->count(),
            'this_week' => $query->whereBetween('created_at', [
                now()->startOfWeek(),
                now()->endOfWeek()
            ])->count(),
        ];
    }

    /**
     * Get priority breakdown
     */
    private function getPriorityBreakdown(array $filters = []): array
    {
        $query = $this->buildRequestQuery($filters);

        return $query->select('priority')
            ->selectRaw('count(*) as count')
            ->groupBy('priority')
            ->pluck('count', 'priority')
            ->toArray();
    }

    /**
     * Get department breakdown
     */
    private function getDepartmentBreakdown(array $filters = []): array
    {
        $query = $this->buildRequestQuery($filters);

        return $query->join('departments', 'assignment_requests.department_id', '=', 'departments.id')
            ->select('departments.name')
            ->selectRaw('count(*) as count')
            ->groupBy('departments.name')
            ->pluck('count', 'departments.name')
            ->toArray();
    }

    /**
     * Escalate emergency request
     */
    private function escalateEmergencyRequest(AssignmentRequest $request): void
    {
        // Send urgent notifications for emergency requests
        $this->notificationService->notifyEmergencyRequest($request);
    }
}