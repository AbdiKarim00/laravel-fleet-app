<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Carbon\Carbon;

class Pool extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'location',
        'notes',
        'pool_type',
        'capacity',
        'allocation_strategy',
        'priority_level',
        'is_active',
        'configuration',
        // Booking-specific fields
        'booking_enabled',
        'max_booking_duration_hours',
        'min_booking_notice_hours',
        'max_advance_booking_days',
        'allow_recurring_bookings',
        'require_approval_for_bookings',
        'auto_approve_low_priority',
        'booking_quota_per_user',
        'booking_quota_per_department',
        'weekend_bookings_allowed',
        'holiday_bookings_allowed',
        'emergency_bookings_always_approved',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'configuration' => 'array',
        'priority_level' => 'integer',
        'capacity' => 'integer',
        'booking_enabled' => 'boolean',
        'max_booking_duration_hours' => 'integer',
        'min_booking_notice_hours' => 'integer',
        'max_advance_booking_days' => 'integer',
        'allow_recurring_bookings' => 'boolean',
        'require_approval_for_bookings' => 'boolean',
        'auto_approve_low_priority' => 'boolean',
        'booking_quota_per_user' => 'integer',
        'booking_quota_per_department' => 'integer',
        'weekend_bookings_allowed' => 'boolean',
        'holiday_bookings_allowed' => 'boolean',
        'emergency_bookings_always_approved' => 'boolean',
    ];

    const POOL_TYPES = [
        'general' => 'General Purpose',
        'executive' => 'Executive',
        'delivery' => 'Delivery',
        'maintenance' => 'Maintenance',
        'emergency' => 'Emergency',
    ];

    const ALLOCATION_STRATEGIES = [
        'first_available' => 'First Available',
        'closest_location' => 'Closest Location',
        'fuel_efficient' => 'Most Fuel Efficient',
        'newest_vehicle' => 'Newest Vehicle',
        'load_balancing' => 'Load Balancing',
    ];

    // Relationships
    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class);
    }

    public function alerts(): HasMany
    {
        return $this->hasMany(PoolAlert::class);
    }

    public function utilizationLogs(): HasMany
    {
        return $this->hasMany(PoolUtilizationLog::class);
    }

    // Booking relationships
    public function bookings(): HasMany
    {
        return $this->hasMany(VehicleBooking::class);
    }

    public function bookingSlots(): HasMany
    {
        return $this->hasMany(VehicleBookingSlot::class);
    }

    public function activeBookings(): HasMany
    {
        return $this->hasMany(VehicleBooking::class)
                    ->whereIn('status', ['approved', 'dispatched', 'in_progress']);
    }

    // Accessors
    public function getVehicleCountAttribute(): int
    {
        return $this->vehicles()->count();
    }

    public function getAvailableVehiclesCountAttribute(): int
    {
        return $this->vehicles()->unassigned()->count();
    }

    public function getAssignedVehiclesCountAttribute(): int
    {
        return $this->vehicles()->assigned()->count();
    }

    public function getServiceableVehiclesCountAttribute(): int
    {
        return $this->vehicles()->serviceable()->count();
    }

    public function getUtilizationRateAttribute(): float
    {
        $totalVehicles = $this->getVehicleCountAttribute();

        if ($totalVehicles === 0) {
            return 0;
        }

        return ($this->getAssignedVehiclesCountAttribute() / $totalVehicles) * 100;
    }

    // Booking-specific accessors
    public function getActiveBookingCountAttribute(): int
    {
        return $this->activeBookings()->count();
    }

    public function getPendingBookingCountAttribute(): int
    {
        return $this->bookings()->where('status', VehicleBooking::STATUS_PENDING)->count();
    }

    public function getTotalBookingCountAttribute(): int
    {
        return $this->bookings()->count();
    }

    public function getBookingUtilizationRateAttribute(): float
    {
        $totalVehicles = $this->getVehicleCountAttribute();

        if ($totalVehicles === 0) {
            return 0;
        }

        return ($this->getActiveBookingCountAttribute() / $totalVehicles) * 100;
    }

    // Booking availability methods
    public function isBookingAvailable(): bool
    {
        return $this->booking_enabled && $this->is_active;
    }

    public function canAcceptBooking(VehicleBooking $booking): bool
    {
        if (!$this->isBookingAvailable()) {
            return false;
        }

        // Check if booking duration is within limits
        if ($this->max_booking_duration_hours) {
            $duration = $booking->getDurationInHours();
            if ($duration > $this->max_booking_duration_hours) {
                return false;
            }
        }

        // Check minimum notice period
        if ($this->min_booking_notice_hours) {
            $noticeHours = now()->diffInHours($booking->start_datetime);
            if ($noticeHours < $this->min_booking_notice_hours) {
                return false;
            }
        }

        // Check maximum advance booking
        if ($this->max_advance_booking_days) {
            $advanceDays = $booking->start_datetime->diffInDays(now());
            if ($advanceDays > $this->max_advance_booking_days) {
                return false;
            }
        }

        // Check weekend/holiday restrictions
        if (!$this->weekend_bookings_allowed && $booking->start_datetime->isWeekend()) {
            return false;
        }

        return true;
    }

    public function getAvailableVehiclesForPeriod(Carbon $start, Carbon $end): array
    {
        return $this->vehicles()
                    ->serviceable()
                    ->whereDoesntHave('bookings', function ($query) use ($start, $end) {
                        $query->overlapping($start, $end);
                    })
                    ->get()
                    ->toArray();
    }

    public function getBookingConflicts(Carbon $start, Carbon $end): array
    {
        return $this->bookings()
                    ->where(function ($query) use ($start, $end) {
                        $query->where(function ($q) use ($start, $end) {
                            $q->where('start_datetime', '<=', $start)
                              ->where('end_datetime', '>', $start);
                        })->orWhere(function ($q) use ($start, $end) {
                            $q->where('start_datetime', '<', $end)
                              ->where('end_datetime', '>=', $end);
                        })->orWhere(function ($q) use ($start, $end) {
                            $q->where('start_datetime', '>=', $start)
                              ->where('end_datetime', '<=', $end);
                        });
                    })
                    ->whereIn('status', ['pending', 'approved'])
                    ->with(['vehicle', 'user'])
                    ->get()
                    ->toArray();
    }

    public function getBookingStats(): array
    {
        $totalBookings = $this->getTotalBookingCountAttribute();
        $pendingBookings = $this->getPendingBookingCountAttribute();
        $activeBookings = $this->getActiveBookingCountAttribute();

        return [
            'total_bookings' => $totalBookings,
            'pending_bookings' => $pendingBookings,
            'active_bookings' => $activeBookings,
            'completed_bookings' => $totalBookings - $pendingBookings - $activeBookings,
            'booking_utilization_rate' => $this->getBookingUtilizationRateAttribute(),
            'average_booking_duration' => $this->calculateAverageBookingDuration(),
        ];
    }

    public function calculateAverageBookingDuration(): float
    {
        $completedBookings = $this->bookings()
                                  ->where('status', VehicleBooking::STATUS_COMPLETED)
                                  ->get();

        if ($completedBookings->isEmpty()) {
            return 0;
        }

        $totalDuration = $completedBookings->sum(function ($booking) {
            return $booking->getDurationInHours();
        });

        return round($totalDuration / $completedBookings->count(), 2);
    }

    // Scopes
    public function scopeWithVehicles($query)
    {
        return $query->has('vehicles');
    }

    public function scopeByLocation($query, string $location)
    {
        return $query->where('location', $location);
    }

    public function scopeBookingEnabled($query)
    {
        return $query->where('booking_enabled', true)->where('is_active', true);
    }

    public function scopeWithActiveBookings($query)
    {
        return $query->has('activeBookings');
    }
}
