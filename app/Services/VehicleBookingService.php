<?php

namespace App\Services;

use App\Models\VehicleBooking;
use App\Models\Vehicle;
use App\Models\Pool;
use App\Models\Driver;
use App\Models\VehicleBookingApproval;
use App\Models\VehicleBookingSlot;
use App\Models\User;
use App\Models\Department;
use App\Services\BookingValidator;
use App\Services\ActivityLoggingService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use App\Notifications\VehicleBookingCreated;
use App\Notifications\VehicleBookingApproved;
use App\Notifications\VehicleBookingRejected;
use App\Notifications\VehicleBookingCancelled;
use Illuminate\Support\Facades\Notification;

class VehicleBookingService
{
    private BookingValidator $validator;
    private ActivityLoggingService $activityLogger;

    public function __construct(BookingValidator $validator, ActivityLoggingService $activityLogger)
    {
        $this->validator = $validator;
        $this->activityLogger = $activityLogger;
    }

    /**
     * Update an existing booking with validation.
     */
    public function updateBooking(VehicleBooking $booking, array $data): VehicleBooking
    {
        // Validate the booking update request
        $validation = $this->validator->validateBookingRequest($data, $booking);

        if (!$validation['valid']) {
            $errorMessage = 'Booking update validation failed: ' . implode(', ', array_flatten($validation['errors']));
            throw new \Exception($errorMessage);
        }

        // Get the vehicle and pool for additional validation
        $vehicle = Vehicle::findOrFail($data['vehicle_id']);
        $pool = isset($data['pool_id']) ? Pool::find($data['pool_id']) : $vehicle->pool;

        // Check for conflicts (excluding current booking)
        $conflicts = $this->getBookingConflicts(
            $data['vehicle_id'],
            $data['start_datetime'],
            $data['end_datetime'],
            $booking->id
        );

        if (!empty($conflicts)) {
            throw new \Exception('Booking update conflicts with existing reservations: ' .
                implode(', ', array_column($conflicts, 'booking_number')));
        }

        // Check driver availability if specified and different from current
        if (isset($data['driver_id']) && $data['driver_id'] !== $booking->driver_id) {
            $this->validateDriverAvailability($data['driver_id'], $data['start_datetime'], $data['end_datetime']);
        }

        DB::beginTransaction();

        try {
            // Update the booking
            $booking->update($data);

            // Update approval status if needed
            if ($booking->status === VehicleBooking::STATUS_PENDING && $pool && !$pool->require_approval_for_bookings) {
                $booking->update(['status' => VehicleBooking::STATUS_APPROVED]);
            }

            // Update time slots
            $this->updateTimeSlots($booking);

            // Send notifications
            $this->sendBookingNotifications($booking, 'updated');

            // Log the booking update
            $this->logBookingActivity($booking, 'updated', auth()->id());

            DB::commit();

            return $booking->load(['vehicle', 'pool', 'driver', 'user']);

        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Approve a booking with enhanced validation.
     */
    public function approveBooking(VehicleBooking $booking, int $approverId, ?string $comments = null): VehicleBooking
    {
        // Validate that booking can be approved
        if ($booking->status !== VehicleBooking::STATUS_PENDING) {
            throw new \Exception('Only pending bookings can be approved');
        }

        // Check if approver has permission
        $approver = User::find($approverId);
        if (!$approver || !$this->canApproveBooking($approver, $booking)) {
            throw new \Exception('You do not have permission to approve this booking');
        }

        // Check if booking is still valid (no conflicts developed)
        $currentConflicts = $this->getBookingConflicts(
            $booking->vehicle_id,
            $booking->start_datetime,
            $booking->end_datetime,
            $booking->id
        );

        if (!empty($currentConflicts)) {
            throw new \Exception('Booking cannot be approved due to conflicts: ' .
                implode(', ', array_column($currentConflicts, 'booking_number')));
        }

        DB::beginTransaction();

        try {
            // Create or update approval record
            $approval = VehicleBookingApproval::updateOrCreate(
                [
                    'vehicle_booking_id' => $booking->id,
                    'approver_id' => $approverId,
                    'approval_level' => 1,
                ],
                [
                    'status' => VehicleBookingApproval::STATUS_APPROVED,
                    'approved_at' => now(),
                    'comments' => $comments,
                ]
            );

            // Update booking status
            $booking->update([
                'status' => VehicleBooking::STATUS_APPROVED,
                'approved_by' => $approverId,
                'approved_at' => now(),
            ]);

            // Reserve time slots
            $this->reserveTimeSlots($booking);

            // Send notifications
            $this->sendBookingNotifications($booking, 'approved');

            // Log the approval
            $this->logBookingActivity($booking, 'approved', $approverId);

            DB::commit();

            return $booking->load(['vehicle', 'pool', 'driver', 'user']);

        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Enhanced booking validation before approval.
     */
    public function validateBookingForApproval(VehicleBooking $booking): array
    {
        $validation = $this->validator->validateBookingRequest([
            'vehicle_id' => $booking->vehicle_id,
            'pool_id' => $booking->pool_id,
            'driver_id' => $booking->driver_id,
            'user_id' => $booking->user_id,
            'department_id' => $booking->department_id,
            'start_datetime' => $booking->start_datetime,
            'end_datetime' => $booking->end_datetime,
            'purpose' => $booking->purpose,
            'passenger_count' => $booking->passenger_count,
        ], $booking);

        // Additional approval-specific checks
        if ($validation['valid']) {
            // Check if vehicle is still serviceable
            $vehicle = Vehicle::find($booking->vehicle_id);
            if (!$vehicle || $vehicle->asset_condition !== Vehicle::CONDITION_SERVICEABLE) {
                $validation['errors']['vehicle_id'][] = 'Vehicle is no longer serviceable';
                $validation['valid'] = false;
            }

            // Check if driver is still available and active
            if ($booking->driver_id) {
                $driver = Driver::find($booking->driver_id);
                if (!$driver || !$driver->is_active) {
                    $validation['errors']['driver_id'][] = 'Driver is no longer active';
                    $validation['valid'] = false;
                }
            }

            // Check pool policies haven't changed
            if ($booking->pool_id) {
                $pool = Pool::find($booking->pool_id);
                if ($pool && !$pool->canAcceptBooking($booking)) {
                    $validation['errors']['pool_id'][] = 'Pool policies have changed and no longer accept this booking';
                    $validation['valid'] = false;
                }
            }
        }

        return $validation;
    }

    /**
     * Check if user can approve a booking.
     */
    private function canApproveBooking(User $approver, VehicleBooking $booking): bool
    {
        // Transport officers can approve any booking
        if ($approver->hasRole(['transport_officer', 'admin'])) {
            return true;
        }

        // Users cannot approve their own bookings
        if ($booking->user_id === $approver->id) {
            return false;
        }

        // Check if approver has been assigned to approve this booking
        return VehicleBookingApproval::where('vehicle_booking_id', $booking->id)
            ->where('approver_id', $approver->id)
            ->where('status', VehicleBookingApproval::STATUS_PENDING)
            ->exists();
    }

    /**
     * Reserve time slots for approved booking.
     */
    private function reserveTimeSlots(VehicleBooking $booking): void
    {
        // Find overlapping time slots and mark them as reserved
        $slots = VehicleBookingSlot::where('vehicle_id', $booking->vehicle_id)
            ->where('date', '>=', $booking->start_datetime->toDateString())
            ->where('date', '<=', $booking->end_datetime->toDateString())
            ->where(function ($query) use ($booking) {
                $query->where(function ($q) use ($booking) {
                    $q->where('start_time', '<=', $booking->start_datetime)
                      ->where('end_time', '>', $booking->start_datetime);
                })->orWhere(function ($q) use ($booking) {
                    $q->where('start_time', '<', $booking->end_datetime)
                      ->where('end_time', '>=', $booking->end_datetime);
                })->orWhere(function ($q) use ($booking) {
                    $q->where('start_time', '>=', $booking->start_datetime)
                      ->where('end_time', '<=', $booking->end_datetime);
                });
            })
            ->get();

        foreach ($slots as $slot) {
            if ($slot->slot_type === VehicleBookingSlot::TYPE_AVAILABLE) {
                $slot->update(['slot_type' => VehicleBookingSlot::TYPE_RESERVED]);
            }
        }
    }

    /**
     * Ensure time slots exist for a booking.
     */
    private function ensureTimeSlots(VehicleBooking $booking): void
    {
        $startDate = $booking->start_datetime->toDateString();
        $endDate = $booking->end_datetime->toDateString();

        $currentDate = Carbon::parse($startDate);

        while ($currentDate <= Carbon::parse($endDate)) {
            // Generate time slots for this date if they don't exist
            $existingSlots = VehicleBookingSlot::where('vehicle_id', $booking->vehicle_id)
                ->where('date', $currentDate->toDateString())
                ->count();

            if ($existingSlots === 0) {
                $this->generateTimeSlotsForDate($booking->vehicle_id, $currentDate->toDateString());
            }

            $currentDate->addDay();
        }
    }

    /**
     * Update time slots when booking is modified.
     */
    private function updateTimeSlots(VehicleBooking $booking): void
    {
        // Release previously reserved slots
        VehicleBookingSlot::where('vehicle_id', $booking->vehicle_id)
            ->where('slot_type', VehicleBookingSlot::TYPE_RESERVED)
            ->where('date', '>=', $booking->start_datetime->toDateString())
            ->where('date', '<=', $booking->end_datetime->toDateString())
            ->update(['slot_type' => VehicleBookingSlot::TYPE_AVAILABLE]);

        // Reserve new time slots if booking is approved
        if ($booking->status === VehicleBooking::STATUS_APPROVED) {
            $this->reserveTimeSlots($booking);
        }
    }

    /**
     * Generate time slots for a specific date.
     */
    private function generateTimeSlotsForDate(int $vehicleId, string $date): void
    {
        $vehicle = Vehicle::find($vehicleId);

        // Generate slots from 6 AM to 10 PM, 1-hour intervals
        $startHour = 6;
        $endHour = 22;
        $interval = 60; // minutes

        for ($hour = $startHour; $hour < $endHour; $hour++) {
            for ($minute = 0; $minute < 60; $minute += $interval) {
                $startTime = Carbon::createFromFormat('Y-m-d H:i', "{$date} {$hour}:{$minute}:00");
                $endTime = $startTime->copy()->addMinutes($interval);

                VehicleBookingSlot::create([
                    'vehicle_id' => $vehicleId,
                    'pool_id' => $vehicle->pool_id,
                    'date' => $date,
                    'start_time' => $startTime,
                    'end_time' => $endTime,
                    'slot_type' => VehicleBookingSlot::TYPE_AVAILABLE,
                    'status' => VehicleBookingSlot::STATUS_ACTIVE,
                    'capacity' => 1, // Default capacity
                    'available_capacity' => 1,
                    'is_recurring' => false,
                    'created_by' => auth()->id(),
                ]);
            }
        }
    }
}
