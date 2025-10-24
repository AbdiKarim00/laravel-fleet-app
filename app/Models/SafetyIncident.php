<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SafetyIncident extends Model
{
    use HasFactory;

    protected $fillable = [
        'incident_number',
        'incident_date',
        'incident_time',
        'vehicle_id',
        'driver_id',
        'incident_type',
        'severity',
        'location',
        'description',
        'immediate_actions',
        'witnesses',
        'injuries_reported',
        'injury_details',
        'property_damage',
        'damage_details',
        'estimated_cost',
        'police_involved',
        'police_report_number',
        'insurance_notified',
        'insurance_claim_number',
        'status',
        'reported_by',
        'reported_at',
        'investigator_id',
        'investigation_started_at',
        'closure_notes',
        'lessons_learned',
        'closed_at',
        'closed_by',
    ];

    protected $casts = [
        'incident_date' => 'date',
        'reported_at' => 'datetime',
        'investigation_started_at' => 'datetime',
        'closed_at' => 'datetime',
        'witnesses' => 'array',
        'injuries_reported' => 'boolean',
        'property_damage' => 'boolean',
        'police_involved' => 'boolean',
        'insurance_notified' => 'boolean',
        'estimated_cost' => 'decimal:2',
    ];

    const SEVERITIES = [
        'low',
        'medium',
        'high',
        'critical'
    ];

    const STATUSES = [
        'open',
        'under_investigation',
        'pending_action',
        'closed'
    ];

    const INCIDENT_TYPES = [
        'vehicle_accident',
        'driver_injury',
        'property_damage',
        'near_miss',
        'equipment_failure',
        'policy_violation',
        'environmental_incident',
        'security_breach',
        'other'
    ];

    /**
     * Get the vehicle associated with the incident
     */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /**
     * Get the driver associated with the incident
     */
    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    /**
     * Get the user who reported the incident
     */
    public function reportedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    /**
     * Get the investigator assigned to the incident
     */
    public function investigator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'investigator_id');
    }

    /**
     * Get the user who closed the incident
     */
    public function closedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    /**
     * Get the investigations for this incident
     */
    public function investigations(): HasMany
    {
        return $this->hasMany(SafetyInvestigation::class);
    }

    /**
     * Get the corrective actions for this incident
     */
    public function corrective_actions(): HasMany
    {
        return $this->hasMany(SafetyCorrectiveAction::class);
    }

    /**
     * Scope for open incidents
     */
    public function scopeOpen($query)
    {
        return $query->where('status', 'open');
    }

    /**
     * Scope for critical incidents
     */
    public function scopeCritical($query)
    {
        return $query->where('severity', 'critical');
    }

    /**
     * Scope for incidents in the last N days
     */
    public function scopeRecent($query, $days = 30)
    {
        return $query->where('incident_date', '>=', now()->subDays($days));
    }

    /**
     * Get severity color for UI
     */
    public function getSeverityColorAttribute(): string
    {
        return match($this->severity) {
            'low' => 'green',
            'medium' => 'yellow',
            'high' => 'orange',
            'critical' => 'red',
            default => 'gray'
        };
    }

    /**
     * Get status color for UI
     */
    public function getStatusColorAttribute(): string
    {
        return match($this->status) {
            'open' => 'red',
            'under_investigation' => 'yellow',
            'pending_action' => 'orange',
            'closed' => 'green',
            default => 'gray'
        };
    }

    /**
     * Check if incident is overdue for investigation
     */
    public function getIsOverdueAttribute(): bool
    {
        if ($this->status === 'closed') {
            return false;
        }

        $daysOpen = $this->reported_at->diffInDays(now());
        
        return match($this->severity) {
            'critical' => $daysOpen > 1,
            'high' => $daysOpen > 3,
            'medium' => $daysOpen > 7,
            'low' => $daysOpen > 14,
            default => false
        };
    }
}