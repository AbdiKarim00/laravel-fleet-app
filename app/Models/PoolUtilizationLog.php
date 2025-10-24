<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PoolUtilizationLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'pool_id',
        'log_date',
        'total_vehicles',
        'assigned_vehicles',
        'available_vehicles',
        'maintenance_vehicles',
        'utilization_rate',
        'efficiency_score',
        'hourly_data',
    ];

    protected $casts = [
        'log_date' => 'date',
        'utilization_rate' => 'decimal:2',
        'efficiency_score' => 'decimal:2',
        'hourly_data' => 'array',
    ];

    public function pool(): BelongsTo
    {
        return $this->belongsTo(Pool::class);
    }

    public function scopeForDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('log_date', [$startDate, $endDate]);
    }

    public function scopeByPool($query, int $poolId)
    {
        return $query->where('pool_id', $poolId);
    }

    public function getUtilizationTrendAttribute(): string
    {
        $previousLog = static::where('pool_id', $this->pool_id)
            ->where('log_date', '<', $this->log_date)
            ->orderBy('log_date', 'desc')
            ->first();

        if (!$previousLog) {
            return 'stable';
        }

        $difference = $this->utilization_rate - $previousLog->utilization_rate;

        if ($difference > 5) {
            return 'increasing';
        } elseif ($difference < -5) {
            return 'decreasing';
        }

        return 'stable';
    }
}