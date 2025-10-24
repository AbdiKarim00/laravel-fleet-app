<?php

namespace App\Services;

use App\Models\VehicleBooking;
use App\Models\Vehicle;
use App\Models\Pool;
use App\Models\Driver;
use App\Models\User;
use App\Models\Department;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class BookingValidator
{
    private array $errors = [];
    private array $warnings = [];

    /**
     * Validate a complete booking request.
     */
    public function validateBookingRequest(array $data, ?VehicleBooking $existingBooking = null): array
    {
        $this->errors = [];
        $this->warnings = [];

        // Basic field validation
        $this->validateBasicFields($data);

        if (!empty($this->errors)) {
            return ['valid' => false, 'errors' => $this->errors, 'warnings' => $this->warnings];
        }

        // Get related models
        $vehicle = Vehicle::find($data['vehicle_id']);
        $pool = isset($data['pool_id']) ? Pool::find($data['pool_id']) : $vehicle?->pool;
        $user = User::find($data['user_id'] ?? auth()->id());
        $driver = isset($data['driver_id']) ? Driver::find($data['driver_id']) : null;
        $department = isset($data['department_id']) ? Department::find($data['department_id']) : $user?->department;

        // Vehicle validation
        if ($vehicle) {
            $this->validateVehicle($vehicle, $data);
        }

        // Pool validation
        if ($pool) {
            $this->validatePool($pool, $data, $user, $department);
        }

        // User/Department validation
        if ($user) {
            $this->validateUser($user, $pool, $data);
        }

        // Driver validation
        if ($driver) {
            $this->validateDriver($driver, $data);
        }

        // Time-based validation
        $this->validateTimeConstraints($data, $pool);

        // Availability validation
        $this->validateAvailability($data, $vehicle, $driver, $existingBooking);

        // Quota validation
        if ($user && $pool) {
            $this->validateBookingQuotas($user, $pool, $data);
        }

        return [
            'valid' => empty($this->errors),
            'errors' => $this->errors,
            'warnings' => $this->warnings,
        ];
    }

    /**
     * Validate basic required fields.
     */
    private function validateBasicFields(array $data): void
    {
        $requiredFields = [
            'vehicle_id' => 'Vehicle selection is required',
            'start_datetime' => 'Start date and time is required',
            'end_datetime' => 'End date and time is required',
            'purpose' => 'Booking purpose is required',
        ];

        foreach ($requiredFields as $field => $message) {
            if (empty($data[$field])) {
                $this->addError($field, $message);
            }
        }

        // Validate datetime format and logic
        if (isset($data['start_datetime']) && isset($data['end_datetime'])) {
            try {
                $start = Carbon::parse($data['start_datetime']);
                $end = Carbon::parse($data['end_datetime']);

                if (!$start->isBefore($end)) {
                    $this->addError('end_datetime', 'End time must be after start time');
                }

                if ($start->isPast()) {
                    $this->addError('start_datetime', 'Start time cannot be in the past');
                }

                $minDuration = 15; // minutes
                if ($start->diffInMinutes($end) < $minDuration) {
                    $this->addError('end_datetime', "Booking duration must be at least {$minDuration} minutes");
                }

            } catch (\Exception $e) {
                $this->addError('start_datetime', 'Invalid date/time format');
            }
        }
    }

    /**
     * Validate vehicle constraints.
     */
    private function validateVehicle(Vehicle $vehicle, array $data): void
    {
        // Check if vehicle is serviceable
        if ($vehicle->asset_condition !== Vehicle::CONDITION_SERVICEABLE) {
            $this->addError('vehicle_id', 'Selected vehicle is not serviceable');
        }

        // Check passenger capacity
        if (isset($data['passenger_count'])) {
            $maxCapacity = 20; // Default max capacity
            if ($data['passenger_count'] > $maxCapacity) {
                $this->addError('passenger_count', "Passenger count cannot exceed {$maxCapacity}");
            }
        }

        // Check if vehicle requires specific license/certifications
        if ($vehicle->required_license_classes || $vehicle->required_certifications) {
            $user = User::find($data['user_id'] ?? auth()->id());
            if ($user) {
                $this->validateVehicleRequirements($vehicle, $user);
            }
        }
    }

    /**
     * Validate pool constraints and policies.
     */
    private function validatePool(Pool $pool, array $data, ?User $user, ?Department $department): void
    {
        // Check if pool allows booking
        if (!$pool->booking_enabled) {
            $this->addError('pool_id', 'This pool does not allow vehicle bookings');
        }

        // Check pool-specific time restrictions
        if (isset($data['start_datetime'])) {
            $startDateTime = Carbon::parse($data['start_datetime']);

            // Weekend restrictions
            if (!$pool->weekend_bookings_allowed && $startDateTime->isWeekend()) {
                $this->addError('start_datetime', 'This pool does not allow weekend bookings');
            }

            // Holiday restrictions (you can implement holiday checking here)
            // if (!$pool->holiday_bookings_allowed && $this->isHoliday($startDateTime)) {
            //     $this->addError('start_datetime', 'This pool does not allow holiday bookings');
            // }

            // Maximum booking duration
            if ($pool->max_booking_duration_hours) {
                $endDateTime = Carbon::parse($data['end_datetime']);
                $durationHours = $startDateTime->diffInHours($endDateTime);

                if ($durationHours > $pool->max_booking_duration_hours) {
                    $this->addError('end_datetime', "Booking duration cannot exceed {$pool->max_booking_duration_hours} hours for this pool");
                }
            }

            // Minimum notice period
            if ($pool->min_booking_notice_hours) {
                $noticeHours = now()->diffInHours($startDateTime);

                if ($noticeHours < $pool->min_booking_notice_hours) {
                    $this->addError('start_datetime', "This pool requires at least {$pool->min_booking_notice_hours} hours advance notice");
                }
            }

            // Maximum advance booking
            if ($pool->max_advance_booking_days) {
                $advanceDays = $startDateTime->diffInDays(now());

                if ($advanceDays > $pool->max_advance_booking_days) {
                    $this->addError('start_datetime', "Bookings cannot be made more than {$pool->max_advance_booking_days} days in advance for this pool");
                }
            }
        }
    }

    /**
     * Validate user permissions and restrictions.
     */
    private function validateUser(User $user, ?Pool $pool, array $data): void
    {
        // Check if user has permission to book vehicles
        if (!$user->hasPermissionTo('requests.create') && !$user->hasRole(['transport_officer', 'admin'])) {
            $this->addError('user_id', 'You do not have permission to create vehicle bookings');
        }

        // Check user-specific restrictions from pool access
        if ($pool) {
            $userAccess = $this->getUserPoolAccess($user, $pool);

            if ($userAccess && isset($userAccess['restrictions'])) {
                $restrictions = $userAccess['restrictions'];

                // Check user booking quota
                if (isset($restrictions['booking_quota_per_user'])) {
                    $currentBookings = $this->getUserCurrentBookings($user, $pool);
                    if ($currentBookings >= $restrictions['booking_quota_per_user']) {
                        $this->addError('user_id', "You have reached your maximum booking quota ({$restrictions['booking_quota_per_user']}) for this pool");
                    }
                }

                // Check specific time restrictions for this user
                if (isset($data['start_datetime']) && isset($restrictions['allowed_hours'])) {
                    $startHour = Carbon::parse($data['start_datetime'])->hour;
                    if (!in_array($startHour, $restrictions['allowed_hours'])) {
                        $this->addError('start_datetime', 'You are not allowed to book during this hour');
                    }
                }
            }
        }
    }

    /**
     * Validate driver availability and constraints.
     */
    private function validateDriver(Driver $driver, array $data): void
    {
        // Check if driver is active
        if (!$driver->is_active) {
            $this->addError('driver_id', 'Selected driver is not currently active');
        }

        // Check driver availability during requested time
        $startDateTime = Carbon::parse($data['start_datetime']);
        $endDateTime = Carbon::parse($data['end_datetime']);

        $conflictingBookings = VehicleBooking::where('driver_id', $driver->id)
            ->whereIn('status', [VehicleBooking::STATUS_PENDING, VehicleBooking::STATUS_APPROVED])
            ->where(function ($query) use ($startDateTime, $endDateTime) {
                $query->where(function ($q) use ($startDateTime, $endDateTime) {
                    $q->where('start_datetime', '<=', $startDateTime)
                      ->where('end_datetime', '>', $startDateTime);
                })->orWhere(function ($q) use ($startDateTime, $endDateTime) {
                    $q->where('start_datetime', '<', $endDateTime)
                      ->where('end_datetime', '>=', $endDateTime);
                })->orWhere(function ($q) use ($startDateTime, $endDateTime) {
                    $q->where('start_datetime', '>=', $startDateTime)
                      ->where('end_datetime', '<=', $endDateTime);
                });
            })
            ->count();

        if ($conflictingBookings > 0) {
            $this->addError('driver_id', 'Selected driver is not available during the requested time period');
        }

        // Check if driver has required certifications for the vehicle
        if (isset($data['vehicle_id'])) {
            $vehicle = Vehicle::find($data['vehicle_id']);
            if ($vehicle && ($vehicle->required_license_classes || $vehicle->required_certifications)) {
                $this->validateDriverCertifications($driver, $vehicle);
            }
        }
    }

    /**
     * Validate time-based constraints.
     */
    private function validateTimeConstraints(array $data, ?Pool $pool): void
    {
        $startDateTime = Carbon::parse($data['start_datetime']);
        $endDateTime = Carbon::parse($data['end_datetime']);

        // Check for reasonable booking duration (max 24 hours for regular bookings)
        $durationHours = $startDateTime->diffInHours($endDateTime);
        $maxDuration = $pool?->max_booking_duration_hours ?? 24;

        if ($durationHours > $maxDuration && ($data['booking_type'] ?? 'single') !== 'emergency') {
            $this->addError('end_datetime', "Booking duration cannot exceed {$maxDuration} hours");
        }

        // Check if booking spans multiple days (might need special approval)
        if ($startDateTime->diffInDays($endDateTime) > 1 && ($data['booking_type'] ?? 'single') !== 'emergency') {
            $this->addWarning('end_datetime', 'Multi-day bookings may require additional approval');
        }
    }

    /**
     * Validate vehicle and driver availability.
     */
    private function validateAvailability(array $data, ?Vehicle $vehicle, ?Driver $driver, ?VehicleBooking $existingBooking = null): void
    {
        $startDateTime = Carbon::parse($data['start_datetime']);
        $endDateTime = Carbon::parse($data['end_datetime']);

        // Check vehicle availability
        if ($vehicle) {
            $vehicleConflicts = VehicleBooking::where('vehicle_id', $vehicle->id)
                ->whereIn('status', [VehicleBooking::STATUS_PENDING, VehicleBooking::STATUS_APPROVED])
                ->where(function ($query) use ($startDateTime, $endDateTime) {
                    $query->where(function ($q) use ($startDateTime, $endDateTime) {
                        $q->where('start_datetime', '<=', $startDateTime)
                          ->where('end_datetime', '>', $startDateTime);
                    })->orWhere(function ($q) use ($startDateTime, $endDateTime) {
                        $q->where('start_datetime', '<', $endDateTime)
                          ->where('end_datetime', '>=', $endDateTime);
                    })->orWhere(function ($q) use ($startDateTime, $endDateTime) {
                        $q->where('start_datetime', '>=', $startDateTime)
                          ->where('end_datetime', '<=', $endDateTime);
                    });
                });

            if ($existingBooking) {
                $vehicleConflicts->where('id', '!=', $existingBooking->id);
            }

            if ($vehicleConflicts->exists()) {
                $this->addError('vehicle_id', 'Vehicle is not available during the requested time period');
            }
        }

        // Check if booking conflicts with maintenance schedules
        $this->validateMaintenanceConflicts($data['vehicle_id'], $startDateTime, $endDateTime);

        // Check if booking conflicts with existing trips
        $this->validateTripConflicts($data['vehicle_id'], $startDateTime, $endDateTime);
    }

    /**
     * Validate booking quotas for user/department.
     */
    private function validateBookingQuotas(User $user, Pool $pool, array $data): void
    {
        $currentMonth = now()->startOfMonth();
        $nextMonth = now()->endOfMonth();

        // Check user monthly quota
        $userQuota = $this->getUserBookingQuota($user, $pool);
        $userBookingsThisMonth = VehicleBooking::where('user_id', $user->id)
            ->where('pool_id', $pool->id)
            ->whereBetween('created_at', [$currentMonth, $nextMonth])
            ->whereIn('status', ['approved', 'dispatched', 'in_progress', 'completed'])
            ->count();

        if ($userBookingsThisMonth >= $userQuota) {
            $this->addError('user_id', "You have reached your monthly booking quota ({$userQuota}) for this pool");
        }

        // Check department quota if user belongs to a department
        if ($user->department_id) {
            $deptQuota = $this->getDepartmentBookingQuota($user->department, $pool);
            $deptBookingsThisMonth = VehicleBooking::where('department_id', $user->department_id)
                ->where('pool_id', $pool->id)
                ->whereBetween('created_at', [$currentMonth, $nextMonth])
                ->whereIn('status', ['approved', 'dispatched', 'in_progress', 'completed'])
                ->count();

            if ($deptBookingsThisMonth >= $deptQuota) {
                $this->addError('department_id', "Your department has reached its monthly booking quota ({$deptQuota}) for this pool");
            }
        }
    }

    /**
     * Validate vehicle requirements for user.
     */
    private function validateVehicleRequirements(Vehicle $vehicle, User $user): void
    {
        // Check if user has the required license classes
        if ($vehicle->required_license_classes) {
            // You'll need to implement license checking logic based on your driver model
            // For now, we'll add a placeholder
            $this->addWarning('vehicle_id', 'Please ensure you have the required license class for this vehicle');
        }

        // Check if user has required certifications
        if ($vehicle->required_certifications) {
            // You'll need to implement certification checking logic
            $this->addWarning('vehicle_id', 'Please ensure you have the required certifications for this vehicle');
        }
    }

    /**
     * Validate driver certifications for vehicle.
     */
    private function validateDriverCertifications(Driver $driver, Vehicle $vehicle): void
    {
        // Check if driver has required license classes
        if ($vehicle->required_license_classes) {
            // You'll need to implement license checking logic based on your driver model
            $this->addWarning('driver_id', 'Please ensure the driver has the required license class for this vehicle');
        }

        // Check if driver has required certifications
        if ($vehicle->required_certifications) {
            // You'll need to implement certification checking logic
            $this->addWarning('driver_id', 'Please ensure the driver has the required certifications for this vehicle');
        }
    }

    /**
     * Validate conflicts with maintenance schedules.
     */
    private function validateMaintenanceConflicts(int $vehicleId, Carbon $start, Carbon $end): void
    {
        // Check for scheduled maintenance during booking period
        $maintenanceConflicts = DB::table('maintenances')
            ->where('vehicle_id', $vehicleId)
            ->where('status', 'scheduled')
            ->where(function ($query) use ($start, $end) {
                $query->whereBetween('scheduled_date', [$start, $end]);
            })
            ->exists();

        if ($maintenanceConflicts) {
            $this->addError('vehicle_id', 'Vehicle has scheduled maintenance during the requested period');
        }
    }

    /**
     * Validate conflicts with existing trips.
     */
    private function validateTripConflicts(int $vehicleId, Carbon $start, Carbon $end): void
    {
        // Check for active trips during booking period
        $tripConflicts = DB::table('trips')
            ->where('vehicle_id', $vehicleId)
            ->whereIn('status', ['active', 'in_progress'])
            ->where(function ($query) use ($start, $end) {
                $query->where(function ($q) use ($start, $end) {
                    $q->where('start_datetime', '<=', $start)
                      ->where('end_datetime', '>', $start);
                })->orWhere(function ($q) use ($start, $end) {
                    $q->where('start_datetime', '<', $end)
                      ->where('end_datetime', '>=', $end);
                });
            })
            ->exists();

        if ($tripConflicts) {
            $this->addError('vehicle_id', 'Vehicle is currently assigned to an active trip');
        }
    }

    /**
     * Get user pool access configuration.
     */
    private function getUserPoolAccess(User $user, Pool $pool): ?array
    {
        $poolAccess = $user->pool_access ?? [];
        return $poolAccess[$pool->id] ?? null;
    }

    /**
     * Get user booking quota for a pool.
     */
    private function getUserBookingQuota(User $user, Pool $pool): int
    {
        $userAccess = $this->getUserPoolAccess($user, $pool);

        if ($userAccess && isset($userAccess['restrictions']['booking_quota_per_user'])) {
            return $userAccess['restrictions']['booking_quota_per_user'];
        }

        return $pool->booking_quota_per_user ?? 10;
    }

    /**
     * Get department booking quota for a pool.
     */
    private function getDepartmentBookingQuota(Department $department, Pool $pool): int
    {
        $deptAccess = $department->pool_access ?? [];

        if (isset($deptAccess[$pool->id]['restrictions']['booking_quota_per_department'])) {
            return $deptAccess[$pool->id]['restrictions']['booking_quota_per_department'];
        }

        return $pool->booking_quota_per_department ?? 50;
    }

    /**
     * Get user's current active bookings for a pool.
     */
    private function getUserCurrentBookings(User $user, Pool $pool): int
    {
        return VehicleBooking::where('user_id', $user->id)
            ->where('pool_id', $pool->id)
            ->whereIn('status', ['pending', 'approved', 'dispatched', 'in_progress'])
            ->count();
    }

    /**
     * Add validation error.
     */
    private function addError(string $field, string $message): void
    {
        $this->errors[$field][] = $message;
    }

    /**
     * Add validation warning.
     */
    private function addWarning(string $field, string $message): void
    {
        $this->warnings[$field][] = $message;
    }

    /**
     * Get all validation errors.
     */
    public function getErrors(): array
    {
        return $this->errors;
    }

    /**
     * Get all validation warnings.
     */
    public function getWarnings(): array
    {
        return $this->warnings;
    }

    /**
     * Check if validation passed.
     */
    public function isValid(): bool
    {
        return empty($this->errors);
    }

    /**
     * Get formatted validation result.
     */
    public function getValidationResult(): array
    {
        return [
            'valid' => $this->isValid(),
            'errors' => $this->errors,
            'warnings' => $this->warnings,
        ];
    }
}
