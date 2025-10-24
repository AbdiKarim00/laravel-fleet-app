<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class DriverDuty extends Model
{
    use HasFactory;

    // Duty Status Constants
    public const STATUS_SCHEDULED = 'scheduled';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_OVERDUE = 'overdue';
    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [
        self::STATUS_SCHEDULED => 'Scheduled',
        self::STATUS_ACTIVE => 'Active',
        self::STATUS_COMPLETED => 'Completed',
        self::STATUS_OVERDUE => 'Overdue',
        self::STATUS_CANCELLED => 'Cancelled',
    ];

    // Duty Type Constants
    public const TYPE_FIELD_DUTY = 'field_duty';
    public const TYPE_OFFICE_DUTY = 'office_duty';
    public const TYPE_TRANSPORT_DUTY = 'transport_duty';
    public const TYPE_SPECIAL_DUTY = 'special_duty';
    public const TYPE_EMERGENCY_DUTY = 'emergency_duty';

    public const TYPES = [
        self::TYPE_FIELD_DUTY => 'Field Duty',
        self::TYPE_OFFICE_DUTY => 'Office Duty',
        self::TYPE_TRANSPORT_DUTY => 'Transport Duty',
        self::TYPE_SPECIAL_DUTY => 'Special Duty',
        self::TYPE_EMERGENCY_DUTY => 'Emergency Duty',
    ];

    protected $fillable = [
        'driver_id',
        'vehicle_assignment_id',
        'duty_type',
        'status',
        'scheduled_start_time',
        'scheduled_end_time',
        'actual_start_time',
        'actual_end_time',
        'expected_return_time',
        'location',
        'destination',
        'purpose',
        'instructions',
        'assigned_by',
        'checked_in_by',
        'checked_out_by',
        'notes',
        'overdue_flagged_at',
        'overdue_reason',
        'completion_notes',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_start_time' => 'datetime',
            'scheduled_end_time' => 'datetime',
            'actual_start_time' => 'datetime',
            'actual_end_time' => 'datetime',
            'expected_return_time' => 'datetime',
            'overdue_flagged_at' => 'datetime',
        ];
    }

    // Relationships
    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    public function vehicleAssignment(): BelongsTo
    {
        return $this->belongsTo(VehicleAssignment::class);
    }

    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function checkedInBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_in_by');
    }

    public function checkedOutBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_out_by');
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    public function scopeOverdue($query)
    {
        return $query->where('status', self::STATUS_OVERDUE)
                    ->orWhere(function($q) {
                        $q->where('status', self::STATUS_ACTIVE)
                          ->where('expected_return_time', '<', now());
                    });
    }

    public function scopeFieldDuty($query)
    {
        return $query->where('duty_type', self::TYPE_FIELD_DUTY);
    }

    public function scopeToday($query)
    {
        return $query->whereDate('scheduled_start_time', today());
    }

    public function scopeForDriver($query, int $driverId)
    {
        return $query->where('driver_id', $driverId);
    }

    // Business Logic Methods
    public function isOverdue(): bool
    {
        return $this->status === self::STATUS_OVERDUE || 
               ($this->status === self::STATUS_ACTIVE && 
                $this->expected_return_time && 
                $this->expected_return_time->isPast());
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function canCheckIn(): bool
    {
        return $this->status === self::STATUS_SCHEDULED && 
               $this->scheduled_start_time->isToday();
    }

    public function canCheckOut(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function checkIn(User $user): bool
    {
        if (!$this->canCheckIn()) {
            return false;
        }

        return $this->update([
            'status' => self::STATUS_ACTIVE,
            'actual_start_time' => now(),
            'checked_in_by' => $user->id,
        ]);
    }

    public function checkOut(User $user, ?string $notes = null): bool
    {
        if (!$this->canCheckOut()) {
            return false;
        }

        return $this->update([
            'status' => self::STATUS_COMPLETED,
            'actual_end_time' => now(),
            'checked_out_by' => $user->id,
            'completion_notes' => $notes,
        ]);
    }

    public function flagAsOverdue(?string $reason = null): bool
    {
        return $this->update([
            'status' => self::STATUS_OVERDUE,
            'overdue_flagged_at' => now(),
            'overdue_reason' => $reason ?? 'Driver has not returned by expected time',
        ]);
    }

    public function getOverdueHours(): int
    {
        if (!$this->isOverdue() || !$this->expected_return_time) {
            return 0;
        }

        return max(0, now()->diffInHours($this->expected_return_time));
    }

    public function getDurationHours(): ?int
    {
        if (!$this->actual_start_time) {
            return null;
        }

        $endTime = $this->actual_end_time ?? now();
        return $this->actual_start_time->diffInHours($endTime);
    }

    public function getStatusBadgeVariant(): string
    {
        return match($this->status) {
            self::STATUS_SCHEDULED => 'info',
            self::STATUS_ACTIVE => 'warning',
            self::STATUS_COMPLETED => 'success',
            self::STATUS_OVERDUE => 'error',
            self::STATUS_CANCELLED => 'neutral',
            default => 'neutral',
        };
    }

    public function getTypeBadgeVariant(): string
    {
        return match($this->duty_type) {
            self::TYPE_FIELD_DUTY => 'warning',
            self::TYPE_OFFICE_DUTY => 'info',
            self::TYPE_TRANSPORT_DUTY => 'success',
            self::TYPE_SPECIAL_DUTY => 'error',
            self::TYPE_EMERGENCY_DUTY => 'error',
            default => 'neutral',
        };
    }

    // Validation
    public function validateDuty(): array
    {
        $errors = [];

        if ($this->scheduled_end_time && $this->scheduled_start_time->gte($this->scheduled_end_time)) {
            $errors[] = 'End time must be after start time';
        }

        if ($this->expected_return_time && $this->scheduled_start_time->gte($this->expected_return_time)) {
            $errors[] = 'Expected return time must be after start time';
        }

        // Check for overlapping duties
        $overlapping = self::where('driver_id', $this->driver_id)
            ->where('id', '!=', $this->id)
            ->whereIn('status', [self::STATUS_SCHEDULED, self::STATUS_ACTIVE])
            ->where(function($query) {
                $query->whereBetween('scheduled_start_time', [$this->scheduled_start_time, $this->scheduled_end_time])
                      ->orWhereBetween('scheduled_end_time', [$this->scheduled_start_time, $this->scheduled_end_time])
                      ->orWhere(function($q) {
                          $q->where('scheduled_start_time', '<=', $this->scheduled_start_time)
                            ->where('scheduled_end_time', '>=', $this->scheduled_end_time);
                      });
            })
            ->exists();

        if ($overlapping) {
            $errors[] = 'Driver already has a duty scheduled during this time period';
        }

        return $errors;
    }
}