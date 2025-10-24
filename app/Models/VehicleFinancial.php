<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VehicleFinancial extends Model
{
    use HasFactory;

    protected $fillable = [
        'vehicle_id',
        'calculation_date',
        'original_value',
        'depreciation_rate',
        'annual_depreciation',
        'accumulated_depreciation',
        'net_book_value',
        'years_owned',
        'calculation_method',
        'additional_data',
    ];

    protected function casts(): array
    {
        return [
            'calculation_date' => 'date',
            'original_value' => 'decimal:2',
            'depreciation_rate' => 'decimal:2',
            'annual_depreciation' => 'decimal:2',
            'accumulated_depreciation' => 'decimal:2',
            'net_book_value' => 'decimal:2',
            'years_owned' => 'integer',
            'additional_data' => 'array',
        ];
    }

    // Relationships
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    // Scopes
    public function scopeLatest($query)
    {
        return $query->orderBy('calculation_date', 'desc');
    }

    public function scopeForYear($query, int $year)
    {
        return $query->whereYear('calculation_date', $year);
    }

    public function scopeByMethod($query, string $method)
    {
        return $query->where('calculation_method', $method);
    }
}