<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FuelLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'vehicle_id',
        'driver_id',
        'date',
        'amount',
        'cost',
        'odometer_reading',
        'fuel_type',
        'station',
        'notes',
    ];

    protected $casts = [
        'date' => 'date',
        'amount' => 'decimal:2',
        'cost' => 'decimal:2',
        'odometer_reading' => 'integer',
    ];

    /**
     * Get the vehicle that owns the fuel log.
     */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /**
     * Get the driver who filled the fuel.
     */
    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }
}