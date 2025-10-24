<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class TripCompletion extends Model
{
    use HasFactory;

    // Vehicle condition constants
    public const CONDITION_EXCELLENT = 'excellent';
    public const CONDITION_GOOD = 'good';
    public const CONDITION_FAIR = 'fair';
    public const CONDITION_POOR = 'poor';

    public const CONDITIONS = [
        self::CONDITION_EXCELLENT => 'Excellent',
        self::CONDITION_GOOD => 'Good',
        self::CONDITION_FAIR => 'Fair',
        self::CONDITION_POOR => 'Poor',
    ];

    protected $fillable = [
        'trip_id',
        'start_odometer_km',
        'end_odometer_km',
        'total_distance_km',
        'fuel_used_litres',
        'fuel_cost',
        'fuel_efficiency_kmpl',
        'fuel_refills',
        'actual_departure',
        'actual_return',
        'total_duration_minutes',
        'planned_duration_minutes',
        'duration_variance_minutes',
        'vehicle_condition_start',
        'vehicle_condition_end',
        'issues_reported',
        'maintenance_notes',
        'maintenance_required',
        'completion_remarks',
        'passenger_feedback',
        'route_efficiency_score',
        'completed_by',
        'verified_by',
        'completed_at',
        'verified_at',
        'is_verified',
        'total_cost',
        'cost_per_km',
        'expense_breakdown',
        'is_archived',
        'archived_at',
    ];

    protected $casts = [
        'fuel_refills' => 'array',
        'passenger_feedback' => 'array',
        'expense_breakdown' => 'array',
        'actual_departure' => 'datetime',
        'actual_return' => 'datetime',
        'completed_at' => 'datetime',
        'verified_at' => 'datetime',
        'archived_at' => 'datetime',
        'maintenance_required' => 'boolean',
        'is_verified' => 'boolean',
        'is_archived' => 'boolean',
        'start_odometer_km' => 'decimal:2',
        'end_odometer_km' => 'decimal:2',
        'total_distance_km' => 'decimal:2',
        'fuel_used_litres' => 'decimal:2',
        'fuel_cost' => 'decimal:2',
        'fuel_efficiency_kmpl' => 'decimal:2',
        'route_efficiency_score' => 'decimal:2',
        'total_cost' => 'decimal:2',
        'cost_per_km' => 'decimal:2',
    ];

    /*
    |--------------------------------------------------------------------------
    | RELATIONSHIPS
    |--------------------------------------------------------------------------
    */

    /**
     * Get the trip this completion belongs to
     */
    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }

    /**
     * Get the user who completed this trip
     */
    public function completedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    /**
     * Get the user who verified this completion
     */
    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /*
    |--------------------------------------------------------------------------
    | SCOPES
    |--------------------------------------------------------------------------
    */

    /**
     * Scope for verified completions
     */
    public function scopeVerified($query)
    {
        return $query->where('is_verified', true);
    }

    /**
     * Scope for unverified completions
     */
    public function scopeUnverified($query)
    {
        return $query->where('is_verified', false);
    }

    /**
     * Scope for completions requiring maintenance
     */
    public function scopeMaintenanceRequired($query)
    {
        return $query->where('maintenance_required', true);
    }

    /**
     * Scope for archived completions
     */
    public function scopeArchived($query)
    {
        return $query->where('is_archived', true);
    }

    /**
     * Scope for completions in date range
     */
    public function scopeInPeriod($query, $startDate, $endDate)
    {
        return $query->whereBetween('completed_at', [$startDate, $endDate]);
    }

    /*
    |--------------------------------------------------------------------------
    | ACCESSORS & MUTATORS
    |--------------------------------------------------------------------------
    */

    /**
     * Get the vehicle condition start label
     */
    public function getConditionStartLabelAttribute()
    {
        return self::CONDITIONS[$this->vehicle_condition_start] ?? $this->vehicle_condition_start;
    }

    /**
     * Get the vehicle condition end label
     */
    public function getConditionEndLabelAttribute()
    {
        return self::CONDITIONS[$this->vehicle_condition_end] ?? $this->vehicle_condition_end;
    }

    /**
     * Get duration in human readable format
     */
    public function getDurationFormattedAttribute()
    {
        if (!$this->total_duration_minutes) {
            return null;
        }

        $hours = floor($this->total_duration_minutes / 60);
        $minutes = $this->total_duration_minutes % 60;

        return $hours > 0 ? "{$hours}h {$minutes}m" : "{$minutes}m";
    }

    /**
     * Get variance status (early/on-time/late)
     */
    public function getVarianceStatusAttribute()
    {
        if (!$this->duration_variance_minutes) {
            return 'on-time';
        }

        return $this->duration_variance_minutes > 0 ? 'late' : 'early';
    }

    /**
     * Get variance color for UI
     */
    public function getVarianceColorAttribute()
    {
        return match($this->variance_status) {
            'early' => 'success',
            'on-time' => 'info',
            'late' => 'warning',
            default => 'neutral'
        };
    }

    /**
     * Check if fuel efficiency is good
     */
    public function getIsFuelEfficientAttribute()
    {
        if (!$this->fuel_efficiency_kmpl) {
            return null;
        }

        // Assuming 12+ km/l is good efficiency
        return $this->fuel_efficiency_kmpl >= 12;
    }

    /**
     * Get condition change status
     */
    public function getConditionChangeAttribute()
    {
        if (!$this->vehicle_condition_start || !$this->vehicle_condition_end) {
            return null;
        }

        $conditions = array_keys(self::CONDITIONS);
        $startIndex = array_search($this->vehicle_condition_start, $conditions);
        $endIndex = array_search($this->vehicle_condition_end, $conditions);

        if ($startIndex === $endIndex) {
            return 'unchanged';
        }

        return $endIndex > $startIndex ? 'deteriorated' : 'improved';
    }

    /*
    |--------------------------------------------------------------------------
    | HELPER METHODS
    |--------------------------------------------------------------------------
    */

    /**
     * Calculate and set derived values
     */
    public function calculateMetrics(): self
    {
        // Calculate total distance
        if ($this->start_odometer_km && $this->end_odometer_km) {
            $this->total_distance_km = $this->end_odometer_km - $this->start_odometer_km;
        }

        // Calculate duration
        if ($this->actual_departure && $this->actual_return) {
            $this->total_duration_minutes = $this->actual_departure->diffInMinutes($this->actual_return);
        }

        // Calculate duration variance
        if ($this->total_duration_minutes && $this->planned_duration_minutes) {
            $this->duration_variance_minutes = $this->total_duration_minutes - $this->planned_duration_minutes;
        }

        // Calculate fuel efficiency
        if ($this->fuel_used_litres && $this->total_distance_km && $this->fuel_used_litres > 0) {
            $this->fuel_efficiency_kmpl = $this->total_distance_km / $this->fuel_used_litres;
        }

        // Calculate cost per km
        if ($this->total_cost && $this->total_distance_km && $this->total_distance_km > 0) {
            $this->cost_per_km = $this->total_cost / $this->total_distance_km;
        }

        return $this;
    }

    /**
     * Complete a trip with comprehensive data
     */
    public static function completeTrip(
        Trip $trip,
        array $completionData,
        int $userId = null
    ): self {
        $completion = new self($completionData);
        $completion->trip_id = $trip->id;
        $completion->completed_by = $userId ?? auth()->id();
        $completion->completed_at = Carbon::now();

        // Set planned duration from trip
        if ($trip->scheduled_departure && $trip->scheduled_return) {
            $completion->planned_duration_minutes = $trip->scheduled_departure->diffInMinutes($trip->scheduled_return);
        }

        // Calculate metrics
        $completion->calculateMetrics();
        $completion->save();

        // Update trip status
        $trip->update(['status' => Trip::STATUS_COMPLETED]);

        // Check if maintenance is required
        $completion->checkMaintenanceRequirements();

        return $completion;
    }

    /**
     * Verify the completion
     */
    public function verify(int $userId = null): self
    {
        $this->update([
            'is_verified' => true,
            'verified_by' => $userId ?? auth()->id(),
            'verified_at' => Carbon::now(),
        ]);

        return $this;
    }

    /**
     * Archive the completion
     */
    public function archive(): self
    {
        $this->update([
            'is_archived' => true,
            'archived_at' => Carbon::now(),
        ]);

        return $this;
    }

    /**
     * Check if maintenance is required based on completion data
     */
    public function checkMaintenanceRequirements(): void
    {
        $maintenanceRequired = false;

        // Check vehicle condition deterioration
        if ($this->condition_change === 'deteriorated') {
            $maintenanceRequired = true;
        }

        // Check if issues were reported
        if ($this->issues_reported) {
            $maintenanceRequired = true;
        }

        // Check mileage thresholds (example: every 10,000 km)
        if ($this->end_odometer_km && $this->end_odometer_km % 10000 < 100) {
            $maintenanceRequired = true;
        }

        // Check fuel efficiency (if significantly below average)
        if ($this->fuel_efficiency_kmpl && $this->fuel_efficiency_kmpl < 8) {
            $maintenanceRequired = true;
        }

        if ($maintenanceRequired) {
            $this->update(['maintenance_required' => true]);

            // TODO: Create maintenance reminder/alert
            // MaintenanceSchedule::createFromTripCompletion($this);
        }
    }

    /**
     * Get completion summary for reporting
     */
    public function getSummaryData(): array
    {
        return [
            'trip_id' => $this->trip_id,
            'distance' => $this->total_distance_km,
            'duration' => $this->total_duration_minutes,
            'fuel_used' => $this->fuel_used_litres,
            'fuel_efficiency' => $this->fuel_efficiency_kmpl,
            'total_cost' => $this->total_cost,
            'cost_per_km' => $this->cost_per_km,
            'variance_status' => $this->variance_status,
            'condition_change' => $this->condition_change,
            'maintenance_required' => $this->maintenance_required,
            'completed_at' => $this->completed_at,
            'is_verified' => $this->is_verified,
        ];
    }
}