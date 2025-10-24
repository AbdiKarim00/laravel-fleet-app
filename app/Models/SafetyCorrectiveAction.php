<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SafetyCorrectiveAction extends Model
{
    use HasFactory;

    protected $fillable = [
        'safety_incident_id',
        'action',
        'responsible_person',
        'assigned_to',
        'due_date',
        'completion_date',
        'status',
        'priority',
        'description',
        'progress_notes',
        'verification_method',
        'verification_date',
        'verified_by',
        'effectiveness_review',
    ];

    protected $casts = [
        'due_date' => 'date',
        'completion_date' => 'date',
        'verification_date' => 'date',
        'progress_notes' => 'array',
    ];

    const STATUSES = [
        'pending',
        'in_progress',
        'completed',
        'verified',
        'overdue',
        'cancelled'
    ];

    const PRIORITIES = [
        'low',
        'medium',
        'high',
        'critical'
    ];

    /**
     * Get the safety incident this corrective action belongs to
     */
    public function safetyIncident(): BelongsTo
    {
        return $this->belongsTo(SafetyIncident::class);
    }

    /**
     * Get the user assigned to this corrective action
     */
    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /**
     * Get the user who verified this corrective action
     */
    public function verifiedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * Scope for pending actions
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    /**
     * Scope for overdue actions
     */
    public function scopeOverdue($query)
    {
        return $query->where('due_date', '<', now())
                    ->whereIn('status', ['pending', 'in_progress']);
    }

    /**
     * Scope for completed actions
     */
    public function scopeCompleted($query)
    {
        return $query->whereIn('status', ['completed', 'verified']);
    }

    /**
     * Get status color for UI
     */
    public function getStatusColorAttribute(): string
    {
        return match($this->status) {
            'pending' => 'yellow',
            'in_progress' => 'blue',
            'completed' => 'green',
            'verified' => 'green',
            'overdue' => 'red',
            'cancelled' => 'gray',
            default => 'gray'
        };
    }

    /**
     * Get priority color for UI
     */
    public function getPriorityColorAttribute(): string
    {
        return match($this->priority) {
            'low' => 'green',
            'medium' => 'yellow',
            'high' => 'orange',
            'critical' => 'red',
            default => 'gray'
        };
    }

    /**
     * Check if action is overdue
     */
    public function getIsOverdueAttribute(): bool
    {
        return in_array($this->status, ['pending', 'in_progress']) && 
               $this->due_date && 
               $this->due_date < now();
    }

    /**
     * Get completion percentage
     */
    public function getCompletionPercentageAttribute(): int
    {
        return match($this->status) {
            'pending' => 0,
            'in_progress' => 50,
            'completed' => 90,
            'verified' => 100,
            'cancelled' => 0,
            default => 0
        };
    }
}