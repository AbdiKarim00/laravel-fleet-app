<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UtilizationBenchmark extends Model
{
    use HasFactory;

    protected $fillable = [
        'benchmark_type',
        'category',
        'category_value',
        'target_utilization_min',
        'target_utilization_max',
        'warning_threshold_low',
        'warning_threshold_high',
        'critical_threshold_low',
        'critical_threshold_high',
        'industry_average',
        'best_practice',
        'description',
        'calculation_parameters',
        'is_active',
        'created_by',
    ];

    protected $casts = [
        'target_utilization_min' => 'decimal:2',
        'target_utilization_max' => 'decimal:2',
        'warning_threshold_low' => 'decimal:2',
        'warning_threshold_high' => 'decimal:2',
        'critical_threshold_low' => 'decimal:2',
        'critical_threshold_high' => 'decimal:2',
        'industry_average' => 'decimal:2',
        'best_practice' => 'decimal:2',
        'calculation_parameters' => 'array',
        'is_active' => 'boolean',
    ];

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function evaluateUtilization(float $utilizationRate): array
    {
        $status = 'optimal';
        $severity = 'low';
        $message = 'Utilization within target range';

        if ($utilizationRate < $this->critical_threshold_low) {
            $status = 'critical_underutilization';
            $severity = 'critical';
            $message = "Critical underutilization: {$utilizationRate}% (below {$this->critical_threshold_low}%)";
        } elseif ($utilizationRate < $this->warning_threshold_low) {
            $status = 'underutilization';
            $severity = 'medium';
            $message = "Underutilization warning: {$utilizationRate}% (below {$this->warning_threshold_low}%)";
        } elseif ($utilizationRate > $this->critical_threshold_high) {
            $status = 'critical_overutilization';
            $severity = 'critical';
            $message = "Critical overutilization: {$utilizationRate}% (above {$this->critical_threshold_high}%)";
        } elseif ($utilizationRate > $this->warning_threshold_high) {
            $status = 'overutilization';
            $severity = 'medium';
            $message = "Overutilization warning: {$utilizationRate}% (above {$this->warning_threshold_high}%)";
        }

        return [
            'status' => $status,
            'severity' => $severity,
            'message' => $message,
            'is_within_target' => $utilizationRate >= $this->target_utilization_min && 
                                $utilizationRate <= $this->target_utilization_max,
            'deviation_from_target' => $this->calculateDeviationFromTarget($utilizationRate),
            'benchmark_comparison' => [
                'vs_industry_average' => $this->industry_average ? 
                    $utilizationRate - $this->industry_average : null,
                'vs_best_practice' => $this->best_practice ? 
                    $utilizationRate - $this->best_practice : null,
            ],
        ];
    }

    private function calculateDeviationFromTarget(float $utilizationRate): float
    {
        $targetMid = ($this->target_utilization_min + $this->target_utilization_max) / 2;
        return $utilizationRate - $targetMid;
    }

    public function getTargetRangeAttribute(): string
    {
        return "{$this->target_utilization_min}% - {$this->target_utilization_max}%";
    }

    public function isApplicableTo(string $category, ?string $categoryValue = null): bool
    {
        if (!$this->is_active) {
            return false;
        }

        if ($this->category !== $category) {
            return false;
        }

        if ($this->category_value && $this->category_value !== $categoryValue) {
            return false;
        }

        return true;
    }
}
