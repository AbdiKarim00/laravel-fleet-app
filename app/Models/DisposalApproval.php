<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DisposalApproval extends Model
{
    use HasFactory;

    protected $fillable = [
        'asset_disposal_id',
        'approval_level',
        'approver_id',
        'status',
        'comments',
        'conditions',
        'reviewed_at',
        'due_date',
        'sequence_order',
    ];

    protected $casts = [
        'conditions' => 'array',
        'reviewed_at' => 'datetime',
        'due_date' => 'datetime',
    ];

    const APPROVAL_LEVELS = [
        'transport_officer' => 'Transport Officer',
        'department_head' => 'Department Head',
        'admin' => 'System Administrator',
        'finance' => 'Finance Department',
    ];

    const STATUSES = [
        'pending' => 'Pending Review',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
        'escalated' => 'Escalated',
        'expired' => 'Expired',
    ];

    public function assetDisposal(): BelongsTo
    {
        return $this->belongsTo(AssetDisposal::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approver_id');
    }

    public function getApprovalLevelLabelAttribute(): string
    {
        return self::APPROVAL_LEVELS[$this->approval_level] ?? ucfirst(str_replace('_', ' ', $this->approval_level));
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    public function getIsOverdueAttribute(): bool
    {
        return $this->due_date && $this->due_date->isPast() && $this->status === 'pending';
    }

    public function getDaysUntilDueAttribute(): ?int
    {
        if (!$this->due_date) {
            return null;
        }

        return now()->diffInDays($this->due_date, false);
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeOverdue($query)
    {
        return $query->where('due_date', '<', now())->where('status', 'pending');
    }

    public function scopeByLevel($query, $level)
    {
        return $query->where('approval_level', $level);
    }

    public function scopeByApprover($query, $approverId)
    {
        return $query->where('approver_id', $approverId);
    }
}