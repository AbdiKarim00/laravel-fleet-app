<?php

namespace App\Http\Controllers\AssignmentManagement;

use App\Http\Controllers\Controller;
use App\Services\AssignmentManagement\AssignmentClosureService;
use App\Services\AssignmentManagement\AssignmentAnalyticsService;
use App\Models\Assignment;
use App\Models\AssignmentClosure;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\JsonResponse;

/**
 * Assignment Closure Controller
 * 
 * Handles the Assignment Closure & Verification Panel component (Component 5)
 * Following the driver page template pattern with SAP UI components.
 */
class AssignmentClosureController extends Controller
{
    public function __construct(
        private AssignmentClosureService $closureService,
        private AssignmentAnalyticsService $analyticsService
    ) {}

    /**
     * Display the assignment closure dashboard
     */
    public function index(Request $request): Response
    {
        // Get filters
        $filters = $request->only([
            'status', 'priority', 'driver_id', 'vehicle_id', 
            'closure_status', 'date_from', 'date_to', 'search'
        ]);

        // Get assignments pending closure
        $pendingClosures = $this->closureService->getPendingClosures($filters);

        // Get recently completed assignments
        $recentCompletions = $this->closureService->getRecentCompletions([
            'limit' => 20,
            'include_verified' => true
        ]);

        // Get closure statistics
        $statistics = $this->closureService->getClosureStatistics();

        // Get quality metrics
        $qualityMetrics = $this->analyticsService->getQualityMetrics([
            'start_date' => Carbon::now()->subDays(30)->toDateString(),
            'end_date' => Carbon::now()->toDateString()
        ]);

        // Get assignments requiring verification
        $verificationQueue = $this->closureService->getVerificationQueue();

        return Inertia::render('Assignment/Closure/Index', [
            'pendingClosures' => $pendingClosures,
            'recentCompletions' => $recentCompletions,
            'statistics' => $statistics,
            'qualityMetrics' => $qualityMetrics,
            'verificationQueue' => $verificationQueue,
            'filters' => $filters,
            'statusOptions' => Assignment::STATUSES,
            'priorityOptions' => Assignment::PRIORITIES,
            'closureStatuses' => AssignmentClosure::CLOSURE_STATUSES,
        ]);
    }

    /**
     * Show assignment closure details
     */
    public function show(Assignment $assignment): Response
    {
        $assignment->load([
            'vehicle:id,registration_number,make_model,year_of_purchase,status',
            'driver:id,name,personal_number,phone,email,department,is_active',
            'request:id,purpose,destination_address,requested_by',
            'request.requestedBy:id,name,email',
            'approvedBy:id,name',
            'assignedBy:id,name',
            'closure'
        ]);

        return Inertia::render('Assignment/Closure/Show', [
            'assignment' => $assignment
        ]);
    }

    /**
     * Close an assignment
     */
    public function close(Request $request, Assignment $assignment)
    {
        $validated = $request->validate([
            'completion_status' => 'required|in:completed,partially_completed,cancelled,failed',
            'quality_rating' => 'required|integer|between:1,10',
            'completion_notes' => 'nullable|string|max:1000',
            'issues_encountered' => 'nullable|array',
            'issues_encountered.*' => 'string',
            'resolution_notes' => 'nullable|string|max:500',
            'fuel_level_end' => 'nullable|numeric|between:0,100',
            'mileage_end' => 'nullable|integer|min:0',
            'vehicle_condition' => 'required|in:excellent,good,fair,poor,damaged',
            'driver_feedback' => 'nullable|string|max:500',
            'requester_satisfaction' => 'nullable|integer|between:1,5',
            'documents' => 'nullable|array',
            'photos' => 'nullable|array',
        ]);

        try {
            $closure = $this->closureService->closeAssignment($assignment, $validated);

            // Return Inertia response for successful closure
            return redirect()->back()->with('success', 'Assignment closed successfully');

        } catch (\Exception $e) {
            // Return Inertia response for error
            return redirect()->back()->with('error', 'Failed to close assignment: ' . $e->getMessage());
        }
    }

    /**
     * Verify assignment closure
     */
    public function verify(Request $request, Assignment $assignment)
    {
        $validated = $request->validate([
            'verification_status' => 'required|in:approved,rejected,requires_review',
            'verification_notes' => 'nullable|string|max:500',
            'quality_score_adjustment' => 'nullable|integer|between:-2,2',
            'follow_up_required' => 'boolean',
            'follow_up_notes' => 'nullable|string|max:500',
        ]);

        try {
            $verification = $this->closureService->verifyAssignmentClosure(
                $assignment,
                $validated
            );

            // Return Inertia response for successful verification
            return redirect()->back()->with('success', 'Assignment closure verified successfully');

        } catch (\Exception $e) {
            // Return Inertia response for error
            return redirect()->back()->with('error', 'Failed to verify closure: ' . $e->getMessage());
        }
    }

    /**
     * Reopen a closed assignment
     */
    public function reopen(Request $request, Assignment $assignment)
    {
        $validated = $request->validate([
            'reason' => 'required|string|max:500',
            'additional_requirements' => 'nullable|string|max:1000',
        ]);

        try {
            $reopenedAssignment = $this->closureService->reopenAssignment(
                $assignment,
                $validated['reason'],
                $validated
            );

            // Return Inertia response for successful reopening
            return redirect()->back()->with('success', 'Assignment reopened successfully');

        } catch (\Exception $e) {
            // Return Inertia response for error
            return redirect()->back()->with('error', 'Failed to reopen assignment: ' . $e->getMessage());
        }
    }

    /**
     * Get closure analytics
     */
    public function getClosureAnalytics(Request $request): JsonResponse
    {
        $filters = $request->only([
            'start_date', 'end_date', 'department_id', 'driver_id', 'vehicle_id'
        ]);

        try {
            $analytics = $this->analyticsService->getClosureAnalytics($filters);

            return response()->json([
                'success' => true,
                'analytics' => $analytics
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get analytics: ' . $e->getMessage()
            ], 422);
        }
    }

    /**
     * Submit quality feedback
     */
    public function submitQualityFeedback(Request $request, Assignment $assignment): JsonResponse
    {
        $validated = $request->validate([
            'service_rating' => 'required|integer|between:1,5',
            'driver_rating' => 'required|integer|between:1,5',
            'vehicle_rating' => 'required|integer|between:1,5',
            'overall_satisfaction' => 'required|integer|between:1,5',
            'feedback_comments' => 'nullable|string|max:1000',
            'improvement_suggestions' => 'nullable|string|max:500',
            'would_recommend' => 'boolean',
        ]);

        try {
            $feedback = $this->closureService->submitQualityFeedback(
                $assignment,
                $validated
            );

            return response()->json([
                'success' => true,
                'message' => 'Quality feedback submitted successfully',
                'feedback' => $feedback
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to submit feedback: ' . $e->getMessage()
            ], 422);
        }
    }

    /**
     * Bulk closure operations
     */
    public function bulkClose(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'assignment_ids' => 'required|array',
            'assignment_ids.*' => 'exists:assignments,id',
            'completion_status' => 'required|in:completed,partially_completed',
            'quality_rating' => 'required|integer|between:1,10',
            'completion_notes' => 'nullable|string|max:500',
        ]);

        try {
            $results = $this->closureService->bulkCloseAssignments(
                $validated['assignment_ids'],
                $validated
            );

            return response()->json([
                'success' => true,
                'message' => "Bulk closure completed: {$results['successful']} successful, {$results['failed']} failed",
                'results' => $results
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Bulk closure failed: ' . $e->getMessage()
            ], 422);
        }
    }

    /**
     * Export closure data
     */
    public function exportClosureData(Request $request)
    {
        $validated = $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'format' => 'in:csv,pdf,xlsx',
            'include_quality_data' => 'boolean',
            'include_feedback' => 'boolean',
        ]);

        try {
            $export = $this->closureService->exportClosureData($validated);

            return response()->download($export['path'], $export['filename'])
                ->deleteFileAfterSend(true);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Export failed: ' . $e->getMessage()
            ], 422);
        }
    }

    /**
     * Get closure recommendations for assignment
     */
    public function getClosureRecommendations(Assignment $assignment): JsonResponse
    {
        try {
            $recommendations = $this->closureService->getClosureRecommendations($assignment);

            return response()->json([
                'success' => true,
                'recommendations' => $recommendations
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get recommendations: ' . $e->getMessage()
            ], 422);
        }
    }
}