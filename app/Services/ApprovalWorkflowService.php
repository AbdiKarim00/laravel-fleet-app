<?php

namespace App\Services;

use App\Models\VehicleBooking;
use App\Models\VehicleBookingApproval;
use App\Models\User;
use App\Models\Pool;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ApprovalWorkflowService
{
    /**
     * Process booking approval workflow.
     */
    public function processApproval(VehicleBooking $booking, int $approverId, string $decision, string $comments = null): array
    {
        $approver = User::find($approverId);

        if (!$approver) {
            throw new \Exception('Approver not found');
        }

        // Validate that user can approve this booking
        if (!$this->canApproveBooking($approver, $booking)) {
            throw new \Exception('You do not have permission to approve this booking');
        }

        DB::beginTransaction();

        try {
            $result = match($decision) {
                'approve' => $this->approveBooking($booking, $approver, $comments),
                'reject' => $this->rejectBooking($booking, $approver, $comments),
                'escalate' => $this->escalateBooking($booking, $approver, $comments),
                default => throw new \Exception('Invalid approval decision'),
            };

            DB::commit();

            // Send notifications
            $this->sendApprovalNotifications($booking, $decision, $approver);

            return $result;

        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Approve a booking in the workflow.
     */
    private function approveBooking(VehicleBooking $booking, User $approver, string $comments = null): array
    {
        // Create or update approval record
        $approval = VehicleBookingApproval::updateOrCreate(
            [
                'vehicle_booking_id' => $booking->id,
                'approver_id' => $approver->id,
                'approval_level' => $this->getCurrentApprovalLevel($booking),
            ],
            [
                'status' => VehicleBookingApproval::STATUS_APPROVED,
                'approved_at' => now(),
                'comments' => $comments,
            ]
        );

        // Check if booking is fully approved
        if ($this->isBookingFullyApproved($booking)) {
            $booking->update([
                'status' => VehicleBooking::STATUS_APPROVED,
                'approved_by' => $approver->id,
                'approved_at' => now(),
            ]);

            $this->logApprovalActivity($booking, 'fully_approved', $approver->id);

            return [
                'success' => true,
                'status' => 'fully_approved',
                'message' => 'Booking has been fully approved',
                'booking' => $booking->load(['approvals.approver']),
            ];
        }

        // Move to next approval level if needed
        $nextLevel = $this->getNextApprovalLevel($booking);

        if ($nextLevel) {
            $this->createNextApprovalLevel($booking, $nextLevel, $approver);

            $this->logApprovalActivity($booking, 'approved_partial', $approver->id);

            return [
                'success' => true,
                'status' => 'partial_approval',
                'message' => 'Booking approved at current level. Awaiting higher-level approval.',
                'next_level' => $nextLevel,
                'booking' => $booking->load(['approvals.approver']),
            ];
        }

        return [
            'success' => true,
            'status' => 'approved',
            'message' => 'Booking approved successfully',
            'booking' => $booking->load(['approvals.approver']),
        ];
    }

    /**
     * Reject a booking in the workflow.
     */
    private function rejectBooking(VehicleBooking $booking, User $approver, string $comments = null): array
    {
        // Create approval record with rejection
        VehicleBookingApproval::updateOrCreate(
            [
                'vehicle_booking_id' => $booking->id,
                'approver_id' => $approver->id,
                'approval_level' => $this->getCurrentApprovalLevel($booking),
            ],
            [
                'status' => VehicleBookingApproval::STATUS_REJECTED,
                'rejected_at' => now(),
                'comments' => $comments,
            ]
        );

        // Update booking status
        $booking->update([
            'status' => VehicleBooking::STATUS_REJECTED,
            'rejected_by' => $approver->id,
            'rejected_at' => now(),
            'rejection_reason' => $comments,
        ]);

        $this->logApprovalActivity($booking, 'rejected', $approver->id);

        return [
            'success' => true,
            'status' => 'rejected',
            'message' => 'Booking has been rejected',
            'booking' => $booking->load(['approvals.approver']),
        ];
    }

    /**
     * Escalate a booking to higher approval level.
     */
    private function escalateBooking(VehicleBooking $booking, User $approver, string $comments = null): array
    {
        $currentLevel = $this->getCurrentApprovalLevel($booking);
        $nextLevel = $this->getNextApprovalLevel($booking);

        if (!$nextLevel) {
            throw new \Exception('No higher approval level available for escalation');
        }

        // Update current approval as escalated
        VehicleBookingApproval::where('vehicle_booking_id', $booking->id)
            ->where('approver_id', $approver->id)
            ->where('approval_level', $currentLevel)
            ->update([
                'status' => VehicleBookingApproval::STATUS_ESCALATED,
                'comments' => $comments,
            ]);

        // Create next level approval
        $this->createNextApprovalLevel($booking, $nextLevel, $approver);

        $this->logApprovalActivity($booking, 'escalated', $approver->id);

        return [
            'success' => true,
            'status' => 'escalated',
            'message' => 'Booking escalated to higher approval level',
            'next_level' => $nextLevel,
            'booking' => $booking->load(['approvals.approver']),
        ];
    }

    /**
     * Get pending approvals for a user.
     */
    public function getPendingApprovals(int $userId): array
    {
        return VehicleBookingApproval::where('approver_id', $userId)
            ->where('status', VehicleBookingApproval::STATUS_PENDING)
            ->with(['booking.vehicle', 'booking.user', 'booking.pool'])
            ->orderBy('created_at', 'asc')
            ->get()
            ->map(function ($approval) {
                return [
                    'id' => $approval->id,
                    'booking_id' => $approval->vehicle_booking_id,
                    'booking_number' => $approval->booking->booking_number,
                    'vehicle' => $approval->booking->vehicle->registration_number,
                    'user' => $approval->booking->user->name,
                    'purpose' => $approval->booking->purpose,
                    'start_datetime' => $approval->booking->start_datetime,
                    'end_datetime' => $approval->booking->end_datetime,
                    'priority' => $approval->booking->priority_level,
                    'approval_level' => $approval->approval_level,
                    'required_level' => $approval->required_level,
                    'submitted_at' => $approval->booking->created_at,
                    'days_pending' => $approval->booking->created_at->diffInDays(now()),
                ];
            })
            ->toArray();
    }

    /**
     * Get approval history for a booking.
     */
    public function getApprovalHistory(VehicleBooking $booking): array
    {
        return $booking->approvals()
            ->with(['approver'])
            ->orderBy('approval_level')
            ->orderBy('created_at')
            ->get()
            ->map(function ($approval) {
                return [
                    'id' => $approval->id,
                    'approver_name' => $approval->approver->name,
                    'approver_email' => $approval->approver->email,
                    'approval_level' => $approval->approval_level,
                    'status' => $approval->status,
                    'comments' => $approval->comments,
                    'created_at' => $approval->created_at,
                    'approved_at' => $approval->approved_at,
                    'rejected_at' => $approval->rejected_at,
                    'decision_date' => $approval->approved_at ?? $approval->rejected_at,
                ];
            })
            ->toArray();
    }

    /**
     * Check if booking requires approval.
     */
    public function requiresApproval(VehicleBooking $booking): bool
    {
        return $booking->pool &&
               $booking->pool->require_approval_for_bookings &&
               !$this->isEmergencyBooking($booking);
    }

    /**
     * Get approval statistics for dashboard.
     */
    public function getApprovalStats(?int $userId = null): array
    {
        $query = VehicleBookingApproval::query();

        if ($userId) {
            $query->where('approver_id', $userId);
        }

        $total = $query->count();
        $pending = (clone $query)->where('status', VehicleBookingApproval::STATUS_PENDING)->count();
        $approved = (clone $query)->where('status', VehicleBookingApproval::STATUS_APPROVED)->count();
        $rejected = (clone $query)->where('status', VehicleBookingApproval::STATUS_REJECTED)->count();
        $escalated = (clone $query)->where('status', VehicleBookingApproval::STATUS_ESCALATED)->count();

        return [
            'total_approvals' => $total,
            'pending_approvals' => $pending,
            'approved_approvals' => $approved,
            'rejected_approvals' => $rejected,
            'escalated_approvals' => $escalated,
            'approval_rate' => $total > 0 ? ($approved / $total) * 100 : 0,
            'average_approval_time' => $this->calculateAverageApprovalTime(),
        ];
    }

    /**
     * Auto-approve bookings based on criteria.
     */
    public function processAutoApprovals(): array
    {
        $autoApproved = [];
        $criteria = $this->getAutoApprovalCriteria();

        foreach ($criteria as $poolId => $poolCriteria) {
            $bookings = VehicleBooking::where('pool_id', $poolId)
                ->where('status', VehicleBooking::STATUS_PENDING)
                ->where('created_at', '<=', now()->subHours($poolCriteria['max_wait_hours']))
                ->get();

            foreach ($bookings as $booking) {
                if ($this->meetsAutoApprovalCriteria($booking, $poolCriteria)) {
                    try {
                        $this->autoApproveBooking($booking, $poolCriteria);
                        $autoApproved[] = $booking->id;
                    } catch (\Exception $e) {
                        // Log error but continue processing
                        \Log::error('Auto-approval failed for booking ' . $booking->id . ': ' . $e->getMessage());
                    }
                }
            }
        }

        return $autoApproved;
    }

    /**
     * Check if user can approve booking.
     */
    private function canApproveBooking(User $approver, VehicleBooking $booking): bool
    {
        // Transport officers can approve any booking
        if ($approver->hasRole(['transport_officer', 'admin'])) {
            return true;
        }

        // Check if user is assigned as approver for this level
        $currentLevel = $this->getCurrentApprovalLevel($booking);

        return VehicleBookingApproval::where('vehicle_booking_id', $booking->id)
            ->where('approver_id', $approver->id)
            ->where('approval_level', $currentLevel)
            ->where('status', VehicleBookingApproval::STATUS_PENDING)
            ->exists();
    }

    /**
     * Get current approval level for booking.
     */
    private function getCurrentApprovalLevel(VehicleBooking $booking): int
    {
        $latestApproval = $booking->approvals()->max('approval_level');
        return $latestApproval ? $latestApproval + 1 : 1;
    }

    /**
     * Check if booking is fully approved.
     */
    private function isBookingFullyApproved(VehicleBooking $booking): bool
    {
        if (!$booking->pool) {
            return true;
        }

        $requiredLevel = $booking->pool->require_approval_for_bookings ? 1 : 0;
        $approvedLevels = $booking->approvals()
            ->where('status', VehicleBookingApproval::STATUS_APPROVED)
            ->count();

        return $approvedLevels >= $requiredLevel;
    }

    /**
     * Get next approval level for booking.
     */
    private function getNextApprovalLevel(VehicleBooking $booking): ?int
    {
        if (!$booking->pool) {
            return null;
        }

        $currentLevel = $this->getCurrentApprovalLevel($booking);
        $maxLevel = $booking->pool->require_approval_for_bookings ? 1 : 0;

        return $currentLevel <= $maxLevel ? $currentLevel : null;
    }

    /**
     * Create next level approval record.
     */
    private function createNextApprovalLevel(VehicleBooking $booking, int $level, User $escalatedBy): void
    {
        $nextApprover = $this->getNextApprover($booking, $level);

        if ($nextApprover) {
            VehicleBookingApproval::create([
                'vehicle_booking_id' => $booking->id,
                'approver_id' => $nextApprover->id,
                'approval_level' => $level,
                'required_level' => $booking->pool->require_approval_for_bookings ? 1 : 0,
                'status' => VehicleBookingApproval::STATUS_PENDING,
            ]);
        }
    }

    /**
     * Get next approver for escalation.
     */
    private function getNextApprover(VehicleBooking $booking, int $level): ?User
    {
        // For level 1: Pool transport officer or admin
        if ($level === 1) {
            return $booking->pool->getTransportOfficer() ??
                   User::role('admin')->first() ??
                   User::role('transport_officer')->first();
        }

        // For higher levels: Admin users
        return User::role('admin')->first();
    }

    /**
     * Auto-approve booking based on criteria.
     */
    private function autoApproveBooking(VehicleBooking $booking, array $criteria): void
    {
        // Create approval record
        VehicleBookingApproval::create([
            'vehicle_booking_id' => $booking->id,
            'approver_id' => 1, // System approval
            'approval_level' => 1,
            'status' => VehicleBookingApproval::STATUS_APPROVED,
            'approved_at' => now(),
            'auto_approved' => true,
            'comments' => 'Auto-approved based on configured criteria',
        ]);

        // Update booking status
        $booking->update([
            'status' => VehicleBooking::STATUS_APPROVED,
            'approved_at' => now(),
        ]);

        $this->logApprovalActivity($booking, 'auto_approved', 1);
    }

    /**
     * Check if booking meets auto-approval criteria.
     */
    private function meetsAutoApprovalCriteria(VehicleBooking $booking, array $criteria): bool
    {
        // Check priority level
        if (isset($criteria['max_priority']) &&
            $this->getPriorityWeight($booking->priority_level) > $criteria['max_priority']) {
            return false;
        }

        // Check booking duration
        if (isset($criteria['max_duration_hours'])) {
            $duration = $booking->start_datetime->diffInHours($booking->end_datetime);
            if ($duration > $criteria['max_duration_hours']) {
                return false;
            }
        }

        // Check passenger count
        if (isset($criteria['max_passengers']) && $booking->passenger_count > $criteria['max_passengers']) {
            return false;
        }

        // Check user department (if restricted)
        if (isset($criteria['allowed_departments']) && $booking->department_id) {
            if (!in_array($booking->department_id, $criteria['allowed_departments'])) {
                return false;
            }
        }

        return true;
    }

    /**
     * Get priority weight for comparison.
     */
    private function getPriorityWeight(string $priority): int
    {
        return match($priority) {
            VehicleBooking::PRIORITY_LOW => 1,
            VehicleBooking::PRIORITY_MEDIUM => 2,
            VehicleBooking::PRIORITY_HIGH => 3,
            VehicleBooking::PRIORITY_URGENT => 4,
            default => 2,
        };
    }

    /**
     * Get auto-approval criteria for pools.
     */
    private function getAutoApprovalCriteria(): array
    {
        return [
            // Pool-specific auto-approval rules
            // This can be made configurable per pool
            'default' => [
                'max_wait_hours' => 24,
                'max_priority' => 2, // Low and medium priority
                'max_duration_hours' => 4,
                'max_passengers' => 5,
            ],
        ];
    }

    /**
     * Send approval-related notifications.
     */
    private function sendApprovalNotifications(VehicleBooking $booking, string $decision, User $approver): void
    {
        switch ($decision) {
            case 'approve':
                // Notify booking user
                $booking->user->notify(new \App\Notifications\VehicleBookingApproved($booking));

                // Notify next level approvers if applicable
                $nextApprovers = $this->getPendingApprovers($booking);
                if (!empty($nextApprovers)) {
                    Notification::send($nextApprovers, new \App\Notifications\VehicleBookingAwaitingApproval($booking));
                }
                break;

            case 'reject':
                // Notify booking user
                $booking->user->notify(new \App\Notifications\VehicleBookingRejected($booking));
                break;

            case 'escalate':
                // Notify next level approvers
                $nextApprovers = $this->getPendingApprovers($booking);
                if (!empty($nextApprovers)) {
                    Notification::send($nextApprovers, new \App\Notifications\VehicleBookingEscalated($booking));
                }
                break;
        }
    }

    /**
     * Get pending approvers for a booking.
     */
    private function getPendingApprovers(VehicleBooking $booking): array
    {
        return VehicleBookingApproval::where('vehicle_booking_id', $booking->id)
            ->where('status', VehicleBookingApproval::STATUS_PENDING)
            ->with('approver')
            ->get()
            ->pluck('approver')
            ->toArray();
    }

    /**
     * Log approval activity.
     */
    private function logApprovalActivity(VehicleBooking $booking, string $action, int $userId): void
    {
        $metadata = $booking->metadata ?? [];
        $metadata['approval_activities'][] = [
            'action' => $action,
            'user_id' => $userId,
            'timestamp' => now()->toISOString(),
        ];

        $booking->update(['metadata' => $metadata]);
    }

    /**
     * Calculate average approval time.
     */
    private function calculateAverageApprovalTime(): float
    {
        $approvedBookings = VehicleBooking::where('status', VehicleBooking::STATUS_APPROVED)
            ->whereNotNull('approved_at')
            ->get();

        if ($approvedBookings->isEmpty()) {
            return 0;
        }

        $totalTime = $approvedBookings->sum(function ($booking) {
            return $booking->created_at->diffInHours($booking->approved_at);
        });

        return round($totalTime / $approvedBookings->count(), 2);
    }

    /**
     * Check if booking is emergency type.
     */
    private function isEmergencyBooking(VehicleBooking $booking): bool
    {
        return $booking->booking_type === VehicleBooking::TYPE_EMERGENCY;
    }

    /**
     * Get approval workflow status for booking.
     */
    public function getWorkflowStatus(VehicleBooking $booking): array
    {
        $approvals = $booking->approvals()->with('approver')->get();

        return [
            'booking_id' => $booking->id,
            'current_status' => $booking->status,
            'requires_approval' => $this->requiresApproval($booking),
            'is_fully_approved' => $this->isBookingFullyApproved($booking),
            'current_level' => $this->getCurrentApprovalLevel($booking),
            'approvals' => $approvals->map(function ($approval) {
                return [
                    'id' => $approval->id,
                    'level' => $approval->approval_level,
                    'status' => $approval->status,
                    'approver' => $approval->approver->name,
                    'comments' => $approval->comments,
                    'created_at' => $approval->created_at,
                    'approved_at' => $approval->approved_at,
                    'rejected_at' => $approval->rejected_at,
                ];
            }),
            'next_action' => $this->getNextWorkflowAction($booking),
        ];
    }

    /**
     * Get next workflow action for booking.
     */
    private function getNextWorkflowAction(VehicleBooking $booking): ?string
    {
        if ($booking->status === VehicleBooking::STATUS_PENDING) {
            $pendingApprovals = $booking->approvals()
                ->where('status', VehicleBookingApproval::STATUS_PENDING)
                ->count();

            return $pendingApprovals > 0 ? 'awaiting_approval' : 'ready_for_approval';
        }

        if ($booking->status === VehicleBooking::STATUS_APPROVED) {
            return 'ready_for_dispatch';
        }

        if ($booking->status === VehicleBooking::STATUS_DISPATCHED) {
            return 'in_progress';
        }

        return null;
    }

    /**
     * Create approval workflow for new booking.
     */
    public function createApprovalWorkflow(VehicleBooking $booking): void
    {
        if (!$this->requiresApproval($booking)) {
            return;
        }

        $pool = $booking->pool;
        if (!$pool) {
            return;
        }

        // Create initial approval level
        $approver = $this->getNextApprover($booking, 1);

        if ($approver) {
            VehicleBookingApproval::create([
                'vehicle_booking_id' => $booking->id,
                'approver_id' => $approver->id,
                'approval_level' => 1,
                'required_level' => 1,
                'status' => VehicleBookingApproval::STATUS_PENDING,
            ]);

            // Send notification to approver
            $approver->notify(new \App\Notifications\VehicleBookingAwaitingApproval($booking));
        }
    }

    /**
     * Cancel approval workflow.
     */
    public function cancelApprovalWorkflow(VehicleBooking $booking, int $cancelledBy, string $reason): void
    {
        // Update all pending approvals as cancelled
        VehicleBookingApproval::where('vehicle_booking_id', $booking->id)
            ->where('status', VehicleBookingApproval::STATUS_PENDING)
            ->update([
                'status' => VehicleBookingApproval::STATUS_CANCELLED,
                'comments' => 'Booking cancelled: ' . $reason,
            ]);

        $this->logApprovalActivity($booking, 'workflow_cancelled', $cancelledBy);
    }

    /**
     * Get approval performance metrics.
     */
    public function getApprovalPerformanceMetrics(int $days = 30): array
    {
        $startDate = now()->subDays($days);

        $approvals = VehicleBookingApproval::where('created_at', '>=', $startDate)
            ->with(['booking', 'approver'])
            ->get();

        $totalApprovals = $approvals->count();
        $avgResponseTime = $approvals->whereNotNull('approved_at')->avg(function ($approval) {
            return $approval->created_at->diffInHours($approval->approved_at ?? $approval->rejected_at);
        });

        $approvalByLevel = $approvals->groupBy('approval_level')->map(function ($levelApprovals) {
            return [
                'level' => $levelApprovals->first()->approval_level,
                'total' => $levelApprovals->count(),
                'approved' => $levelApprovals->where('status', VehicleBookingApproval::STATUS_APPROVED)->count(),
                'rejected' => $levelApprovals->where('status', VehicleBookingApproval::STATUS_REJECTED)->count(),
                'avg_response_time' => $levelApprovals->whereNotNull('approved_at')->avg(function ($approval) {
                    return $approval->created_at->diffInHours($approval->approved_at);
                }),
            ];
        });

        return [
            'period_days' => $days,
            'total_approvals' => $totalApprovals,
            'average_response_time_hours' => round($avgResponseTime ?? 0, 2),
            'approval_rate_by_level' => $approvalByLevel->values(),
            'top_approvers' => $this->getTopApprovers($approvals),
        ];
    }

    /**
     * Get top performing approvers.
     */
    private function getTopApprovers($approvals): array
    {
        return $approvals->where('status', VehicleBookingApproval::STATUS_APPROVED)
            ->whereNotNull('approved_at')
            ->groupBy('approver_id')
            ->map(function ($userApprovals) {
                $approver = $userApprovals->first()->approver;
                $avgResponseTime = $userApprovals->avg(function ($approval) {
                    return $approval->created_at->diffInHours($approval->approved_at);
                });

                return [
                    'user_id' => $approver->id,
                    'name' => $approver->name,
                    'approvals_count' => $userApprovals->count(),
                    'avg_response_time_hours' => round($avgResponseTime, 2),
                ];
            })
            ->sortBy('avg_response_time_hours')
            ->take(10)
            ->values()
            ->toArray();
    }
}
