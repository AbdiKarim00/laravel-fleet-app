<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class TelematicsData extends Model
{
    use HasFactory;

    // Event type constants for government fleet tracking
    public const EVENT_TRIP_START = 'trip_start';
    public const EVENT_TRIP_END = 'trip_end';
    public const EVENT_CHECKPOINT = 'checkpoint';
    public const EVENT_EMERGENCY_STOP = 'emergency_stop';
    public const EVENT_UNPLANNED_STOP = 'unplanned_stop';
    public const EVENT_ROUTE_DEVIATION = 'route_deviation';
    public const EVENT_SPEED_VIOLATION = 'speed_violation';
    public const EVENT_GEOFENCE_ENTRY = 'geofence_entry';
    public const EVENT_GEOFENCE_EXIT = 'geofence_exit';
    public const EVENT_ENGINE_ON = 'engine_on';
    public const EVENT_ENGINE_OFF = 'engine_off';
    public const EVENT_IDLE_START = 'idle_start';
    public const EVENT_IDLE_END = 'idle_end';
    public const EVENT_FUEL_ALERT = 'fuel_alert';
    public const EVENT_MAINTENANCE_ALERT = 'maintenance_alert';
    public const EVENT_PANIC_BUTTON = 'panic_button';
    public const EVENT_BREAKDOWN = 'breakdown';
    public const EVENT_TRAFFIC_DELAY = 'traffic_delay';

    public const EVENT_TYPES = [
        self::EVENT_TRIP_START => 'Trip Started',
        self::EVENT_TRIP_END => 'Trip Completed',
        self::EVENT_CHECKPOINT => 'Checkpoint Reached',
        self::EVENT_EMERGENCY_STOP => 'Emergency Stop',
        self::EVENT_UNPLANNED_STOP => 'Unplanned Stop',
        self::EVENT_ROUTE_DEVIATION => 'Route Deviation',
        self::EVENT_SPEED_VIOLATION => 'Speed Violation',
        self::EVENT_GEOFENCE_ENTRY => 'Geofence Entry',
        self::EVENT_GEOFENCE_EXIT => 'Geofence Exit',
        self::EVENT_ENGINE_ON => 'Engine Started',
        self::EVENT_ENGINE_OFF => 'Engine Stopped',
        self::EVENT_IDLE_START => 'Idle Started',
        self::EVENT_IDLE_END => 'Idle Ended',
        self::EVENT_FUEL_ALERT => 'Fuel Alert',
        self::EVENT_MAINTENANCE_ALERT => 'Maintenance Alert',
        self::EVENT_PANIC_BUTTON => 'Panic Button Pressed',
        self::EVENT_BREAKDOWN => 'Vehicle Breakdown',
        self::EVENT_TRAFFIC_DELAY => 'Traffic Delay',
    ];

    // Alert severity levels
    public const SEVERITY_INFO = 'info';
    public const SEVERITY_WARNING = 'warning';
    public const SEVERITY_CRITICAL = 'critical';
    public const SEVERITY_EMERGENCY = 'emergency';

    public const SEVERITIES = [
        self::SEVERITY_INFO => 'Information',
        self::SEVERITY_WARNING => 'Warning',
        self::SEVERITY_CRITICAL => 'Critical',
        self::SEVERITY_EMERGENCY => 'Emergency',
    ];

    protected $fillable = [
        'vehicle_id',
        'driver_id',
        'trip_id',
        'assignment_id',
        'timestamp',
        'latitude',
        'longitude',
        'altitude',
        'speed_kph',
        'heading',
        'odometer_km',
        'fuel_level_percent',
        'engine_temp_c',
        'battery_voltage',
        'event_type',
        'event_description',
        'severity',
        'address',
        'location_accuracy',
        'satellite_count',
        'is_valid_gps',
        'distance_from_route',
        'eta_to_destination',
        'fuel_consumption_rate',
        'engine_hours',
        'idle_time_minutes',
        'harsh_acceleration_count',
        'harsh_braking_count',
        'harsh_cornering_count',
        'driver_behavior_score',
        'geofence_id',
        'checkpoint_id',
        'raw_data',
        'processed_at',
        'dispatcher_notified',
        'requires_action',
        'action_taken',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'timestamp' => 'datetime',
            'processed_at' => 'datetime',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'altitude' => 'decimal:2',
            'speed_kph' => 'decimal:2',
            'heading' => 'decimal:2',
            'odometer_km' => 'integer',
            'fuel_level_percent' => 'decimal:2',
            'engine_temp_c' => 'decimal:2',
            'battery_voltage' => 'decimal:2',
            'location_accuracy' => 'decimal:2',
            'satellite_count' => 'integer',
            'is_valid_gps' => 'boolean',
            'distance_from_route' => 'decimal:2',
            'eta_to_destination' => 'datetime',
            'fuel_consumption_rate' => 'decimal:3',
            'engine_hours' => 'decimal:2',
            'idle_time_minutes' => 'integer',
            'harsh_acceleration_count' => 'integer',
            'harsh_braking_count' => 'integer',
            'harsh_cornering_count' => 'integer',
            'driver_behavior_score' => 'decimal:2',
            'dispatcher_notified' => 'boolean',
            'requires_action' => 'boolean',
            'raw_data' => 'array',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | RELATIONSHIPS
    |--------------------------------------------------------------------------
    */

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }

    /*
    |--------------------------------------------------------------------------
    | SCOPES - DISPATCHER DASHBOARD FOCUSED
    |--------------------------------------------------------------------------
    */

    public function scopeForVehicle($query, int $vehicleId)
    {
        return $query->where('vehicle_id', $vehicleId);
    }

    public function scopeForDriver($query, int $driverId)
    {
        return $query->where('driver_id', $driverId);
    }

    public function scopeForTrip($query, int $tripId)
    {
        return $query->where('trip_id', $tripId);
    }

    public function scopeBetweenDates($query, string $startDate, string $endDate)
    {
        return $query->whereBetween('timestamp', [$startDate, $endDate]);
    }

    public function scopeEventType($query, string $eventType)
    {
        return $query->where('event_type', $eventType);
    }

    public function scopeLatest($query)
    {
        return $query->orderBy('timestamp', 'desc');
    }

    public function scopeActiveTrips($query)
    {
        return $query->whereHas('trip', function ($q) {
            $q->whereIn('status', [Trip::STATUS_IN_TRANSIT, Trip::STATUS_DISPATCHED]);
        });
    }

    public function scopeEmergencyEvents($query)
    {
        return $query->whereIn('event_type', [
            self::EVENT_EMERGENCY_STOP,
            self::EVENT_PANIC_BUTTON,
            self::EVENT_BREAKDOWN,
        ])->orWhere('severity', self::SEVERITY_EMERGENCY);
    }

    public function scopeCriticalEvents($query)
    {
        return $query->whereIn('severity', [self::SEVERITY_CRITICAL, self::SEVERITY_EMERGENCY]);
    }

    public function scopeRequiringAction($query)
    {
        return $query->where('requires_action', true)
                    ->where('action_taken', false);
    }

    public function scopeRecentPositions($query, int $minutes = 30)
    {
        return $query->where('timestamp', '>=', now()->subMinutes($minutes));
    }

    public function scopeValidGPS($query)
    {
        return $query->where('is_valid_gps', true)
                    ->whereNotNull('latitude')
                    ->whereNotNull('longitude');
    }

    public function scopeRouteDeviations($query)
    {
        return $query->where('event_type', self::EVENT_ROUTE_DEVIATION)
                    ->orWhere('distance_from_route', '>', 1000); // 1km deviation
    }

    /*
    |--------------------------------------------------------------------------
    | ACCESSORS & DISPATCHER HELPERS
    |--------------------------------------------------------------------------
    */

    public function getEventLabelAttribute(): string
    {
        return self::EVENT_TYPES[$this->event_type] ?? 'Unknown Event';
    }

    public function getSeverityLabelAttribute(): string
    {
        return self::SEVERITIES[$this->severity] ?? 'Unknown';
    }

    public function getSeverityColorAttribute(): string
    {
        return match($this->severity) {
            self::SEVERITY_INFO => 'blue',
            self::SEVERITY_WARNING => 'yellow',
            self::SEVERITY_CRITICAL => 'orange',
            self::SEVERITY_EMERGENCY => 'red',
            default => 'gray'
        };
    }

    public function getIsEmergencyAttribute(): bool
    {
        return in_array($this->event_type, [
            self::EVENT_EMERGENCY_STOP,
            self::EVENT_PANIC_BUTTON,
            self::EVENT_BREAKDOWN,
        ]) || $this->severity === self::SEVERITY_EMERGENCY;
    }

    public function getIsRecentAttribute(): bool
    {
        return $this->timestamp >= now()->subMinutes(5);
    }

    public function getFormattedLocationAttribute(): string
    {
        if ($this->address) {
            return $this->address;
        }

        return $this->latitude && $this->longitude 
            ? "{$this->latitude}, {$this->longitude}"
            : 'Location Unknown';
    }

    public function getTimeAgoAttribute(): string
    {
        return $this->timestamp->diffForHumans();
    }

    /*
    |--------------------------------------------------------------------------
    | DISPATCHER DASHBOARD METHODS
    |--------------------------------------------------------------------------
    */

    /**
     * Get latest position for each active vehicle
     */
    public static function getLatestPositionsForActiveVehicles(): \Illuminate\Database\Eloquent\Collection
    {
        return self::select('telematics_data.*')
            ->join('vehicles', 'telematics_data.vehicle_id', '=', 'vehicles.id')
            ->join('assignments', 'vehicles.id', '=', 'assignments.vehicle_id')
            ->join('trips', 'assignments.id', '=', 'trips.assignment_id')
            ->whereIn('trips.status', [Trip::STATUS_DISPATCHED, Trip::STATUS_IN_TRANSIT])
            ->whereIn('telematics_data.id', function ($query) {
                $query->selectRaw('MAX(id)')
                    ->from('telematics_data')
                    ->groupBy('vehicle_id');
            })
            ->with(['vehicle', 'driver', 'trip'])
            ->validGPS()
            ->latest('timestamp')
            ->get();
    }

    /**
     * Get emergency alerts requiring immediate dispatcher attention
     */
    public static function getEmergencyAlerts(): \Illuminate\Database\Eloquent\Collection
    {
        return self::emergencyEvents()
            ->with(['vehicle', 'driver', 'trip'])
            ->where('timestamp', '>=', now()->subHours(2))
            ->requiresAction()
            ->latest('timestamp')
            ->get();
    }

    /**
     * Get route deviations for dispatcher monitoring
     */
    public static function getRouteDeviations(): \Illuminate\Database\Eloquent\Collection
    {
        return self::routeDeviations()
            ->with(['vehicle', 'driver', 'trip'])
            ->where('timestamp', '>=', now()->subHours(1))
            ->latest('timestamp')
            ->get();
    }

    /**
     * Create emergency event
     */
    public static function createEmergencyEvent(
        int $vehicleId,
        int $driverId,
        string $eventType,
        float $latitude,
        float $longitude,
        ?string $description = null
    ): self {
        return self::create([
            'vehicle_id' => $vehicleId,
            'driver_id' => $driverId,
            'timestamp' => now(),
            'latitude' => $latitude,
            'longitude' => $longitude,
            'event_type' => $eventType,
            'event_description' => $description,
            'severity' => self::SEVERITY_EMERGENCY,
            'requires_action' => true,
            'dispatcher_notified' => false,
            'is_valid_gps' => true,
        ]);
    }

    /**
     * Mark as dispatcher notified
     */
    public function markDispatcherNotified(): void
    {
        $this->update([
            'dispatcher_notified' => true,
            'processed_at' => now(),
        ]);
    }

    /**
     * Record dispatcher action taken
     */
    public function recordAction(string $action, ?string $notes = null): void
    {
        $this->update([
            'action_taken' => true,
            'notes' => $notes,
            'processed_at' => now(),
        ]);
    }

    /**
     * Calculate driver behavior metrics
     */
    public function calculateBehaviorScore(): float
    {
        $score = 100;

        // Deduct points for harsh events
        $score -= ($this->harsh_acceleration_count * 2);
        $score -= ($this->harsh_braking_count * 2);
        $score -= ($this->harsh_cornering_count * 1.5);

        // Speed violations
        if ($this->event_type === self::EVENT_SPEED_VIOLATION) {
            $score -= 10;
        }

        return max(0, min(100, $score));
    }

    /**
     * Check if position indicates vehicle is stopped
     */
    public function isVehicleStopped(): bool
    {
        return $this->speed_kph < 5; // Less than 5 km/h considered stopped
    }

    /**
     * Check if vehicle is idling
     */
    public function isVehicleIdling(): bool
    {
        return $this->isVehicleStopped() && $this->engine_hours > 0;
    }

    /**
     * Get distance from planned route
     */
    public function getRouteDeviationDistance(): float
    {
        return $this->distance_from_route ?? 0;
    }

    /**
     * Check if significant route deviation
     */
    public function hasSignificantDeviation(): bool
    {
        return $this->getRouteDeviationDistance() > 500; // 500m deviation threshold
    }
}
