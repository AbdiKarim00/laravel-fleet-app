<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\AccessRequest;
use App\Models\User;
use App\Notifications\AccessRequestPendingApproval;
use Illuminate\Support\Facades\Notification;

class AccessRequestSeeder extends Seeder
{
    public function run(): void
    {
        // Get admin users for notifications
        $admins = User::whereHas('role', function($query) {
            $query->whereIn('name', ['system_admin', 'transport_officer']);
        })->get();

        // Scenario 1: Pending request requiring manager approval only
        $request1 = AccessRequest::create([
            'name' => 'John Smith',
            'email' => 'john.smith@company.com',
            'phone' => '+1-555-0101',
            'personal_number' => 'EMP001',
            'job_group' => 'Operations',
            'position' => 'Operations Coordinator',
            'department' => 'Operations',
            'requested_role' => 'driver',
            'reason' => 'New hire needs access to fleet management system for daily operations.',
            'request_type' => AccessRequest::TYPE_SYSTEM_ACCESS,
            'priority' => AccessRequest::PRIORITY_MEDIUM,
            'status' => AccessRequest::STATUS_PENDING,
            'requested_start_date' => now()->addDays(3),
        ]);

        // Scenario 2: Pending request requiring security approval (high priority)
        $request2 = AccessRequest::create([
            'name' => 'Maria Rodriguez',
            'email' => 'maria.rodriguez@contractor.com',
            'phone' => '+1-555-0102',
            'personal_number' => 'CTR001',
            'job_group' => 'IT',
            'position' => 'System Administrator',
            'department' => 'IT',
            'requested_role' => 'system_admin',
            'reason' => 'Contractor needs admin access to implement new security protocols.',
            'request_type' => AccessRequest::TYPE_SYSTEM_ACCESS,
            'priority' => AccessRequest::PRIORITY_URGENT,
            'status' => AccessRequest::STATUS_PENDING,
            'requested_start_date' => now()->addDays(1),
            'requested_end_date' => now()->addMonths(6),
            'is_temporary' => true,
        ]);

        // Scenario 3: Role change request
        $existingUser = User::where('email', '!=', 'admin@example.com')->first();
        $request3 = AccessRequest::create([
            'user_id' => $existingUser?->id,
            'name' => $existingUser?->name ?? 'Alice Johnson',
            'email' => $existingUser?->email ?? 'alice.johnson@company.com',
            'phone' => '+1-555-0103',
            'personal_number' => 'EMP002',
            'job_group' => 'Transport',
            'position' => 'Senior Driver',
            'department' => 'Transport',
            'requested_role' => 'transport_officer',
            'reason' => 'Promotion to transport officer requires elevated access to manage fleet operations.',
            'request_type' => AccessRequest::TYPE_ROLE_CHANGE,
            'priority' => AccessRequest::PRIORITY_MEDIUM,
            'status' => AccessRequest::STATUS_PENDING,
            'requested_start_date' => now()->addDays(7),
            'current_role' => 'driver',
        ]);

        // Scenario 4: Temporary access request
        $request4 = AccessRequest::create([
            'name' => 'Michael Brown',
            'email' => 'michael.brown@vendor.com',
            'phone' => '+1-555-0104',
            'personal_number' => 'VND001',
            'job_group' => 'Maintenance',
            'position' => 'Fleet Technician',
            'department' => 'Maintenance',
            'requested_role' => 'maintenance_tech',
            'reason' => 'Vendor technician needs temporary access for scheduled maintenance work.',
            'request_type' => AccessRequest::TYPE_TEMPORARY_ACCESS,
            'priority' => AccessRequest::PRIORITY_MEDIUM,
            'status' => AccessRequest::STATUS_PENDING,
            'requested_start_date' => now()->addDays(2),
            'requested_end_date' => now()->addDays(30),
            'is_temporary' => true,
        ]);

        // Scenario 5: Already approved request (for testing approved state)
        $request5 = AccessRequest::create([
            'name' => 'Jennifer Lee',
            'email' => 'jennifer.lee@company.com',
            'phone' => '+1-555-0105',
            'personal_number' => 'EMP003',
            'job_group' => 'Administration',
            'position' => 'Administrative Assistant',
            'department' => 'Administration',
            'requested_role' => 'admin_staff',
            'reason' => 'New administrative staff member needs basic system access.',
            'request_type' => AccessRequest::TYPE_SYSTEM_ACCESS,
            'priority' => AccessRequest::PRIORITY_MEDIUM,
            'status' => AccessRequest::STATUS_APPROVED,
            'requested_start_date' => now()->subDays(2),
            'approved_by' => $admins->first()?->id,
            'approved_at' => now()->subDays(1),
            'approval_notes' => 'Standard approval for administrative staff.',
        ]);

        // Scenario 6: Rejected request (for testing rejected state)
        $request6 = AccessRequest::create([
            'name' => 'Robert Taylor',
            'email' => 'robert.taylor@external.com',
            'phone' => '+1-555-0106',
            'personal_number' => 'EXT001',
            'job_group' => 'External',
            'position' => 'Consultant',
            'department' => 'External',
            'requested_role' => 'system_admin',
            'reason' => 'External consultant requesting admin access.',
            'request_type' => AccessRequest::TYPE_SYSTEM_ACCESS,
            'priority' => AccessRequest::PRIORITY_HIGH,
            'status' => AccessRequest::STATUS_REJECTED,
            'requested_start_date' => now()->subDays(5),
            'requested_end_date' => now()->addMonths(3),
            'is_temporary' => true,
            'rejected_by' => $admins->first()?->id,
            'rejected_at' => now()->subDays(3),
            'rejection_reason' => 'External consultants cannot be granted admin access without proper security clearance.',
        ]);

        // Create notifications for pending requests
        $pendingRequests = [$request1, $request2, $request3, $request4];
        
        foreach ($pendingRequests as $request) {
            // Send notifications to all admins (simplified workflow)
            foreach ($admins as $admin) {
                $admin->notify(new AccessRequestPendingApproval($request));
            }
        }

        $this->command->info('Created 6 access requests with various scenarios:');
        $this->command->info('- 4 pending requests (will trigger notifications)');
        $this->command->info('- 1 approved request');
        $this->command->info('- 1 rejected request');
        $this->command->info('- Notifications sent to eligible admins for pending requests');
    }
}