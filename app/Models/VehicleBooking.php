<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class VehicleBooking extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'booking_number',
        'user_id',
        'vehicle_id',
        'pool_id',
        'driver_id',
        'department_id',
        'start_datetime',
        'end_datetime',
        'purpose',
        'destination',
        'passenger_count',
        'special_requirements',
        'pickup_location',
        'dropoff_location',
        'estimated_mileage',
        'fuel_card_required',
        'status',
        'priority_level',
        'booking_type',
        'recurring_pattern',
        'parent_booking_id',
        'approved_by',
        'approved_at',
        'rejected_by',
        'rejected_at',
        'rejection_reason',
        'cancelled_by',
        'cancelled_at',
        'cancellation_reason',
        'dispatched_at',
        'returned_at',
        'actual_mileage',
        'fuel_consumed',
        'trip_notes',
        'inspection_status',
        'damage_reported',
        'incident_report',
        'metadata',
    ];

    protected $casts = [
        'start_datetime' => 'datetime',
        'end_datetime' => 'datetime',
        'approved_at' => 'datetime',
        'rejected_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'dispatched_at' => 'datetime',
        'returned_at' => 'datetime',
        'estimated_mileage' => 'decimal:2',
        'actual_mileage' => 'decimal:2',
        'fuel_consumed' => 'decimal:2',
        'passenger_count' => 'integer',
        'fuel_card_required' => 'boolean',
        'recurring_pattern' => 'array',
        'special_requirements' => 'array',
        'damage_reported' => 'boolean',
        'metadata' => 'array',
    ];

    // Status constants
    const STATUS_PENDING = 'pending';
    const STATUS_APPROVED = 'approved';
    const STATUS_REJECTED = 'rejected';
    const STATUS_CANCELLED = 'cancelled';
    const STATUS_DISPATCHED = 'dispatched';
    const STATUS_IN_PROGRESS = 'in_progress';
    const STATUS_COMPLETED = 'completed';
    const STATUS_OVERDUE = 'overdue';

    const STATUSES = [
        self::STATUS_PENDING => 'Pending Approval',
        self::STATUS_APPROVED => 'Approved',
        self::STATUS_REJECTED => 'Rejected',
        self::STATUS_CANCELLED => 'Cancelled',
        self::STATUS_DISPATCHED => 'Dispatched',
        self::STATUS_IN_PROGRESS => 'In Progress',
        self::STATUS_COMPLETED => 'Completed',
        self::STATUS_OVERDUE => 'Overdue',
    ];

    // Priority levels
    const PRIORITY_LOW = 'low';
    const PRIORITY_MEDIUM = 'medium';
    const PRIORITY_HIGH = 'high';
    const PRIORITY_URGENT = 'urgent';

    const PRIORITIES = [
        self::PRIORITY_LOW => 'Low',
        self::PRIORITY_MEDIUM => 'Medium',
        self::PRIORITY_HIGH => 'High',
        self::PRIORITY_URGENT => 'Urgent',
    ];

    // Booking types
    const TYPE_SINGLE = 'single';
    const TYPE_RECURRING = 'recurring';
    const TYPE_EMERGENCY = 'emergency';
    const TYPE_MAINTENANCE = 'maintenance';

    const TYPES = [
        self::TYPE_SINGLE => 'Single Trip',
        self::TYPE_RECURRING => 'Recurring',
        self::TYPE_EMERGENCY => 'Emergency',
        self::TYPE_MAINTENANCE => 'Maintenance',
    ];

    // Inspection status
    const INSPECTION_PENDING = 'pending';
    const INSPECTION_PASSED = 'passed';
    const INSPECTION_FAILED = 'failed';
    const INSPECTION_NOT_REQUIRED = 'not_required';

    const INSPECTION_STATUSES = [
        self::INSPECTION_PENDING => 'Pending',
        self::INSPECTION_PASSED => 'Passed',
        self::INSPECTION_FAILED => 'Failed',
        self::INSPECTION_NOT_REQUIRED => 'Not Required',
    ];

    protected static function booted()
    {
        static::creating(function ($booking) {
            if (!$booking->booking_number) {
                $booking->booking_number = self::generateBookingNumber();
            }
        });
    }

    // Relationships
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function pool(): BelongsTo
    {
        return $this->belongsTo(Pool::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function rejector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rejected_by');
    }

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(VehicleBookingApproval::class);
    }

    public function currentApproval(): HasOne
    {
        return $this->hasOne(VehicleBookingApproval::class)->latest();
    }

    public function recurringBookings(): HasMany
    {
        return $this->hasMany(VehicleBooking::class, 'parent_booking_id');
    }

    public function parentBooking(): BelongsTo
    {
        return $this->belongsTo(VehicleBooking::class, 'parent_booking_id');
    }

    public function conflicts(): HasMany
    {
        return $this->hasMany(VehicleBookingConflict::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(VehicleBookingLog::class);
    }

    // Helper methods
    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    public function isRejected(): bool
    {
        return $this->status === self::STATUS_REJECTED;
    }

    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    public function isActive(): bool
    {
        return in_array($this->status, [self::STATUS_APPROVED, self::STATUS_DISPATCHED, self::STATUS_IN_PROGRESS]);
    }

    public function isOverdue(): bool
    {
        return $this->status !== self::STATUS_COMPLETED &&
               $this->status !== self::STATUS_CANCELLED &&
               $this->end_datetime->isPast();
    }

    public function canBeCancelled(): bool
    {
        return in_array($this->status, [self::STATUS_PENDING, self::STATUS_APPROVED]);
    }

    public function canBeModified(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function requiresApproval(): bool
    {
        return !in_array($this->booking_type, [self::TYPE_EMERGENCY]);
    }

    public function getDurationInHours(): float
    {
        return $this->start_datetime->diffInHours($this->end_datetime);
    }

    public function conflictsWith(VehicleBooking $other): bool
    {
        // Check for time overlap with same vehicle
        if ($this->vehicle_id !== $other->vehicle_id) {
            return false;
        }

        return $this->start_datetime->lt($other->end_datetime) &&
               $this->end_datetime->gt($other->start_datetime);
    }

    public static function generateBookingNumber(): string
    {
        $prefix = 'VBK';
        $date = date('Ymd');
        $random = strtoupper(substr(md5(uniqid()), 0, 4));

        return $prefix . $date . $random;
    }

    // Scopes
    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeApproved($query)
    {
        return $query->where('status', self::STATUS_APPROVED);
    }

    public function scopeActive($query)
    {
        return $query->whereIn('status', [self::STATUS_APPROVED, self::STATUS_DISPATCHED, self::STATUS_IN_PROGRESS]);
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', self::STATUS_COMPLETED);
    }

    public function scopeByVehicle($query, $vehicleId)
    {
        return $query->where('vehicle_id', $vehicleId);
    }

    public function scopeByPool($query, $poolId)
    {
        return $query->where('pool_id', $poolId);
    }

    public function scopeByUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopeByDepartment($query, $departmentId)
    {
        return $query->where('department_id', $departmentId);
    }

    public function scopeUpcoming($query)
    {
        return $query->where('start_datetime', '>', now());
    }

    public function scopeCurrent($query)
    {
        return $query->where('start_datetime', '<=', now())
                    ->where('end_datetime', '>=', now());
    }

    public function scopeOverlapping($query, $start, $end, $vehicleId = null, $excludeId = null)
    {
        $query = $query->where(function ($q) use ($start, $end) {
            $q->where(function ($q2) use ($start, $end) {
                $q2->where('start_datetime', '<=', $start)
                   ->where('end_datetime', '>', $start);
            })->orWhere(function ($q2) use ($start, $end) {
                $q2->where('start_datetime', '<', $end)
                   ->where('end_datetime', '>=', $end);
            })->orWhere(function ($q2) use ($start, $end) {
                $q2->where('start_datetime', '>=', $start)
                   ->where('end_datetime', '<=', $end);
            });
        });

        if ($vehicleId) {
            $query->where('vehicle_id', $vehicleId);
        }

        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }

        return $query->whereIn('status', [self::STATUS_PENDING, self::STATUS_APPROVED]);
    }
}
