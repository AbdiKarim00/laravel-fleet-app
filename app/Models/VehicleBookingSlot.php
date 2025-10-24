<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VehicleBookingSlot extends Model
{
    use HasFactory;

    protected $fillable = [
        'vehicle_id',
        'pool_id',
        'date',
        'start_time',
        'end_time',
        'slot_type',
        'status',
        'capacity',
        'available_capacity',
        'is_recurring',
        'recurring_pattern',
        'created_by',
        'notes',
        'metadata',
    ];

    protected $casts = [
        'date' => 'date',
        'start_time' => 'datetime',
        'end_time' => 'datetime',
        'is_recurring' => 'boolean',
        'recurring_pattern' => 'array',
        'metadata' => 'array',
        'capacity' => 'integer',
        'available_capacity' => 'integer',
    ];

    // Slot types
    const TYPE_AVAILABLE = 'available';
    const TYPE_BLOCKED = 'blocked';
    const TYPE_MAINTENANCE = 'maintenance';
    const TYPE_RESERVED = 'reserved';
    const TYPE_EMERGENCY = 'emergency';

    const TYPES = [
        self::TYPE_AVAILABLE => 'Available',
        self::TYPE_BLOCKED => 'Blocked',
        self::TYPE_MAINTENANCE => 'Maintenance',
        self::TYPE_RESERVED => 'Reserved',
        self::TYPE_EMERGENCY => 'Emergency',
    ];

    // Status constants
    const STATUS_ACTIVE = 'active';
    const STATUS_INACTIVE = 'inactive';
    const STATUS_CANCELLED = 'cancelled';

    const STATUSES = [
        self::STATUS_ACTIVE => 'Active',
        self::STATUS_INACTIVE => 'Inactive',
        self::STATUS_CANCELLED => 'Cancelled',
    ];

    // Relationships
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function pool(): BelongsTo
    {
        return $this->belongsTo(Pool::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(VehicleBooking::class, 'slot_id');
    }

    public function recurringSlots(): HasMany
    {
        return $this->hasMany(VehicleBookingSlot::class, 'parent_slot_id');
    }

    public function parentSlot(): BelongsTo
    {
        return $this->belongsTo(VehicleBookingSlot::class, 'parent_slot_id');
    }

    // Helper methods
    public function isAvailable(): bool
    {
        return $this->slot_type === self::TYPE_AVAILABLE &&
               $this->status === self::STATUS_ACTIVE &&
               $this->available_capacity > 0;
    }

    public function isFullyBooked(): bool
    {
        return $this->available_capacity <= 0;
    }

    public function canAccommodate(int $passengerCount): bool
    {
        return $this->available_capacity >= $passengerCount;
    }

    public function getDurationInMinutes(): int
    {
        return $this->start_time->diffInMinutes($this->end_time);
    }

    public function overlapsWith(VehicleBookingSlot $other): bool
    {
        if ($this->vehicle_id !== $other->vehicle_id) {
            return false;
        }

        return $this->start_time->lt($other->end_time) &&
               $this->end_time->gt($other->start_time);
    }

    public function reserveCapacity(int $count): bool
    {
        if (!$this->canAccommodate($count)) {
            return false;
        }

        $this->available_capacity -= $count;
        return $this->save();
    }

    public function releaseCapacity(int $count): bool
    {
        $this->available_capacity += $count;

        // Don't exceed original capacity
        if ($this->available_capacity > $this->capacity) {
            $this->available_capacity = $this->capacity;
        }

        return $this->save();
    }

    public function markAsBooked(): bool
    {
        if ($this->slot_type !== self::TYPE_AVAILABLE) {
            return false;
        }

        $this->slot_type = self::TYPE_RESERVED;
        return $this->save();
    }

    public function markAsAvailable(): bool
    {
        if ($this->slot_type === self::TYPE_AVAILABLE) {
            return true;
        }

        $this->slot_type = self::TYPE_AVAILABLE;
        return $this->save();
    }

    // Scopes
    public function scopeAvailable($query)
    {
        return $query->where('slot_type', self::TYPE_AVAILABLE)
                    ->where('status', self::STATUS_ACTIVE)
                    ->where('available_capacity', '>', 0);
    }

    public function scopeBooked($query)
    {
        return $query->where('slot_type', self::TYPE_RESERVED);
    }

    public function scopeBlocked($query)
    {
        return $query->where('slot_type', self::TYPE_BLOCKED);
    }

    public function scopeByVehicle($query, $vehicleId)
    {
        return $query->where('vehicle_id', $vehicleId);
    }

    public function scopeByPool($query, $poolId)
    {
        return $query->where('pool_id', $poolId);
    }

    public function scopeByDate($query, $date)
    {
        return $query->where('date', $date);
    }

    public function scopeByDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('date', [$startDate, $endDate]);
    }

    public function scopeCurrent($query)
    {
        return $query->where('date', today())
                    ->where('start_time', '<=', now())
                    ->where('end_time', '>=', now());
    }

    public function scopeUpcoming($query, $days = 7)
    {
        return $query->where('date', '>=', today())
                    ->where('date', '<=', today()->addDays($days));
    }

    public function scopeRecurring($query)
    {
        return $query->where('is_recurring', true);
    }

    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    public static function generateSlotsForVehicle(
        int $vehicleId,
        string $date,
        string $startTime,
        string $endTime,
        int $capacity = 1,
        int $intervalMinutes = 60
    ): array {
        $slots = [];
        $current = strtotime($date . ' ' . $startTime);
        $end = strtotime($date . ' ' . $endTime);

        while ($current < $end) {
            $slotEnd = min($current + ($intervalMinutes * 60), $end);

            $slots[] = [
                'vehicle_id' => $vehicleId,
                'date' => $date,
                'start_time' => date('Y-m-d H:i:s', $current),
                'end_time' => date('Y-m-d H:i:s', $slotEnd),
                'slot_type' => self::TYPE_AVAILABLE,
                'status' => self::STATUS_ACTIVE,
                'capacity' => $capacity,
                'available_capacity' => $capacity,
                'is_recurring' => false,
            ];

            $current = $slotEnd;
        }

        return $slots;
    }
}
