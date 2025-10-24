<?php

namespace App\Services\AssignmentManagement;

use App\Models\Assignment;
use App\Models\AssignmentClosure;
use App\Models\AssignmentQualityFeedback;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Assignment Closure Service
 * 
 * Handles assignment closure workflows, verification, and quality assessment
 * for Component 5 of the Assignment Management system.
 */
class AssignmentClosureService
{
    public function __construct(
        private AssignmentNotificationService $notificationService
    ) {}

    /**
     * Get assignments pending closure
     */
    public function getPendingClosures(array $filters = []): Collection
    {
        $query = Assignment::with([
            'vehicle:id,registration_number,make_model',
            'driver:id,name,personal_number',
            'request:id,purpose,destination_address,requested_by',
            'request.requestedBy:id,name'
        ])
        ->whereIn('status', [
            Assignment::STATUS_COMPLETED,
            Assignment::STATUS_PENDING_CLOSURE
        ])
        ->where('closure_status', '!=', AssignmentClosure::CLOSURE_VERIFIED);

        // Apply filters
        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['search'])) {
            $query->where(function($q) use ($filters) {
                $q->whereHas('request', function($subQ) use ($filters) {
                    $subQ->where('purpose', 'ILIKE', "%{$filters['search']}%");
                });
            });
        }

        if (isset($filters['closure_status'])) {
            $query->where('closure_status', $filters['closure_status']);
        }

        return $query->orderBy('updated_at', 'desc')->get();
    }

    /**
     * Get recent completions
     */
    public function getRecentCompletions(array $options = []): Collection
    {
        $limit = $options['limit'] ?? 10;
        $includeVerified = $options['include_verified'] ?? false;

        $query = Assignment::with([
            'vehicle:id,registration_number,make_model',
            'driver:id,name,personal_number',
            'closure',
            'request:id,purpose,destination_address,requested_by',
            'request.requestedBy:id,name'
        ])
        ->where('status', Assignment::STATUS_COMPLETED);

        if (!$includeVerified) {
            $query->whereDoesntHave('closure', function($q) {
                $q->where('closure_status', AssignmentClosure::CLOSURE_VERIFIED);
            });
        }

        return $query->orderBy('updated_at', 'desc')
                    ->limit($limit)
                    ->get();
    }

    /**
     * Get closure statistics
     */
    public function getClosureStatistics(): array
    {
        $today = Carbon::today();
        $thisWeek = Carbon::now()->startOfWeek();

        return [
            'pending_closures' => Assignment::whereIn('status', [
                Assignment::STATUS_COMPLETED,
                Assignment::STATUS_PENDING_CLOSURE
            ])
            ->whereDoesntHave('closure', function($q) {
                $q->where('closure_status', AssignmentClosure::CLOSURE_VERIFIED);
            })->count(),
            
            'closed_today' => AssignmentClosure::whereDate('created_at', $today)->count(),
            
            'verified_this_week' => AssignmentClosure::where('closure_status', AssignmentClosure::CLOSURE_VERIFIED)
                ->where('verified_at', '>=', $thisWeek)->count(),
                
            'average_quality_rating' => $this->getAverageQualityRating(),
            
            'completion_rate' => $this->getCompletionRate(),
            
            'verification_backlog' => AssignmentClosure::where('closure_status', AssignmentClosure::CLOSURE_PENDING_VERIFICATION)->count(),
            
            'quality_score' => $this->getOverallQualityScore(),
            
            'customer_satisfaction' => $this->getCustomerSatisfactionScore(),
        ];
    }

    /**
     * Get verification queue
     */
    public function getVerificationQueue(): Collection
    {
        return Assignment::with([
            'vehicle:id,registration_number,make_model',
            'driver:id,name,personal_number',
            'closure',
            'request:id,purpose,destination_address,requested_by',
            'request.requestedBy:id,name'
        ])
        ->whereHas('closure', function($q) {
            $q->where('closure_status', AssignmentClosure::CLOSURE_PENDING_VERIFICATION);
        })
        ->orderBy('updated_at')
        ->get();
    }

    /**
     * Close an assignment
     */
    public function closeAssignment(Assignment $assignment, array $closureData): AssignmentClosure
    {
        DB::beginTransaction();

        try {
            // Get the actual numeric user ID instead of personal_number
            $userId = auth()->user() ? auth()->user()->id : null;

            // Create closure record
            $closure = AssignmentClosure::create([
                'assignment_id' => $assignment->id,
                'completion_status' => $closureData['completion_status'],
                'quality_rating' => $closureData['quality_rating'],
                'completion_notes' => $closureData['completion_notes'] ?? null,
                'issues_encountered' => $closureData['issues_encountered'] ?? [],
                'resolution_notes' => $closureData['resolution_notes'] ?? null,
                'fuel_level_end' => $closureData['fuel_level_end'] ?? null,
                'mileage_end' => $closureData['mileage_end'] ?? null,
                'vehicle_condition' => $closureData['vehicle_condition'],
                'driver_feedback' => $closureData['driver_feedback'] ?? null,
                'requester_satisfaction' => $closureData['requester_satisfaction'] ?? null,
                'closure_status' => AssignmentClosure::CLOSURE_PENDING_VERIFICATION,
                'closed_by' => $userId,
                'closed_at' => now(),
            ]);

            // Handle document uploads
            if (isset($closureData['documents'])) {
                $this->handleDocumentUploads($closure, $closureData['documents']);
            }

            // Handle photo uploads
            if (isset($closureData['photos'])) {
                $this->handlePhotoUploads($closure, $closureData['photos']);
            }

            // Update assignment status
            $assignment->update([
                'status' => Assignment::STATUS_PENDING_CLOSURE,
                'actual_end_date' => now()
            ]);

            // Update tracking if exists
            // if ($assignment->tracking) {
            //     $assignment->tracking->update([
            //         'trip_completed' => true,
            //         'closure_completed' => true,
            //         'final_mileage' => $closureData['mileage_end'] ?? null,
            //         'final_fuel_level' => $closureData['fuel_level_end'] ?? null
            //     ]);
            // }

            // Send notifications
            $this->notificationService->notifyAssignmentClosed($assignment, $closure);

            Log::info('Assignment closed', [
                'assignment_id' => $assignment->id,
                'closure_id' => $closure->id,
                'completion_status' => $closureData['completion_status']
            ]);

            DB::commit();

            return $closure->fresh();

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to close assignment', [
                'assignment_id' => $assignment->id,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Verify assignment closure
     */
    public function verifyAssignmentClosure(Assignment $assignment, array $verificationData): AssignmentClosure
    {
        DB::beginTransaction();

        try {
            $closure = $assignment->closure;
            
            if (!$closure) {
                throw new \Exception('No closure record found for this assignment');
            }

            // Get the actual numeric user ID instead of personal_number
            $userId = auth()->user() ? auth()->user()->id : null;

            // Update closure with verification data
            $closure->update([
                'verification_status' => $verificationData['verification_status'],
                'verification_notes' => $verificationData['verification_notes'] ?? null,
                'quality_score_adjustment' => $verificationData['quality_score_adjustment'] ?? 0,
                'follow_up_required' => $verificationData['follow_up_required'] ?? false,
                'follow_up_notes' => $verificationData['follow_up_notes'] ?? null,
                'closure_status' => $verificationData['verification_status'] === AssignmentClosure::VERIFICATION_APPROVED ? AssignmentClosure::CLOSURE_VERIFIED : AssignmentClosure::CLOSURE_REJECTED,
                'verified_by' => $userId,
                'verified_at' => now(),
            ]);

            // Update final quality rating with adjustment
            if ($verificationData['quality_score_adjustment'] ?? 0) {
                $newRating = max(1, min(10, 
                    $closure->quality_rating + $verificationData['quality_score_adjustment']
                ));
                $closure->update(['final_quality_rating' => $newRating]);
            } else {
                $closure->update(['final_quality_rating' => $closure->quality_rating]);
            }

            // Update assignment status based on verification
            if ($verificationData['verification_status'] === 'approved') {
                $assignment->update(['status' => Assignment::STATUS_CLOSED]);
            } elseif ($verificationData['verification_status'] === 'rejected') {
                $assignment->update(['status' => Assignment::STATUS_REQUIRES_REVIEW]);
            }

            // Send notifications
            $this->notificationService->notifyClosureVerified($assignment, $closure);

            Log::info('Assignment closure verified', [
                'assignment_id' => $assignment->id,
                'closure_id' => $closure->id,
                'verification_status' => $verificationData['verification_status']
            ]);

            DB::commit();

            return $closure->fresh();

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to verify closure', [
                'assignment_id' => $assignment->id,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Reopen a closed assignment
     */
    public function reopenAssignment(Assignment $assignment, string $reason, array $data = []): Assignment
    {
        DB::beginTransaction();

        try {
            // Get the actual numeric user ID instead of personal_number
            $userId = auth()->user() ? auth()->user()->id : null;

            // Update assignment status
            $assignment->update([
                'status' => Assignment::STATUS_IN_PROGRESS,
                'reopen_reason' => $reason,
                'reopened_by' => $userId,
                'reopened_at' => now(),
                'additional_requirements' => $data['additional_requirements'] ?? null
            ]);

            // Update closure status if exists
            if ($assignment->closure) {
                $assignment->closure->update([
                    'closure_status' => AssignmentClosure::CLOSURE_REOPENED,
                    'reopen_reason' => $reason,
                    'reopened_by' => $userId,
                    'reopened_at' => now()
                ]);
            }

            // Send notifications
            $this->notificationService->notifyAssignmentReopened($assignment, $reason);

            Log::info('Assignment reopened', [
                'assignment_id' => $assignment->id,
                'reason' => $reason
            ]);

            DB::commit();

            return $assignment->fresh();

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to reopen assignment', [
                'assignment_id' => $assignment->id,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Submit quality feedback
     */
    public function submitQualityFeedback(Assignment $assignment, array $feedbackData): AssignmentQualityFeedback
    {
        // Get the actual numeric user ID instead of personal_number
        $userId = auth()->user() ? auth()->user()->id : null;

        $feedback = AssignmentQualityFeedback::create([
            'assignment_id' => $assignment->id,
            'service_rating' => $feedbackData['service_rating'],
            'driver_rating' => $feedbackData['driver_rating'],
            'vehicle_rating' => $feedbackData['vehicle_rating'],
            'overall_satisfaction' => $feedbackData['overall_satisfaction'],
            'feedback_comments' => $feedbackData['feedback_comments'] ?? null,
            'improvement_suggestions' => $feedbackData['improvement_suggestions'] ?? null,
            'would_recommend' => $feedbackData['would_recommend'] ?? false,
            'submitted_by' => $userId,
            'submitted_at' => now(),
        ]);

        // Update assignment closure with feedback reference
        if ($assignment->closure) {
            $assignment->closure->update(['has_feedback' => true]);
        }

        // Send notification
        $this->notificationService->notifyQualityFeedbackSubmitted($assignment, $feedback);

        return $feedback;
    }

    /**
     * Get closure recommendations for assignment
     */
    public function getClosureRecommendations(Assignment $assignment): array
    {
        $recommendations = [];

        // Check tracking data for recommendations
        // if ($assignment->tracking) {
        //     $tracking = $assignment->tracking;
        //     
        //     // Fuel level recommendation
        //     if ($tracking->current_fuel_level && $tracking->current_fuel_level < 25) {
        //         $recommendations[] = [
        //             'type' => 'fuel_warning',
        //             'priority' => 'high',
        //             'message' => 'Vehicle has low fuel level, consider refueling before next assignment',
        //             'action' => 'Schedule refueling'
        //         ];
        //     }
        //     
        //     // Mileage recommendation
        //     if ($tracking->current_mileage && $tracking->current_mileage > 50000) {
        //         $recommendations[] = [
        //             'type' => 'maintenance_reminder',
        //             'priority' => 'medium',
        //             'message' => 'Vehicle has high mileage, consider scheduling maintenance',
        //             'action' => 'Schedule maintenance'
        //         ];
        //     }
        // }

        return $recommendations;
    }

    /**
     * Handle document uploads for closure
     */
    private function handleDocumentUploads(AssignmentClosure $closure, array $documents)
    {
        // Implementation would handle file uploads and store references
        // This is a placeholder for the actual implementation
    }

    /**
     * Handle photo uploads for closure
     */
    private function handlePhotoUploads(AssignmentClosure $closure, array $photos)
    {
        // Implementation would handle image uploads and store references
        // This is a placeholder for the actual implementation
    }

    /**
     * Get average quality rating
     */
    private function getAverageQualityRating(): float
    {
        return AssignmentClosure::avg('quality_rating') ?? 8.0;
    }

    /**
     * Get completion rate
     */
    private function getCompletionRate(): float
    {
        $total = Assignment::count();
        if ($total === 0) return 0.0;
        
        $completed = Assignment::where('status', Assignment::STATUS_CLOSED)->count();
        return ($completed / $total) * 100;
    }

    /**
     * Get overall quality score
     */
    private function getOverallQualityScore(): float
    {
        return AssignmentClosure::avg('quality_rating') ?? 8.5;
    }

    /**
     * Get customer satisfaction score
     */
    private function getCustomerSatisfactionScore(): float
    {
        return AssignmentQualityFeedback::avg('overall_satisfaction') ?? 4.2;
    }

    /**
     * Bulk close assignments
     */
    public function bulkCloseAssignments(array $assignmentIds, array $closureData): array
    {
        $successful = 0;
        $failed = 0;
        $errors = [];

        foreach ($assignmentIds as $assignmentId) {
            try {
                $assignment = Assignment::findOrFail($assignmentId);
                $this->closeAssignment($assignment, $closureData);
                $successful++;
            } catch (\Exception $e) {
                $failed++;
                $errors[] = "Assignment ID {$assignmentId}: " . $e->getMessage();
                Log::error("Bulk closure failed for assignment {$assignmentId}", [
                    'error' => $e->getMessage()
                ]);
            }
        }

        return [
            'successful' => $successful,
            'failed' => $failed,
            'errors' => $errors
        ];
    }

    /**
     * Export closure data
     */
    public function exportClosureData(array $filters): array
    {
        // Implementation would generate export file
        // This is a placeholder for the actual implementation
        return [
            'path' => storage_path('app/exports/closure_data.csv'),
            'filename' => 'closure_data_' . now()->format('Y-m-d_H-i-s') . '.csv'
        ];
    }

    /**
     * Get pending verification count
     */
    public function getPendingVerificationCount(): int
    {
        return AssignmentClosure::where('closure_status', AssignmentClosure::CLOSURE_PENDING_VERIFICATION)->count();
    }
}