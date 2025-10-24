<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VehicleRequest extends Request
{
    // Vehicle request specific constants
    public const VEHICLE_TYPE_ANY = 'any';
    public const VEHICLE_TYPE_SEDAN = 'sedan';
    public const VEHICLE_TYPE_SUV = 'suv';
    public const VEHICLE_TYPE_TRUCK = 'truck';
    public const VEHICLE_TYPE_VAN = 'van';
    public const VEHICLE_TYPE_MOTORCYCLE = 'motorcycle';

    public const VEHICLE_TYPES = [
        self::VEHICLE_TYPE_ANY => 'Any Vehicle',
        self::VEHICLE_TYPE_SEDAN => 'Sedan',
        self::VEHICLE_TYPE_SUV => 'SUV',
        self::VEHICLE_TYPE_TRUCK => 'Truck',
        self::VEHICLE_TYPE_VAN => 'Van',
        self::VEHICLE_TYPE_MOTORCYCLE => 'Motorcycle',
    ];

    public const PURPOSE_OFFICIAL = 'official';
    public const PURPOSE_TRANSPORT = 'transport';
    public const PURPOSE_DELIVERY = 'delivery';
    public const PURPOSE_MAINTENANCE = 'maintenance';
    public const PURPOSE_EMERGENCY = 'emergency';
    public const PURPOSE_TRAINING = 'training';

    public const PURPOSES = [
        self::PURPOSE_OFFICIAL => 'Official Business',
        self::PURPOSE_TRANSPORT => 'Staff Transport',
        self::PURPOSE_DELIVERY => 'Delivery/Pickup',
        self::PURPOSE_MAINTENANCE => 'Maintenance Work',
        self::PURPOSE_EMERGENCY => 'Emergency Response',
        self::PURPOSE_TRAINING => 'Training/Education',
    ];

    protected static function booted()
    {
        static::creating(function ($model) {
            $model->type = self::TYPE_VEHICLE_REQUEST;
        });
    }

    // Relationships
    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class, 'driver_id');
    }

    public function assignedVehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class, 'assigned_vehicle_id');
    }

    public function pool(): BelongsTo
    {
        return $this->belongsTo(Pool::class, 'preferred_pool_id');
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(RequestApproval::class, 'request_id');
    }

    // Accessors for payload data
    public function getStartDateAttribute()
    {
        return $this->payload['start_date'] ?? null;
    }

    public function getEndDateAttribute()
    {
        return $this->payload['end_date'] ?? null;
    }

    public function getStartTimeAttribute()
    {
        return $this->payload['start_time'] ?? null;
    }

    public function getEndTimeAttribute()
    {
        return $this->payload['end_time'] ?? null;
    }

    public function getDestinationAttribute()
    {
        return $this->payload['destination'] ?? null;
    }

    public function getPurposeAttribute()
    {
        return $this->payload['purpose'] ?? null;
    }

    public function getVehicleTypeAttribute()
    {
        return $this->payload['vehicle_type'] ?? self::VEHICLE_TYPE_ANY;
    }

    public function getPassengerCountAttribute()
    {
        return $this->payload['passenger_count'] ?? 1;
    }

    public function getSpecialRequirementsAttribute()
    {
        return $this->payload['special_requirements'] ?? [];
    }

    public function getDriverIdAttribute()
    {
        return $this->payload['driver_id'] ?? null;
    }

    public function getAssignedVehicleIdAttribute()
    {
        return $this->payload['assigned_vehicle_id'] ?? null;
    }

    public function getPreferredPoolIdAttribute()
    {
        return $this->payload['preferred_pool_id'] ?? null;
    }

    public function getReturnLocationAttribute()
    {
        return $this->payload['return_location'] ?? null;
    }

    public function getEstimatedDistanceAttribute()
    {
        return $this->payload['estimated_distance'] ?? null;
    }

    public function getApprovalNotesAttribute()
    {
        return $this->payload['approval_notes'] ?? [];
    }

    // Mutators for payload data
    public function setVehicleRequestData(array $data): void
    {
        $this->payload = array_merge($this->payload ?? [], $data);
    }

    // Business logic methods
    public function getDurationInHours(): float
    {
        if (!$this->start_date || !$this->end_date) {
            return 0;
        }

        $start = \Carbon\Carbon::parse($this->start_date . ' ' . ($this->start_time ?? '00:00'));
        $end = \Carbon\Carbon::parse($this->end_date . ' ' . ($this->end_time ?? '23:59'));

        return $start->diffInHours($end);
    }

    public function isMultiDay(): bool
    {
        if (!$this->start_date || !$this->end_date) {
            return false;
        }

        return $this->start_date !== $this->end_date;
    }

    public function hasConflicts(): bool
    {
        if (!$this->assigned_vehicle_id || !$this->start_date || !$this->end_date) {
            return false;
        }

        return static::where('id', '!=', $this->id)
            ->where('assigned_vehicle_id', $this->assigned_vehicle_id)
            ->where('status', '!=', self::STATUS_REJECTED)
            ->where('status', '!=', self::STATUS_CANCELLED)
            ->where(function ($query) {
                $query->whereBetween('payload->start_date', [$this->start_date, $this->end_date])
                      ->orWhereBetween('payload->end_date', [$this->start_date, $this->end_date])
                      ->orWhere(function ($q) {
                          $q->where('payload->start_date', '<=', $this->start_date)
                            ->where('payload->end_date', '>=', $this->end_date);
                      });
            })
            ->exists();
    }

    public function canBeApproved(): bool
    {
        return $this->isPending() && !$this->hasConflicts();
    }

    public function canBeCancelled(): bool
    {
        return in_array($this->status, [
            self::STATUS_PENDING,
            self::STATUS_APPROVED,
        ]);
    }

    public function requiresApproval(): bool
    {
        // High priority or multi-day requests require approval
        return $this->priority === self::PRIORITY_HIGH || 
               $this->priority === self::PRIORITY_URGENT ||
               $this->isMultiDay() ||
               $this->getDurationInHours() > 8;
    }

    // Scopes
    public function scopeVehicleRequests($query)
    {
        return $query->where('type', self::TYPE_VEHICLE_REQUEST);
    }

    public function scopeByDateRange($query, $startDate, $endDate)
    {
        return $query->where(function ($q) use ($startDate, $endDate) {
            $q->whereBetween('payload->start_date', [$startDate, $endDate])
              ->orWhereBetween('payload->end_date', [$startDate, $endDate])
              ->orWhere(function ($subQ) use ($startDate, $endDate) {
                  $subQ->where('payload->start_date', '<=', $startDate)
                       ->where('payload->end_date', '>=', $endDate);
              });
        });
    }

    public function scopeByVehicleType($query, $vehicleType)
    {
        return $query->where('payload->vehicle_type', $vehicleType);
    }

    public function scopeByPurpose($query, $purpose)
    {
        return $query->where('payload->purpose', $purpose);
    }

    public function scopeWithVehicle($query)
    {
        return $query->whereNotNull('payload->assigned_vehicle_id');
    }

    public function scopeWithoutVehicle($query)
    {
        return $query->whereNull('payload->assigned_vehicle_id');
    }
}