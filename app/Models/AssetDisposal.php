<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class AssetDisposal extends Model
{
    use HasFactory;

    protected $fillable = [
        'vehicle_id',
        'reason',
        'disposal_method',
        'proposed_disposal_date',
        'actual_disposal_date',
        'estimated_disposal_value',
        'disposal_value',
        'book_value_at_disposal',
        'status',
        'description',
        'notes',
        'buyer_details',
        'disposal_certificate',
        'created_by',
        'approved_by',
        'approved_at',
        'approval_notes',
        'rejection_reason',
    ];

    protected $casts = [
        'proposed_disposal_date' => 'datetime',
        'actual_disposal_date' => 'datetime',
        'approved_at' => 'datetime',
        'estimated_disposal_value' => 'decimal:2',
        'disposal_value' => 'decimal:2',
        'book_value_at_disposal' => 'decimal:2',
    ];

    const DISPOSAL_METHODS = [
        'sale' => 'Sale',
        'auction' => 'Auction',
        'trade_in' => 'Trade-in',
        'scrap' => 'Scrap',
        'donation' => 'Donation',
        'transfer' => 'Transfer to Other Department',
        'write_off' => 'Write-off',
        'other' => 'Other',
    ];

    const STATUSES = [
        'pending' => 'Pending Approval',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
        'in_progress' => 'In Progress',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
    ];

    const DISPOSAL_REASONS = [
        'end_of_life' => 'End of Economic Life',
        'uneconomical_repair' => 'Uneconomical to Repair',
        'accident_damage' => 'Accident Damage Beyond Repair',
        'obsolete' => 'Obsolete/Outdated',
        'safety_concerns' => 'Safety Concerns',
        'excess_capacity' => 'Excess Capacity',
        'policy_change' => 'Policy Change',
        'replacement' => 'Replacement with New Asset',
        'theft_loss' => 'Theft/Loss',
        'natural_disaster' => 'Natural Disaster Damage',
        'other' => 'Other',
    ];

    /**
     * Get the vehicle that this disposal belongs to
     */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /**
     * Get the user who created this disposal record
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the user who approved/rejected this disposal
     */
    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * Get the disposal evaluations for this asset
     */
    public function evaluations()
    {
        return $this->hasMany(DisposalEvaluation::class, 'vehicle_id', 'vehicle_id');
    }

    /**
     * Get the disposal approvals for this asset
     */
    public function approvals()
    {
        return $this->hasMany(DisposalApproval::class);
    }

    /**
     * Get the asset valuations for this disposal
     */
    public function valuations()
    {
        return $this->hasMany(AssetValuation::class);
    }

    /**
     * Get the disposal auctions for this asset
     */


    /**
     * Get the disposal documents for this asset
     */
    public function documents()
    {
        return $this->hasMany(DisposalDocument::class);
    }

    /**
     * Get the disposal method label
     */
    public function getDisposalMethodLabelAttribute(): string
    {
        return self::DISPOSAL_METHODS[$this->disposal_method] ?? ucfirst($this->disposal_method);
    }

    /**
     * Get the status label
     */
    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    /**
     * Get the reason label
     */
    public function getReasonLabelAttribute(): string
    {
        return self::DISPOSAL_REASONS[$this->reason] ?? ucfirst($this->reason);
    }

    /**
     * Get the gain/loss from disposal
     */
    public function getGainLossAttribute(): ?float
    {
        if (!$this->disposal_value || !$this->book_value_at_disposal) {
            return null;
        }

        return $this->disposal_value - $this->book_value_at_disposal;
    }

    /**
     * Get the gain/loss percentage
     */
    public function getGainLossPercentageAttribute(): ?float
    {
        if (!$this->book_value_at_disposal || $this->book_value_at_disposal == 0) {
            return null;
        }

        $gainLoss = $this->gain_loss;
        if ($gainLoss === null) {
            return null;
        }

        return ($gainLoss / $this->book_value_at_disposal) * 100;
    }

    /**
     * Check if disposal is overdue
     */
    public function getIsOverdueAttribute(): bool
    {
        return $this->proposed_disposal_date < now() &&
               !in_array($this->status, ['completed', 'cancelled']);
    }

    /**
     * Get days until proposed disposal
     */
    public function getDaysUntilDisposalAttribute(): int
    {
        return now()->diffInDays($this->proposed_disposal_date, false);
    }

    /**
     * Check if disposal is pending approval
     */
    public function getIsPendingApprovalAttribute(): bool
    {
        return $this->status === 'pending';
    }

    /**
     * Check if disposal is approved
     */
    public function getIsApprovedAttribute(): bool
    {
        return $this->status === 'approved';
    }

    /**
     * Check if disposal is completed
     */
    public function getIsCompletedAttribute(): bool
    {
        return $this->status === 'completed';
    }

    /**
     * Scope for pending disposals
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    /**
     * Scope for approved disposals
     */
    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }

    /**
     * Scope for completed disposals
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    /**
     * Scope for overdue disposals
     */
    public function scopeOverdue($query)
    {
        return $query->where('proposed_disposal_date', '<', now())
                    ->whereNotIn('status', ['completed', 'cancelled']);
    }

    /**
     * Scope for disposals in date range
     */
    public function scopeInDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('proposed_disposal_date', [$startDate, $endDate]);
    }

    /**
     * Scope for disposals by method
     */
    public function scopeByMethod($query, $method)
    {
        return $query->where('disposal_method', $method);
    }

    /**
     * Scope for disposals by vehicle
     */
    public function scopeForVehicle($query, $vehicleId)
    {
        return $query->where('vehicle_id', $vehicleId);
    }

    /**
     * Scope for disposals with gain
     */
    public function scopeWithGain($query)
    {
        return $query->whereRaw('disposal_value > book_value_at_disposal');
    }

    /**
     * Scope for disposals with loss
     */
    public function scopeWithLoss($query)
    {
        return $query->whereRaw('disposal_value < book_value_at_disposal');
    }

    /**
     * Get the financial impact summary
     */
    public function getFinancialImpactAttribute(): array
    {
        return [
            'book_value' => $this->book_value_at_disposal ?? 0,
            'disposal_value' => $this->disposal_value ?? 0,
            'gain_loss' => $this->gain_loss ?? 0,
            'recovery_percentage' => $this->book_value_at_disposal > 0
                ? (($this->disposal_value ?? 0) / $this->book_value_at_disposal) * 100
                : 0,
        ];
    }
}
