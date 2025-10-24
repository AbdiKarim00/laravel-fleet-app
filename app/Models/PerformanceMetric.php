<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Carbon\Carbon;

class PerformanceMetric extends Model
{
    use HasFactory;

    protected $fillable = [
        'metric_type',
        'value',
        'unit',
        'metadata',
        'recorded_at'
    ];

    protected $casts = [
        'value' => 'decimal:4',
        'metadata' => 'array',
        'recorded_at' => 'datetime'
    ];

    public static function record(string $type, float $value, string $unit, array $metadata = []): self
    {
        return self::create([
            'metric_type' => $type,
            'value' => $value,
            'unit' => $unit,
            'metadata' => $metadata,
            'recorded_at' => now()
        ]);
    }

    public function scopeByType($query, string $type)
    {
        return $query->where('metric_type', $type);
    }

    public function scopeByTimeRange($query, $start, $end)
    {
        return $query->whereBetween('recorded_at', [$start, $end]);
    }

    public function scopeHourlyAverage($query, string $type, int $hours = 24)
    {
        $startTime = now()->subHours($hours);
        
        return $query->byType($type)
            ->byTimeRange($startTime, now())
            ->selectRaw('
                DATE_TRUNC(\'hour\', recorded_at) as hour,
                AVG(value) as avg_value,
                MIN(value) as min_value,
                MAX(value) as max_value,
                COUNT(*) as sample_count
            ')
            ->groupBy('hour')
            ->orderBy('hour');
    }

    public static function getHistoricalData(array $metricTypes, int $hours = 24): array
    {
        $data = [];
        $startTime = now()->subHours($hours);
        
        foreach ($metricTypes as $type) {
            $metrics = self::byType($type)
                ->byTimeRange($startTime, now())
                ->orderBy('recorded_at')
                ->get();
                
            $data[$type] = $metrics->map(function ($metric) {
                return [
                    'timestamp' => $metric->recorded_at->toISOString(),
                    'value' => $metric->value,
                    'unit' => $metric->unit,
                    'metadata' => $metric->metadata
                ];
            })->toArray();
        }
        
        return $data;
    }

    public static function cleanup(int $daysToKeep = 30): int
    {
        $cutoffDate = now()->subDays($daysToKeep);
        return self::where('recorded_at', '<', $cutoffDate)->delete();
    }
}
