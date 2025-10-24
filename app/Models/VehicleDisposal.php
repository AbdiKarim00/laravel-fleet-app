<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VehicleDisposal extends Model
{
    use HasFactory;

    protected $fillable = [
        'vehicle_id',
        'disposal_reason',
        'disposal_method',
        'disposal_date',
        'estimated_value',
        'actual_value',
        'justification',
        'condition_assessment',
        'maintenance_cost_last_year',
        'proposed_disposal_date',
        'actual_disposal_date',
        'buyer_information',
        'disposal_certificate_path',
        'status',
        'created_by',
        'approved_by',
        'approved_at',
        'notes',
    ];

    /**
     * Disposal reasons
     */
    const DISPOSAL_REASONS = [
        'end_of_life' => 'End of Useful Life',
        'high_maintenance' => 'High Maintenance Costs',
        'accident_damage' => 'Accident Damage (Beyond Repair)',
        'obsolete' => 'Obsolete/Outdated Technology',
        'regulatory' => 'Regulatory Non-Compliance',
        'fleet_optimization' => 'Fleet Optimization',
        'budget_constraints' => 'Budget Constraints',
        'other' => 'Other',
    ];

    /**
     * Disposal methods
     */
    const DISPOSAL_METHODS = [
        'public_auction' => 'Public Auction',
        'private_sale' => 'Private Sale',
        'trade_in' => 'Trade-in',
        'scrap' => 'Scrap/Salvage',
        'donation' => 'Donation',
        'transfer' => 'Transfer to Another Department',
        'destruction' => 'Destruction',
    ];

    /**
     * Disposal statuses
     */
    const STATUSES = [
        'pending' => 'Pending Approval',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
        'in_progress' => 'Disposal in Progress',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
    ];

    protected function casts(): array
    {
        return [
            'proposed_disposal_date' => 'date',
            'actual_disposal_date' => 'date',
            'estimated_value' => 'decimal:2',
            'actual_value' => 'decimal:2',
            'maintenance_cost_last_year' => 'decimal:2',
            'approved_at' => 'datetime',
        ];
    }

    public function getDisposalCertificateUrlAttribute(): ?string
    {
        return $this->disposal_certificate_path ? asset('storage/' . $this->disposal_certificate_path) : null;
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * Get disposal approvals
     */
    public function approvals()
    {
        return $this->hasMany(DisposalApproval::class, 'disposal_id');
    }

    /**
     * Get disposal reason label
     */
    public function getDisposalReasonLabelAttribute(): string
    {
        return self::DISPOSAL_REASONS[$this->disposal_reason] ?? ucfirst($this->disposal_reason);
    }

    /**
     * Get disposal method label
     */
    public function getDisposalMethodLabelAttribute(): string
    {
        return self::DISPOSAL_METHODS[$this->disposal_method] ?? ucfirst($this->disposal_method);
    }

    /**
     * Get status label
     */
    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    /**
     * Check if disposal is pending approval
     */
    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    /**
     * Check if disposal is approved
     */
    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    /**
     * Check if disposal is completed
     */
    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }
}