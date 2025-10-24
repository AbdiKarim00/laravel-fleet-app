<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class Maintenance extends Model
{
    use HasFactory;

    protected $fillable = [
        'vehicle_id',
        'maintenance_type',
        'title',
        'description',
        'scheduled_date',
        'completed_date',
        'priority',
        'status',
        'estimated_cost',
        'actual_cost',
        'estimated_duration',
        'actual_duration',
        'mileage_at_service',
        'next_service_mileage',
        'notes',
        'service_provider',
        'location',
        'contact_person',
        'contact_phone',
        'vendor_invoice_number',
        'work_performed',
        'parts_replaced',
        'quality_rating',
        'warranty_period_months',
        'warranty_expiry_date',
        'compliance_certificate',
        'next_maintenance_due',
        'created_by',
        'assigned_to',
        'approved_by',
        'approved_at',
    ];

    protected $casts = [
        'scheduled_date' => 'datetime',
        'completed_date' => 'datetime',
        'estimated_cost' => 'decimal:2',
        'actual_cost' => 'decimal:2',
        'estimated_duration' => 'integer',
        'actual_duration' => 'integer',
    ];

    const MAINTENANCE_TYPES = [
        'routine_service' => 'Routine Service',
        'oil_change' => 'Oil Change',
        'tire_replacement' => 'Tire Replacement',
        'brake_service' => 'Brake Service',
        'engine_repair' => 'Engine Repair',
        'transmission_service' => 'Transmission Service',
        'electrical_repair' => 'Electrical Repair',
        'air_conditioning' => 'Air Conditioning',
        'suspension_repair' => 'Suspension Repair',
        'body_work' => 'Body Work',
        'annual_inspection' => 'Annual Inspection',
        'emergency_repair' => 'Emergency Repair',
        'preventive_maintenance' => 'Preventive Maintenance',
        'other' => 'Other',
    ];

    const STATUSES = [
        'pending' => 'Pending',
        'scheduled' => 'Scheduled',
        'in_progress' => 'In Progress',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
    ];

    const PRIORITIES = [
        'low' => 'Low',
        'medium' => 'Medium',
        'high' => 'High',
        'urgent' => 'Urgent',
        'critical' => 'Critical',
    ];

    /**
     * Maintenance types that typically require parts replacement
     */
    const PARTS_REQUIRED_TYPES = [
        'oil_change',
        'tire_replacement', 
        'brake_service',
        'engine_repair',
        'transmission_service',
        'electrical_repair',
        'air_conditioning',
        'suspension_repair',
        'emergency_repair',
        'preventive_maintenance',
        'other'
    ];

    /**
     * Maintenance types that typically don't require parts (inspection/service only)
     */
    const INSPECTION_ONLY_TYPES = [
        'routine_service',
        'body_work',
        'annual_inspection'
    ];

    /**
     * Get the vehicle that this maintenance belongs to
     */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /**
     * Get the user who created this maintenance record
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the user assigned to this maintenance
     */
    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /**
     * Get the user who approved this maintenance
     */
    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * Get the parts used in this maintenance
     */
    public function parts()
    {
        return $this->hasMany(MaintenancePart::class);
    }

    /**
     * Get the documents for this maintenance
     */
    public function documents()
    {
        return $this->hasMany(MaintenanceDocument::class);
    }

    /**
     * Get the maintenance type label
     */
    public function getMaintenanceTypeLabelAttribute(): string
    {
        return self::MAINTENANCE_TYPES[$this->maintenance_type] ?? ucfirst($this->maintenance_type);
    }

    /**
     * Get the status label
     */
    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    /**
     * Get the priority label
     */
    public function getPriorityLabelAttribute(): string
    {
        return self::PRIORITIES[$this->priority] ?? ucfirst($this->priority);
    }

    /**
     * Check if maintenance is overdue
     */
    public function getIsOverdueAttribute(): bool
    {
        return $this->scheduled_date < now() && !in_array($this->status, ['completed', 'cancelled']);
    }

    /**
     * Check if this maintenance type typically requires parts
     */
    public function getRequiresPartsAttribute(): bool
    {
        return in_array($this->maintenance_type, self::PARTS_REQUIRED_TYPES);
    }

    /**
     * Check if a maintenance type requires parts (static method)
     */
    public static function maintenanceTypeRequiresParts(string $maintenanceType): bool
    {
        return in_array($maintenanceType, self::PARTS_REQUIRED_TYPES);
    }

    /**
     * Get suggested parts for a maintenance type
     */
    public static function getSuggestedParts(string $maintenanceType): array
    {
        $suggestions = [
            'oil_change' => [
                ['name' => 'Engine Oil Filter', 'typical_quantity' => 1],
                ['name' => 'Engine Oil (5W-30)', 'typical_quantity' => 4],
                ['name' => 'Drain Plug Gasket', 'typical_quantity' => 1],
            ],
            'tire_replacement' => [
                ['name' => 'Tire (specify size)', 'typical_quantity' => 4],
                ['name' => 'Valve Stem', 'typical_quantity' => 4],
                ['name' => 'Wheel Weights', 'typical_quantity' => 1],
            ],
            'brake_service' => [
                ['name' => 'Brake Pads (Front)', 'typical_quantity' => 1],
                ['name' => 'Brake Pads (Rear)', 'typical_quantity' => 1],
                ['name' => 'Brake Fluid', 'typical_quantity' => 1],
                ['name' => 'Brake Rotors', 'typical_quantity' => 2],
            ],
            'engine_repair' => [
                ['name' => 'Spark Plugs', 'typical_quantity' => 4],
                ['name' => 'Air Filter', 'typical_quantity' => 1],
                ['name' => 'Fuel Filter', 'typical_quantity' => 1],
            ],
            'transmission_service' => [
                ['name' => 'Transmission Fluid', 'typical_quantity' => 4],
                ['name' => 'Transmission Filter', 'typical_quantity' => 1],
                ['name' => 'Transmission Pan Gasket', 'typical_quantity' => 1],
            ],
            'air_conditioning' => [
                ['name' => 'A/C Refrigerant', 'typical_quantity' => 1],
                ['name' => 'Cabin Air Filter', 'typical_quantity' => 1],
                ['name' => 'A/C Compressor Oil', 'typical_quantity' => 1],
            ],
            'suspension_repair' => [
                ['name' => 'Shock Absorber', 'typical_quantity' => 2],
                ['name' => 'Suspension Bushings', 'typical_quantity' => 4],
                ['name' => 'Strut Mount', 'typical_quantity' => 2],
            ],
            'electrical_repair' => [
                ['name' => 'Fuses', 'typical_quantity' => 5],
                ['name' => 'Electrical Wire', 'typical_quantity' => 1],
                ['name' => 'Connectors', 'typical_quantity' => 2],
            ],
            'emergency_repair' => [
                ['name' => 'Emergency Kit Parts', 'typical_quantity' => 1],
            ],
            'preventive_maintenance' => [
                ['name' => 'Various Filters', 'typical_quantity' => 1],
                ['name' => 'Fluids', 'typical_quantity' => 1],
            ],
        ];

        return $suggestions[$maintenanceType] ?? [];
    }

    /**
     * Get days until scheduled maintenance
     */
    public function getDaysUntilScheduledAttribute(): int
    {
        return now()->diffInDays($this->scheduled_date, false);
    }

    /**
     * Get the duration in human readable format
     */
    public function getEstimatedDurationHumanAttribute(): string
    {
        if (!$this->estimated_duration) {
            return 'Not specified';
        }

        $hours = intval($this->estimated_duration);
        $minutes = ($this->estimated_duration - $hours) * 60;

        if ($hours > 0 && $minutes > 0) {
            return "{$hours}h {$minutes}m";
        } elseif ($hours > 0) {
            return "{$hours}h";
        } else {
            return "{$minutes}m";
        }
    }

    /**
     * Get the actual duration in human readable format
     */
    public function getActualDurationHumanAttribute(): string
    {
        if (!$this->actual_duration) {
            return 'Not recorded';
        }

        $hours = intval($this->actual_duration);
        $minutes = ($this->actual_duration - $hours) * 60;

        if ($hours > 0 && $minutes > 0) {
            return "{$hours}h {$minutes}m";
        } elseif ($hours > 0) {
            return "{$hours}h";
        } else {
            return "{$minutes}m";
        }
    }

    /**
     * Scope for pending maintenance
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    /**
     * Scope for completed maintenance
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    /**
     * Scope for overdue maintenance
     */
    public function scopeOverdue($query)
    {
        return $query->where('scheduled_date', '<', now())
                    ->whereNotIn('status', ['completed', 'cancelled']);
    }

    /**
     * Scope for upcoming maintenance (next 30 days)
     */
    public function scopeUpcoming($query, $days = 30)
    {
        return $query->where('scheduled_date', '>=', now())
                    ->where('scheduled_date', '<=', now()->addDays($days))
                    ->whereNotIn('status', ['completed', 'cancelled']);
    }

    /**
     * Scope for high priority maintenance
     */
    public function scopeHighPriority($query)
    {
        return $query->whereIn('priority', ['high', 'urgent', 'critical']);
    }

    /**
     * Scope for maintenance by vehicle
     */
    public function scopeForVehicle($query, $vehicleId)
    {
        return $query->where('vehicle_id', $vehicleId);
    }

    /**
     * Scope for maintenance in date range
     */
    public function scopeInDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('scheduled_date', [$startDate, $endDate]);
    }

    /**
     * Get cost variance (actual vs estimated)
     */
    public function getCostVarianceAttribute()
    {
        if (!$this->estimated_cost || !$this->actual_cost) {
            return null;
        }

        return $this->actual_cost - $this->estimated_cost;
    }

    /**
     * Get cost variance percentage
     */
    public function getCostVariancePercentageAttribute()
    {
        if (!$this->estimated_cost || !$this->actual_cost || $this->estimated_cost == 0) {
            return null;
        }

        return (($this->actual_cost - $this->estimated_cost) / $this->estimated_cost) * 100;
    }

    /**
     * Get duration variance (actual vs estimated)
     */
    public function getDurationVarianceAttribute()
    {
        if (!$this->estimated_duration || !$this->actual_duration) {
            return null;
        }

        return $this->actual_duration - $this->estimated_duration;
    }


}
