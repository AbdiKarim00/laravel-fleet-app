<?php

namespace Tests\Unit;

use App\Enums\AccessRequestStatus;
use App\Models\AccessRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessRequestStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_access_request_status_enum_has_correct_values()
    {
        $this->assertEquals(['pending', 'approved', 'rejected'], AccessRequestStatus::values());
    }

    public function test_access_request_status_enum_has_correct_labels()
    {
        $this->assertEquals('Pending Admin Approval', AccessRequestStatus::PENDING->label());
        $this->assertEquals('Approved', AccessRequestStatus::APPROVED->label());
        $this->assertEquals('Rejected', AccessRequestStatus::REJECTED->label());
    }

    public function test_access_request_status_enum_has_correct_colors()
    {
        $this->assertEquals('yellow', AccessRequestStatus::PENDING->color());
        $this->assertEquals('green', AccessRequestStatus::APPROVED->color());
        $this->assertEquals('red', AccessRequestStatus::REJECTED->color());
    }

    public function test_access_request_status_enum_has_correct_icons()
    {
        $this->assertEquals('clock', AccessRequestStatus::PENDING->icon());
        $this->assertEquals('check', AccessRequestStatus::APPROVED->icon());
        $this->assertEquals('x', AccessRequestStatus::REJECTED->icon());
    }

    public function test_access_request_model_uses_status_enum()
    {
        $request = AccessRequest::factory()->create([
            'status' => AccessRequestStatus::PENDING
        ]);

        $this->assertInstanceOf(AccessRequestStatus::class, $request->status);
        $this->assertEquals(AccessRequestStatus::PENDING, $request->status);
    }

    public function test_access_request_status_helper_methods()
    {
        $pendingRequest = AccessRequest::factory()->create([
            'status' => AccessRequestStatus::PENDING
        ]);

        $this->assertTrue($pendingRequest->isPending());
        $this->assertFalse($pendingRequest->isApproved());
        $this->assertFalse($pendingRequest->isRejected());
        $this->assertFalse($pendingRequest->isProcessed());

        $approvedRequest = AccessRequest::factory()->create([
            'status' => AccessRequestStatus::APPROVED
        ]);

        $this->assertFalse($approvedRequest->isPending());
        $this->assertTrue($approvedRequest->isApproved());
        $this->assertFalse($approvedRequest->isRejected());
        $this->assertTrue($approvedRequest->isProcessed());

        $rejectedRequest = AccessRequest::factory()->create([
            'status' => AccessRequestStatus::REJECTED
        ]);

        $this->assertFalse($rejectedRequest->isPending());
        $this->assertFalse($rejectedRequest->isApproved());
        $this->assertTrue($rejectedRequest->isRejected());
        $this->assertTrue($rejectedRequest->isProcessed());
    }

    public function test_access_request_approval_method()
    {
        $admin = User::factory()->create();
        $request = AccessRequest::factory()->create([
            'status' => AccessRequestStatus::PENDING
        ]);

        $result = $request->approve($admin, 'Approved for testing');

        $this->assertTrue($result);
        $this->assertTrue($request->fresh()->isApproved());
        $this->assertEquals($admin->id, $request->fresh()->processed_by);
        $this->assertEquals('Approved for testing', $request->fresh()->admin_notes);
        $this->assertNotNull($request->fresh()->processed_at);
    }

    public function test_access_request_rejection_method()
    {
        $admin = User::factory()->create();
        $request = AccessRequest::factory()->create([
            'status' => AccessRequestStatus::PENDING
        ]);

        $result = $request->reject($admin, 'Insufficient justification', 'Need more details');

        $this->assertTrue($result);
        $this->assertTrue($request->fresh()->isRejected());
        $this->assertEquals($admin->id, $request->fresh()->processed_by);
        $this->assertEquals('Need more details', $request->fresh()->admin_notes);
        $this->assertEquals('Insufficient justification', $request->fresh()->rejection_reason);
        $this->assertNotNull($request->fresh()->processed_at);
    }

    public function test_cannot_approve_non_pending_request()
    {
        $admin = User::factory()->create();
        $request = AccessRequest::factory()->create([
            'status' => AccessRequestStatus::APPROVED
        ]);

        $result = $request->approve($admin, 'Should not work');

        $this->assertFalse($result);
    }

    public function test_cannot_reject_non_pending_request()
    {
        $admin = User::factory()->create();
        $request = AccessRequest::factory()->create([
            'status' => AccessRequestStatus::APPROVED
        ]);

        $result = $request->reject($admin, 'Should not work');

        $this->assertFalse($result);
    }

    public function test_get_approval_status_returns_enum_label()
    {
        $pendingRequest = AccessRequest::factory()->create([
            'status' => AccessRequestStatus::PENDING
        ]);
        $this->assertEquals('Pending Admin Approval', $pendingRequest->getApprovalStatus());

        $approvedRequest = AccessRequest::factory()->create([
            'status' => AccessRequestStatus::APPROVED
        ]);
        $this->assertEquals('Approved', $approvedRequest->getApprovalStatus());

        $rejectedRequest = AccessRequest::factory()->create([
            'status' => AccessRequestStatus::REJECTED
        ]);
        $this->assertEquals('Rejected', $rejectedRequest->getApprovalStatus());
    }

    public function test_scopes_work_with_enum()
    {
        AccessRequest::factory()->create(['status' => AccessRequestStatus::PENDING]);
        AccessRequest::factory()->create(['status' => AccessRequestStatus::APPROVED]);
        AccessRequest::factory()->create(['status' => AccessRequestStatus::REJECTED]);

        $this->assertEquals(1, AccessRequest::pending()->count());
        $this->assertEquals(1, AccessRequest::approved()->count());
        $this->assertEquals(1, AccessRequest::rejected()->count());
    }
}