<?php

namespace Tests\Unit\Services;

use Tests\TestCase;
use App\Models\Activity;
use App\Models\VehicleBooking;
use App\Models\Vehicle;
use App\Models\Driver;
use App\Models\User;
use App\Services\ActivityLoggingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;

class ActivityLoggingServiceTest extends TestCase
{
    use RefreshDatabase;

    private ActivityLoggingService $activityService;
    private User $user;
    private VehicleBooking $booking;
    private Vehicle $vehicle;
    private Driver $driver;

    protected function setUp(): void
    {
        parent::setUp();

        $this->activityService = new ActivityLoggingService();

        // Create test user
        $this->user = User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        Auth::login($this->user);

        // Create test models
        $this->vehicle = Vehicle::factory()->create([
            'registration_number' => 'TEST123',
        ]);

        $this->driver = Driver::factory()->create([
            'name' => 'Test Driver',
        ]);

        $this->booking = VehicleBooking::factory()->create([
            'booking_number' => 'BK20250120001',
            'user_id' => $this->user->id,
        ]);
    }

    /** @test */
    public function it_can_log_booking_creation()
    {
        $activity = $this->activityService->logBookingCreated($this->booking);

        $this->assertInstanceOf(Activity::class, $activity);
        $this->assertEquals(Activity::TYPE_BOOKING_CREATED, $activity->activity_type);
        $this->assertEquals(VehicleBooking::class, $activity->model_type);
        $this->assertEquals($this->booking->id, $activity->model_id);
        $this->assertEquals($this->user->id, $activity->user_id);
        $this->assertEquals('Test User', $activity->user_name);
        $this->assertEquals('test@example.com', $activity->user_email);
        $this->assertStringContains('Booking BK20250120001 created', $activity->description);
    }

    /** @test */
    public function it_can_log_booking_updates()
    {
        $oldValues = ['status' => 'pending', 'purpose' => 'test'];
        $newValues = ['status' => 'approved', 'purpose' => 'official'];

        $activity = $this->activityService->logBookingUpdated($this->booking, $oldValues, $newValues);

        $this->assertInstanceOf(Activity::class, $activity);
        $this->assertEquals(Activity::TYPE_BOOKING_UPDATED, $activity->activity_type);
        $this->assertEquals($oldValues, $activity->old_values);
        $this->assertEquals($newValues, $activity->new_values);
        $this->assertEquals(Activity::SEVERITY_MEDIUM, $activity->severity);
    }

    /** @test */
    public function it_can_log_booking_approval()
    {
        $approver = User::factory()->create(['name' => 'Approver User']);

        $activity = $this->activityService->logBookingApproved($this->booking, $approver, 'Approved for business travel');

        $this->assertInstanceOf(Activity::class, $activity);
        $this->assertEquals(Activity::TYPE_BOOKING_APPROVED, $activity->activity_type);
        $this->assertEquals($approver->id, $activity->user_id);
        $this->assertEquals('Approver User', $activity->user_name);
        $this->assertStringContains('approved by Approver User', $activity->description);
        $this->assertEquals('Approved for business travel', $activity->metadata['comments']);
    }

    /** @test */
    public function it_can_log_booking_rejection()
    {
        $rejector = User::factory()->create(['name' => 'Rejector User']);

        $activity = $this->activityService->logBookingRejected($this->booking, $rejector, 'Insufficient justification');

        $this->assertInstanceOf(Activity::class, $activity);
        $this->assertEquals(Activity::TYPE_BOOKING_REJECTED, $activity->activity_type);
        $this->assertEquals($rejector->id, $activity->user_id);
        $this->assertStringContains('rejected by Rejector User', $activity->description);
        $this->assertEquals('Insufficient justification', $activity->metadata['rejection_reason']);
    }

    /** @test */
    public function it_can_log_booking_cancellation()
    {
        $activity = $this->activityService->logBookingCancelled($this->booking, 'Emergency situation');

        $this->assertInstanceOf(Activity::class, $activity);
        $this->assertEquals(Activity::TYPE_BOOKING_CANCELLED, $activity->activity_type);
        $this->assertEquals(Activity::SEVERITY_HIGH, $activity->severity);
        $this->assertEquals('Emergency situation', $activity->metadata['cancellation_reason']);
    }

    /** @test */
    public function it_can_log_booking_dispatch()
    {
        $dispatcher = User::factory()->create(['name' => 'Dispatcher User']);

        $activity = $this->activityService->logBookingDispatched($this->booking, $dispatcher);

        $this->assertInstanceOf(Activity::class, $activity);
        $this->assertEquals(Activity::TYPE_BOOKING_DISPATCHED, $activity->activity_type);
        $this->assertEquals($dispatcher->id, $activity->user_id);
        $this->assertStringContains('dispatched by Dispatcher User', $activity->description);
    }

    /** @test */
    public function it_can_log_booking_completion()
    {
        $completer = User::factory()->create(['name' => 'Completer User']);

        $completionData = [
            'actual_mileage' => 150.5,
            'fuel_consumed' => 25.0,
            'damage_reported' => false,
        ];

        $activity = $this->activityService->logBookingCompleted($this->booking, $completer, $completionData);

        $this->assertInstanceOf(Activity::class, $activity);
        $this->assertEquals(Activity::TYPE_BOOKING_COMPLETED, $activity->activity_type);
        $this->assertEquals($completer->id, $activity->user_id);
        $this->assertStringContains('completed by Completer User', $activity->description);
        $this->assertEquals(150.5, $activity->metadata['actual_mileage']);
        $this->assertEquals(25.0, $activity->metadata['fuel_consumed']);
        $this->assertFalse($activity->metadata['damage_reported']);
    }

    /** @test */
    public function it_can_log_vehicle_creation()
    {
        $activity = $this->activityService->logVehicleCreated($this->vehicle);

        $this->assertInstanceOf(Activity::class, $activity);
        $this->assertEquals(Activity::TYPE_VEHICLE_CREATED, $activity->activity_type);
        $this->assertEquals(Vehicle::class, $activity->model_type);
        $this->assertEquals($this->vehicle->id, $activity->model_id);
        $this->assertStringContains('Vehicle TEST123 created', $activity->description);
    }

    /** @test */
    public function it_can_log_vehicle_updates()
    {
        $oldValues = ['registration_number' => 'OLD123', 'status' => 'inactive'];
        $newValues = ['registration_number' => 'TEST123', 'status' => 'serviceable'];

        $activity = $this->activityService->logVehicleUpdated($this->vehicle, $oldValues);

        $this->assertInstanceOf(Activity::class, $activity);
        $this->assertEquals(Activity::TYPE_VEHICLE_UPDATED, $activity->activity_type);
        $this->assertEquals($oldValues, $activity->old_values);
        $this->assertEquals($this->vehicle->toArray(), $activity->new_values);
    }

    /** @test */
    public function it_can_log_vehicle_assignment()
    {
        $assignedBy = User::factory()->create(['name' => 'Assigner User']);

        $activity = $this->activityService->logVehicleAssigned($this->vehicle, $this->driver, $assignedBy);

        $this->assertInstanceOf(Activity::class, $activity);
        $this->assertEquals(Activity::TYPE_VEHICLE_ASSIGNED, $activity->activity_type);
        $this->assertEquals($assignedBy->id, $activity->user_id);
        $this->assertStringContains('assigned to driver Test Driver', $activity->description);
        $this->assertEquals($this->vehicle->id, $activity->metadata['vehicle_id']);
        $this->assertEquals($this->driver->id, $activity->metadata['driver_id']);
    }

    /** @test */
    public function it_can_log_driver_creation()
    {
        $activity = $this->activityService->logDriverCreated($this->driver);

        $this->assertInstanceOf(Activity::class, $activity);
        $this->assertEquals(Activity::TYPE_DRIVER_CREATED, $activity->activity_type);
        $this->assertEquals(Driver::class, $activity->model_type);
        $this->assertEquals($this->driver->id, $activity->model_id);
        $this->assertStringContains('Driver Test Driver created', $activity->description);
    }

    /** @test */
    public function it_can_log_user_login()
    {
        $activity = $this->activityService->logUserLogin($this->user, '127.0.0.1', 'Test User Agent');

        $this->assertInstanceOf(Activity::class, $activity);
        $this->assertEquals(Activity::TYPE_USER_LOGIN, $activity->activity_type);
        $this->assertEquals($this->user->id, $activity->user_id);
        $this->assertStringContains('logged in', $activity->description);
        $this->assertEquals('127.0.0.1', $activity->ip_address);
        $this->assertEquals('Test User Agent', $activity->user_agent);
    }

    /** @test */
    public function it_can_log_user_logout()
    {
        $activity = $this->activityService->logUserLogout($this->user);

        $this->assertInstanceOf(Activity::class, $activity);
        $this->assertEquals(Activity::TYPE_USER_LOGOUT, $activity->activity_type);
        $this->assertEquals($this->user->id, $activity->user_id);
        $this->assertStringContains('logged out', $activity->description);
    }

    /** @test */
    public function it_can_log_permission_changes()
    {
        $changedBy = User::factory()->create(['name' => 'Admin User']);
        $changes = ['drivers.create' => true, 'vehicles.edit' => false];

        $activity = $this->activityService->logPermissionChanged($this->user, $changes, $changedBy);

        $this->assertInstanceOf(Activity::class, $activity);
        $this->assertEquals(Activity::TYPE_PERMISSION_CHANGED, $activity->activity_type);
        $this->assertEquals($changedBy->id, $activity->user_id);
        $this->assertEquals($this->user->id, $activity->metadata['target_user_id']);
        $this->assertEquals($changes, $activity->metadata['changes']);
    }

    /** @test */
    public function it_can_log_system_config_updates()
    {
        $configData = ['booking_approval_required' => true, 'max_booking_hours' => 48];

        $activity = $this->activityService->logSystemConfigUpdated($configData, $this->user);

        $this->assertInstanceOf(Activity::class, $activity);
        $this->assertEquals(Activity::TYPE_SYSTEM_CONFIG_UPDATED, $activity->activity_type);
        $this->assertEquals($this->user->id, $activity->user_id);
        $this->assertEquals($configData, $activity->metadata['config_data']);
    }

    /** @test */
    public function it_can_log_failed_login_attempts()
    {
        $activity = $this->activityService->logFailedLogin('invalid@example.com', '127.0.0.1', 'Test User Agent', 'Invalid credentials');

        $this->assertInstanceOf(Activity::class, $activity);
        $this->assertEquals(Activity::TYPE_SECURITY_EVENT, $activity->activity_type);
        $this->assertEquals(Activity::SEVERITY_HIGH, $activity->severity);
        $this->assertEquals(Activity::STATUS_FAILED, $activity->status);
        $this->assertStringContains('Failed login attempt', $activity->description);
        $this->assertEquals('invalid@example.com', $activity->reference_id);
        $this->assertEquals('Invalid credentials', $activity->metadata['reason']);
    }

    /** @test */
    public function it_can_log_password_changes()
    {
        $changedBy = User::factory()->create(['name' => 'Admin User']);

        $activity = $this->activityService->logPasswordChanged($this->user, $changedBy);

        $this->assertInstanceOf(Activity::class, $activity);
        $this->assertEquals(Activity::TYPE_SECURITY_EVENT, $activity->activity_type);
        $this->assertEquals($changedBy->id, $activity->user_id);
        $this->assertEquals($this->user->id, $activity->metadata['target_user_id']);
        $this->assertStringContains('Password changed', $activity->description);
    }

    /** @test */
    public function it_can_get_activity_statistics()
    {
        // Create test activities
        Activity::factory()->count(5)->create([
            'activity_type' => Activity::TYPE_BOOKING_CREATED,
            'severity' => Activity::SEVERITY_MEDIUM,
            'status' => Activity::STATUS_SUCCESS,
        ]);

        Activity::factory()->count(3)->create([
            'activity_type' => Activity::TYPE_BOOKING_APPROVED,
            'severity' => Activity::SEVERITY_LOW,
            'status' => Activity::STATUS_SUCCESS,
        ]);

        Activity::factory()->count(2)->create([
            'activity_type' => Activity::TYPE_SECURITY_EVENT,
            'severity' => Activity::SEVERITY_HIGH,
            'status' => Activity::STATUS_FAILED,
            'requires_review' => true,
        ]);

        $stats = $this->activityService->getActivityStats();

        $this->assertEquals(10, $stats['total_activities']);
        $this->assertArrayHasKey(Activity::TYPE_BOOKING_CREATED, $stats['activities_by_type']);
        $this->assertArrayHasKey(Activity::TYPE_BOOKING_APPROVED, $stats['activities_by_type']);
        $this->assertArrayHasKey(Activity::SEVERITY_MEDIUM, $stats['activities_by_severity']);
        $this->assertArrayHasKey(Activity::SEVERITY_HIGH, $stats['activities_by_severity']);
        $this->assertEquals(2, $stats['requiring_review']);
    }

    /** @test */
    public function it_can_get_recent_activities()
    {
        // Create test activities
        Activity::factory()->count(5)->create([
            'created_at' => now()->subMinutes(10),
        ]);

        $recentActivities = $this->activityService->getRecentActivities(3);

        $this->assertCount(3, $recentActivities);
        $this->assertArrayHasKey('id', $recentActivities[0]);
        $this->assertArrayHasKey('type', $recentActivities[0]);
        $this->assertArrayHasKey('description', $recentActivities[0]);
        $this->assertArrayHasKey('timestamp', $recentActivities[0]);
    }

    /** @test */
    public function it_can_get_model_activities()
    {
        // Create activities for the booking
        Activity::factory()->count(3)->create([
            'model_type' => VehicleBooking::class,
            'model_id' => $this->booking->id,
        ]);

        $modelActivities = $this->activityService->getModelActivities($this->booking, 5);

        $this->assertCount(3, $modelActivities);
        $this->assertEquals(VehicleBooking::class, $modelActivities[0]['model_type']);
        $this->assertEquals($this->booking->id, $modelActivities[0]['model_id']);
    }

    /** @test */
    public function it_can_get_user_activities()
    {
        // Create activities for the user
        Activity::factory()->count(3)->create([
            'user_id' => $this->user->id,
        ]);

        $userActivities = $this->activityService->getUserActivities($this->user, 5);

        $this->assertCount(3, $userActivities);
        $this->assertEquals($this->user->id, $userActivities[0]['user_id']);
    }

    /** @test */
    public function it_can_archive_old_activities()
    {
        // Create old activities
        Activity::factory()->count(3)->create([
            'created_at' => now()->subDays(100),
            'is_archived' => false,
        ]);

        // Create recent activities
        Activity::factory()->count(2)->create([
            'created_at' => now()->subDays(10),
            'is_archived' => false,
        ]);

        $archivedCount = $this->activityService->archiveOldActivities(30);

        $this->assertEquals(3, $archivedCount);

        // Verify old activities are archived
        $this->assertEquals(3, Activity::where('is_archived', true)->count());
        $this->assertEquals(2, Activity::where('is_archived', false)->count());
    }

    /** @test */
    public function it_can_cleanup_expired_activities()
    {
        // Create activities with retention dates
        Activity::factory()->count(2)->create([
            'retention_until' => now()->subDays(10),
            'is_archived' => false,
        ]);

        // Create activities without retention dates
        Activity::factory()->count(3)->create([
            'is_archived' => false,
        ]);

        $deletedCount = $this->activityService->cleanupExpiredActivities();

        $this->assertEquals(2, $deletedCount);
        $this->assertEquals(3, Activity::count());
    }

    /** @test */
    public function it_can_get_activity_trends()
    {
        // Create activities over the last 7 days
        for ($i = 0; $i < 7; $i++) {
            Activity::factory()->create([
                'created_at' => now()->subDays($i),
                'activity_type' => Activity::TYPE_BOOKING_CREATED,
            ]);
        }

        $trends = $this->activityService->getActivityTrends(7);

        $this->assertCount(7, $trends);
        $this->assertArrayHasKey(now()->subDays(6)->toDateString(), $trends);
        $this->assertArrayHasKey(Activity::TYPE_BOOKING_CREATED, $trends[now()->subDays(6)->toDateString()]);
    }
}
