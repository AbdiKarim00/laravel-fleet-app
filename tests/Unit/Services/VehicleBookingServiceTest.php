<?php

namespace Tests\Unit\Services;

use Tests\TestCase;
use App\Models\VehicleBooking;
use App\Models\Vehicle;
use App\Models\Driver;
use App\Models\User;
use App\Models\Pool;
use App\Models\Department;
use App\Services\VehicleBookingService;
use App\Services\BookingValidator;
use App\Services\ActivityLoggingService;
use App\Services\ApprovalWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Carbon\Carbon;

class VehicleBookingServiceTest extends TestCase
{
    use RefreshDatabase;

    private VehicleBookingService $bookingService;
    private BookingValidator $validator;
    private ActivityLoggingService $activityLogger;

    protected function setUp(): void
    {
        parent::setUp();

        $this->validator = new BookingValidator();
        $this->activityLogger = new ActivityLoggingService();
        $this->bookingService = new VehicleBookingService($this->validator, $this->activityLogger);

        // Create test user
        $this->user = User::factory()->create([
            'role' => 'transport_officer'
        ]);

        Auth::login($this->user);
    }

    /** @test */
    public function it_can_create_a_booking_successfully()
    {
        // Create test data
        $vehicle = Vehicle::factory()->create([
            'status' => 'serviceable',
            'passenger_capacity' => 5
        ]);

        $driver = Driver::factory()->create([
            'status' => 'available',
            'is_active' => true
        ]);

        $pool = Pool::factory()->create([
            'require_approval_for_bookings' => false
        ]);

        $bookingData = [
            'vehicle_id' => $vehicle->id,
            'pool_id' => $pool->id,
            'driver_id' => $driver->id,
            'department_id' => Department::factory()->create()->id,
            'start_datetime' => now()->addHours(2)->toDateTimeString(),
            'end_datetime' => now()->addHours(4)->toDateTimeString(),
            'purpose' => 'official',
            'destination' => 'Test destination',
            'passenger_count' => 3,
            'priority_level' => 'medium',
            'booking_type' => 'single',
            'user_id' => $this->user->id,
        ];

        // Create booking
        $booking = $this->bookingService->createBooking($bookingData);

        // Assertions
        $this->assertInstanceOf(VehicleBooking::class, $booking);
        $this->assertEquals(VehicleBooking::STATUS_PENDING, $booking->status);
        $this->assertNotNull($booking->booking_number);
        $this->assertEquals($bookingData['vehicle_id'], $booking->vehicle_id);
        $this->assertEquals($bookingData['driver_id'], $booking->driver_id);
        $this->assertEquals($bookingData['purpose'], $booking->purpose);
    }

    /** @test */
    public function it_validates_booking_conflicts()
    {
        // Create vehicle and driver
        $vehicle = Vehicle::factory()->create();
        $driver = Driver::factory()->create();

        // Create existing booking
        VehicleBooking::factory()->create([
            'vehicle_id' => $vehicle->id,
            'driver_id' => $driver->id,
            'start_datetime' => now()->addHours(1),
            'end_datetime' => now()->addHours(3),
            'status' => VehicleBooking::STATUS_APPROVED,
        ]);

        // Attempt to create conflicting booking
        $bookingData = [
            'vehicle_id' => $vehicle->id,
            'driver_id' => $driver->id,
            'start_datetime' => now()->addHours(2),
            'end_datetime' => now()->addHours(4),
            'purpose' => 'official',
            'passenger_count' => 3,
            'priority_level' => 'medium',
            'booking_type' => 'single',
            'user_id' => $this->user->id,
        ];

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Booking conflicts detected');

        $this->bookingService->createBooking($bookingData);
    }

    /** @test */
    public function it_can_approve_bookings()
    {
        // Create approved booking
        $booking = VehicleBooking::factory()->create([
            'status' => VehicleBooking::STATUS_PENDING,
            'user_id' => $this->user->id,
        ]);

        // Approve booking
        $approvedBooking = $this->bookingService->approveBooking($booking, $this->user->id, 'Test approval');

        // Assertions
        $this->assertEquals(VehicleBooking::STATUS_APPROVED, $approvedBooking->status);
        $this->assertEquals($this->user->id, $approvedBooking->approved_by);
        $this->assertNotNull($approvedBooking->approved_at);
    }

    /** @test */
    public function it_can_reject_bookings()
    {
        // Create pending booking
        $booking = VehicleBooking::factory()->create([
            'status' => VehicleBooking::STATUS_PENDING,
            'user_id' => $this->user->id,
        ]);

        // Reject booking
        $rejectedBooking = $this->bookingService->rejectBooking($booking, $this->user->id, 'Test rejection reason');

        // Assertions
        $this->assertEquals(VehicleBooking::STATUS_REJECTED, $rejectedBooking->status);
        $this->assertEquals($this->user->id, $rejectedBooking->rejected_by);
        $this->assertNotNull($rejectedBooking->rejected_at);
        $this->assertEquals('Test rejection reason', $rejectedBooking->rejection_reason);
    }

    /** @test */
    public function it_can_cancel_bookings()
    {
        // Create approved booking
        $booking = VehicleBooking::factory()->create([
            'status' => VehicleBooking::STATUS_APPROVED,
            'user_id' => $this->user->id,
        ]);

        // Cancel booking
        $cancelledBooking = $this->bookingService->cancelBooking($booking, $this->user->id, 'Test cancellation reason');

        // Assertions
        $this->assertEquals(VehicleBooking::STATUS_CANCELLED, $cancelledBooking->status);
        $this->assertEquals($this->user->id, $cancelledBooking->cancelled_by);
        $this->assertNotNull($cancelledBooking->cancelled_at);
        $this->assertEquals('Test cancellation reason', $cancelledBooking->cancellation_reason);
    }

    /** @test */
    public function it_can_dispatch_bookings()
    {
        // Create approved booking
        $booking = VehicleBooking::factory()->create([
            'status' => VehicleBooking::STATUS_APPROVED,
            'user_id' => $this->user->id,
        ]);

        // Dispatch booking
        $dispatchedBooking = $this->bookingService->dispatchBooking($booking, $this->user->id);

        // Assertions
        $this->assertEquals(VehicleBooking::STATUS_DISPATCHED, $dispatchedBooking->status);
        $this->assertNotNull($dispatchedBooking->dispatched_at);
    }

    /** @test */
    public function it_can_complete_bookings()
    {
        // Create dispatched booking
        $booking = VehicleBooking::factory()->create([
            'status' => VehicleBooking::STATUS_DISPATCHED,
            'user_id' => $this->user->id,
        ]);

        $completionData = [
            'actual_mileage' => 150.5,
            'fuel_consumed' => 25.0,
            'trip_notes' => 'Test trip completed successfully',
            'damage_reported' => false,
            'returned_at' => now(),
            'completed_by' => $this->user->id,
        ];

        // Complete booking
        $completedBooking = $this->bookingService->completeBooking($booking, $completionData);

        // Assertions
        $this->assertEquals(VehicleBooking::STATUS_COMPLETED, $completedBooking->status);
        $this->assertEquals(150.5, $completedBooking->actual_mileage);
        $this->assertEquals(25.0, $completedBooking->fuel_consumed);
        $this->assertEquals('Test trip completed successfully', $completedBooking->trip_notes);
        $this->assertFalse($completedBooking->damage_reported);
        $this->assertNotNull($completedBooking->returned_at);
    }

    /** @test */
    public function it_can_get_booking_conflicts()
    {
        // Create vehicle
        $vehicle = Vehicle::factory()->create();

        // Create existing booking
        VehicleBooking::factory()->create([
            'vehicle_id' => $vehicle->id,
            'start_datetime' => now()->addHours(1),
            'end_datetime' => now()->addHours(3),
            'status' => VehicleBooking::STATUS_APPROVED,
        ]);

        // Check for conflicts
        $conflicts = $this->bookingService->getBookingConflicts(
            $vehicle->id,
            now()->addHours(2)->toDateTimeString(),
            now()->addHours(4)->toDateTimeString()
        );

        // Assertions
        $this->assertCount(1, $conflicts);
        $this->assertEquals($vehicle->id, $conflicts[0]['vehicle_id']);
    }

    /** @test */
    public function it_can_get_available_vehicles()
    {
        // Create vehicles
        $availableVehicle = Vehicle::factory()->create([
            'status' => 'serviceable',
            'passenger_capacity' => 5
        ]);

        $unavailableVehicle = Vehicle::factory()->create([
            'status' => 'serviceable',
            'passenger_capacity' => 5
        ]);

        $pool = Pool::factory()->create();

        // Create booking for unavailable vehicle
        VehicleBooking::factory()->create([
            'vehicle_id' => $unavailableVehicle->id,
            'start_datetime' => now()->addHours(1),
            'end_datetime' => now()->addHours(3),
            'status' => VehicleBooking::STATUS_APPROVED,
        ]);

        // Get available vehicles
        $availableVehicles = $this->bookingService->getAvailableVehiclesForPeriod(
            $pool->id,
            now()->addHours(2)->toDateTimeString(),
            now()->addHours(4)->toDateTimeString(),
            3
        );

        // Assertions
        $this->assertCount(1, $availableVehicles);
        $this->assertEquals($availableVehicle->id, $availableVehicles[0]['id']);
    }

    /** @test */
    public function it_validates_booking_updates()
    {
        // Create booking
        $booking = VehicleBooking::factory()->create([
            'status' => VehicleBooking::STATUS_PENDING,
            'user_id' => $this->user->id,
        ]);

        // Update with conflicting time
        $updateData = [
            'start_datetime' => $booking->start_datetime->addHours(1)->toDateTimeString(),
            'end_datetime' => $booking->end_datetime->addHours(1)->toDateTimeString(),
        ];

        // Create conflicting booking
        VehicleBooking::factory()->create([
            'vehicle_id' => $booking->vehicle_id,
            'start_datetime' => $updateData['start_datetime'],
            'end_datetime' => $updateData['end_datetime'],
            'status' => VehicleBooking::STATUS_APPROVED,
        ]);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Booking update conflicts');

        $this->bookingService->updateBooking($booking, $updateData);
    }

    /** @test */
    public function it_generates_unique_booking_numbers()
    {
        // Create multiple bookings
        $booking1 = $this->bookingService->createBooking([
            'vehicle_id' => Vehicle::factory()->create()->id,
            'start_datetime' => now()->addHours(2)->toDateTimeString(),
            'end_datetime' => now()->addHours(4)->toDateTimeString(),
            'purpose' => 'official',
            'passenger_count' => 3,
            'priority_level' => 'medium',
            'booking_type' => 'single',
            'user_id' => $this->user->id,
        ]);

        $booking2 = $this->bookingService->createBooking([
            'vehicle_id' => Vehicle::factory()->create()->id,
            'start_datetime' => now()->addHours(5)->toDateTimeString(),
            'end_datetime' => now()->addHours(7)->toDateTimeString(),
            'purpose' => 'official',
            'passenger_count' => 3,
            'priority_level' => 'medium',
            'booking_type' => 'single',
            'user_id' => $this->user->id,
        ]);

        // Assertions
        $this->assertNotEquals($booking1->booking_number, $booking2->booking_number);
        $this->assertStringStartsWith('BK', $booking1->booking_number);
        $this->assertStringStartsWith('BK', $booking2->booking_number);
    }
}
