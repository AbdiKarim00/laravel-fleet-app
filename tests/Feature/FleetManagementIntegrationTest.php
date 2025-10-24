<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\Driver;
use App\Models\VehicleBooking;
use App\Models\Pool;
use App\Models\Department;
use App\Models\Activity;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;

class FleetManagementIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private User $transportOfficer;
    private User $systemAdmin;
    private Vehicle $vehicle;
    private Driver $driver;
    private Pool $pool;

    protected function setUp(): void
    {
        parent::setUp();

        // Create users with roles
        $this->transportOfficer = User::factory()->create();
        $this->transportOfficer->assignRole('transport_officer');

        $this->systemAdmin = User::factory()->create();
        $this->systemAdmin->assignRole('system_admin');

        // Create test data
        $this->vehicle = Vehicle::factory()->create([
            'status' => 'serviceable',
            'passenger_capacity' => 5,
            'registration_number' => 'TEST123',
        ]);

        $this->driver = Driver::factory()->create([
            'status' => 'available',
            'is_active' => true,
            'name' => 'Test Driver',
        ]);

        $this->pool = Pool::factory()->create([
            'name' => 'Test Pool',
            'require_approval_for_bookings' => true,
        ]);

        // Login as transport officer
        Auth::login($this->transportOfficer);
    }

    /** @test */
    public function complete_booking_workflow_integration()
    {
        // 1. Create a booking
        $bookingData = [
            'vehicle_id' => $this->vehicle->id,
            'pool_id' => $this->pool->id,
            'driver_id' => $this->driver->id,
            'department_id' => Department::factory()->create()->id,
            'start_datetime' => now()->addHours(2)->toDateTimeString(),
            'end_datetime' => now()->addHours(4)->toDateTimeString(),
            'purpose' => 'official',
            'destination' => 'Test destination',
            'passenger_count' => 3,
            'priority_level' => 'medium',
            'booking_type' => 'single',
        ];

        $response = $this->post('/transport/bookings', $bookingData);

        $response->assertRedirect();
        $booking = VehicleBooking::latest()->first();

        // Verify booking creation activity was logged
        $this->assertDatabaseHas('activity_log', [
            'activity_type' => Activity::TYPE_BOOKING_CREATED,
            'model_type' => VehicleBooking::class,
            'model_id' => $booking->id,
            'user_id' => $this->transportOfficer->id,
        ]);

        // 2. Approve the booking
        $approvalResponse = $this->post("/transport/bookings/{$booking->id}/approve", [
            'comments' => 'Approved for business travel'
        ]);

        $approvalResponse->assertRedirect();
        $booking->refresh();

        $this->assertEquals(VehicleBooking::STATUS_APPROVED, $booking->status);

        // Verify approval activity was logged
        $this->assertDatabaseHas('activity_log', [
            'activity_type' => Activity::TYPE_BOOKING_APPROVED,
            'model_type' => VehicleBooking::class,
            'model_id' => $booking->id,
            'user_id' => $this->transportOfficer->id,
        ]);

        // 3. Dispatch the booking
        $dispatchResponse = $this->post("/transport/bookings/{$booking->id}/dispatch");

        $dispatchResponse->assertRedirect();
        $booking->refresh();

        $this->assertEquals(VehicleBooking::STATUS_DISPATCHED, $booking->status);

        // Verify dispatch activity was logged
        $this->assertDatabaseHas('activity_log', [
            'activity_type' => Activity::TYPE_BOOKING_DISPATCHED,
            'model_type' => VehicleBooking::class,
            'model_id' => $booking->id,
            'user_id' => $this->transportOfficer->id,
        ]);

        // 4. Complete the booking
        $completionData = [
            'actual_mileage' => 150.5,
            'fuel_consumed' => 25.0,
            'trip_notes' => 'Trip completed successfully',
            'damage_reported' => false,
            'inspection_status' => 'passed',
        ];

        $completionResponse = $this->post("/transport/bookings/{$booking->id}/complete", $completionData);

        $completionResponse->assertRedirect();
        $booking->refresh();

        $this->assertEquals(VehicleBooking::STATUS_COMPLETED, $booking->status);

        // Verify completion activity was logged
        $this->assertDatabaseHas('activity_log', [
            'activity_type' => Activity::TYPE_BOOKING_COMPLETED,
            'model_type' => VehicleBooking::class,
            'model_id' => $booking->id,
            'user_id' => $this->transportOfficer->id,
        ]);

        // 5. Verify all activities are linked to the booking
        $activities = Activity::where('model_type', VehicleBooking::class)
            ->where('model_id', $booking->id)
            ->get();

        $this->assertCount(4, $activities); // Created, Approved, Dispatched, Completed
    }

    /** @test */
    public function fleet_management_dashboard_integration()
    {
        // Create various bookings and activities
        VehicleBooking::factory()->count(5)->create([
            'user_id' => $this->transportOfficer->id,
            'status' => VehicleBooking::STATUS_PENDING,
        ]);

        VehicleBooking::factory()->count(3)->create([
            'user_id' => $this->transportOfficer->id,
            'status' => VehicleBooking::STATUS_APPROVED,
        ]);

        Activity::factory()->count(10)->create([
            'user_id' => $this->transportOfficer->id,
        ]);

        // Access fleet management dashboard
        $response = $this->get('/fleet-management');

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) =>
            $page->component('FleetManagement/Dashboard')
                ->has('bookingStats')
                ->has('vehicleStats')
                ->has('driverStats')
                ->has('activityStats')
                ->has('recentActivities')
        );
    }

    /** @test */
    public function activity_logs_integration()
    {
        // Create various activities
        Activity::factory()->count(15)->create([
            'user_id' => $this->transportOfficer->id,
        ]);

        // Access activity logs
        $response = $this->get('/fleet-management/activities');

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) =>
            $page->component('FleetManagement/Activities')
                ->has('activities.data')
                ->has('activityTypes')
                ->has('severities')
                ->has('statuses')
                ->has('users')
        );
    }

    /** @test */
    public function real_time_data_integration()
    {
        // Create recent activities
        Activity::factory()->count(5)->create([
            'created_at' => now()->subMinutes(10),
            'user_id' => $this->transportOfficer->id,
        ]);

        // Get real-time data
        $response = $this->get('/fleet-management/realtime-data');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'bookingStats',
            'vehicleStats',
            'driverStats',
            'pendingApprovals',
            'overdueBookings',
            'recentActivities',
            'timestamp',
        ]);
    }

    /** @test */
    public function calendar_data_integration()
    {
        // Create bookings for calendar
        VehicleBooking::factory()->count(3)->create([
            'user_id' => $this->transportOfficer->id,
            'start_datetime' => now()->addDays(1),
            'end_datetime' => now()->addDays(1)->addHours(2),
            'status' => VehicleBooking::STATUS_APPROVED,
        ]);

        // Get calendar data
        $response = $this->get('/fleet-management/calendar-data?' . http_build_query([
            'start' => now()->toISOString(),
            'end' => now()->addDays(7)->toISOString(),
        ]));

        $response->assertStatus(200);
        $response->assertJsonStructure([
            '*' => [
                'id',
                'title',
                'start',
                'end',
                'backgroundColor',
                'borderColor',
                'textColor',
                'extendedProps',
            ]
        ]);
    }

    /** @test */
    public function activity_review_integration()
    {
        // Create activity requiring review
        $activity = Activity::factory()->create([
            'user_id' => $this->transportOfficer->id,
            'requires_review' => true,
            'reviewed_at' => null,
        ]);

        // Review the activity
        $response = $this->post("/fleet-management/activities/{$activity->id}/review", [
            'review_notes' => 'Reviewed and approved for compliance',
        ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        // Verify activity was marked as reviewed
        $activity->refresh();
        $this->assertNotNull($activity->reviewed_at);
        $this->assertNotNull($activity->review_notes);
    }

    /** @test */
    public function activity_export_integration()
    {
        // Create activities for export
        Activity::factory()->count(5)->create([
            'user_id' => $this->transportOfficer->id,
        ]);

        // Export activities
        $response = $this->post('/fleet-management/activities/export', [
            'format' => 'csv',
            'date_from' => now()->subDays(7)->toDateString(),
            'date_to' => now()->toDateString(),
        ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);
    }

    /** @test */
    public function notification_integration()
    {
        Notification::fake();

        // Create booking that should trigger notifications
        $booking = VehicleBooking::factory()->create([
            'user_id' => $this->transportOfficer->id,
            'status' => VehicleBooking::STATUS_PENDING,
        ]);

        // Approve booking (this should trigger notifications)
        $this->post("/transport/bookings/{$booking->id}/approve", [
            'comments' => 'Approved for business travel'
        ]);

        // Verify notifications were sent
        Notification::assertSentTo(
            $booking->user,
            \App\Notifications\VehicleBookingApproved::class
        );
    }

    /** @test */
    public function permission_based_access_integration()
    {
        // Test transport officer access to fleet management
        $response = $this->get('/fleet-management');
        $response->assertStatus(200);

        // Test activity access
        $response = $this->get('/fleet-management/activities');
        $response->assertStatus(200);

        // Test admin access (should work for system admin)
        Auth::login($this->systemAdmin);
        $response = $this->get('/admin');
        $response->assertStatus(200);
    }

    /** @test */
    public function data_integrity_integration()
    {
        // Create complete workflow
        $booking = VehicleBooking::factory()->create([
            'user_id' => $this->transportOfficer->id,
            'vehicle_id' => $this->vehicle->id,
            'driver_id' => $this->driver->id,
        ]);

        // Verify all related data is accessible
        $booking->load(['vehicle', 'driver', 'user', 'pool']);

        $this->assertNotNull($booking->vehicle);
        $this->assertNotNull($booking->driver);
        $this->assertNotNull($booking->user);
        $this->assertEquals($this->vehicle->id, $booking->vehicle->id);
        $this->assertEquals($this->driver->id, $booking->driver->id);
        $this->assertEquals($this->transportOfficer->id, $booking->user->id);
    }

    /** @test */
    public function activity_filtering_integration()
    {
        // Create activities of different types
        Activity::factory()->create([
            'activity_type' => Activity::TYPE_BOOKING_CREATED,
            'user_id' => $this->transportOfficer->id,
            'severity' => Activity::SEVERITY_MEDIUM,
        ]);

        Activity::factory()->create([
            'activity_type' => Activity::TYPE_BOOKING_APPROVED,
            'user_id' => $this->transportOfficer->id,
            'severity' => Activity::SEVERITY_LOW,
        ]);

        Activity::factory()->create([
            'activity_type' => Activity::TYPE_SECURITY_EVENT,
            'user_id' => $this->transportOfficer->id,
            'severity' => Activity::SEVERITY_HIGH,
        ]);

        // Filter by activity type
        $response = $this->get('/fleet-management/activities?activity_type=' . Activity::TYPE_BOOKING_CREATED);

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) =>
            $page->where('activities.data.0.activity_type', Activity::TYPE_BOOKING_CREATED)
        );

        // Filter by severity
        $response = $this->get('/fleet-management/activities?severity=high');

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) =>
            $page->where('activities.data.0.severity', Activity::SEVERITY_HIGH)
        );
    }

    /** @test */
    public function error_handling_integration()
    {
        // Test invalid booking data
        $invalidBookingData = [
            'vehicle_id' => 99999, // Non-existent vehicle
            'start_datetime' => 'invalid-date',
            'end_datetime' => now()->toDateTimeString(),
        ];

        $response = $this->post('/transport/bookings', $invalidBookingData);

        $response->assertSessionHasErrors();

        // Test unauthorized access
        Auth::logout();
        $response = $this->get('/fleet-management');

        $response->assertRedirect('/login');
    }
}
