# Simple Access Request Management Plan

## Overview
This plan implements a lightweight access request system that integrates with your existing Laravel architecture. It focuses on essential security controls while maintaining simplicity and leveraging your current models and patterns.

## Core Principles
- **Leverage Existing Code**: Build on your current User, Role, and Request models
- **Minimal Complexity**: Simple workflows that users can understand
- **Gradual Implementation**: Can be deployed incrementally
- **Laravel Native**: Uses standard Laravel features and patterns

## Implementation Strategy

### Phase 1: Basic Access Request System (Week 1-2)

#### 1.1 Extend Existing Request Model
Your current `Request` model already handles general requests. We'll add access-specific functionality:

```php
// Add to existing Request model constants
const TYPE_ACCESS_REQUEST = 'access_request';
const TYPE_ROLE_CHANGE = 'role_change';

// Add to TYPES array
self::TYPE_ACCESS_REQUEST => 'Access Request',
self::TYPE_ROLE_CHANGE => 'Role Change Request',

// Add access-specific payload structure
public function getAccessDetailsAttribute(): ?array
{
    if (!in_array($this->type, [self::TYPE_ACCESS_REQUEST, self::TYPE_ROLE_CHANGE])) {
        return null;
    }
    
    return [
        'requested_role' => $this->payload['requested_role'] ?? null,
        'requested_permissions' => $this->payload['requested_permissions'] ?? [],
        'current_role' => $this->payload['current_role'] ?? null,
        'justification' => $this->payload['justification'] ?? null,
        'manager_approval' => $this->payload['manager_approval'] ?? null,
    ];
}
```

#### 1.2 Simple Access Request Controller
```php
<?php

namespace App\Http\Controllers;

use App\Models\Request;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request as HttpRequest;
use Inertia\Inertia;

class AccessRequestController extends Controller
{
    public function index()
    {
        $requests = Request::where('type', Request::TYPE_ACCESS_REQUEST)
            ->orWhere('type', Request::TYPE_ROLE_CHANGE)
            ->with(['user', 'assignedTo'])
            ->latest()
            ->paginate(20);

        return Inertia::render('AccessRequests/Index', [
            'requests' => $requests,
            'canApprove' => auth()->user()->canManageUsers(),
        ]);
    }

    public function create()
    {
        return Inertia::render('AccessRequests/Create', [
            'roles' => Role::all(),
            'currentRole' => auth()->user()->role,
        ]);
    }

    public function store(HttpRequest $request)
    {
        $validated = $request->validate([
            'type' => 'required|in:access_request,role_change',
            'requested_role_id' => 'required|exists:roles,id',
            'justification' => 'required|string|min:10|max:500',
        ]);

        $requestedRole = Role::find($validated['requested_role_id']);
        
        // Auto-assign to appropriate approver
        $approver = $this->getApprover($requestedRole);

        Request::create([
            'user_id' => auth()->id(),
            'title' => "Access Request: {$requestedRole->name}",
            'description' => $validated['justification'],
            'type' => $validated['type'],
            'status' => Request::STATUS_PENDING,
            'priority' => $this->getPriority($requestedRole),
            'assigned_to' => $approver?->id,
            'payload' => [
                'requested_role' => $requestedRole->name,
                'requested_role_id' => $requestedRole->id,
                'current_role' => auth()->user()->role?->name,
                'justification' => $validated['justification'],
            ],
        ]);

        return redirect()->route('access-requests.index')
            ->with('success', 'Access request submitted successfully.');
    }

    public function approve(Request $request)
    {
        if (!auth()->user()->canManageUsers()) {
            abort(403);
        }

        $validated = request()->validate([
            'admin_notes' => 'nullable|string|max:500',
        ]);

        $request->update([
            'status' => Request::STATUS_APPROVED,
            'admin_notes' => $validated['admin_notes'],
        ]);

        // Apply the access change
        $this->applyAccessChange($request);

        return back()->with('success', 'Access request approved.');
    }

    public function reject(Request $request)
    {
        if (!auth()->user()->canManageUsers()) {
            abort(403);
        }

        $validated = request()->validate([
            'admin_notes' => 'required|string|max:500',
        ]);

        $request->update([
            'status' => Request::STATUS_REJECTED,
            'admin_notes' => $validated['admin_notes'],
        ]);

        return back()->with('success', 'Access request rejected.');
    }

    private function getApprover(Role $role): ?User
    {
        // Simple logic: system admins approve all, transport officers approve non-admin roles
        if ($role->name === 'system_admin') {
            return User::whereHas('role', fn($q) => $q->where('name', 'system_admin'))
                ->where('id', '!=', auth()->id())
                ->first();
        }

        return User::whereHas('role', fn($q) => 
            $q->whereIn('name', ['system_admin', 'transport_officer'])
        )->first();
    }

    private function getPriority(Role $role): string
    {
        return match($role->name) {
            'system_admin' => Request::PRIORITY_HIGH,
            'transport_officer' => Request::PRIORITY_MEDIUM,
            default => Request::PRIORITY_LOW,
        };
    }

    private function applyAccessChange(Request $request): void
    {
        $payload = $request->payload;
        $user = $request->user;
        $newRole = Role::find($payload['requested_role_id']);

        if ($newRole) {
            $user->update(['role_id' => $newRole->id]);
            
            // Log the change
            \Log::info('Access request approved and applied', [
                'request_id' => $request->id,
                'user_id' => $user->id,
                'old_role' => $payload['current_role'],
                'new_role' => $newRole->name,
                'approved_by' => auth()->id(),
            ]);
        }
    }
}
```

#### 1.3 Simple Frontend Components
```vue
<!-- resources/js/Pages/AccessRequests/Index.vue -->
<template>
    <AppLayout title="Access Requests">
        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg">
                    <div class="p-6">
                        <div class="flex justify-between items-center mb-6">
                            <h2 class="text-2xl font-bold">Access Requests</h2>
                            <Link 
                                :href="route('access-requests.create')"
                                class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600"
                            >
                                New Request
                            </Link>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="min-w-full table-auto">
                                <thead>
                                    <tr class="bg-gray-50">
                                        <th class="px-4 py-2 text-left">Requester</th>
                                        <th class="px-4 py-2 text-left">Requested Role</th>
                                        <th class="px-4 py-2 text-left">Status</th>
                                        <th class="px-4 py-2 text-left">Priority</th>
                                        <th class="px-4 py-2 text-left">Date</th>
                                        <th class="px-4 py-2 text-left" v-if="canApprove">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="request in requests.data" :key="request.id" class="border-t">
                                        <td class="px-4 py-2">{{ request.user.name }}</td>
                                        <td class="px-4 py-2">{{ request.payload.requested_role }}</td>
                                        <td class="px-4 py-2">
                                            <span :class="getStatusClass(request.status)">
                                                {{ request.status_label }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-2">
                                            <span :class="getPriorityClass(request.priority)">
                                                {{ request.priority_label }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-2">{{ formatDate(request.created_at) }}</td>
                                        <td class="px-4 py-2" v-if="canApprove && request.status === 'pending'">
                                            <button 
                                                @click="approveRequest(request)"
                                                class="bg-green-500 text-white px-3 py-1 rounded text-sm mr-2 hover:bg-green-600"
                                            >
                                                Approve
                                            </button>
                                            <button 
                                                @click="rejectRequest(request)"
                                                class="bg-red-500 text-white px-3 py-1 rounded text-sm hover:bg-red-600"
                                            >
                                                Reject
                                            </button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination -->
                        <div class="mt-6">
                            <Pagination :links="requests.links" />
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
```

### Phase 2: Enhanced Controls (Week 3-4)

#### 2.1 Simple Approval Rules
Add a configuration file for approval rules:

```php
// config/access_approval.php
<?php

return [
    'rules' => [
        'system_admin' => [
            'requires_approval' => true,
            'approvers' => ['system_admin'],
            'min_approvers' => 1,
            'auto_approve' => false,
        ],
        'transport_officer' => [
            'requires_approval' => true,
            'approvers' => ['system_admin', 'transport_officer'],
            'min_approvers' => 1,
            'auto_approve' => false,
        ],
        'operational_admin' => [
            'requires_approval' => true,
            'approvers' => ['system_admin', 'transport_officer'],
            'min_approvers' => 1,
            'auto_approve' => false,
        ],
        'driver' => [
            'requires_approval' => true,
            'approvers' => ['system_admin', 'transport_officer', 'operational_admin'],
            'min_approvers' => 1,
            'auto_approve' => false,
        ],
        'employee' => [
            'requires_approval' => false,
            'approvers' => [],
            'min_approvers' => 0,
            'auto_approve' => true,
        ],
    ],

    'notifications' => [
        'notify_approvers' => true,
        'notify_requester' => true,
        'escalation_hours' => 72,
    ],
];
```

#### 2.2 Basic Conflict Detection
Add simple conflict detection to prevent obvious issues:

```php
// Add to AccessRequestController
private function checkConflicts(User $user, Role $requestedRole): array
{
    $conflicts = [];
    
    // Simple rule: drivers can't be admins simultaneously
    if ($requestedRole->name === 'system_admin' && $user->hasRole('driver')) {
        $conflicts[] = 'Drivers cannot have administrative access';
    }
    
    // Add more rules as needed
    if ($requestedRole->name === 'driver' && $user->hasAnyRole(['system_admin', 'transport_officer'])) {
        $conflicts[] = 'Administrative users should not have driver access';
    }
    
    return $conflicts;
}
```

#### 2.3 Simple Audit Trail
Extend your existing audit logging:

```php
// Add to AccessRequestController after applying changes
private function logAccessChange(Request $request, string $action): void
{
    \App\Models\AuditLog::create([
        'user_id' => auth()->id(),
        'action' => $action,
        'model_type' => 'access_request',
        'model_id' => $request->id,
        'changes' => [
            'request_id' => $request->id,
            'target_user' => $request->user->name,
            'requested_role' => $request->payload['requested_role'],
            'action' => $action,
            'admin_notes' => $request->admin_notes,
        ],
        'ip_address' => request()->ip(),
        'user_agent' => request()->userAgent(),
    ]);
}
```

### Phase 3: Automation & Notifications (Week 5-6)

#### 3.1 Simple Email Notifications
```php
// app/Mail/AccessRequestNotification.php
<?php

namespace App\Mail;

use App\Models\Request;
use Illuminate\Mail\Mailable;

class AccessRequestNotification extends Mailable
{
    public function __construct(
        public Request $request,
        public string $type // 'submitted', 'approved', 'rejected'
    ) {}

    public function build()
    {
        $subject = match($this->type) {
            'submitted' => 'New Access Request Requires Approval',
            'approved' => 'Your Access Request Has Been Approved',
            'rejected' => 'Your Access Request Has Been Rejected',
        };

        return $this->subject($subject)
                   ->view('emails.access-request')
                   ->with([
                       'request' => $this->request,
                       'type' => $this->type,
                   ]);
    }
}
```

#### 3.2 Simple Dashboard Widget
Add to your existing dashboard:

```php
// Add to DashboardController
public function getAccessRequestStats(): array
{
    return [
        'pending_requests' => Request::whereIn('type', [
            Request::TYPE_ACCESS_REQUEST, 
            Request::TYPE_ROLE_CHANGE
        ])->where('status', Request::STATUS_PENDING)->count(),
        
        'my_pending_requests' => Request::whereIn('type', [
            Request::TYPE_ACCESS_REQUEST, 
            Request::TYPE_ROLE_CHANGE
        ])->where('user_id', auth()->id())
          ->where('status', Request::STATUS_PENDING)->count(),
    ];
}
```

## Routes Integration

Add these routes to your existing `routes/web.php`:

```php
// Access Request Management (within auth middleware group)
Route::prefix('access-requests')->name('access-requests.')->group(function () {
    Route::get('/', [App\Http\Controllers\AccessRequestController::class, 'index'])->name('index');
    Route::get('/create', [App\Http\Controllers\AccessRequestController::class, 'create'])->name('create');
    Route::post('/', [App\Http\Controllers\AccessRequestController::class, 'store'])->name('store');
    
    // Admin actions (require user management permissions)
    Route::middleware(['role:system_admin,transport_officer'])->group(function () {
        Route::post('/{request}/approve', [App\Http\Controllers\AccessRequestController::class, 'approve'])->name('approve');
        Route::post('/{request}/reject', [App\Http\Controllers\AccessRequestController::class, 'reject'])->name('reject');
    });
});
```

## Database Migration

Simple migration to support the new functionality:

```php
// database/migrations/add_access_request_support.php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        // Add new request types to existing enum (if using enum)
        // Or just rely on the constants in the model
        
        // Optionally add indexes for better performance
        Schema::table('requests', function (Blueprint $table) {
            $table->index(['type', 'status']);
            $table->index(['assigned_to', 'status']);
        });
    }

    public function down()
    {
        Schema::table('requests', function (Blueprint $table) {
            $table->dropIndex(['type', 'status']);
            $table->dropIndex(['assigned_to', 'status']);
        });
    }
};
```

## Benefits of This Approach

### 1. **Minimal Code Changes**
- Builds on existing Request model
- Uses current role and permission system
- Leverages existing UI patterns

### 2. **Immediate Security Improvement**
- Formal approval process for role changes
- Audit trail for all access modifications
- Basic conflict detection

### 3. **Gradual Enhancement**
- Can add more sophisticated rules over time
- Easy to extend with additional approval levels
- Simple to add more notification types

### 4. **Laravel Native**
- Uses standard Laravel patterns
- Integrates with existing middleware
- Follows your current architecture

## Implementation Timeline

- **Week 1**: Core controller and model extensions
- **Week 2**: Basic frontend and routes
- **Week 3**: Approval rules and conflict detection
- **Week 4**: Email notifications
- **Week 5**: Dashboard integration and testing
- **Week 6**: Documentation and training

## Next Steps

1. **Start with Phase 1**: Implement the basic access request functionality
2. **Test thoroughly**: Use your existing test patterns
3. **Train users**: Simple workflow is easy to adopt
4. **Monitor usage**: Use existing analytics to track adoption
5. **Iterate**: Add more sophisticated features based on actual usage

This plan gives you enterprise-level access control without the complexity, building naturally on your existing codebase and patterns.