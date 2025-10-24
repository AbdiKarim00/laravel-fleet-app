<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class AssignmentAllocation extends Model
{
    use HasFactory;

    protected $fillable = [
        'assignment_id',
        'resource_type',
        'allocated_vehicle_id',
        'allocated_driver_id',
        'allocation_reason',
        'allocation_priority',
        'allocated_at',
        'allocated_by',
        'released_at',
        'released_reason',
        'utilization_score',
        'efficiency_rating',
    ];

    protected function casts(): array
    {
        return [
            'allocated_at' => 'datetime',
            'released_at' => 'datetime',
            'utilization_score' => 'decimal:2',
            'efficiency_rating' => 'decimal:2',
        ];
    }

    // Resource type constants
    public const RESOURCE_VEHICLE = 'vehicle';
    public const RESOURCE_DRIVER = 'driver';
    public const RESOURCE_BOTH = 'both';

    public const RESOURCE_TYPES = [
        self::RESOURCE_VEHICLE => 'Vehicle Only',
        self::RESOURCE_DRIVER => 'Driver Only',
        self::RESOURCE_BOTH => 'Vehicle & Driver',
    ];

    // Allocation priority constants
    public const PRIORITY_AUTOMATIC = 'automatic';
    public const PRIORITY_MANUAL = 'manual';
    public const PRIORITY_OVERRIDE = 'override';
    public const PRIORITY_EMERGENCY = 'emergency';

    public const PRIORITIES = [
        self::PRIORITY_AUTOMATIC => 'Automatic',
        self::PRIORITY_MANUAL => 'Manual',
        self::PRIORITY_OVERRIDE => 'Override',
        self::PRIORITY_EMERGENCY => 'Emergency',
    ];

    // Relationships
    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }

    public function allocatedVehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class, 'allocated_vehicle_id');
    }

    public function allocatedDriver(): BelongsTo
    {
        return $this->belongsTo(Driver::class, 'allocated_driver_id');
    }

    public function allocatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'allocated_by');
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->whereNull('released_at');
    }

    public function scopeReleased($query)
    {
        return $query->whereNotNull('released_at');
    }

    public function scopeByResourceType($query, string $type)
    {
        return $query->where('resource_type', $type);
    }

    public function scopeByPriority($query, string $priority)
    {
        return $query->where('allocation_priority', $priority);
    }

    // Accessors
    public function getResourceTypeLabelAttribute(): string
    {
        return self::RESOURCE_TYPES[$this->resource_type] ?? 'Unknown';
    }

    public function getPriorityLabelAttribute(): string
    {
        return self::PRIORITIES[$this->allocation_priority] ?? 'Unknown';
    }

    public function getAllocationDurationAttribute(): ?int
    {
        if (!$this->allocated_at) {
            return null;
        }

        $endDate = $this->released_at ?? now();
        return $this->allocated_at->diffInHours($endDate);
    }

    // Helper methods
    public function isActive(): bool
    {
        return is_null($this->released_at);
    }

    public function isReleased(): bool
    {
        return !is_null($this->released_at);
    }

    public function hasVehicle(): bool
    {
        return !is_null($this->allocated_vehicle_id);
    }

    public function hasDriver(): bool
    {
        return !is_null($this->allocated_driver_id);
    }

    public function isHighPerformance(): bool
    {
        return $this->efficiency_rating >= 80;
    }

    public function release(?string $reason = null): void
    {
        $this->update([
            'released_at' => now(),
            'released_reason' => $reason,
        ]);
    }
}
