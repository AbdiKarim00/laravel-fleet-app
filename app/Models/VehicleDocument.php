<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class VehicleDocument extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'vehicle_id',
        'uploaded_by',
        'maintenance_record_id',
        'title',
        'description',
        'document_type',
        'file_name',
        'file_path',
        'file_type',
        'file_size',
        'file_extension',
        'issue_date',
        'expiry_date',
        'status',
        'requires_approval',
        'approved_by',
        'approved_at',
        'rejection_reason',
        'metadata',
    ];

    protected $casts = [
        'issue_date' => 'date',
        'expiry_date' => 'date',
        'approved_at' => 'datetime',
        'file_size' => 'integer',
        'requires_approval' => 'boolean',
        'metadata' => 'array',
    ];

    // Document type constants
    public const TYPE_INSURANCE = 'insurance';
    public const TYPE_REGISTRATION = 'registration';
    public const TYPE_INSPECTION = 'inspection';
    public const TYPE_MAINTENANCE = 'maintenance';
    public const TYPE_OTHER = 'other';

    public const TYPES = [
        self::TYPE_INSURANCE => 'Insurance',
        self::TYPE_REGISTRATION => 'Registration',
        self::TYPE_INSPECTION => 'Inspection',
        self::TYPE_MAINTENANCE => 'Maintenance',
        self::TYPE_OTHER => 'Other',
    ];

    // Status constants - matching the migration
    public const STATUS_PENDING = 'PENDING';
    public const STATUS_ACTIVE = 'ACTIVE';
    public const STATUS_EXPIRED = 'EXPIRED';
    public const STATUS_EXPIRING_SOON = 'EXPIRING_SOON';
    public const STATUS_REJECTED = 'REJECTED';

    public const STATUSES = [
        self::STATUS_PENDING => 'Pending',
        self::STATUS_ACTIVE => 'Active',
        self::STATUS_EXPIRED => 'Expired',
        self::STATUS_EXPIRING_SOON => 'Expiring Soon',
        self::STATUS_REJECTED => 'Rejected',
    ];

    /**
     * Get the vehicle that owns the document
     */
    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class);
    }

    /**
     * Get the user who uploaded the document
     */
    public function uploadedBy()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /**
     * Get the user who approved the document
     */
    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * Get the maintenance record associated with this document
     */
    public function maintenanceRecord()
    {
        return $this->belongsTo(Maintenance::class, 'maintenance_record_id');
    }

    /**
     * Scope a query to only include approved/active documents
     */
    public function scopeApproved($query)
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    /**
     * Scope a query to only include pending documents
     */
    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    /**
     * Scope a query to only include expired documents
     */
    public function scopeExpired($query)
    {
        return $query->where('status', self::STATUS_EXPIRED);
    }

    /**
     * Scope a query to only include documents expiring soon
     */
    public function scopeExpiringSoon($query, $days = 30)
    {
        return $query->where('expiry_date', '<=', now()->addDays($days))
                    ->where('status', self::STATUS_ACTIVE);
    }

    /**
     * Check if the document is expired
     */
    public function getIsExpiredAttribute(): bool
    {
        return $this->expiry_date && $this->expiry_date->isPast() && $this->status !== self::STATUS_EXPIRED;
    }

    /**
     * Check if the document is expiring soon
     */
    public function getIsExpiringSoonAttribute(): bool
    {
        return $this->expiry_date && $this->expiry_date->isFuture() && 
               $this->expiry_date->diffInDays(now()) <= 30;
    }
}