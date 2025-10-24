<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UtilizationMetric extends Model
{
    use HasFactory;

    protected $fillable = [
        'metric_date',
        'metric_type',
        'dimension',
        'vehicle_id',
        'pool_id',
        'vehicle_type',
        'utilization_rate',
        'assignments_count',
        'total_hours',
        'total_distance',
        'idle_hours',
        'efficiency_score',
        'additional_metrics',
    ];

    protected $casts = [
        'metric_date' => 'date',
        'utilization_rate' => 'decimal:2',
        'total_hours' => 'decimal:2',
        'total_distance' => 'decimal:2',
        'idle_hours' => 'decimal:2',
        'efficiency_score' => 'decimal:2',
        'additional_metrics' => 'array',
    ];

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function pool(): BelongsTo
    {
        return $this->belongsTo(Pool::class);
    }

    public function getUtilizationStatusAttribute(): string
    {
        if ($this->utilization_rate < 40) {
            return 'underutilized';
        } elseif ($this->utilization_rate > 95) {
            return 'overutilized';
        } elseif ($this->utilization_rate >= 70 && $this->utilization_rate <= 85) {
            return 'optimal';
        } else {
            return 'acceptable';
        }
    }

    public function getEfficiencyRatingAttribute(): string
    {
        if (!$this->efficiency_score) return 'unknown';
        
        if ($this->efficiency_score >= 90) return 'excellent';
        if ($this->efficiency_score >= 80) return 'good';
        if ($this->efficiency_score >= 70) return 'fair';
        return 'poor';
    }
}
