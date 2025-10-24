<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class AssignmentAnalytic extends Model
{
    use HasFactory;

    protected $fillable = [
        'assignment_id',
        'analytics_date',
        'planned_duration_hours',
        'actual_duration_hours',
        'planned_distance_km',
        'actual_distance_km',
        'fuel_consumed_liters',
        'fuel_efficiency_kmpl',
        'delay_minutes',
        'completion_rate',
        'efficiency_score',
        'driver_performance_score',
        'vehicle_utilization_score',
        'incident_count',
        'cost_per_km',
        'performance_metrics',
    ];

    protected function casts(): array
    {
        return [
            'analytics_date' => 'date',
            'planned_duration_hours' => 'decimal:2',
            'actual_duration_hours' => 'decimal:2',
            'planned_distance_km' => 'decimal:2',
            'actual_distance_km' => 'decimal:2',
            'fuel_consumed_liters' => 'decimal:2',
            'fuel_efficiency_kmpl' => 'decimal:2',
            'completion_rate' => 'decimal:2',
            'efficiency_score' => 'decimal:2',
            'driver_performance_score' => 'decimal:2',
            'vehicle_utilization_score' => 'decimal:2',
            'cost_per_km' => 'decimal:2',
            'performance_metrics' => 'array',
        ];
    }

    // Performance thresholds
    public const EXCELLENT_THRESHOLD = 90;
    public const GOOD_THRESHOLD = 75;
    public const AVERAGE_THRESHOLD = 60;
    public const POOR_THRESHOLD = 40;

    // Relationships
    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }

    // Scopes
    public function scopeForPeriod($query, Carbon $startDate, Carbon $endDate)
    {
        return $query->whereBetween('analytics_date', [$startDate, $endDate]);
    }

    public function scopeCurrentMonth($query)
    {
        return $query->whereMonth('analytics_date', now()->month)
                    ->whereYear('analytics_date', now()->year);
    }

    public function scopeCurrentYear($query)
    {
        return $query->whereYear('analytics_date', now()->year);
    }

    public function scopeHighPerformance($query)
    {
        return $query->where('efficiency_score', '>=', self::EXCELLENT_THRESHOLD);
    }

    public function scopeLowPerformance($query)
    {
        return $query->where('efficiency_score', '<', self::POOR_THRESHOLD);
    }

    public function scopeWithDelays($query)
    {
        return $query->where('delay_minutes', '>', 0);
    }

    public function scopeWithIncidents($query)
    {
        return $query->where('incident_count', '>', 0);
    }

    // Accessors
    public function getPerformanceGradeAttribute(): string
    {
        $score = $this->efficiency_score;
        
        if ($score >= self::EXCELLENT_THRESHOLD) {
            return 'Excellent';
        } elseif ($score >= self::GOOD_THRESHOLD) {
            return 'Good';
        } elseif ($score >= self::AVERAGE_THRESHOLD) {
            return 'Average';
        } elseif ($score >= self::POOR_THRESHOLD) {
            return 'Poor';
        } else {
            return 'Critical';
        }
    }

    public function getPerformanceColorAttribute(): string
    {
        $score = $this->efficiency_score;
        
        if ($score >= self::EXCELLENT_THRESHOLD) {
            return 'success';
        } elseif ($score >= self::GOOD_THRESHOLD) {
            return 'info';
        } elseif ($score >= self::AVERAGE_THRESHOLD) {
            return 'warning';
        } else {
            return 'error';
        }
    }

    public function getDurationVarianceAttribute(): ?float
    {
        if (!$this->planned_duration_hours || !$this->actual_duration_hours) {
            return null;
        }
        
        return (($this->actual_duration_hours - $this->planned_duration_hours) / $this->planned_duration_hours) * 100;
    }

    public function getDistanceVarianceAttribute(): ?float
    {
        if (!$this->planned_distance_km || !$this->actual_distance_km) {
            return null;
        }
        
        return (($this->actual_distance_km - $this->planned_distance_km) / $this->planned_distance_km) * 100;
    }

    public function getTotalCostAttribute(): ?float
    {
        if (!$this->cost_per_km || !$this->actual_distance_km) {
            return null;
        }
        
        return $this->cost_per_km * $this->actual_distance_km;
    }

    // Helper methods
    public function isDelayed(): bool
    {
        return $this->delay_minutes > 0;
    }

    public function hasIncidents(): bool
    {
        return $this->incident_count > 0;
    }

    public function isHighPerformance(): bool
    {
        return $this->efficiency_score >= self::EXCELLENT_THRESHOLD;
    }

    public function isLowPerformance(): bool
    {
        return $this->efficiency_score < self::POOR_THRESHOLD;
    }

    public function exceededPlannedDuration(): bool
    {
        return $this->actual_duration_hours > $this->planned_duration_hours;
    }

    public function exceededPlannedDistance(): bool
    {
        return $this->actual_distance_km > $this->planned_distance_km;
    }

    public function isFuelEfficient(float $threshold = 10.0): bool
    {
        return $this->fuel_efficiency_kmpl >= $threshold;
    }

    // Static calculation methods
    public static function calculateEfficiencyScore(array $metrics): float
    {
        $weights = [
            'completion_rate' => 0.3,
            'time_efficiency' => 0.25,
            'fuel_efficiency' => 0.2,
            'incident_penalty' => 0.15,
            'delay_penalty' => 0.1,
        ];
        
        $score = 0;
        $score += ($metrics['completion_rate'] ?? 0) * $weights['completion_rate'];
        $score += ($metrics['time_efficiency'] ?? 0) * $weights['time_efficiency'];
        $score += ($metrics['fuel_efficiency'] ?? 0) * $weights['fuel_efficiency'];
        $score -= ($metrics['incident_count'] ?? 0) * $weights['incident_penalty'] * 10;
        $score -= min(($metrics['delay_minutes'] ?? 0) / 60, 5) * $weights['delay_penalty'] * 20;
        
        return max(0, min(100, $score));
    }
}
