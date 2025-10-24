<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SafetyInvestigation extends Model
{
    use HasFactory;

    protected $fillable = [
        'safety_incident_id',
        'investigator_id',
        'investigation_type',
        'status',
        'priority',
        'target_completion_date',
        'actual_completion_date',
        'findings',
        'root_cause_analysis',
        'recommendations',
        'notes',
        'evidence_collected',
        'interviews_conducted',
    ];

    protected $casts = [
        'target_completion_date' => 'date',
        'actual_completion_date' => 'date',
        'evidence_collected' => 'array',
        'interviews_conducted' => 'array',
        'recommendations' => 'array',
    ];

    const INVESTIGATION_TYPES = [
        'preliminary',
        'detailed',
        'root_cause',
        'follow_up'
    ];

    const STATUSES = [
        'active',
        'completed',
        'suspended',
        'cancelled'
    ];

    const PRIORITIES = [
        'low',
        'medium',
        'high',
        'urgent'
    ];

    /**
     * Get the safety incident this investigation belongs to
     */
    public function safetyIncident(): BelongsTo
    {
        return $this->belongsTo(SafetyIncident::class);
    }

    /**
     * Get the investigator assigned to this investigation
     */
    public function investigator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'investigator_id');
    }

    /**
     * Scope for active investigations
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * Scope for overdue investigations
     */
    public function scopeOverdue($query)
    {
        return $query->where('target_completion_date', '<', now())
                    ->where('status', 'active');
    }

    /**
     * Get status color for UI
     */
    public function getStatusColorAttribute(): string
    {
        return match($this->status) {
            'active' => 'blue',
            'completed' => 'green',
            'suspended' => 'yellow',
            'cancelled' => 'red',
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
            'urgent' => 'red',
            default => 'gray'
        };
    }

    /**
     * Check if investigation is overdue
     */
    public function getIsOverdueAttribute(): bool
    {
        return $this->status === 'active' && 
               $this->target_completion_date && 
               $this->target_completion_date < now();
    }
}