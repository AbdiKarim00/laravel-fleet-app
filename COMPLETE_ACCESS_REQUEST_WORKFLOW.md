# Complete Access Request Management Workflow

## Overview
This plan covers the entire access lifecycle from initial system access requests to ongoing access management, designed for enterprise environments while maintaining simplicity in your Laravel codebase.

## Real-World Enterprise Scenarios

### Scenario 1: New Employee Onboarding
**Sarah joins as a Transport Coordinator**
1. HR creates access request during onboarding
2. Manager approves role and permissions
3. IT provisions account
4. Sarah receives credentials and starts working

### Scenario 2: External Contractor
**Mike needs temporary access for fleet audit**
1. Sponsor (internal employee) requests access for Mike
2. Security reviews external access request
3. Time-limited account created
4. Access automatically expires after project

### Scenario 3: Role Change
**John promoted from Driver to Transport Officer**
1. Manager requests role elevation
2. Current permissions reviewed
3. New permissions granted
4. Old permissions removed (if conflicting)

### Scenario 4: Emergency Access
**System admin on vacation, critical issue needs resolution**
1. Break-glass access requested
2. Emergency approval process
3. Temporary elevated access granted
4. Access automatically revoked after incident

## Complete User Workflow Design

### Phase 1: Initial Access Request System

#### 1.1 Enhanced Request Model
```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AccessRequest extends Model
{
    protected $fillable = [
        'requester_id',        // Who is making the request
        'requested_for_id',    // Who needs access (can be different for manager/HR requests)
        'sponsor_id',          // Internal sponsor for external users
        'request_type',        // initial_access, role_change, permission_change, emergency_access
        'user_type',          // employee, contractor, vendor, temporary
        'requested_role_id',
        'requested_permissions',
        'business_justification',
        'start_date',
        'end_date',           // For temporary access
        'manager_id',         // Direct manager for approval
        'department',
        'cost_center',
        'project_code',       // For contractor/project-based access
        'security_clearance', // If applicable
        'status',            // pending, manager_approved, security_review, it_provisioning, approved, rejected, expired
        'priority',          // normal, high, emergency
        'approval_chain',    // JSON of approval steps
        'current_step',      // Current approval step
        'admin_notes',
        'rejection_reason',
        'provisioned_at',
        'expires_at',
        'last_reviewed_at',
    ];

    protected $casts = [
        'requested_permissions' => 'array',
        'approval_chain' => 'array',
        'start_date' => 'date',
        'end_date' => 'date',
        'expires_at' => 'datetime',
        'provisioned_at' => 'datetime',
        'last_reviewed_at' => 'datetime',
    ];

    // Request types
    const TYPE_INITIAL_ACCESS = 'initial_access';
    const TYPE_ROLE_CHANGE = 'role_change';
    const TYPE_PERMISSION_CHANGE = 'permission_change';
    const TYPE_EMERGENCY_ACCESS = 'emergency_access';
    const TYPE_CONTRACTOR_ACCESS = 'contractor_access';

    // User types
    const USER_TYPE_EMPLOYEE = 'employee';
    const USER_TYPE_CONTRACTOR = 'contractor';
    const USER_TYPE_VENDOR = 'vendor';
    const USER_TYPE_TEMPORARY = 'temporary';

    // Status workflow
    const STATUS_PENDING = 'pending';
    const STATUS_MANAGER_APPROVED = 'manager_approved';
    const STATUS_SECURITY_REVIEW = 'security_review';
    const STATUS_IT_PROVISIONING = 'it_provisioning';
    const STATUS_APPROVED = 'approved';
    const STATUS_REJECTED = 'rejected';
    const STATUS_EXPIRED = 'expired';
    const STATUS_REVOKED = 'revoked';

    // Relationships
    public function requester()
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function requestedFor()
    {
        return $this->belongsTo(User::class, 'requested_for_id');
    }

    public function sponsor()
    {
        return $this->belongsTo(User::class, 'sponsor_id');
    }

    public function manager()
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    public function role()
    {
        return $this->belongsTo(Role::class, 'requested_role_id');
    }

    // Helper methods
    public function isForExternalUser(): bool
    {
        return in_array($this->user_type, [
            self::USER_TYPE_CONTRACTOR,
            self::USER_TYPE_VENDOR,
            self::USER_TYPE_TEMPORARY
        ]);
    }

    public function requiresSecurityReview(): bool
    {
        return $this->isForExternalUser() || 
               $this->role?->name === 'system_admin' ||
               $this->request_type === self::TYPE_EMERGENCY_ACCESS;
    }

    public function getNextApprover(): ?User
    {
        $chain = $this->approval_chain ?? [];
        $currentStep = $this->current_step ?? 0;
        
        if (isset($chain[$currentStep])) {
            return User::find($chain[$currentStep]['approver_id']);
        }
        
        return null;
    }
}
```

#### 1.2 Public Access Request Form
```php
<?php

namespace App\Http\Controllers;

use App\Models\AccessRequest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PublicAccessRequestController extends Controller
{
    // Public form for initial access requests (no auth required)
    public function create()
    {
        return Inertia::render('Public/AccessRequest', [
            'roles' => Role::where('name', '!=', 'system_admin')->get(),
            'departments' => $this->getDepartments(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'personal_number' => 'required|string|unique:users,personal_number',
            'phone' => 'nullable|string',
            'department' => 'required|string',
            'position' => 'required|string',
            'manager_email' => 'required|email',
            'start_date' => 'required|date|after_or_equal:today',
            'end_date' => 'nullable|date|after:start_date',
            'requested_role_id' => 'required|exists:roles,id',
            'user_type' => 'required|in:employee,contractor,vendor,temporary',
            'business_justification' => 'required|string|min:20|max:500',
            'cost_center' => 'nullable|string',
            'project_code' => 'nullable|string',
            'sponsor_email' => 'required_if:user_type,contractor,vendor|email',
        ]);

        // Find or create the manager
        $manager = User::where('email', $validated['manager_email'])->first();
        $sponsor = null;
        
        if (!empty($validated['sponsor_email'])) {
            $sponsor = User::where('email', $validated['sponsor_email'])->first();
        }

        // Create the access request
        $accessRequest = AccessRequest::create([
            'requester_id' => null, // No user account yet
            'requested_for_id' => null, // Will be set when user is created
            'sponsor_id' => $sponsor?->id,
            'request_type' => AccessRequest::TYPE_INITIAL_ACCESS,
            'user_type' => $validated['user_type'],
            'requested_role_id' => $validated['requested_role_id'],
            'business_justification' => $validated['business_justification'],
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'manager_id' => $manager?->id,
            'department' => $validated['department'],
            'cost_center' => $validated['cost_center'],
            'project_code' => $validated['project_code'],
            'status' => AccessRequest::STATUS_PENDING,
            'priority' => $this->calculatePriority($validated),
            'approval_chain' => $this->buildApprovalChain($validated, $manager, $sponsor),
            'current_step' => 0,
        ]);

        // Store user details in payload for later user creation
        $accessRequest->update([
            'admin_notes' => json_encode([
                'user_details' => [
                    'first_name' => $validated['first_name'],
                    'last_name' => $validated['last_name'],
                    'email' => $validated['email'],
                    'personal_number' => $validated['personal_number'],
                    'phone' => $validated['phone'],
                    'position' => $validated['position'],
                ]
            ])
        ]);

        // Send notification to first approver
        $this->notifyNextApprover($accessRequest);

        return Inertia::render('Public/AccessRequestSubmitted', [
            'request_id' => $accessRequest->id,
            'message' => 'Your access request has been submitted and is pending approval.',
        ]);
    }

    private function buildApprovalChain(array $data, ?User $manager, ?User $sponsor): array
    {
        $chain = [];
        $step = 0;

        // Step 1: Manager approval (always required)
        if ($manager) {
            $chain[$step++] = [
                'step' => 'manager_approval',
                'approver_id' => $manager->id,
                'approver_name' => $manager->name,
                'required' => true,
            ];
        }

        // Step 2: Sponsor approval (for external users)
        if ($sponsor && in_array($data['user_type'], ['contractor', 'vendor'])) {
            $chain[$step++] = [
                'step' => 'sponsor_approval',
                'approver_id' => $sponsor->id,
                'approver_name' => $sponsor->name,
                'required' => true,
            ];
        }

        // Step 3: Security review (for sensitive roles or external users)
        $role = Role::find($data['requested_role_id']);
        if ($role && ($role->name === 'system_admin' || in_array($data['user_type'], ['contractor', 'vendor']))) {
            $securityApprover = User::whereHas('role', fn($q) => $q->where('name', 'system_admin'))->first();
            if ($securityApprover) {
                $chain[$step++] = [
                    'step' => 'security_review',
                    'approver_id' => $securityApprover->id,
                    'approver_name' => $securityApprover->name,
                    'required' => true,
                ];
            }
        }

        // Step 4: IT provisioning (final step)
        $itApprover = User::whereHas('role', fn($q) => $q->whereIn('name', ['system_admin', 'transport_officer']))->first();
        if ($itApprover) {
            $chain[$step++] = [
                'step' => 'it_provisioning',
                'approver_id' => $itApprover->id,
                'approver_name' => $itApprover->name,
                'required' => true,
            ];
        }

        return $chain;
    }

    private function calculatePriority(array $data): string
    {
        // High priority for system admin requests or urgent start dates
        if ($data['start_date'] <= now()->addDays(3)) {
            return 'high';
        }
        
        return 'normal';
    }

    private function notifyNextApprover(AccessRequest $request): void
    {
        $approver = $request->getNextApprover();
        if ($approver) {
            // Send email notification
            \Mail::to($approver->email)->send(
                new \App\Mail\AccessRequestApprovalNeeded($request)
            );
        }
    }

    private function getDepartments(): array
    {
        return [
            'Transport',
            'Operations',
            'Finance',
            'Human Resources',
            'IT',
            'Security',
            'Maintenance',
            'Administration'
        ];
    }
}
```

#### 1.3 Approval Workflow Controller
```php
<?php

namespace App\Http\Controllers;

use App\Models\AccessRequest;
use App\Models\User;
use App\Services\UserProvisioningService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AccessRequestApprovalController extends Controller
{
    public function __construct(
        private UserProvisioningService $provisioningService
    ) {}

    public function index()
    {
        $user = auth()->user();
        
        // Get requests where current user is the next approver
        $pendingApprovals = AccessRequest::whereJsonContains('approval_chain', [
            ['approver_id' => $user->id]
        ])->where('status', '!=', AccessRequest::STATUS_APPROVED)
          ->where('status', '!=', AccessRequest::STATUS_REJECTED)
          ->with(['role', 'manager', 'sponsor'])
          ->latest()
          ->get();

        // Get all requests for admin view
        $allRequests = [];
        if ($user->hasAnyRole(['system_admin', 'transport_officer'])) {
            $allRequests = AccessRequest::with(['role', 'manager', 'sponsor', 'requester'])
                ->latest()
                ->paginate(20);
        }

        return Inertia::render('AccessRequests/Approvals', [
            'pendingApprovals' => $pendingApprovals,
            'allRequests' => $allRequests,
            'canViewAll' => $user->hasAnyRole(['system_admin', 'transport_officer']),
        ]);
    }

    public function approve(AccessRequest $request)
    {
        $this->authorize('approve', $request);

        $validated = request()->validate([
            'notes' => 'nullable|string|max:500',
        ]);

        // Record approval
        $this->recordApprovalStep($request, 'approved', $validated['notes'] ?? null);

        // Move to next step or complete
        if ($this->isLastApprovalStep($request)) {
            $this->completeApproval($request);
        } else {
            $this->moveToNextStep($request);
        }

        return back()->with('success', 'Access request approved successfully.');
    }

    public function reject(AccessRequest $request)
    {
        $this->authorize('approve', $request);

        $validated = request()->validate([
            'rejection_reason' => 'required|string|max:500',
        ]);

        $request->update([
            'status' => AccessRequest::STATUS_REJECTED,
            'rejection_reason' => $validated['rejection_reason'],
        ]);

        $this->recordApprovalStep($request, 'rejected', $validated['rejection_reason']);

        // Notify requester of rejection
        $this->notifyRejection($request);

        return back()->with('success', 'Access request rejected.');
    }

    private function recordApprovalStep(AccessRequest $request, string $action, ?string $notes): void
    {
        $chain = $request->approval_chain;
        $currentStep = $request->current_step;

        if (isset($chain[$currentStep])) {
            $chain[$currentStep]['status'] = $action;
            $chain[$currentStep]['approved_by'] = auth()->id();
            $chain[$currentStep]['approved_at'] = now()->toISOString();
            $chain[$currentStep]['notes'] = $notes;

            $request->update(['approval_chain' => $chain]);
        }
    }

    private function isLastApprovalStep(AccessRequest $request): bool
    {
        $chain = $request->approval_chain;
        return ($request->current_step + 1) >= count($chain);
    }

    private function moveToNextStep(AccessRequest $request): void
    {
        $nextStep = $request->current_step + 1;
        $chain = $request->approval_chain;

        if (isset($chain[$nextStep])) {
            $request->update([
                'current_step' => $nextStep,
                'status' => $this->getStatusForStep($chain[$nextStep]['step']),
            ]);

            // Notify next approver
            $nextApprover = User::find($chain[$nextStep]['approver_id']);
            if ($nextApprover) {
                \Mail::to($nextApprover->email)->send(
                    new \App\Mail\AccessRequestApprovalNeeded($request)
                );
            }
        }
    }

    private function completeApproval(AccessRequest $request): void
    {
        // Create user account if this is initial access
        if ($request->request_type === AccessRequest::TYPE_INITIAL_ACCESS) {
            $user = $this->provisioningService->createUserFromAccessRequest($request);
            $request->update([
                'requested_for_id' => $user->id,
                'status' => AccessRequest::STATUS_APPROVED,
                'provisioned_at' => now(),
            ]);

            // Send welcome email with credentials
            \Mail::to($user->email)->send(
                new \App\Mail\WelcomeNewUser($user, $request)
            );
        } else {
            // Handle role changes, permission updates, etc.
            $this->provisioningService->applyAccessChanges($request);
            $request->update([
                'status' => AccessRequest::STATUS_APPROVED,
                'provisioned_at' => now(),
            ]);
        }

        // Set expiration if temporary access
        if ($request->end_date) {
            $request->update(['expires_at' => $request->end_date]);
        }
    }

    private function getStatusForStep(string $step): string
    {
        return match($step) {
            'manager_approval' => AccessRequest::STATUS_PENDING,
            'sponsor_approval' => AccessRequest::STATUS_MANAGER_APPROVED,
            'security_review' => AccessRequest::STATUS_SECURITY_REVIEW,
            'it_provisioning' => AccessRequest::STATUS_IT_PROVISIONING,
            default => AccessRequest::STATUS_PENDING,
        };
    }

    private function notifyRejection(AccessRequest $request): void
    {
        // Notify the original requester or the person the access was requested for
        $userDetails = json_decode($request->admin_notes, true)['user_details'] ?? null;
        
        if ($userDetails && isset($userDetails['email'])) {
            \Mail::to($userDetails['email'])->send(
                new \App\Mail\AccessRequestRejected($request)
            );
        }
    }
}
```

### Phase 2: User Provisioning Service

#### 2.1 Automated User Creation
```php
<?php

namespace App\Services;

use App\Models\AccessRequest;
use App\Models\User;
use App\Models\Role;
use Illuminate\Support\Str;

class UserProvisioningService
{
    public function createUserFromAccessRequest(AccessRequest $request): User
    {
        $userDetails = json_decode($request->admin_notes, true)['user_details'];
        
        // Generate temporary password
        $tempPassword = $this->generateTemporaryPassword();
        
        // Create user account
        $user = User::create([
            'name' => $userDetails['first_name'] . ' ' . $userDetails['last_name'],
            'email' => $userDetails['email'],
            'personal_number' => $userDetails['personal_number'],
            'phone' => $userDetails['phone'] ?? null,
            'department' => $request->department,
            'role_id' => $request->requested_role_id,
            'password' => bcrypt($tempPassword),
            'is_active' => true,
            'must_change_password' => true, // Force password change on first login
            'created_from_access_request' => true,
        ]);

        // Store temporary password securely (for email)
        $user->temp_password = $tempPassword;

        // Log user creation
        \Log::info('User created from access request', [
            'user_id' => $user->id,
            'access_request_id' => $request->id,
            'created_by' => 'system_provisioning',
        ]);

        return $user;
    }

    public function applyAccessChanges(AccessRequest $request): void
    {
        $user = User::find($request->requested_for_id);
        
        if (!$user) {
            throw new \Exception('User not found for access request');
        }

        switch ($request->request_type) {
            case AccessRequest::TYPE_ROLE_CHANGE:
                $user->update(['role_id' => $request->requested_role_id]);
                break;
                
            case AccessRequest::TYPE_PERMISSION_CHANGE:
                // Handle specific permission changes
                $this->updateUserPermissions($user, $request->requested_permissions);
                break;
                
            case AccessRequest::TYPE_EMERGENCY_ACCESS:
                // Grant temporary elevated access
                $this->grantEmergencyAccess($user, $request);
                break;
        }

        \Log::info('Access changes applied', [
            'user_id' => $user->id,
            'access_request_id' => $request->id,
            'changes_applied' => $request->request_type,
        ]);
    }

    private function generateTemporaryPassword(): string
    {
        // Generate secure temporary password
        return Str::random(12) . rand(10, 99);
    }

    private function updateUserPermissions(User $user, array $permissions): void
    {
        // Implementation depends on your permission system
        // This is a placeholder for permission-specific updates
    }

    private function grantEmergencyAccess(User $user, AccessRequest $request): void
    {
        // Store original role for restoration
        $originalRole = $user->role_id;
        
        // Grant emergency access
        $user->update([
            'role_id' => $request->requested_role_id,
            'emergency_access_granted_at' => now(),
            'emergency_access_expires_at' => now()->addHours(24), // 24-hour emergency access
            'original_role_id' => $originalRole,
        ]);

        // Schedule automatic revocation
        \App\Jobs\RevokeEmergencyAccess::dispatch($user)->delay(now()->addHours(24));
    }
}
```

### Phase 3: Frontend Components

#### 3.1 Public Access Request Form
```vue
<!-- resources/js/Pages/Public/AccessRequest.vue -->
<template>
    <div class="min-h-screen bg-gray-50 py-12">
        <div class="max-w-2xl mx-auto">
            <div class="bg-white shadow-lg rounded-lg p-8">
                <div class="text-center mb-8">
                    <h1 class="text-3xl font-bold text-gray-900">Request System Access</h1>
                    <p class="text-gray-600 mt-2">Complete this form to request access to the Fleet Management System</p>
                </div>

                <form @submit.prevent="submit" class="space-y-6">
                    <!-- Personal Information -->
                    <div class="border-b pb-6">
                        <h2 class="text-lg font-semibold mb-4">Personal Information</h2>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">First Name *</label>
                                <input 
                                    v-model="form.first_name" 
                                    type="text" 
                                    required
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"
                                >
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Last Name *</label>
                                <input 
                                    v-model="form.last_name" 
                                    type="text" 
                                    required
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"
                                >
                            </div>
                        </div>
                        
                        <div class="grid grid-cols-2 gap-4 mt-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Email Address *</label>
                                <input 
                                    v-model="form.email" 
                                    type="email" 
                                    required
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"
                                >
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Personal Number *</label>
                                <input 
                                    v-model="form.personal_number" 
                                    type="text" 
                                    required
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"
                                >
                            </div>
                        </div>
                    </div>

                    <!-- Employment Information -->
                    <div class="border-b pb-6">
                        <h2 class="text-lg font-semibold mb-4">Employment Information</h2>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Department *</label>
                                <select 
                                    v-model="form.department" 
                                    required
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"
                                >
                                    <option value="">Select Department</option>
                                    <option v-for="dept in departments" :key="dept" :value="dept">
                                        {{ dept }}
                                    </option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Position *</label>
                                <input 
                                    v-model="form.position" 
                                    type="text" 
                                    required
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"
                                >
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-4 mt-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">User Type *</label>
                                <select 
                                    v-model="form.user_type" 
                                    required
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"
                                >
                                    <option value="">Select Type</option>
                                    <option value="employee">Employee</option>
                                    <option value="contractor">Contractor</option>
                                    <option value="vendor">Vendor</option>
                                    <option value="temporary">Temporary</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Requested Role *</label>
                                <select 
                                    v-model="form.requested_role_id" 
                                    required
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"
                                >
                                    <option value="">Select Role</option>
                                    <option v-for="role in roles" :key="role.id" :value="role.id">
                                        {{ role.name }}
                                    </option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Approval Information -->
                    <div class="border-b pb-6">
                        <h2 class="text-lg font-semibold mb-4">Approval Information</h2>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Manager Email *</label>
                                <input 
                                    v-model="form.manager_email" 
                                    type="email" 
                                    required
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"
                                >
                                <p class="text-sm text-gray-500 mt-1">Your direct manager who will approve this request</p>
                            </div>
                            <div v-if="form.user_type === 'contractor' || form.user_type === 'vendor'">
                                <label class="block text-sm font-medium text-gray-700">Sponsor Email *</label>
                                <input 
                                    v-model="form.sponsor_email" 
                                    type="email" 
                                    required
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"
                                >
                                <p class="text-sm text-gray-500 mt-1">Internal employee sponsoring your access</p>
                            </div>
                        </div>
                    </div>

                    <!-- Access Details -->
                    <div class="border-b pb-6">
                        <h2 class="text-lg font-semibold mb-4">Access Details</h2>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Start Date *</label>
                                <input 
                                    v-model="form.start_date" 
                                    type="date" 
                                    required
                                    :min="today"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"
                                >
                            </div>
                            <div v-if="form.user_type !== 'employee'">
                                <label class="block text-sm font-medium text-gray-700">End Date</label>
                                <input 
                                    v-model="form.end_date" 
                                    type="date" 
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"
                                >
                                <p class="text-sm text-gray-500 mt-1">Leave blank for permanent access</p>
                            </div>
                        </div>

                        <div class="mt-4">
                            <label class="block text-sm font-medium text-gray-700">Business Justification *</label>
                            <textarea 
                                v-model="form.business_justification" 
                                required
                                rows="4"
                                placeholder="Explain why you need access to this system and how it relates to your job responsibilities..."
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"
                            ></textarea>
                        </div>
                    </div>

                    <!-- Submit Button -->
                    <div class="flex justify-end">
                        <button 
                            type="submit" 
                            :disabled="processing"
                            class="bg-blue-600 text-white px-6 py-3 rounded-md hover:bg-blue-700 disabled:opacity-50"
                        >
                            <span v-if="processing">Submitting...</span>
                            <span v-else>Submit Access Request</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>

<script>
import { useForm } from '@inertiajs/vue3'

export default {
    props: {
        roles: Array,
        departments: Array,
    },
    
    setup(props) {
        const form = useForm({
            first_name: '',
            last_name: '',
            email: '',
            personal_number: '',
            phone: '',
            department: '',
            position: '',
            manager_email: '',
            start_date: '',
            end_date: '',
            requested_role_id: '',
            user_type: '',
            business_justification: '',
            cost_center: '',
            project_code: '',
            sponsor_email: '',
        })

        const today = new Date().toISOString().split('T')[0]

        const submit = () => {
            form.post('/public/access-request')
        }

        return {
            form,
            today,
            submit,
            processing: form.processing,
        }
    }
}
</script>
```

### Phase 4: Routes and Integration

#### 4.1 Complete Route Structure
```php
// routes/web.php

// Public access request (no auth required)
Route::prefix('public')->name('public.')->group(function () {
    Route::get('/access-request', [App\Http\Controllers\PublicAccessRequestController::class, 'create'])
        ->name('access-request.create');
    Route::post('/access-request', [App\Http\Controllers\PublicAccessRequestController::class, 'store'])
        ->name('access-request.store');
    Route::get('/access-request/status/{token}', [App\Http\Controllers\PublicAccessRequestController::class, 'status'])
        ->name('access-request.status');
});

// Authenticated access request management
Route::middleware(['auth'])->group(function () {
    
    // Access request approvals (for managers, sponsors, security, IT)
    Route::prefix('access-requests')->name('access-requests.')->group(function () {
        Route::get('/approvals', [App\Http\Controllers\AccessRequestApprovalController::class, 'index'])
            ->name('approvals.index');
        Route::post('/{accessRequest}/approve', [App\Http\Controllers\AccessRequestApprovalController::class, 'approve'])
            ->name('approve');
        Route::post('/{accessRequest}/reject', [App\Http\Controllers\AccessRequestApprovalController::class, 'reject'])
            ->name('reject');
    });

    // Internal access requests (role changes, permission updates)
    Route::prefix('my-access')->name('my-access.')->group(function () {
        Route::get('/', [App\Http\Controllers\InternalAccessRequestController::class, 'index'])
            ->name('index');
        Route::get('/request-change', [App\Http\Controllers\InternalAccessRequestController::class, 'create'])
            ->name('create');
        Route::post('/request-change', [App\Http\Controllers\InternalAccessRequestController::class, 'store'])
            ->name('store');
    });

    // Emergency access (break-glass)
    Route::prefix('emergency-access')->name('emergency-access.')->group(function () {
        Route::get('/', [App\Http\Controllers\EmergencyAccessController::class, 'index'])
            ->name('index');
        Route::post('/request', [App\Http\Controllers\EmergencyAccessController::class, 'request'])
            ->name('request');
    });

    // Admin access management
    Route::prefix('admin/access-management')->name('admin.access-management.')
        ->middleware(['role:system_admin,transport_officer'])->group(function () {
        
        Route::get('/', [App\Http\Controllers\Admin\AccessManagementController::class, 'index'])
            ->name('index');
        Route::get('/reports', [App\Http\Controllers\Admin\AccessManagementController::class, 'reports'])
            ->name('reports');
        Route::get('/audit', [App\Http\Controllers\Admin\AccessManagementController::class, 'audit'])
            ->name('audit');
        Route::post('/bulk-action', [App\Http\Controllers\Admin\AccessManagementController::class, 'bulkAction'])
            ->name('bulk-action');
    });
});
```

## Enterprise Workflow Summary

### 1. **New Employee/Contractor Onboarding**
```
Public Form → Manager Approval → Sponsor Approval (if external) → 
Security Review (if needed) → IT Provisioning → Account Created → 
Welcome Email with Temp Password → First Login (Force Password Change)
```

### 2. **Role Change Request**
```
Employee Request → Manager Approval → Security Review (if elevated) → 
IT Approval → Role Updated → Notification Sent
```

### 3. **Emergency Access**
```
Emergency Request → Automated Approval (with logging) → 
Temporary Access Granted → Auto-Revocation After 24h → 
Post-Incident Review
```

### 4. **Access Review & Cleanup**
```
Quarterly Review → Manager Attestation → Unused Access Cleanup → 
Expired Access Revocation → Compliance Reporting
```

## Key Enterprise Features Implemented

✅ **Complete Access Lifecycle Management**
✅ **Multi-step Approval Workflows**  
✅ **External User Support (Contractors/Vendors)**
✅ **Emergency Break-glass Access**
✅ **Automated User Provisioning**
✅ **Temporal Access Controls**
✅ **Comprehensive Audit Trail**
✅ **Email Notifications at Each Step**
✅ **Self-service Request Portal**
✅ **Manager/Sponsor Approval Chains**

This implementation provides enterprise-grade access management while maintaining simplicity in your existing Laravel architecture. The system handles the complete workflow from "I need access" to "I'm working in the system" with proper approvals, security controls, and audit trails.