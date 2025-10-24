<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class AssignmentTracking extends Model
{
    use HasFactory;

    protected $table = 'assignment_tracking';

    protected $fillable = [
        'assignment_id',
        'status_type',
        'location_lat',
        'location_lng',
        'location_name',
        'status_timestamp',
        'odometer_reading',
        'fuel_level',
        'driver_notes',
        'supervisor_notes',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'status_timestamp' => 'datetime',
            'location_lat' => 'decimal:7',
            'location_lng' => 'decimal:7',
            'fuel_level' => 'decimal:2',
            'metadata' => 'array',
        ];
    }

    // Status type constants
    public const STATUS_DEPARTED = 'departed';
    public const STATUS_EN_ROUTE = 'en_route';
    public const STATUS_ARRIVED_PICKUP = 'arrived_pickup';
    public const STATUS_ARRIVED_DESTINATION = 'arrived_destination';
    public const STATUS_DELAYED = 'delayed';
    public const STATUS_OFF_ROUTE = 'off_route';
    public const STATUS_EMERGENCY_STOP = 'emergency_stop';
    public const STATUS_COMPLETED = 'completed';

    public const STATUS_TYPES = [
        self::STATUS_DEPARTED => 'Departed',
        self::STATUS_EN_ROUTE => 'En Route',
        self::STATUS_ARRIVED_PICKUP => 'Arrived at Pickup',
        self::STATUS_ARRIVED_DESTINATION => 'Arrived at Destination',
        self::STATUS_DELAYED => 'Delayed',
        self::STATUS_OFF_ROUTE => 'Off Route',
        self::STATUS_EMERGENCY_STOP => 'Emergency Stop',
        self::STATUS_COMPLETED => 'Completed',
    ];

    // Relationships
    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }

    // Scopes
    public function scopeRecent($query, int $hours = 24)
    {
        return $query->where('status_timestamp', '>=', now()->subHours($hours));
    }

    public function scopeByStatus($query, string $status)
    {
        return $query->where('status_type', $status);
    }

    public function scopeWithLocation($query)
    {
        return $query->whereNotNull('location_lat')
                    ->whereNotNull('location_lng');
    }

    // Accessors
    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_TYPES[$this->status_type] ?? 'Unknown';
    }

    public function getFormattedLocationAttribute(): ?string
    {
        if ($this->location_lat && $this->location_lng) {
            return sprintf('%.6f, %.6f', $this->location_lat, $this->location_lng);
        }
        return null;
    }

    // Helper methods
    public function hasLocation(): bool
    {
        return !is_null($this->location_lat) && !is_null($this->location_lng);
    }

    public function isDelayed(): bool
    {
        return $this->status_type === self::STATUS_DELAYED;
    }

    public function isEmergency(): bool
    {
        return $this->status_type === self::STATUS_EMERGENCY_STOP;
    }
}
