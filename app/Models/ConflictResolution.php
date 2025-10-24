<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConflictResolution extends Model
{
    use HasFactory;

    protected $fillable = [
        'conflict_id',
        'resolution_type',
        'resolution_data',
        'status',
        'priority_score',
        'impact_assessment',
        'affected_parties',
        'proposed_by',
        'approved_by',
        'proposed_at',
        'approved_at',
        'implemented_at',
    ];

    protected $casts = [
        'resolution_data' => 'array',
        'affected_parties' => 'array',
        'proposed_at' => 'datetime',
        'approved_at' => 'datetime',
        'implemented_at' => 'datetime',
        'priority_score' => 'integer',
    ];

    const RESOLUTION_TYPES = [
        'reschedule_request' => 'Reschedule Request',
        'reassign_vehicle' => 'Reassign Vehicle',
        'reassign_driver' => 'Reassign Driver',
        'split_request' => 'Split Request',
        'merge_requests' => 'Merge Requests',
        'cancel_request' => 'Cancel Request',
        'priority_override' => 'Priority Override',
        'pool_reallocation' => 'Pool Reallocation',
        'maintenance_reschedule' => 'Reschedule Maintenance',
    ];

    const STATUSES = [
        'proposed' => 'Proposed',
        'approved' => 'Approved',
        'implemented' => 'Implemented',
        'failed' => 'Failed',
    ];

    // Relationships
    public function conflict(): BelongsTo
    {
        return $this->belongsTo(Conflict::class);
    }

    public function proposedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'proposed_by');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    // Scopes
    public function scopePending($query)
    {
        return $query->where('status', 'proposed');
    }

    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }

    public function scopeImplemented($query)
    {
        return $query->where('status', 'implemented');
    }

    public function scopeByPriority($query)
    {
        return $query->orderBy('priority_score', 'desc');
    }

    // Status methods
    public function isPending(): bool
    {
        return $this->status === 'proposed';
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function isImplemented(): bool
    {
        return $this->status === 'implemented';
    }

    public function approve(int $userId, string $notes = null): bool
    {
        return $this->update([
            'status' => 'approved',
            'approved_by' => $userId,
            'approved_at' => now(),
            'impact_assessment' => $notes,
        ]);
    }

    public function implement(): bool
    {
        return $this->update([
            'status' => 'implemented',
            'implemented_at' => now(),
        ]);
    }

    public function fail(string $reason = null): bool
    {
        $data = $this->resolution_data;
        $data['failure_reason'] = $reason;
        
        return $this->update([
            'status' => 'failed',
            'resolution_data' => $data,
        ]);
    }

    public function getStatusColor(): string
    {
        return match($this->status) {
            'proposed' => 'yellow',
            'approved' => 'blue',
            'implemented' => 'green',
            'failed' => 'red',
            default => 'gray',
        };
    }

    public function getComplexityScore(): int
    {
        $score = 0;
        
        // Base complexity by resolution type
        $score += match($this->resolution_type) {
            'cancel_request' => 1,
            'reschedule_request' => 2,
            'reassign_vehicle', 'reassign_driver' => 3,
            'priority_override' => 4,
            'pool_reallocation' => 5,
            'split_request', 'merge_requests' => 6,
            'maintenance_reschedule' => 7,
            default => 3,
        };

        // Add complexity based on affected parties
        $affectedCount = count($this->affected_parties ?? []);
        $score += min($affectedCount, 5);

        return $score;
    }
}