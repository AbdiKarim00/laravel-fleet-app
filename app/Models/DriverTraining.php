<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class DriverTraining extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'driver_id',
        'training_type',
        'training_title',
        'description',
        'scheduled_date',
        'completion_date',
        'duration_hours',
        'location',
        'instructor',
        'is_mandatory',
        'certification_available',
        'certification_name',
        'certification_earned',
        'certification_expiry_date',
        'certification_validity_months',
        'score',
        'status',
        'created_by',
        'notes',
        // Legacy fields
        'institution',
        'expiry_date',
        'certificate_path',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_date' => 'datetime',
            'completion_date' => 'datetime',
            'certification_expiry_date' => 'date',
            'duration_hours' => 'decimal:1',
            'score' => 'decimal:1',
            'is_mandatory' => 'boolean',
            'certification_available' => 'boolean',
            'certification_earned' => 'boolean',
            'certification_validity_months' => 'integer',
            // Legacy casts
            'expiry_date' => 'date',
        ];
    }

    /**
     * Training types
     */
    const TRAINING_TYPES = [
        'defensive_driving' => 'Defensive Driving',
        'safety_training' => 'Safety Training',
        'vehicle_maintenance' => 'Vehicle Maintenance',
        'customer_service' => 'Customer Service',
        'first_aid' => 'First Aid & Emergency Response',
        'fuel_efficiency' => 'Fuel Efficiency Training',
        'route_optimization' => 'Route Optimization',
        'hazmat_handling' => 'Hazardous Materials Handling',
        'professional_development' => 'Professional Development',
        'compliance_training' => 'Regulatory Compliance',
        'technology_training' => 'Technology & Systems',
        'refresher_course' => 'Refresher Course',
    ];

    /**
     * Training statuses
     */
    const TRAINING_STATUSES = [
        'scheduled' => 'Scheduled',
        'in_progress' => 'In Progress',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
        'no_show' => 'No Show',
        'failed' => 'Failed',
    ];

    /**
     * Get the driver associated with the training.
     */
    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'driver_id');
    }

    /**
     * Get the user who created this training record
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get training type label
     */
    public function getTrainingTypeLabelAttribute(): string
    {
        return self::TRAINING_TYPES[$this->training_type] ?? ucfirst($this->training_type);
    }

    /**
     * Get status label
     */
    public function getStatusLabelAttribute(): string
    {
        return self::TRAINING_STATUSES[$this->status] ?? ucfirst($this->status);
    }

    /**
     * Check if training is completed
     */
    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    /**
     * Check if training is scheduled
     */
    public function isScheduled(): bool
    {
        return $this->status === 'scheduled';
    }

    /**
     * Check if training is overdue
     */
    public function isOverdue(): bool
    {
        return $this->status === 'scheduled' && 
               $this->scheduled_date && 
               $this->scheduled_date->isPast();
    }

    /**
     * Check if certification is available
     */
    public function hasCertification(): bool
    {
        return $this->certification_available && $this->certification_earned;
    }

    /**
     * Check if certification is expired
     */
    public function isCertificationExpired(): bool
    {
        return $this->certification_expiry_date && 
               $this->certification_expiry_date->isPast();
    }

    /**
     * Get days until certification expires
     */
    public function getDaysUntilCertificationExpiryAttribute(): ?int
    {
        if (!$this->certification_expiry_date) {
            return null;
        }
        
        return now()->diffInDays($this->certification_expiry_date, false);
    }

    /**
     * Scope for completed training
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    /**
     * Scope for scheduled training
     */
    public function scopeScheduled($query)
    {
        return $query->where('status', 'scheduled');
    }

    /**
     * Scope for overdue training
     */
    public function scopeOverdue($query)
    {
        return $query->where('status', 'scheduled')
                    ->where('scheduled_date', '<', now());
    }

    /**
     * Scope for mandatory training
     */
    public function scopeMandatory($query)
    {
        return $query->where('is_mandatory', true);
    }

    /**
     * Scope for training with certifications
     */
    public function scopeWithCertification($query)
    {
        return $query->where('certification_available', true)
                    ->where('certification_earned', true);
    }

    /**
     * Scope for expiring certifications
     */
    public function scopeExpiringCertifications($query, int $days = 30)
    {
        return $query->where('certification_earned', true)
                    ->where('certification_expiry_date', '<=', now()->addDays($days))
                    ->where('certification_expiry_date', '>', now());
    }
}