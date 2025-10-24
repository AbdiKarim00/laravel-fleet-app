<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VehicleBookingApproval extends Model
{
    use HasFactory;

    protected $fillable = [
        'vehicle_booking_id',
        'approver_id',
        'status',
        'comments',
        'approved_at',
        'rejected_at',
        'approval_level',
        'required_level',
        'auto_approved',
        'approval_criteria',
        'metadata',
    ];

    protected $casts = [
        'approved_at' => 'datetime',
        'rejected_at' => 'datetime',
        'auto_approved' => 'boolean',
        'approval_criteria' => 'array',
        'metadata' => 'array',
        'approval_level' => 'integer',
        'required_level' => 'integer',
    ];

    // Status constants
    const STATUS_PENDING = 'pending';
    const STATUS_APPROVED = 'approved';
    const STATUS_REJECTED = 'rejected';
    const STATUS_ESCALATED = 'escalated';

    const STATUSES = [
        self::STATUS_PENDING => 'Pending',
        self::STATUS_APPROVED => 'Approved',
        self::STATUS_REJECTED => 'Rejected',
        self::STATUS_ESCALATED => 'Escalated',
    ];

    // Relationships
    public function booking(): BelongsTo
    {
        return $this->belongsTo(VehicleBooking::class, 'vehicle_booking_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approver_id');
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

    public function approve(string $comments = null): bool
    {
        $this->status = self::STATUS_APPROVED;
        $this->approved_at = now();
        $this->comments = $comments;
        return $this->save();
    }

    public function reject(string $comments = null): bool
    {
        $this->status = self::STATUS_REJECTED;
        $this->rejected_at = now();
        $this->comments = $comments;
        return $this->save();
    }

    public function escalate(): bool
    {
        $this->status = self::STATUS_ESCALATED;
        return $this->save();
    }

    public function requiresHigherApproval(): bool
    {
        return $this->approval_level < $this->required_level;
    }

    public function getNextApprovalLevel(): int
    {
        return $this->approval_level + 1;
    }

    public function canBeApprovedBy(User $user): bool
    {
        // Check if user has permission to approve bookings
        return $user->can('approve', $this->booking) ||
               $user->hasRole(['transport_officer', 'admin']);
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

    public function scopeRejected($query)
    {
        return $query->where('status', self::STATUS_REJECTED);
    }

    public function scopeByBooking($query, $bookingId)
    {
        return $query->where('vehicle_booking_id', $bookingId);
    }

    public function scopeByApprover($query, $approverId)
    {
        return $query->where('approver_id', $approverId);
    }

    public function scopeByLevel($query, $level)
    {
        return $query->where('approval_level', $level);
    }

    public function scopeRequiringAttention($query)
    {
        return $query->where('status', self::STATUS_PENDING)
                    ->where('created_at', '<', now()->subHours(24));
    }

    public function scopeAutoApproved($query)
    {
        return $query->where('auto_approved', true);
    }

    public function scopeManualApproval($query)
    {
        return $query->where('auto_approved', false);
    }
}
