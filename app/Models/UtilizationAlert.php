<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UtilizationAlert extends Model
{
    use HasFactory;

    protected $fillable = [
        'alert_type',
        'severity',
        'title',
        'message',
        'vehicle_id',
        'pool_id',
        'vehicle_type',
        'threshold_value',
        'actual_value',
        'cost_impact',
        'recommendations',
        'status',
        'acknowledged_by',
        'acknowledged_at',
        'resolution_notes',
        'resolved_at',
    ];

    protected $casts = [
        'threshold_value' => 'decimal:2',
        'actual_value' => 'decimal:2',
        'cost_impact' => 'decimal:2',
        'recommendations' => 'array',
        'acknowledged_at' => 'datetime',
        'resolved_at' => 'datetime',
    ];

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function pool(): BelongsTo
    {
        return $this->belongsTo(Pool::class);
    }

    public function acknowledgedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acknowledged_by');
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isResolved(): bool
    {
        return in_array($this->status, ['resolved', 'dismissed']);
    }

    public function getSeverityColorAttribute(): string
    {
        return match($this->severity) {
            'critical' => 'red',
            'high' => 'orange',
            'medium' => 'yellow',
            'low' => 'blue',
            default => 'gray',
        };
    }

    public function getUrgencyScoreAttribute(): int
    {
        $severityScore = match($this->severity) {
            'critical' => 4,
            'high' => 3,
            'medium' => 2,
            'low' => 1,
            default => 0,
        };

        $costScore = $this->cost_impact > 10000 ? 2 : ($this->cost_impact > 5000 ? 1 : 0);
        
        return $severityScore + $costScore;
    }
}
