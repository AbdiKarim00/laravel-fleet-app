<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AccessRequest;
use App\Models\User;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;

class AccessRequestController extends Controller
{
    use AuthorizesRequests;

    public function __construct()
    {
        // Simplified constructor - no complex workflow services needed
    }

    /**
     * Display a listing of access requests
     */
    public function index(Request $request)
    {
        // Check authorization
        $this->authorize('viewAny', AccessRequest::class);
        
        $query = AccessRequest::with(['processedBy']);

        // Apply filters
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('priority')) {
            $query->where('priority', $request->priority);
        }

        if ($request->filled('request_type')) {
            $query->where('request_type', $request->request_type);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('department', 'like', "%{$search}%")
                  ->orWhere('position', 'like', "%{$search}%");
            });
        }

        // Apply sorting
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        
        if ($sortBy === 'priority') {
            $query->orderByRaw("FIELD(priority, 'urgent', 'high', 'medium', 'low')");
        } else {
            $query->orderBy($sortBy, $sortOrder);
        }

        $accessRequests = $query->paginate(20)->withQueryString();

        // Get statistics
        $stats = $this->getStatistics();

        // Get pending approvals count for current user (simplified)
        $pendingApprovalsCount = AccessRequest::pending()->count();

        return Inertia::render('Admin/AccessRequests/Index', [
            'accessRequests' => $accessRequests,
            'pendingApprovalsCount' => $pendingApprovalsCount,
            'stats' => $stats,
            'filters' => [
                'status' => $request->status,
                'priority' => $request->priority,
                'request_type' => $request->request_type,
                'search' => $request->search,
                'sort_by' => $sortBy,
                'sort_order' => $sortOrder,
            ],
            'filterOptions' => [
                'statuses' => [
                    AccessRequest::STATUS_PENDING => 'Pending Admin Approval',
                    AccessRequest::STATUS_APPROVED => 'Approved',
                    AccessRequest::STATUS_REJECTED => 'Rejected',
                ],
                'priorities' => [
                    AccessRequest::PRIORITY_URGENT => 'Urgent',
                    AccessRequest::PRIORITY_HIGH => 'High',
                    AccessRequest::PRIORITY_MEDIUM => 'Medium',
                    AccessRequest::PRIORITY_LOW => 'Low',
                ],
                'requestTypes' => [
                    AccessRequest::TYPE_ROLE_CHANGE => 'Role Change',
                    AccessRequest::TYPE_PERMISSION_GRANT => 'Permission Grant',
                    AccessRequest::TYPE_TEMPORARY_ACCESS => 'Temporary Access',
                    AccessRequest::TYPE_SYSTEM_ACCESS => 'System Access',
                    AccessRequest::TYPE_RESOURCE_ACCESS => 'Resource Access',
                ],
            ],
        ]);
    }

    /**
     * Show the specified access request
     */
    public function show(AccessRequest $accessRequest)
    {
        // Check authorization
        $this->authorize('view', $accessRequest);
        
        $accessRequest->load(['processedBy']);
        
        // Get simplified approval requirements
        $approvalRequirements = $accessRequest->getApprovalRequirements();
        
        // Check if current user can approve
        $canApprove = $accessRequest->canBeApprovedBy(auth()->user());

        return Inertia::render('Admin/AccessRequests/Show', [
            'accessRequest' => [
                'id' => $accessRequest->id,
                'name' => $accessRequest->name,
                'email' => $accessRequest->email,
                'phone' => $accessRequest->phone,
                'personal_number' => $accessRequest->personal_number,
                'job_group' => $accessRequest->job_group,
                'position' => $accessRequest->position,
                'department' => $accessRequest->department,
                'requested_role' => $accessRequest->requested_role,
                'request_type' => $accessRequest->request_type,
                'formatted_request_type' => $accessRequest->getFormattedRequestType(),
                'priority' => $accessRequest->priority,
                'formatted_priority' => $accessRequest->getFormattedPriority(),
                'priority_color' => $accessRequest->getPriorityColor(),
                'status' => $accessRequest->status,
                'formatted_status' => $accessRequest->getFormattedStatus(),
                'status_color' => $accessRequest->getStatusColor(),
                'reason' => $accessRequest->reason,
                'business_justification' => $accessRequest->business_justification,
                'technical_requirements' => $accessRequest->technical_requirements,
                'requested_start_date' => $accessRequest->requested_start_date?->format('Y-m-d'),
                'requested_end_date' => $accessRequest->requested_end_date?->format('Y-m-d'),
                'is_temporary' => $accessRequest->is_temporary,
                'created_at' => $accessRequest->created_at->format('M j, Y \a\t g:i A'),
                'processed_at' => $accessRequest->processed_at?->format('M j, Y \a\t g:i A'),
                'processed_by' => $accessRequest->processedBy?->name,
                'rejection_reason' => $accessRequest->rejection_reason,
                'admin_notes' => $accessRequest->admin_notes,
            ],
            'approvalRequirements' => $approvalRequirements,
            'canApprove' => $canApprove,
        ]);
    }

    /**
     * Approve an access request (simplified workflow)
     */
    public function approve(Request $request, AccessRequest $accessRequest)
    {
        // Check authorization
        $this->authorize('approve', $accessRequest);
        
        $request->validate([
            'admin_notes' => 'nullable|string|max:1000',
        ]);

        try {
            // Check if request can be approved
            if (!$accessRequest->isPending()) {
                return redirect()->back()->withErrors(['message' => 'This request has already been processed.']);
            }

            // Check if user can approve
            if (!$accessRequest->canBeApprovedBy(auth()->user())) {
                return redirect()->back()->withErrors(['message' => 'You are not authorized to approve this request.']);
            }

            // Approve the request using simplified workflow
            $success = $accessRequest->approve(auth()->user(), $request->admin_notes);

            if (!$success) {
                return redirect()->back()->withErrors(['message' => 'Failed to approve the request.']);
            }

            // Send approval notification
            try {
                Mail::to($accessRequest->email)->send(new \App\Mail\AccessRequestApproved($accessRequest));
            } catch (\Exception $e) {
                Log::warning('Failed to send approval notification email', [
                    'request_id' => $accessRequest->id,
                    'error' => $e->getMessage(),
                ]);
            }

            // Log the approval
            Log::info('Access request approved', [
                'request_id' => $accessRequest->id,
                'approved_by' => auth()->id(),
                'admin_notes' => $request->admin_notes,
            ]);

            return redirect()->back()->with('success', 'Access request approved successfully.');

        } catch (\Exception $e) {
            Log::error('Failed to approve access request', [
                'request_id' => $accessRequest->id,
                'approver_id' => auth()->id(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return redirect()->back()->withErrors(['message' => 'An error occurred while approving the request. Please try again.']);
        }
    }

    /**
     * Reject an access request (simplified workflow)
     */
    public function reject(Request $request, AccessRequest $accessRequest)
    {
        // Check authorization
        $this->authorize('reject', $accessRequest);
        
        $request->validate([
            'rejection_reason' => 'required|string|min:10|max:1000',
            'admin_notes' => 'nullable|string|max:1000',
        ]);

        try {
            // Check if request can be rejected
            if (!$accessRequest->isPending()) {
                return redirect()->back()->withErrors(['message' => 'This request has already been processed.']);
            }

            // Check if user can reject
            if (!$accessRequest->canBeApprovedBy(auth()->user())) {
                return redirect()->back()->withErrors(['message' => 'You are not authorized to reject this request.']);
            }

            // Reject the request using simplified workflow
            $success = $accessRequest->reject(
                auth()->user(), 
                $request->rejection_reason, 
                $request->admin_notes
            );

            if (!$success) {
                return redirect()->back()->withErrors(['message' => 'Failed to reject the request.']);
            }

            // Send rejection notification
            try {
                Mail::to($accessRequest->email)->send(new \App\Mail\AccessRequestRejected($accessRequest));
            } catch (\Exception $e) {
                Log::warning('Failed to send rejection notification email', [
                    'request_id' => $accessRequest->id,
                    'error' => $e->getMessage(),
                ]);
            }

            // Log the rejection
            Log::info('Access request rejected', [
                'request_id' => $accessRequest->id,
                'rejected_by' => auth()->id(),
                'rejection_reason' => $request->rejection_reason,
                'admin_notes' => $request->admin_notes,
            ]);

            return redirect()->back()->with('success', 'Access request rejected successfully.');

        } catch (\Exception $e) {
            Log::error('Failed to reject access request', [
                'request_id' => $accessRequest->id,
                'rejector_id' => auth()->id(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return redirect()->back()->withErrors(['message' => 'An error occurred while rejecting the request. Please try again.']);
        }
    }

    /**
     * Bulk approve multiple requests (simplified workflow)
     */
    public function bulkApprove(Request $request)
    {
        // Check authorization
        $this->authorize('bulkApprove', AccessRequest::class);
        
        $request->validate([
            'request_ids' => 'required|array',
            'request_ids.*' => 'exists:access_requests,id',
            'admin_notes' => 'nullable|string|max:1000',
        ]);

        $approved = 0;
        $failed = 0;
        $skipped = 0;

        foreach ($request->request_ids as $requestId) {
            try {
                $accessRequest = AccessRequest::find($requestId);
                
                if (!$accessRequest) {
                    $failed++;
                    continue;
                }

                if (!$accessRequest->isPending()) {
                    $skipped++;
                    continue;
                }
                
                if ($accessRequest->canBeApprovedBy(auth()->user())) {
                    $success = $accessRequest->approve(auth()->user(), $request->admin_notes);
                    
                    if ($success) {
                        // Send approval notification
                        try {
                            Mail::to($accessRequest->email)->send(new \App\Mail\AccessRequestApproved($accessRequest));
                        } catch (\Exception $e) {
                            Log::warning('Failed to send bulk approval notification email', [
                                'request_id' => $accessRequest->id,
                                'error' => $e->getMessage(),
                            ]);
                        }
                        
                        $approved++;
                    } else {
                        $failed++;
                    }
                } else {
                    $failed++;
                }
            } catch (\Exception $e) {
                Log::error('Bulk approval failed for request', [
                    'request_id' => $requestId,
                    'error' => $e->getMessage(),
                ]);
                $failed++;
            }
        }

        $message = "Bulk approval completed: {$approved} approved";
        if ($skipped > 0) {
            $message .= ", {$skipped} already processed";
        }
        if ($failed > 0) {
            $message .= ", {$failed} failed";
        }

        return redirect()->back()->with('success', $message);
    }

    /**
     * Export access requests
     */
    public function export(Request $request)
    {
        // Check authorization
        $this->authorize('export', AccessRequest::class);
        
        $query = AccessRequest::with(['processedBy']);

        // Apply same filters as index
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('priority')) {
            $query->where('priority', $request->priority);
        }

        if ($request->filled('request_type')) {
            $query->where('request_type', $request->request_type);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('department', 'like', "%{$search}%");
            });
        }

        $accessRequests = $query->get();

        $csvData = [];
        $csvData[] = [
            'ID', 'Name', 'Email', 'Department', 'Position', 'Request Type', 
            'Priority', 'Status', 'Requested Role', 'Submitted', 'Processed', 'Processed By'
        ];

        foreach ($accessRequests as $request) {
            $csvData[] = [
                $request->id,
                $request->name,
                $request->email,
                $request->department,
                $request->position,
                $request->getFormattedRequestType(),
                $request->getFormattedPriority(),
                $request->getFormattedStatus(),
                $request->requested_role,
                $request->created_at->format('Y-m-d H:i:s'),
                $request->processed_at?->format('Y-m-d H:i:s') ?? '',
                $request->processedBy?->name ?? '',
            ];
        }

        $filename = 'access_requests_' . now()->format('Y_m_d_H_i_s') . '.csv';
        
        $callback = function() use ($csvData) {
            $file = fopen('php://output', 'w');
            foreach ($csvData as $row) {
                fputcsv($file, $row);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename={$filename}",
        ]);
    }

    /**
     * Get statistics for dashboard (simplified)
     */
    private function getStatistics(): array
    {
        return [
            'total' => AccessRequest::count(),
            'pending' => AccessRequest::pending()->count(),
            'approved' => AccessRequest::approved()->count(),
            'rejected' => AccessRequest::rejected()->count(),
            'urgent' => AccessRequest::where('priority', AccessRequest::PRIORITY_URGENT)->count(),
            'requiring_admin_approval' => AccessRequest::pending()->count(),
            'recent_submissions' => AccessRequest::where('created_at', '>=', now()->subDays(7))->count(),
        ];
    }
}