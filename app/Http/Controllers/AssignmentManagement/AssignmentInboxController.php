<?php

namespace App\Http\Controllers\AssignmentManagement;

use App\Http\Controllers\Controller;
use App\Models\AssignmentRequest;
use App\Models\Assignment;
use App\Models\Department;
use App\Models\Driver;
use App\Models\Vehicle;
use App\Services\AssignmentManagement\AssignmentRequestService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Assignment Inbox Controller
 * 
 * Handles the Assignment Request Inbox component (Component 3)
 * Following the driver page template pattern with SAP UI components.
 */
class AssignmentInboxController extends Controller
{
    public function __construct(
        private AssignmentRequestService $requestService
    ) {}

    /**
     * Display the assignment request inbox
     */
    public function index(Request $request): Response
    {
        // Get filters
        $filters = $request->only([
            'status', 'priority', 'department_id', 'request_type', 
            'urgency_level', 'date_from', 'date_to', 'search'
        ]);

        // Get pending requests
        $pendingRequests = $this->requestService->getPendingRequests($filters);

        // Get recent requests
        $recentRequests = $this->requestService->getRecentRequests([
            'limit' => 20,
            'include_archived' => false
        ]);

        // Get request statistics
        $statistics = $this->requestService->getRequestStatistics();

        // Get overdue requests
        $overdueRequests = $this->requestService->getOverdueRequests();

        return Inertia::render('Assignment/Inbox/Index', [
            'pendingRequests' => $pendingRequests,
            'recentRequests' => $recentRequests,
            'statistics' => $statistics,
            'overdueRequests' => $overdueRequests,
            'filters' => $filters,
            'statusOptions' => AssignmentRequest::STATUSES,
            'priorityOptions' => AssignmentRequest::PRIORITIES,
            'requestTypes' => AssignmentRequest::REQUEST_TYPES,
            'urgencyLevels' => AssignmentRequest::URGENCY_LEVELS,
        ]);
    }

    /**
     * Display overdue requests
     */
    public function overdue(): Response
    {
        $overdueRequests = $this->requestService->getOverdueRequests();
        
        return Inertia::render('Assignment/Inbox/Overdue', [
            'requests' => $overdueRequests,
            'statusOptions' => AssignmentRequest::STATUSES,
            'priorityOptions' => AssignmentRequest::PRIORITIES,
        ]);
    }

    /**
     * Show the form for creating a new assignment request
     */
    public function create(): Response
    {
        // Get available options for dropdowns
        $departments = Department::select('id', 'name')->orderBy('name')->get();
        $drivers = Driver::select('id', 'name', 'personal_number')->where('status', 'available')->orderBy('name')->get();
        $vehicles = Vehicle::select('id', 'registration_number', 'make_model')->where('status', 'available')->orderBy('registration_number')->get();

        return Inertia::render('Assignment/Inbox/Create', [
            'departments' => $departments,
            'drivers' => $drivers,
            'vehicles' => $vehicles,
            'requestTypes' => AssignmentRequest::REQUEST_TYPES,
            'priorities' => AssignmentRequest::PRIORITIES,
            'urgencyLevels' => AssignmentRequest::URGENCY_LEVELS,
        ]);
    }

    /**
     * Store a newly created assignment request
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'purpose' => 'required|string|max:255',
            'priority' => 'required|in:' . implode(',', array_keys(AssignmentRequest::PRIORITIES)),
            'request_type' => 'required|in:' . implode(',', array_keys(AssignmentRequest::REQUEST_TYPES)),
            'urgency_level' => 'required|in:' . implode(',', array_keys(AssignmentRequest::URGENCY_LEVELS)),
            'requested_start_date' => 'required|date|after:now',
            'requested_end_date' => 'nullable|date|after:requested_start_date',
            'requested_end_time' => 'nullable|string',
            'passenger_count' => 'required|integer|min:1|max:15',
            'luggage_required' => 'boolean',
            'pickup_address' => 'nullable|string|max:500',
            'destination_address' => 'required|string|max:500',
            'route_stops' => 'nullable|array',
            'route_stops.*' => 'string|max:255',
            'special_instructions' => 'nullable|string|max:1000',
            'business_justification' => 'nullable|string|max:1000',
            'cost_center' => 'nullable|string|max:100',
            'department_id' => 'nullable|exists:departments,id',
            'driver_id' => 'nullable|exists:drivers,id',
            'vehicle_id' => 'nullable|exists:vehicles,id',
        ]);

        try {
            $assignmentRequest = $this->requestService->createRequest(
                $validated,
                auth()->user()
            );

            return redirect()
                ->route('transport.assignments.inbox.show', $assignmentRequest)
                ->with('success', 'Assignment request created successfully.');

        } catch (\Exception $e) {
            return back()
                ->withInput()
                ->with('error', 'Failed to create assignment request. Please try again.');
        }
    }

    /**
     * Display the specified assignment request
     */
    public function show(AssignmentRequest $assignmentRequest): Response
    {
        $assignmentRequest->load([
            'requestedBy:id,name,email',
            'department:id,name',
            'driver:id,name,personal_number',
            'vehicle:id,registration_number,make_model',
            'approvedBy:id,name',
            'reviewedBy:id,name',
            'assignment'
        ]);

        return Inertia::render('Assignment/Inbox/RequestDetails', [
            'request' => $assignmentRequest,
            'canApprove' => $this->canUserApprove($assignmentRequest),
            'canReject' => $this->canUserReject($assignmentRequest),
            'canReview' => $this->canUserReview($assignmentRequest),
        ]);
    }

    /**
     * Show the form for editing an assignment request
     */
    public function edit(AssignmentRequest $assignmentRequest): Response
    {
        // Load relationships
        $assignmentRequest->load([
            'requestedBy:id,name,email',
            'department:id,name',
            'driver:id,name,personal_number',
            'vehicle:id,registration_number,make_model'
        ]);

        // Get available options for dropdowns
        $departments = Department::select('id', 'name')->orderBy('name')->get();
        $drivers = Driver::select('id', 'name', 'personal_number')->where('status', 'available')->orderBy('name')->get();
        $vehicles = Vehicle::select('id', 'registration_number', 'make_model')->where('status', 'available')->orderBy('registration_number')->get();

        return Inertia::render('Assignment/Inbox/RequestEdit', [
            'request' => $assignmentRequest,
            'departments' => $departments,
            'drivers' => $drivers,
            'vehicles' => $vehicles,
            'requestTypes' => AssignmentRequest::REQUEST_TYPES,
            'priorities' => AssignmentRequest::PRIORITIES,
            'urgencyLevels' => AssignmentRequest::URGENCY_LEVELS,
            'canEdit' => $this->canUserEdit($assignmentRequest),
        ]);
    }

    /**
     * Update an assignment request
     */
    public function update(Request $request, AssignmentRequest $assignmentRequest)
    {
        // Check if user can edit this request
        if (!$this->canUserEdit($assignmentRequest)) {
            return back()->with('error', 'You do not have permission to edit this request.');
        }

        $validated = $request->validate([
            'purpose' => 'required|string|max:255',
            'priority' => 'required|in:' . implode(',', array_keys(AssignmentRequest::PRIORITIES)),
            'request_type' => 'required|in:' . implode(',', array_keys(AssignmentRequest::REQUEST_TYPES)),
            'urgency_level' => 'required|in:' . implode(',', array_keys(AssignmentRequest::URGENCY_LEVELS)),
            'requested_start_date' => 'required|date|after:now',
            'requested_end_date' => 'nullable|date|after:requested_start_date',
            'requested_end_time' => 'nullable|string',
            'passenger_count' => 'required|integer|min:1|max:15',
            'luggage_required' => 'boolean',
            'pickup_address' => 'nullable|string|max:500',
            'destination_address' => 'required|string|max:500',
            'route_stops' => 'nullable|array',
            'route_stops.*' => 'string|max:255',
            'special_instructions' => 'nullable|string|max:1000',
            'business_justification' => 'nullable|string|max:1000',
            'cost_center' => 'nullable|string|max:100',
            'department_id' => 'nullable|exists:departments,id',
            'driver_id' => 'nullable|exists:drivers,id',
            'vehicle_id' => 'nullable|exists:vehicles,id',
        ]);

        try {
            $assignmentRequest->update($validated);

            return redirect()
                ->route('transport.assignments.inbox.show', $assignmentRequest)
                .with('success', 'Assignment request updated successfully.');

        } catch (\Exception $e) {
            return back()
                .withInput()
                .with('error', 'Failed to update assignment request. Please try again.');
        }
    }

    /**
     * Approve an assignment request
     */
    public function approve(Request $request, AssignmentRequest $assignmentRequest)
    {
        // Check if request can be approved
        if (!$assignmentRequest->canBeApproved()) {
            // For Inertia requests, return JSON response
            if ($request->wantsJson()) {
                return response()->json([
                    'error' => 'This request cannot be approved in its current state.'
                ], 400);
            }
            return back()->with([
                'error' => 'This request cannot be approved in its current state.'
            ]);
        }

        $validated = $request->validate([
            'notes' => 'nullable|string|max:1000',
            'auto_create_assignment' => 'boolean',
            'assignment_data' => 'nullable|array',
        ]);

        try {
            $approvedRequest = $this->requestService->approveRequest(
                $assignmentRequest,
                auth()->user(),
                $validated
            );

            // For Inertia requests, return JSON response with success
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => 'Assignment request approved successfully',
                    'request' => $approvedRequest
                ]);
            }
            
            return redirect()->route('transport.assignments.inbox.show', $approvedRequest)->with([
                'success' => 'Assignment request approved successfully'
            ]);

        } catch (\Exception $e) {
            // For Inertia requests, return JSON response with error
            if ($request->wantsJson()) {
                return response()->json([
                    'error' => 'Failed to approve request: ' . $e->getMessage()
                ], 500);
            }
            return back()->with([
                'error' => 'Failed to approve request: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Reject an assignment request
     */
    public function reject(Request $request, AssignmentRequest $assignmentRequest)
    {
        // Check if request can be rejected
        if (!$assignmentRequest->canBeRejected()) {
            // For Inertia requests, return JSON response
            if ($request->wantsJson()) {
                return response()->json([
                    'error' => 'This request cannot be rejected in its current state.'
                ], 400);
            }
            return back()->with([
                'error' => 'This request cannot be rejected in its current state.'
            ]);
        }

        $validated = $request->validate([
            'reason' => 'required|string|max:500',
            'notes' => 'nullable|string|max:1000',
        ]);

        try {
            $rejectedRequest = $this->requestService->rejectRequest(
                $assignmentRequest,
                auth()->user(),
                $validated['reason'],
                $validated
            );

            // For Inertia requests, return JSON response with success
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => 'Assignment request rejected',
                    'request' => $rejectedRequest
                ]);
            }
            
            return redirect()->route('transport.assignments.inbox.show', $rejectedRequest)->with([
                'success' => 'Assignment request rejected'
            ]);

        } catch (\Exception $e) {
            // For Inertia requests, return JSON response with error
            if ($request->wantsJson()) {
                return response()->json([
                    'error' => 'Failed to reject request: ' . $e->getMessage()
                ], 500);
            }
            return back()->with([
                'error' => 'Failed to reject request: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Mark request for review
     */
    public function review(Request $request, AssignmentRequest $assignmentRequest)
    {
        // Check if request can be marked for review
        if (!$assignmentRequest->canBeMarkedForReview()) {
            // For Inertia requests, return JSON response
            if ($request->wantsJson()) {
                return response()->json([
                    'error' => 'This request cannot be marked for review in its current state.'
                ], 400);
            }
            return back()->with([
                'error' => 'This request cannot be marked for review in its current state.'
            ]);
        }

        $validated = $request->validate([
            'notes' => 'required|string|max:1000',
        ]);

        try {
            $reviewedRequest = $this->requestService->markForReview(
                $assignmentRequest,
                auth()->user(),
                $validated['notes']
            );

            // For Inertia requests, return JSON response with success
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => 'Request marked for review',
                    'request' => $reviewedRequest
                ]);
            }
            
            return redirect()->route('transport.assignments.inbox.show', $reviewedRequest)->with([
                'success' => 'Request marked for review'
            ]);

        } catch (\Exception $e) {
            // For Inertia requests, return JSON response with error
            if ($request->wantsJson()) {
                return response()->json([
                    'error' => 'Failed to mark for review: ' . $e->getMessage()
                ], 500);
            }
            return back()->with([
                'error' => 'Failed to mark for review: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Bulk approve multiple requests
     */
    public function bulkApprove(Request $request)
    {
        $validated = $request->validate([
            'request_ids' => 'required|array',
            'request_ids.*' => 'exists:assignment_requests,id',
            'notes' => 'nullable|string|max:1000',
        ]);

        try {
            $approved = [];
            $failed = [];

            foreach ($validated['request_ids'] as $requestId) {
                try {
                    $assignmentRequest = AssignmentRequest::findOrFail($requestId);
                    
                    // Check if request can be approved
                    if (!$assignmentRequest->canBeApproved()) {
                        $failed[] = [
                            'id' => $assignmentRequest->id,
                            'error' => 'Request cannot be approved in its current state'
                        ];
                        continue;
                    }

                    // Approve the request
                    $approvedRequest = $this->requestService->approveRequest(
                        $assignmentRequest,
                        auth()->user(),
                        ['notes' => $validated['notes'] ?? null]
                    );
                    
                    $approved[] = $approvedRequest;
                    
                } catch (\Exception $e) {
                    $failed[] = [
                        'id' => $requestId,
                        'error' => $e->getMessage()
                    ];
                }
            }

            $message = "Bulk approval completed: {$count($approved)} approved, {$count($failed)} failed.";
            
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => $message,
                    'approved' => $approved,
                    'failed' => $failed
                ]);
            }
            
            return back()->with('success', $message);

        } catch (\Exception $e) {
            $errorMessage = 'Bulk approval failed: ' . $e->getMessage();
            
            if ($request->wantsJson()) {
                return response()->json([
                    'error' => $errorMessage
                ], 500);
            }
            
            return back()->with('error', $errorMessage);
        }
    }

    /**
     * Bulk reject multiple requests
     */
    public function bulkReject(Request $request)
    {
        $validated = $request->validate([
            'request_ids' => 'required|array',
            'request_ids.*' => 'exists:assignment_requests,id',
            'reason' => 'required|string|max:500',
            'notes' => 'nullable|string|max:1000',
        ]);

        try {
            $rejected = [];
            $failed = [];

            foreach ($validated['request_ids'] as $requestId) {
                try {
                    $assignmentRequest = AssignmentRequest::findOrFail($requestId);
                    
                    // Check if request can be rejected
                    if (!$assignmentRequest->canBeRejected()) {
                        $failed[] = [
                            'id' => $assignmentRequest->id,
                            'error' => 'Request cannot be rejected in its current state'
                        ];
                        continue;
                    }

                    // Reject the request
                    $rejectedRequest = $this->requestService->rejectRequest(
                        $assignmentRequest,
                        auth()->user(),
                        $validated['reason'],
                        $validated
                    );
                    
                    $rejected[] = $rejectedRequest;
                    
                } catch (\Exception $e) {
                    $failed[] = [
                        'id' => $requestId,
                        'error' => $e->getMessage()
                    ];
                }
            }

            $message = "Bulk rejection completed: {$count($rejected)} rejected, {$count($failed)} failed.";
            
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => $message,
                    'rejected' => $rejected,
                    'failed' => $failed
                ]);
            }
            
            return back()->with('success', $message);

        } catch (\Exception $e) {
            $errorMessage = 'Bulk rejection failed: ' . $e->getMessage();
            
            if ($request->wantsJson()) {
                return response()->json([
                    'error' => $errorMessage
                ], 500);
            }
            
            return back()->with('error', $errorMessage);
        }
    }

    /**
     * Report an incident related to an assignment request
     */
    public function reportIncident(Request $request, AssignmentRequest $assignmentRequest)
    {
        $validated = $request->validate([
            'incident_type' => 'required|string|max:100',
            'description' => 'required|string|max:1000',
            'severity' => 'required|in:low,medium,high,critical',
            'immediate_action' => 'nullable|string|max:500',
            'photos' => 'nullable|array',
            'photos.*' => 'file|mimes:jpg,jpeg,png|max:5120',
        ]);

        try {
            $incident = $this->requestService->reportIncident(
                $assignmentRequest,
                auth()->user(),
                $validated
            );

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => 'Incident reported successfully',
                    'incident' => $incident
                ]);
            }
            
            return redirect()->route('transport.assignments.inbox.show', $assignmentRequest)->with([
                'success' => 'Incident reported successfully'
            ]);

        } catch (\Exception $e) {
            if ($request->wantsJson()) {
                return response()->json([
                    'error' => 'Failed to report incident: ' . $e->getMessage()
                ], 500);
            }
            return back()->with([
                'error' => 'Failed to report incident: ' . $e->getMessage()
            ]);
        }
    }

    // Permission check methods
    private function canUserApprove(AssignmentRequest $assignmentRequest): bool
    {
        $user = auth()->user();
        
        // System admins can approve any request
        if ($user->isSystemAdmin()) {
            return true;
        }
        
        // Transport officers can approve any request
        if ($user->isTransportOfficer()) {
            return true;
        }
        
        // Operational admins can approve any request
        if ($user->isOperationalAdmin()) {
            return true;
        }
        
        // Department heads can approve requests in their department
        if ($user->hasRole('department_head') && 
            $assignmentRequest->department_id == $user->department_id) {
            return true;
        }
        
        return false;
    }

    private function canUserReject(AssignmentRequest $assignmentRequest): bool
    {
        return $this->canUserApprove($assignmentRequest);
    }

    private function canUserReview(AssignmentRequest $assignmentRequest): bool
    {
        return $this->canUserApprove($assignmentRequest);
    }

    private function canUserEdit(AssignmentRequest $assignmentRequest): bool
    {
        $user = auth()->user();
        
        // System admins can edit any request
        if ($user->isSystemAdmin()) {
            return true;
        }
        
        // Requester can edit their own pending requests
        if ($assignmentRequest->requested_by == $user->id && 
            $assignmentRequest->status == AssignmentRequest::STATUS_PENDING) {
            return true;
        }
        
        // Transport officers can edit any request
        if ($user->isTransportOfficer()) {
            return true;
        }
        
        return false;
    }
}