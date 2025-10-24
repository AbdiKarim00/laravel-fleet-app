<?php

namespace App\Http\Controllers;

use App\Models\AccessRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\AccessRequestValidationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;

class AccessRequestController extends Controller
{
    protected AccessRequestValidationService $validationService;

    public function __construct(
        AccessRequestValidationService $validationService
    ) {
        $this->validationService = $validationService;
    }

    /**
     * Show the access request form
     */
    public function create()
    {
        return Inertia::render('Auth/AccessRequest', [
            'systemInfo' => [
                'name' => config('app.name', 'SDATIMS'),
                'organization' => 'Government of Kenya',
                'department' => 'State Department for Transport',
            ],
            'contactInfo' => [
                'email' => 'support@transport.go.ke',
                'phone' => '+254-20-2729200',
                'hours' => 'Monday - Friday, 8:00 AM - 5:00 PM',
            ],
            'requestTypes' => [
                AccessRequest::TYPE_ROLE_CHANGE => 'Role Change',
                AccessRequest::TYPE_PERMISSION_GRANT => 'Permission Grant',
                AccessRequest::TYPE_TEMPORARY_ACCESS => 'Temporary Access',
                AccessRequest::TYPE_SYSTEM_ACCESS => 'System Access',
                AccessRequest::TYPE_RESOURCE_ACCESS => 'Resource Access',
            ],
            'priorities' => [
                AccessRequest::PRIORITY_LOW => 'Low',
                AccessRequest::PRIORITY_MEDIUM => 'Medium',
                AccessRequest::PRIORITY_HIGH => 'High',
                AccessRequest::PRIORITY_URGENT => 'Urgent',
            ],
            'securityClearances' => [
                AccessRequest::CLEARANCE_NONE => 'None Required',
                AccessRequest::CLEARANCE_BASIC => 'Basic',
                AccessRequest::CLEARANCE_CONFIDENTIAL => 'Confidential',
                AccessRequest::CLEARANCE_SECRET => 'Secret',
                AccessRequest::CLEARANCE_TOP_SECRET => 'Top Secret',
            ],
            'availableDepartments' => [
                'transport' => 'Transport',
                'operations' => 'Operations',
                'finance' => 'Finance',
                'human_resources' => 'Human Resources',
                'it' => 'Information Technology',
                'security' => 'Security',
                'maintenance' => 'Maintenance',
                'administration' => 'Administration',
            ],
            'availableRoles' => Role::where('name', '!=', 'system_admin')
                ->pluck('name', 'name')
                ->mapWithKeys(function ($name) {
                    return [$name => ucfirst(str_replace('_', ' ', $name))];
                })
                ->toArray(),
        ]);
    }

    /**
     * Store a new access request
     */
    public function store(Request $request)
    {
        try {
            // Validate the request data
            $validation = $this->validationService->validateNewRequest($request->all());
            
            if (!$validation['valid']) {
                return back()->withErrors($validation['errors'])->withInput();
            }

            $validatedData = $validation['validated_data'];

            // Check for conflicts
            $conflicts = $this->validationService->checkConflicts($validatedData);
            if (!empty($conflicts)) {
                $conflictMessages = collect($conflicts)->pluck('message')->toArray();
                return back()->withErrors(['general' => implode(' ', $conflictMessages)])->withInput();
            }

            // Create the access request
            $accessRequest = AccessRequest::create([
                'name' => $validatedData['name'],
                'email' => $validatedData['email'],
                'phone' => $validatedData['phone'] ?? null,
                'personal_number' => $validatedData['personal_number'],
                'job_group' => $validatedData['job_group'],
                'position' => $validatedData['position'],
                'department' => $validatedData['department'],
                'requested_role' => $validatedData['requested_role'],
                'request_type' => $validatedData['request_type'],
                'priority' => $validatedData['priority'],
                'reason' => $validatedData['reason'],
                'business_justification' => $validatedData['business_justification'] ?? null,
                'technical_requirements' => $validatedData['technical_requirements'] ?? null,
                'requested_start_date' => $validatedData['requested_start_date'] ?? null,
                'requested_end_date' => $validatedData['requested_end_date'] ?? null,
                'is_temporary' => $validatedData['is_temporary'] ?? false,
                'requested_permissions' => $validatedData['requested_permissions'] ?? null,
                'requested_resources' => $validatedData['requested_resources'] ?? null,
                'access_scope' => $validatedData['access_scope'] ?? null,
                'status' => AccessRequest::STATUS_PENDING,
            ]);

            // Send confirmation email to requester
            $this->sendConfirmationEmail($accessRequest);

            // Send notification to admins
            $this->sendAdminNotification($accessRequest);

            // Log the request creation
            Log::info('Access request created', [
                'request_id' => $accessRequest->id,
                'requester_email' => $accessRequest->email,
                'request_type' => $accessRequest->request_type,
                'priority' => $accessRequest->priority,
            ]);

            return redirect()->route('access-request.success', $accessRequest->id)
                ->with('success', 'Your access request has been submitted successfully. You will receive a confirmation email shortly.');

        } catch (\Exception $e) {
            Log::error('Failed to create access request', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'request_data' => $request->except(['password', 'password_confirmation']),
            ]);

            return back()->withErrors(['general' => 'An error occurred while submitting your request. Please try again.'])->withInput();
        }
    }

    /**
     * Show access request success page
     */
    public function success($id)
    {
        $accessRequest = AccessRequest::findOrFail($id);

        return Inertia::render('Auth/AccessRequestSuccess', [
            'request' => [
                'id' => $accessRequest->id,
                'name' => $accessRequest->name,
                'email' => $accessRequest->email,
                'request_type' => $accessRequest->getFormattedRequestType(),
                'priority' => $accessRequest->getFormattedPriority(),
                'status' => $accessRequest->getFormattedStatus(),
                'submitted_at' => $accessRequest->created_at->format('M j, Y \a\t g:i A'),
            ],
            'contactInfo' => [
                'email' => 'support@transport.go.ke',
                'phone' => '+254-20-2729200',
            ],
        ]);
    }

    /**
     * Show access request details (for tracking)
     */
    public function show($id)
    {
        $accessRequest = AccessRequest::with(['approvedBy', 'rejectedBy', 'implementedBy'])->findOrFail($id);

        return Inertia::render('Auth/AccessRequestStatus', [
            'request' => [
                'id' => $accessRequest->id,
                'name' => $accessRequest->name,
                'email' => $accessRequest->email,
                'request_type' => $accessRequest->getFormattedRequestType(),
                'priority' => $accessRequest->getFormattedPriority(),
                'status' => $accessRequest->getFormattedStatus(),
                'status_color' => $accessRequest->getStatusColor(),
                'submitted_at' => $accessRequest->created_at->format('M j, Y \a\t g:i A'),
                'approved_at' => $accessRequest->approved_at?->format('M j, Y \a\t g:i A'),
                'approved_by' => $accessRequest->approvedBy?->name,
                'rejected_at' => $accessRequest->rejected_at?->format('M j, Y \a\t g:i A'),
                'rejected_by' => $accessRequest->rejectedBy?->name,
                'rejection_reason' => $accessRequest->rejection_reason,
                'approval_notes' => $accessRequest->approval_notes,
                'is_implemented' => $accessRequest->is_implemented,
                'implemented_at' => $accessRequest->implemented_at?->format('M j, Y \a\t g:i A'),
            ],
            'workflow' => [
                'current_status' => $accessRequest->status,
                'is_pending' => $accessRequest->status === AccessRequest::STATUS_PENDING,
                'is_approved' => $accessRequest->status === AccessRequest::STATUS_APPROVED,
                'is_rejected' => $accessRequest->status === AccessRequest::STATUS_REJECTED,
            ],
        ]);
    }

    /**
     * Handle step validation for multi-step form
     */
    public function validateStep(Request $request)
    {
        $step = $request->input('step');
        $data = $request->input('data', []);

        try {
            // Validate based on step
            $validation = $this->validateStepData($step, $data);
            
            return response()->json([
                'success' => $validation['valid'],
                'message' => $validation['valid'] ? 'Step validation successful' : 'Validation failed',
                'errors' => $validation['errors'] ?? [],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error occurred',
                'errors' => ['general' => 'Unable to validate step data'],
            ], 422);
        }
    }

    /**
     * Save step data for multi-step form
     */
    public function saveStep(Request $request)
    {
        $step = $request->input('step');
        $data = $request->input('data', []);

        try {
            // Store step data in session
            session()->put("access_request_step_{$step}", $data);
            
            return response()->json([
                'success' => true,
                'message' => 'Step data saved successfully',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to save step data',
            ], 500);
        }
    }

    /**
     * Get step data for multi-step form
     */
    public function getStep(Request $request)
    {
        $step = $request->input('step');

        try {
            $data = session()->get("access_request_step_{$step}", []);
            
            return response()->json([
                'success' => true,
                'data' => $data,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'data' => [],
            ]);
        }
    }

    // Removed complex approval helper methods - simplified to admin-only approval

    /**
     * Send confirmation email to requester
     */
    private function sendConfirmationEmail(AccessRequest $accessRequest): void
    {
        try {
            Mail::to($accessRequest->email)->send(new \App\Mail\AccessRequestConfirmation($accessRequest));
            
            Log::info('Confirmation email sent', [
                'request_id' => $accessRequest->id,
                'recipient' => $accessRequest->email,
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to send confirmation email', [
                'request_id' => $accessRequest->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Send notification to admins
     */
    private function sendAdminNotification(AccessRequest $accessRequest): void
    {
        try {
            // Get admin users who should be notified
            $admins = User::whereHas('role', function($query) {
                $query->whereIn('name', ['system_admin', 'transport_officer']);
            })->get();

            foreach ($admins as $admin) {
                // Create proper database notification instead of virtual ones
                $admin->notify(new \App\Notifications\AccessRequestPendingApproval($accessRequest));
                
                Log::info('Admin notification created', [
                    'request_id' => $accessRequest->id,
                    'admin_id' => $admin->id,
                    'admin_email' => $admin->email,
                ]);
            }
        } catch (\Exception $e) {
            Log::error('Failed to send admin notifications', [
                'request_id' => $accessRequest->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Validate step data based on step number
     */
    private function validateStepData(int $step, array $data): array
    {
        $rules = [];
        
        switch ($step) {
            case 1: // Personal Information
                $rules = [
                    'name' => 'required|string|max:255',
                    'email' => 'required|email',
                    'personal_number' => 'required|string',
                    'phone' => 'nullable|string|max:20',
                    'job_group' => 'required|string|max:100',
                    'position' => 'required|string|max:100',
                    'department' => 'required|string|max:100',
                ];
                break;
                
            case 2: // Access Requirements
                $rules = [
                    'request_type' => 'required|string',
                    'requested_role' => 'required|string',
                    'priority' => 'required|string',
                ];
                break;
                
            case 3: // Timeline & Justification
                $rules = [
                    'reason' => 'required|string|min:20|max:1000',
                    'business_justification' => 'nullable|string|max:1000',
                    'requested_start_date' => 'nullable|date|after_or_equal:today',
                    'requested_end_date' => 'nullable|date|after:requested_start_date',
                ];
                break;
        }

        $validator = validator($data, $rules);

        return [
            'valid' => !$validator->fails(),
            'errors' => $validator->errors()->toArray(),
        ];
    }
}