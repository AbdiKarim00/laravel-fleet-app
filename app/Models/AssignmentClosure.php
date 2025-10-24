<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssignmentClosure extends Model
{
    use HasFactory;

    protected $fillable = [
        'assignment_id',
        'completion_status',
        'quality_rating',
        'completion_notes',
        'issues_encountered',
        'resolution_notes',
        'fuel_level_end',
        'mileage_end',
        'vehicle_condition',
        'driver_feedback',
        'requester_satisfaction',
        'closure_status',
        'closed_by',
        'closed_at',
        'verification_status',
        'verification_notes',
        'quality_score_adjustment',
        'follow_up_required',
        'follow_up_notes',
        'final_quality_rating',
        'verified_by',
        'verified_at',
        'reopen_reason',
        'reopened_by',
        'reopened_at',
        'has_feedback',
    ];

    protected function casts(): array
    {
        return [
            'issues_encountered' => 'array',
            'closed_at' => 'datetime',
            'verified_at' => 'datetime',
            'reopened_at' => 'datetime',
            'quality_score_adjustment' => 'decimal:2',
            'follow_up_required' => 'boolean',
            'final_quality_rating' => 'decimal:2',
            'has_feedback' => 'boolean',
        ];
    }

    // Closure status constants
    public const CLOSURE_PENDING = 'pending';
    public const CLOSURE_COMPLETED = 'completed';
    public const CLOSURE_VERIFIED = 'verified';
    public const CLOSURE_DISPUTED = 'disputed';
    public const CLOSURE_PENDING_VERIFICATION = 'pending_verification';
    public const CLOSURE_REJECTED = 'rejected';
    public const CLOSURE_REOPENED = 'reopened';

    public const CLOSURE_STATUSES = [
        self::CLOSURE_PENDING => 'Pending',
        self::CLOSURE_COMPLETED => 'Completed',
        self::CLOSURE_VERIFIED => 'Verified',
        self::CLOSURE_DISPUTED => 'Disputed',
        self::CLOSURE_PENDING_VERIFICATION => 'Pending Verification',
        self::CLOSURE_REJECTED => 'Rejected',
        self::CLOSURE_REOPENED => 'Reopened',
    ];

    // Verification status constants
    public const VERIFICATION_PENDING = 'pending';
    public const VERIFICATION_APPROVED = 'approved';
    public const VERIFICATION_REJECTED = 'rejected';

    public const VERIFICATION_STATUSES = [
        self::VERIFICATION_PENDING => 'Pending',
        self::VERIFICATION_APPROVED => 'Approved',
        self::VERIFICATION_REJECTED => 'Rejected',
    ];

    /**
     * Get the assignment this closure belongs to.
     */
    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }

    /**
     * Get the user who closed this assignment.
     */
    public function closedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    /**
     * Get the user who verified this closure.
     */
    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    // Scopes
    public function scopeVerified($query)
    {
        return $query->where('closure_status', self::CLOSURE_VERIFIED);
    }

    public function scopePendingVerification($query)
    {
        return $query->where('closure_status', self::CLOSURE_PENDING_VERIFICATION);
    }

    public function scopeByStatus($query, string $status)
    {
        return $query->where('closure_status', $status);
    }

    public function scopeByVerificationStatus($query, string $status)
    {
        return $query->where('verification_status', $status);
    }
}