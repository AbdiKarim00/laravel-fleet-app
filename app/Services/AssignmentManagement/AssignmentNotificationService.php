<?php

namespace App\Services\AssignmentManagement;

use App\Models\Assignment;
use App\Models\AssignmentRequest;
use App\Models\AssignmentConflict;
use App\Models\AssignmentAllocation;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Support\Facades\Log;

/**
 * Assignment Notification Service
 * 
 * Handles all notifications related to assignment management workflow.
 * Integrates with existing notification infrastructure following SOLID principles.
 */
class AssignmentNotificationService
{
    public function __construct(
        private NotificationService $notificationService
    ) {}

    /**
     * Notify when assignment request is created
     */
    public function notifyRequestCreated(AssignmentRequest $request): void
    {
        try {
            // Notify approval team
            $this->notificationService->sendNotification(
                $this->getApprovalTeamUsers(),
                'request_approval_needed',
                [
                    'title' => 'New Assignment Request',
                    'message' => "Assignment request from {$request->requestedBy->name} requires review",
                    'url' => "/transport/assignments/inbox/{$request->id}",
                    'request_id' => $request->id,
                    'priority' => $request->priority,
                    'purpose' => $request->purpose,
                ]
            );

            // Notify requester
            $this->notificationService->sendNotification(
                [$request->requestedBy],
                'request_status_change',
                [
                    'title' => 'Assignment Request Submitted',
                    'message' => 'Your assignment request has been submitted and is pending approval',
                    'url' => "/transport/assignments/requests/{$request->id}",
                    'request_id' => $request->id,
                ]
            );

        } catch (\Exception $e) {
            Log::error('Failed to send request created notification', [
                'request_id' => $request->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Notify when assignment request is approved
     */
    public function notifyRequestApproved(AssignmentRequest $request, User $approver): void
    {
        try {
            // Notify requester
            $this->notificationService->sendNotification(
                [$request->requestedBy],
                'request_approved',
                [
                    'title' => 'Assignment Request Approved',
                    'message' => "Your assignment request has been approved by {$approver->name}",
                    'url' => "/transport/assignments/requests/{$request->id}",
                    'request_id' => $request->id,
                    'approver' => $approver->name,
                ]
            );

            // Notify planning team
            $this->notificationService->sendNotification(
                $this->getPlanningTeamUsers(),
                'request_approved',
                [
                    'title' => 'Assignment Ready for Planning',
                    'message' => "Approved assignment request needs resource allocation",
                    'url' => "/transport/assignments/allocation",
                    'request_id' => $request->id,
                ]
            );

        } catch (\Exception $e) {
            Log::error('Failed to send request approved notification', [
                'request_id' => $request->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Notify when assignment request is rejected
     */
    public function notifyRequestRejected(AssignmentRequest $request, User $rejector, string $reason): void
    {
        try {
            $this->notificationService->sendNotification(
                [$request->requestedBy],
                'request_rejected',
                [
                    'title' => 'Assignment Request Rejected',
                    'message' => "Your assignment request has been rejected: {$reason}",
                    'url' => "/transport/assignments/requests/{$request->id}",
                    'request_id' => $request->id,
                    'rejector' => $rejector->name,
                    'reason' => $reason,
                ]
            );

        } catch (\Exception $e) {
            Log::error('Failed to send request rejected notification', [
                'request_id' => $request->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Notify when assignment request needs review
     */
    public function notifyRequestNeedsReview(AssignmentRequest $request, User $reviewer, ?string $notes): void
    {
        try {
            // Notify requester
            $this->notificationService->sendNotification(
                [$request->requestedBy],
                'request_status_change',
                [
                    'title' => 'Assignment Request Needs Review',
                    'message' => 'Your assignment request requires additional information or clarification',
                    'url' => "/transport/assignments/requests/{$request->id}",
                    'request_id' => $request->id,
                    'reviewer' => $reviewer->name,
                    'notes' => $notes,
                ]
            );

        } catch (\Exception $e) {
            Log::error('Failed to send request review notification', [
                'request_id' => $request->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Notify emergency request escalation
     */
    public function notifyEmergencyRequest(AssignmentRequest $request): void
    {
        try {
            $this->notificationService->sendNotification(
                $this->getEmergencyResponseTeam(),
                'request_approval_needed',
                [
                    'title' => 'URGENT: Emergency Assignment Request',
                    'message' => "Emergency assignment request requires immediate attention",
                    'url' => "/transport/assignments/inbox/{$request->id}",
                    'request_id' => $request->id,
                    'priority' => $request->priority,
                    'urgency_level' => $request->urgency_level,
                    'purpose' => $request->purpose,
                ],
                true // isUrgent
            );

        } catch (\Exception $e) {
            Log::error('Failed to send emergency request notification', [
                'request_id' => $request->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Notify when resources are allocated to assignment
     */
    public function notifyResourcesAllocated(Assignment $assignment, AssignmentAllocation $allocation): void
    {
        try {
            $recipients = array_filter([
                $assignment->requestedBy,
                $assignment->driver,
                $allocation->allocatedBy
            ]);

            $this->notificationService->sendNotification(
                $recipients,
                'vehicle_assigned',
                [
                    'title' => 'Assignment Resources Allocated',
                    'message' => 'Resources have been allocated for your assignment',
                    'url' => "/transport/assignments/allocation/{$assignment->id}",
                    'assignment_id' => $assignment->id,
                    'vehicle' => $allocation->allocatedVehicle?->registration_number,
                    'driver' => $allocation->allocatedDriver?->name,
                ]
            );

        } catch (\Exception $e) {
            Log::error('Failed to send resources allocated notification', [
                'assignment_id' => $assignment->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Notify when resources are released
     */
    public function notifyResourcesReleased(AssignmentAllocation $allocation, ?string $reason): void
    {
        try {
            $recipients = array_filter([
                $allocation->assignment->requestedBy,
                $allocation->assignment->driver,
                $allocation->allocatedBy
            ]);

            $this->notificationService->sendNotification(
                $recipients,
                'request_status_change',
                [
                    'title' => 'Assignment Resources Released',
                    'message' => "Resources have been released from assignment" . ($reason ? ": {$reason}" : ""),
                    'url' => "/transport/assignments/allocation/{$allocation->assignment_id}",
                    'assignment_id' => $allocation->assignment_id,
                    'reason' => $reason,
                ]
            );

        } catch (\Exception $e) {
            Log::error('Failed to send resources released notification', [
                'allocation_id' => $allocation->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Notify when assignment is created from request
     */
    public function notifyAssignmentCreatedFromRequest(Assignment $assignment, AssignmentRequest $request): void
    {
        try {
            $this->notificationService->sendNotification(
                [$request->requestedBy],
                'request_approved',
                [
                    'title' => 'Assignment Created',
                    'message' => 'Your assignment request has been converted to an active assignment',
                    'url' => "/transport/assignments/tracking/{$assignment->id}",
                    'assignment_id' => $assignment->id,
                    'request_id' => $request->id,
                ]
            );

        } catch (\Exception $e) {
            Log::error('Failed to send assignment created notification', [
                'assignment_id' => $assignment->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Notify when assignment tracking starts
     */
    public function notifyTrackingStarted(Assignment $assignment): void
    {
        try {
            $recipients = array_filter([
                $assignment->requestedBy,
                $assignment->driver,
                $assignment->assignedBy
            ]);

            $this->notificationService->sendNotification(
                $recipients,
                'request_status_change',
                [
                    'title' => 'Assignment Tracking Started',
                    'message' => 'Assignment is now being tracked in real-time',
                    'url' => "/transport/assignments/tracking/{$assignment->id}",
                    'assignment_id' => $assignment->id,
                ]
            );

        } catch (\Exception $e) {
            Log::error('Failed to send tracking started notification', [
                'assignment_id' => $assignment->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Notify when assignment is completed
     */
    public function notifyAssignmentCompleted(Assignment $assignment): void
    {
        try {
            $recipients = array_filter([
                $assignment->requestedBy,
                $assignment->driver,
                $assignment->assignedBy
            ]);

            $this->notificationService->sendNotification(
                $recipients,
                'request_status_change',
                [
                    'title' => 'Assignment Completed',
                    'message' => 'Assignment has been completed successfully',
                    'url' => "/transport/assignments/{$assignment->id}",
                    'assignment_id' => $assignment->id,
                ]
            );

        } catch (\Exception $e) {
            Log::error('Failed to send assignment completed notification', [
                'assignment_id' => $assignment->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Notify when assignment is cancelled
     */
    public function notifyAssignmentCancelled(Assignment $assignment, ?string $reason): void
    {
        try {
            $recipients = array_filter([
                $assignment->requestedBy,
                $assignment->driver,
                $assignment->assignedBy
            ]);

            $this->notificationService->sendNotification(
                $recipients,
                'request_status_change',
                [
                    'title' => 'Assignment Cancelled',
                    'message' => "Assignment has been cancelled" . ($reason ? ": {$reason}" : ""),
                    'url' => "/transport/assignments/{$assignment->id}",
                    'assignment_id' => $assignment->id,
                    'reason' => $reason,
                ]
            );

        } catch (\Exception $e) {
            Log::error('Failed to send assignment cancelled notification', [
                'assignment_id' => $assignment->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Notify when conflict is detected
     */
    public function notifyConflictDetected(AssignmentConflict $conflict): void
    {
        try {
            $this->notificationService->sendNotification(
                $this->getConflictResolutionTeam(),
                'conflict_detected',
                [
                    'title' => 'Assignment Conflict Detected',
                    'message' => 'A scheduling conflict has been detected and requires resolution',
                    'url' => "/transport/conflicts/{$conflict->id}",
                    'conflict_id' => $conflict->id,
                    'request_id' => $conflict->request_id,
                ]
            );

        } catch (\Exception $e) {
            Log::error('Failed to send conflict detected notification', [
                'conflict_id' => $conflict->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Get approval team users
     */
    private function getApprovalTeamUsers(): array
    {
        // This would typically query for users with approval permissions
        // For now, returning a placeholder
        return User::whereHas('roles', function ($query) {
            $query->where('name', 'transport_officer')
                  ->orWhere('name', 'admin');
        })->get()->toArray();
    }

    /**
     * Get planning team users
     */
    private function getPlanningTeamUsers(): array
    {
        // This would typically query for users with planning permissions
        // For now, returning a placeholder
        return User::whereHas('roles', function ($query) {
            $query->where('name', 'planner')
                  ->orWhere('name', 'transport_officer');
        })->get()->toArray();
    }

    /**
     * Get emergency response team
     */
    private function getEmergencyResponseTeam(): array
    {
        // This would typically query for users who handle emergency requests
        // For now, returning a placeholder
        return User::whereHas('roles', function ($query) {
            $query->where('name', 'transport_officer')
                  ->orWhere('name', 'admin');
        })->get()->toArray();
    }

    /**
     * Get conflict resolution team
     */
    private function getConflictResolutionTeam(): array
    {
        // This would typically query for users who handle conflict resolution
        // For now, returning a placeholder
        return User::whereHas('roles', function ($query) {
            $query->where('name', 'transport_officer')
                  ->orWhere('name', 'admin');
        })->get()->toArray();
    }
}