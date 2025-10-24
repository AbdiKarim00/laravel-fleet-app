<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SafetyCompliance extends Model
{
    use HasFactory;

    protected $fillable = [
        'vehicle_id',
        'driver_id',
        'compliance_type',
        'check_date',
        'next_check_date',
        'status',
        'inspector_id',
        'notes',
        'compliance_data',
        'certificate_number',
        'certificate_expiry',
        'remedial_actions',
    ];

    protected $casts = [
        'check_date' => 'date',
        'next_check_date' => 'date',
        'certificate_expiry' => 'date',
        'compliance_data' => 'array',
        'remedial_actions' => 'array',
    ];

    const COMPLIANCE_TYPES = [
        'vehicle_inspection',
        'driver_medical',
        'license_verification',
        'safety_training',
        'equipment_check',
        'environmental_compliance',
        'insurance_verification',
        'registration_check'
    ];

    const STATUSES = [
        'compliant',
        'non_compliant',
        'pending',
        'expired',
        'requires_action'
    ];

    /**
     * Get the vehicle associated with the compliance check
     */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /**
     * Get the driver associated with the compliance check
     */
    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    /**
     * Get the inspector who performed the check
     */
    public function inspector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inspector_id');
    }

    /**
     * Scope for compliant records
     */
    public function scopeCompliant($query)
    {
        return $query->where('status', 'compliant');
    }

    /**
     * Scope for non-compliant records
     */
    public function scopeNonCompliant($query)
    {
        return $query->where('status', 'non_compliant');
    }

    /**
     * Scope for expired compliance
     */
    public function scopeExpired($query)
    {
        return $query->where('certificate_expiry', '<', now())
                    ->orWhere('next_check_date', '<', now());
    }

    /**
     * Scope for expiring soon
     */
    public function scopeExpiringSoon($query, $days = 30)
    {
        return $query->where('certificate_expiry', '<=', now()->addDays($days))
                    ->orWhere('next_check_date', '<=', now()->addDays($days));
    }

    /**
     * Get status color for UI
     */
    public function getStatusColorAttribute(): string
    {
        return match($this->status) {
            'compliant' => 'green',
            'non_compliant' => 'red',
            'pending' => 'yellow',
            'expired' => 'red',
            'requires_action' => 'orange',
            default => 'gray'
        };
    }

    /**
     * Check if compliance is due soon
     */
    public function getIsDueSoonAttribute(): bool
    {
        if (!$this->next_check_date) {
            return false;
        }

        return $this->next_check_date->diffInDays(now()) <= 30;
    }

    /**
     * Check if compliance is overdue
     */
    public function getIsOverdueAttribute(): bool
    {
        if ($this->next_check_date && $this->next_check_date < now()) {
            return true;
        }

        if ($this->certificate_expiry && $this->certificate_expiry < now()) {
            return true;
        }

        return false;
    }
}