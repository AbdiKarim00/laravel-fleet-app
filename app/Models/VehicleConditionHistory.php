<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VehicleConditionHistory extends Model
{
    use HasFactory;

    protected $fillable = [
        'vehicle_id',
        'old_condition',
        'new_condition',
        'changed_by',
        'reason',
        'changed_at',
        'additional_data',
    ];

    protected function casts(): array
    {
        return [
            'changed_at' => 'datetime',
            'additional_data' => 'array',
        ];
    }

    // Relationships
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }

    // Accessors
    public function getOldConditionLabelAttribute(): string
    {
        return Vehicle::CONDITIONS[$this->old_condition] ?? $this->old_condition;
    }

    public function getNewConditionLabelAttribute(): string
    {
        return Vehicle::CONDITIONS[$this->new_condition] ?? $this->new_condition;
    }

    // Scopes
    public function scopeRecent($query, int $days = 30)
    {
        return $query->where('changed_at', '>=', now()->subDays($days));
    }

    public function scopeByCondition($query, string $condition)
    {
        return $query->where('new_condition', $condition);
    }

    public function scopeByVehicle($query, int $vehicleId)
    {
        return $query->where('vehicle_id', $vehicleId);
    }
}