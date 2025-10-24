<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class VehicleAssignment extends Model
{
    use HasFactory;

    // Assignment Status Constants
    public const STATUS_PENDING = 'pending';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_SUSPENDED = 'suspended';
    public const STATUS_TERMINATED = 'terminated';
    public const STATUS_TRANSFERRED = 'transferred';

    public const STATUSES = [
        self::STATUS_PENDING => 'Pending Approval',
        self::STATUS_ACTIVE => 'Active',
        self::STATUS_SUSPENDED => 'Suspended',
        self::STATUS_TERMINATED => 'Terminated',
        self::STATUS_TRANSFERRED => 'Transferred',
    ];

    // Assignment Type Constants
    public const TYPE_PERMANENT = 'permanent';
    public const TYPE_TEMPORARY = 'temporary';
    public const TYPE_POOL = 'pool';
    public const TYPE_OFFICIAL = 'official';

    public const TYPES = [
        self::TYPE_PERMANENT => 'Permanent Assignment',
        self::TYPE_TEMPORARY => 'Temporary Assignment',
        self::TYPE_POOL => 'Pool Vehicle',
        self::TYPE_OFFICIAL => 'Official Use',
    ];

    // Termination Reason Constants
    public const TERMINATION_TRANSFER = 'transfer';
    public const TERMINATION_RESIGNATION = 'resignation';
    public const TERMINATION_DISCIPLINARY = 'disciplinary';
    public const TERMINATION_VEHICLE_MAINTENANCE = 'vehicle_maintenance';
    public const TERMINATION_VEHICLE_DISPOSAL = 'vehicle_disposal';
    public const TERMINATION_POLICY_CHANGE = 'policy_change';

    public const TERMINATION_REASONS = [
        self::TERMINATION_TRANSFER => 'Staff Transfer',
        self::TERMINATION_RESIGNATION => 'Staff Resignation/Retirement',
        self::TERMINATION_DISCIPLINARY => 'Disciplinary Action',
        self::TERMINATION_VEHICLE_MAINTENANCE => 'Vehicle Maintenance',
        self::TERMINATION_VEHICLE_DISPOSAL => 'Vehicle Disposal',
        self::TERMINATION_POLICY_CHANGE => 'Policy Change',
    ];

    protected $fillable = [
        'vehicle_id',
        'driver_id',
        'assigned_by',
        'assignment_type',
        'status',
        'start_date',
        'end_date',
        'purpose',
        'conditions',
        'mileage_limit_km',
        'fuel_allocation_monthly',
        'authorized_routes',
        'restrictions',
        'terminated_by',
        'termination_date',
        'termination_reason',
        'termination_notes',
        'handover_checklist',
        'vehicle_condition_start',
        'vehicle_condition_end',
        'approval_required',
        'approved_by',
        'approved_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'termination_date' => 'date',
            'approved_at' => 'datetime',
            'authorized_routes' => 'array',
            'restrictions' => 'array',
            'handover_checklist' => 'array',
            'vehicle_condition_start' => 'array',
            'vehicle_condition_end' => 'array',
            'approval_required' => 'boolean',
        ];
    }

    // Relationships
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function terminatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'terminated_by');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeForVehicle($query, $vehicleId)
    {
        return $query->where('vehicle_id', $vehicleId);
    }

    public function scopeForDriver($query, $driverId)
    {
        return $query->where('driver_id', $driverId);
    }

    // Business Logic Methods
    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function canBeTerminated(): bool
    {
        return in_array($this->status, [self::STATUS_ACTIVE, self::STATUS_SUSPENDED]);
    }

    public function canBeApproved(): bool
    {
        return $this->status === self::STATUS_PENDING && $this->approval_required;
    }

    public function isExpired(): bool
    {
        return $this->end_date && $this->end_date->isPast();
    }

    public function getDurationInDays(): int
    {
        if (!$this->start_date) return 0;
        
        $endDate = $this->termination_date ?? $this->end_date ?? now();
        return $this->start_date->diffInDays($endDate);
    }

    public function getRemainingDays(): ?int
    {
        if (!$this->end_date || $this->isTerminated()) return null;
        
        return max(0, now()->diffInDays($this->end_date, false));
    }

    public function isTerminated(): bool
    {
        return $this->status === self::STATUS_TERMINATED;
    }

    public function getStatusBadgeVariant(): string
    {
        return match($this->status) {
            self::STATUS_ACTIVE => 'success',
            self::STATUS_PENDING => 'warning',
            self::STATUS_SUSPENDED => 'error',
            self::STATUS_TERMINATED => 'neutral',
            self::STATUS_TRANSFERRED => 'info',
            default => 'neutral',
        };
    }

    public function getTypeBadgeVariant(): string
    {
        return match($this->assignment_type) {
            self::TYPE_PERMANENT => 'success',
            self::TYPE_TEMPORARY => 'warning',
            self::TYPE_POOL => 'info',
            self::TYPE_OFFICIAL => 'neutral',
            default => 'neutral',
        };
    }

    // Validation Methods
    public function validateAssignment(): array
    {
        $errors = [];

        // Check if driver has valid license for vehicle
        if ($this->driver && $this->vehicle) {
            $requiredLicense = $this->vehicle->getRequiredLicenseClass();
            $driverLicenses = $this->driver->license_classes ?? [];
            
            if ($requiredLicense && !in_array($requiredLicense, $driverLicenses)) {
                $errors[] = "Driver does not have required license class: {$requiredLicense}";
            }
        }

        // Check for overlapping assignments
        $overlapping = self::where('driver_id', $this->driver_id)
            ->where('id', '!=', $this->id)
            ->where('status', self::STATUS_ACTIVE)
            ->where(function($query) {
                $query->where(function($q) {
                    $q->where('start_date', '<=', $this->start_date)
                      ->where(function($subQ) {
                          $subQ->whereNull('end_date')
                               ->orWhere('end_date', '>=', $this->start_date);
                      });
                })->orWhere(function($q) {
                    if ($this->end_date) {
                        $q->where('start_date', '<=', $this->end_date)
                          ->where(function($subQ) {
                              $subQ->whereNull('end_date')
                                   ->orWhere('end_date', '>=', $this->start_date);
                          });
                    }
                });
            })
            ->exists();

        if ($overlapping) {
            $errors[] = "Driver already has an active assignment during this period";
        }

        return $errors;
    }
}