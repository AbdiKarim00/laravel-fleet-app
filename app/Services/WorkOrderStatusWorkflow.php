<?php

namespace App\Services;

use App\Models\ServiceProviderWorkOrder;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class WorkOrderStatusWorkflow
{
    /**
     * Status transition rules with validation requirements
     */
    protected array $transitions = [
        'assigned' => [
            'allowed' => ['in_progress', 'cancelled'],
            'validation' => [
                'in_progress' => ['user_confirmation'],
                'cancelled' => ['cancellation_reason']
            ]
        ],
        'in_progress' => [
            'allowed' => ['completed', 'on_hold', 'cancelled'],
            'validation' => [
                'completed' => ['completion_data', 'quality_rating'],
                'on_hold' => ['hold_reason'],
                'cancelled' => ['cancellation_reason']
            ]
        ],
        'on_hold' => [
            'allowed' => ['in_progress', 'cancelled'],
            'validation' => [
                'in_progress' => ['resume_reason'],
                'cancelled' => ['cancellation_reason']
            ]
        ],
        'completed' => [
            'allowed' => [], // Terminal state
            'validation' => []
        ],
        'cancelled' => [
            'allowed' => ['assigned'], // Can be reassigned
            'validation' => [
                'assigned' => ['reassignment_reason', 'new_provider']
            ]
        ]
    ];

    /**
     * Business rules for status transitions
     */
    protected array $businessRules = [
        'completion_requires_documents' => true,
        'completion_requires_quality_rating' => true,
        'overdue_requires_explanation' => true,
        'cancellation_requires_approval' => false,
        'hold_max_duration_days' => 30
    ];

    /**
     * Get available transitions for a work order
     */
    public function getAvailableTransitions(ServiceProviderWorkOrder $workOrder): array
    {
        $currentStatus = $workOrder->status;
        $allowedTransitions = $this->transitions[$currentStatus]['allowed'] ?? [];
        
        $availableTransitions = [];
        
        foreach ($allowedTransitions as $status) {
            $availableTransitions[$status] = [
                'status' => $status,
                'label' => ServiceProviderWorkOrder::STATUSES[$status] ?? ucfirst($status),
                'validation_requirements' => $this->getValidationRequirements($currentStatus, $status),
                'business_rules' => $this->getTransitionBusinessRules($workOrder, $status),
                'can_transition' => $this->canTransition($workOrder, $status)
            ];
        }
        
        return $availableTransitions;
    }

    /**
     * Validate if a transition is allowed
     */
    public function validateTransition(ServiceProviderWorkOrder $workOrder, string $newStatus, array $data = []): bool
    {
        $currentStatus = $workOrder->status;
        
        // Check if transition is allowed
        if (!$this->isTransitionAllowed($currentStatus, $newStatus)) {
            throw ValidationException::withMessages([
                'status' => "Cannot transition from {$currentStatus} to {$newStatus}"
            ]);
        }
        
        // Validate required data
        $this->validateTransitionData($currentStatus, $newStatus, $data);
        
        // Apply business rules
        $this->applyBusinessRules($workOrder, $newStatus, $data);
        
        return true;
    }

    /**
     * Execute status transition with full validation
     */
    public function transitionTo(ServiceProviderWorkOrder $workOrder, string $newStatus, User $user, array $data = []): bool
    {
        // Validate the transition
        $this->validateTransition($workOrder, $newStatus, $data);
        
        $oldStatus = $workOrder->status;
        
        // Prepare status history entry
        $statusHistory = $workOrder->status_history ?? [];
        $statusHistory[] = [
            'from' => $oldStatus,
            'to' => $newStatus,
            'user_id' => $user->id,
            'user_name' => $user->name,
            'timestamp' => now()->toISOString(),
            'metadata' => $data,
            'validation_passed' => true
        ];
        
        // Prepare update data
        $updateData = [
            'status' => $newStatus,
            'status_history' => $statusHistory
        ];
        
        // Add status-specific data
        $updateData = array_merge($updateData, $this->getStatusSpecificData($newStatus, $data, $user));
        
        // Update the work order
        $workOrder->update($updateData);
        
        // Execute post-transition actions
        $this->executePostTransitionActions($workOrder, $oldStatus, $newStatus, $user, $data);
        
        return true;
    }

    /**
     * Check if transition is allowed
     */
    protected function isTransitionAllowed(string $currentStatus, string $newStatus): bool
    {
        return in_array($newStatus, $this->transitions[$currentStatus]['allowed'] ?? []);
    }

    /**
     * Get validation requirements for a transition
     */
    protected function getValidationRequirements(string $fromStatus, string $toStatus): array
    {
        return $this->transitions[$fromStatus]['validation'][$toStatus] ?? [];
    }

    /**
     * Validate transition data
     */
    protected function validateTransitionData(string $fromStatus, string $toStatus, array $data): void
    {
        $requirements = $this->getValidationRequirements($fromStatus, $toStatus);
        
        foreach ($requirements as $requirement) {
            switch ($requirement) {
                case 'completion_data':
                    if (empty($data['actual_completion_date'])) {
                        throw ValidationException::withMessages([
                            'actual_completion_date' => 'Completion date is required'
                        ]);
                    }
                    break;
                    
                case 'quality_rating':
                    if (empty($data['quality_rating']) || !in_array($data['quality_rating'], [1, 2, 3, 4, 5])) {
                        throw ValidationException::withMessages([
                            'quality_rating' => 'Valid quality rating (1-5) is required'
                        ]);
                    }
                    break;
                    
                case 'cancellation_reason':
                    if (empty($data['cancellation_reason'])) {
                        throw ValidationException::withMessages([
                            'cancellation_reason' => 'Cancellation reason is required'
                        ]);
                    }
                    break;
                    
                case 'hold_reason':
                    if (empty($data['hold_reason'])) {
                        throw ValidationException::withMessages([
                            'hold_reason' => 'Reason for putting work order on hold is required'
                        ]);
                    }
                    break;
                    
                case 'resume_reason':
                    if (empty($data['resume_reason'])) {
                        throw ValidationException::withMessages([
                            'resume_reason' => 'Reason for resuming work order is required'
                        ]);
                    }
                    break;
                    
                case 'reassignment_reason':
                    if (empty($data['reassignment_reason'])) {
                        throw ValidationException::withMessages([
                            'reassignment_reason' => 'Reason for reassignment is required'
                        ]);
                    }
                    break;
                    
                case 'new_provider':
                    if (empty($data['service_provider_id'])) {
                        throw ValidationException::withMessages([
                            'service_provider_id' => 'New service provider is required for reassignment'
                        ]);
                    }
                    break;
                    
                case 'user_confirmation':
                    if (empty($data['confirmed']) || $data['confirmed'] !== true) {
                        throw ValidationException::withMessages([
                            'confirmed' => 'User confirmation is required for this transition'
                        ]);
                    }
                    break;
            }
        }
    }

    /**
     * Get business rules for a transition
     */
    protected function getTransitionBusinessRules(ServiceProviderWorkOrder $workOrder, string $toStatus): array
    {
        $rules = [];
        
        if ($toStatus === 'completed') {
            if ($this->businessRules['completion_requires_documents']) {
                $rules[] = 'completion_documents_required';
            }
            if ($this->businessRules['completion_requires_quality_rating']) {
                $rules[] = 'quality_rating_required';
            }
        }
        
        if ($workOrder->is_overdue && $this->businessRules['overdue_requires_explanation']) {
            $rules[] = 'overdue_explanation_required';
        }
        
        if ($toStatus === 'cancelled' && $this->businessRules['cancellation_requires_approval']) {
            $rules[] = 'cancellation_approval_required';
        }
        
        return $rules;
    }

    /**
     * Apply business rules validation
     */
    protected function applyBusinessRules(ServiceProviderWorkOrder $workOrder, string $toStatus, array $data): void
    {
        // Check if completion requires documents
        if ($toStatus === 'completed' && $this->businessRules['completion_requires_documents']) {
            if ($workOrder->documents()->count() === 0 && empty($data['completion_documents'])) {
                throw ValidationException::withMessages([
                    'documents' => 'At least one completion document is required'
                ]);
            }
        }
        
        // Check if overdue work orders require explanation
        if ($workOrder->is_overdue && $this->businessRules['overdue_requires_explanation']) {
            if (empty($data['overdue_explanation'])) {
                throw ValidationException::withMessages([
                    'overdue_explanation' => 'Explanation required for overdue work order'
                ]);
            }
        }
        
        // Check hold duration limits
        if ($toStatus === 'on_hold') {
            $maxHoldDays = $this->businessRules['hold_max_duration_days'];
            $holdUntil = isset($data['hold_until']) ? 
                \Carbon\Carbon::parse($data['hold_until']) : 
                now()->addDays($maxHoldDays);
                
            if ($holdUntil->diffInDays(now()) > $maxHoldDays) {
                throw ValidationException::withMessages([
                    'hold_until' => "Work order cannot be on hold for more than {$maxHoldDays} days"
                ]);
            }
        }
    }

    /**
     * Check if work order can transition to status
     */
    protected function canTransition(ServiceProviderWorkOrder $workOrder, string $toStatus): bool
    {
        try {
            $this->validateTransition($workOrder, $toStatus, []);
            return true;
        } catch (ValidationException $e) {
            return false;
        }
    }

    /**
     * Get status-specific data for update
     */
    protected function getStatusSpecificData(string $status, array $data, User $user): array
    {
        $updateData = [];
        
        switch ($status) {
            case 'completed':
                $updateData = array_merge($updateData, [
                    'actual_completion_date' => $data['actual_completion_date'] ?? now()->toDateString(),
                    'actual_cost' => $data['actual_cost'] ?? null,
                    'quality_rating' => $data['quality_rating'] ?? null,
                    'completion_notes' => $data['completion_notes'] ?? null,
                    'issues_encountered' => $data['issues_encountered'] ?? null,
                    'completed_by' => $user->id,
                    'completed_at' => now(),
                ]);
                break;
                
            case 'cancelled':
                $updateData['cancellation_reason'] = $data['cancellation_reason'] ?? null;
                $updateData['cancelled_by'] = $user->id;
                $updateData['cancelled_at'] = now();
                break;
                
            case 'on_hold':
                $updateData['hold_reason'] = $data['hold_reason'] ?? null;
                $updateData['hold_until'] = $data['hold_until'] ?? null;
                $updateData['held_by'] = $user->id;
                $updateData['held_at'] = now();
                break;
                
            case 'in_progress':
                if (!empty($data['resume_reason'])) {
                    $updateData['resume_reason'] = $data['resume_reason'];
                    $updateData['resumed_by'] = $user->id;
                    $updateData['resumed_at'] = now();
                } else {
                    $updateData['started_by'] = $user->id;
                    $updateData['started_at'] = now();
                }
                break;
                
            case 'assigned':
                if (!empty($data['service_provider_id'])) {
                    $updateData['service_provider_id'] = $data['service_provider_id'];
                    $updateData['reassignment_reason'] = $data['reassignment_reason'] ?? null;
                    $updateData['reassigned_by'] = $user->id;
                    $updateData['reassigned_at'] = now();
                }
                break;
        }
        
        return $updateData;
    }

    /**
     * Execute post-transition actions
     */
    protected function executePostTransitionActions(
        ServiceProviderWorkOrder $workOrder, 
        string $oldStatus, 
        string $newStatus, 
        User $user, 
        array $data
    ): void {
        // Update service provider metrics if completed
        if ($newStatus === 'completed') {
            $workOrder->serviceProvider->updateCalculatedFields();
        }
        
        // Send notifications based on status change
        $this->sendStatusChangeNotifications($workOrder, $oldStatus, $newStatus, $user);
        
        // Log the transition for audit purposes
        $this->logStatusTransition($workOrder, $oldStatus, $newStatus, $user, $data);
    }

    /**
     * Send notifications for status changes
     */
    protected function sendStatusChangeNotifications(
        ServiceProviderWorkOrder $workOrder, 
        string $oldStatus, 
        string $newStatus, 
        User $user
    ): void {
        // Implementation would depend on your notification system
        // This is a placeholder for the notification logic
        
        // Example: Notify when work order is completed
        if ($newStatus === 'completed') {
            // Send completion notification to relevant users
        }
        
        // Example: Notify when work order is overdue
        if ($workOrder->is_overdue && $newStatus === 'in_progress') {
            // Send overdue notification
        }
    }

    /**
     * Log status transition for audit trail
     */
    protected function logStatusTransition(
        ServiceProviderWorkOrder $workOrder, 
        string $oldStatus, 
        string $newStatus, 
        User $user, 
        array $data
    ): void {
        // This would integrate with your audit logging system
        // Placeholder for audit logging logic
        
        \Log::info('Work Order Status Transition', [
            'work_order_id' => $workOrder->id,
            'work_order_number' => $workOrder->work_order_number,
            'from_status' => $oldStatus,
            'to_status' => $newStatus,
            'user_id' => $user->id,
            'user_name' => $user->name,
            'timestamp' => now()->toISOString(),
            'data' => $data
        ]);
    }

    /**
     * Get workflow statistics
     */
    public function getWorkflowStatistics(): array
    {
        return [
            'total_transitions' => ServiceProviderWorkOrder::whereNotNull('status_history')->count(),
            'status_distribution' => ServiceProviderWorkOrder::selectRaw('status, COUNT(*) as count')
                ->groupBy('status')
                ->pluck('count', 'status')
                ->toArray(),
            'average_completion_time' => ServiceProviderWorkOrder::completed()
                ->whereNotNull('actual_completion_date')
                ->avg('completion_time'),
            'overdue_count' => ServiceProviderWorkOrder::overdue()->count()
        ];
    }

    /**
     * Get transition history for a work order
     */
    public function getTransitionHistory(ServiceProviderWorkOrder $workOrder): Collection
    {
        $history = collect($workOrder->status_history ?? []);
        
        return $history->map(function ($transition) {
            return [
                'from' => $transition['from'],
                'to' => $transition['to'],
                'from_label' => ServiceProviderWorkOrder::STATUSES[$transition['from']] ?? ucfirst($transition['from']),
                'to_label' => ServiceProviderWorkOrder::STATUSES[$transition['to']] ?? ucfirst($transition['to']),
                'user_name' => $transition['user_name'],
                'timestamp' => $transition['timestamp'],
                'metadata' => $transition['metadata'] ?? [],
                'formatted_date' => \Carbon\Carbon::parse($transition['timestamp'])->format('M j, Y g:i A')
            ];
        })->sortByDesc('timestamp');
    }

    /**
     * Update business rules configuration
     */
    public function updateBusinessRules(array $rules): void
    {
        $this->businessRules = array_merge($this->businessRules, $rules);
    }

    /**
     * Get current business rules
     */
    public function getBusinessRules(): array
    {
        return $this->businessRules;
    }
}