<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class TripReportSummary extends Model
{
    use HasFactory;

    // Report period constants
    public const PERIOD_DAILY = 'daily';
    public const PERIOD_WEEKLY = 'weekly';
    public const PERIOD_MONTHLY = 'monthly';
    public const PERIOD_QUARTERLY = 'quarterly';
    public const PERIOD_YEARLY = 'yearly';

    public const PERIODS = [
        self::PERIOD_DAILY => 'Daily',
        self::PERIOD_WEEKLY => 'Weekly',
        self::PERIOD_MONTHLY => 'Monthly',
        self::PERIOD_QUARTERLY => 'Quarterly',
        self::PERIOD_YEARLY => 'Yearly',
    ];

    // Report status constants
    public const STATUS_DRAFT = 'draft';
    public const STATUS_FINAL = 'final';
    public const STATUS_ARCHIVED = 'archived';

    public const STATUSES = [
        self::STATUS_DRAFT => 'Draft',
        self::STATUS_FINAL => 'Final',
        self::STATUS_ARCHIVED => 'Archived',
    ];

    protected $fillable = [
        'report_date',
        'report_period',
        'period_start',
        'period_end',
        'total_trips',
        'completed_trips',
        'cancelled_trips',
        'delayed_trips',
        'incident_trips',
        'total_distance_km',
        'average_distance_km',
        'total_duration_hours',
        'average_duration_minutes',
        'total_fuel_used_litres',
        'total_fuel_cost',
        'average_fuel_efficiency_kmpl',
        'total_trip_cost',
        'average_cost_per_km',
        'average_cost_per_trip',
        'active_vehicles',
        'vehicle_utilization_rate',
        'average_trips_per_vehicle',
        'active_drivers',
        'average_trips_per_driver',
        'driver_incidents',
        'maintenance_triggered',
        'maintenance_cost',
        'vehicles_due_maintenance',
        'average_route_efficiency',
        'route_deviations',
        'total_passengers',
        'average_passengers_per_trip',
        'passenger_satisfaction_score',
        'compliance_violations',
        'safety_incidents',
        'late_returns',
        'generated_by',
        'generated_at',
        'detailed_breakdown',
        'summary_notes',
        'report_status',
    ];

    protected $casts = [
        'report_date' => 'date',
        'period_start' => 'date',
        'period_end' => 'date',
        'generated_at' => 'datetime',
        'detailed_breakdown' => 'array',
        'total_distance_km' => 'decimal:2',
        'average_distance_km' => 'decimal:2',
        'total_fuel_used_litres' => 'decimal:2',
        'total_fuel_cost' => 'decimal:2',
        'average_fuel_efficiency_kmpl' => 'decimal:2',
        'total_trip_cost' => 'decimal:2',
        'average_cost_per_km' => 'decimal:2',
        'average_cost_per_trip' => 'decimal:2',
        'vehicle_utilization_rate' => 'decimal:2',
        'average_trips_per_vehicle' => 'decimal:2',
        'average_trips_per_driver' => 'decimal:2',
        'maintenance_cost' => 'decimal:2',
        'average_route_efficiency' => 'decimal:2',
        'average_passengers_per_trip' => 'decimal:2',
        'passenger_satisfaction_score' => 'decimal:2',
    ];

    /*
    |--------------------------------------------------------------------------
    | RELATIONSHIPS
    |--------------------------------------------------------------------------
    */

    /**
     * Get the user who generated this report
     */
    public function generatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }

    /*
    |--------------------------------------------------------------------------
    | SCOPES
    |--------------------------------------------------------------------------
    */

    /**
     * Scope for reports by period
     */
    public function scopeByPeriod($query, $period)
    {
        return $query->where('report_period', $period);
    }

    /**
     * Scope for reports by status
     */
    public function scopeByStatus($query, $status)
    {
        return $query->where('report_status', $status);
    }

    /**
     * Scope for final reports
     */
    public function scopeFinal($query)
    {
        return $query->where('report_status', self::STATUS_FINAL);
    }

    /**
     * Scope for recent reports
     */
    public function scopeRecent($query, $days = 30)
    {
        return $query->where('report_date', '>=', Carbon::now()->subDays($days));
    }

    /*
    |--------------------------------------------------------------------------
    | ACCESSORS & MUTATORS
    |--------------------------------------------------------------------------
    */

    /**
     * Get the report period label
     */
    public function getPeriodLabelAttribute()
    {
        return self::PERIODS[$this->report_period] ?? $this->report_period;
    }

    /**
     * Get the report status label
     */
    public function getStatusLabelAttribute()
    {
        return self::STATUSES[$this->report_status] ?? $this->report_status;
    }

    /**
     * Get completion rate percentage
     */
    public function getCompletionRateAttribute()
    {
        if ($this->total_trips == 0) {
            return 0;
        }

        return round(($this->completed_trips / $this->total_trips) * 100, 2);
    }

    /**
     * Get cancellation rate percentage
     */
    public function getCancellationRateAttribute()
    {
        if ($this->total_trips == 0) {
            return 0;
        }

        return round(($this->cancelled_trips / $this->total_trips) * 100, 2);
    }

    /**
     * Get incident rate percentage
     */
    public function getIncidentRateAttribute()
    {
        if ($this->total_trips == 0) {
            return 0;
        }

        return round(($this->incident_trips / $this->total_trips) * 100, 2);
    }

    /**
     * Get period description
     */
    public function getPeriodDescriptionAttribute()
    {
        return $this->period_start->format('M d, Y') . ' - ' . $this->period_end->format('M d, Y');
    }

    /*
    |--------------------------------------------------------------------------
    | STATIC METHODS FOR REPORT GENERATION
    |--------------------------------------------------------------------------
    */

    /**
     * Generate a monthly report for a given month
     */
    public static function generateMonthlyReport(int $year, int $month, int $userId = null): self
    {
        $startDate = Carbon::create($year, $month, 1)->startOfMonth();
        $endDate = $startDate->copy()->endOfMonth();

        return self::generateReport(self::PERIOD_MONTHLY, $startDate, $endDate, $userId);
    }

    /**
     * Generate a report for a specific period
     */
    public static function generateReport(
        string $period,
        Carbon $startDate,
        Carbon $endDate,
        int $userId = null
    ): self {
        // Check if report already exists
        $existing = self::where('report_period', $period)
            ->where('period_start', $startDate->toDateString())
            ->where('period_end', $endDate->toDateString())
            ->first();

        if ($existing) {
            return $existing->regenerateData($userId);
        }

        $report = new self();
        $report->report_period = $period;
        $report->period_start = $startDate;
        $report->period_end = $endDate;
        $report->report_date = Carbon::now()->toDateString();
        $report->generated_by = $userId ?? auth()->id();
        $report->generated_at = Carbon::now();
        $report->report_status = self::STATUS_DRAFT;

        return $report->calculateMetrics()->save() ? $report : $report;
    }

    /**
     * Regenerate report data
     */
    public function regenerateData(int $userId = null): self
    {
        $this->generated_by = $userId ?? auth()->id();
        $this->generated_at = Carbon::now();
        $this->report_status = self::STATUS_DRAFT;

        return $this->calculateMetrics()->save() ? $this : $this;
    }

    /**
     * Calculate all metrics for the report period
     */
    public function calculateMetrics(): self
    {
        $completions = TripCompletion::with(['trip'])
            ->whereBetween('completed_at', [$this->period_start, $this->period_end])
            ->get();

        $trips = Trip::whereBetween('created_at', [$this->period_start, $this->period_end])->get();

        // Basic trip statistics
        $this->total_trips = $trips->count();
        $this->completed_trips = $trips->where('status', Trip::STATUS_COMPLETED)->count();
        $this->cancelled_trips = $trips->where('status', Trip::STATUS_CANCELLED)->count();
        $this->delayed_trips = $trips->where('status', Trip::STATUS_DELAYED)->count();
        $this->incident_trips = $trips->where('status', Trip::STATUS_INCIDENT)->count();

        // Distance and time metrics
        $this->total_distance_km = $completions->sum('total_distance_km');
        $this->average_distance_km = $completions->avg('total_distance_km') ?? 0;
        $this->total_duration_hours = round($completions->sum('total_duration_minutes') / 60, 2);
        $this->average_duration_minutes = $completions->avg('total_duration_minutes') ?? 0;

        // Fuel metrics
        $this->total_fuel_used_litres = $completions->sum('fuel_used_litres');
        $this->total_fuel_cost = $completions->sum('fuel_cost');
        $this->average_fuel_efficiency_kmpl = $completions->avg('fuel_efficiency_kmpl') ?? 0;

        // Cost analysis
        $this->total_trip_cost = $completions->sum('total_cost');
        $this->average_cost_per_km = $completions->avg('cost_per_km') ?? 0;
        $this->average_cost_per_trip = $completions->avg('total_cost') ?? 0;

        // Vehicle utilization
        $this->active_vehicles = $trips->pluck('assignment.vehicle_id')->unique()->count();
        $totalVehicles = Vehicle::count();
        $this->vehicle_utilization_rate = $totalVehicles > 0 ? 
            round(($this->active_vehicles / $totalVehicles) * 100, 2) : 0;
        $this->average_trips_per_vehicle = $this->active_vehicles > 0 ? 
            round($this->total_trips / $this->active_vehicles, 2) : 0;

        // Driver performance
        $this->active_drivers = $trips->pluck('assignment.driver_id')->unique()->count();
        $this->average_trips_per_driver = $this->active_drivers > 0 ? 
            round($this->total_trips / $this->active_drivers, 2) : 0;

        // Maintenance impact
        $this->maintenance_triggered = $completions->where('maintenance_required', true)->count();
        $this->maintenance_cost = $completions->sum('expense_breakdown.maintenance') ?? 0;

        // Route efficiency
        $this->average_route_efficiency = $completions->avg('route_efficiency_score') ?? 0;

        // Passenger metrics
        $this->total_passengers = $trips->sum('passenger_count');
        $this->average_passengers_per_trip = $trips->avg('passenger_count') ?? 0;

        // Compliance metrics
        $this->late_returns = $completions->where('variance_status', 'late')->count();

        // Detailed breakdown
        $this->detailed_breakdown = [
            'trips_by_status' => [
                'completed' => $this->completed_trips,
                'cancelled' => $this->cancelled_trips,
                'delayed' => $this->delayed_trips,
                'incident' => $this->incident_trips,
            ],
            'efficiency_metrics' => [
                'fuel_efficiency' => $this->average_fuel_efficiency_kmpl,
                'cost_efficiency' => $this->average_cost_per_km,
                'route_efficiency' => $this->average_route_efficiency,
            ],
            'performance_indicators' => [
                'completion_rate' => $this->completion_rate,
                'cancellation_rate' => $this->cancellation_rate,
                'incident_rate' => $this->incident_rate,
            ],
        ];

        return $this;
    }

    /**
     * Finalize the report
     */
    public function finalize(): self
    {
        $this->update(['report_status' => self::STATUS_FINAL]);
        return $this;
    }

    /**
     * Archive the report
     */
    public function archive(): self
    {
        $this->update(['report_status' => self::STATUS_ARCHIVED]);
        return $this;
    }

    /**
     * Get report summary for dashboard
     */
    public function getSummaryData(): array
    {
        return [
            'period' => $this->period_description,
            'total_trips' => $this->total_trips,
            'completion_rate' => $this->completion_rate,
            'total_distance' => $this->total_distance_km,
            'total_cost' => $this->total_trip_cost,
            'fuel_efficiency' => $this->average_fuel_efficiency_kmpl,
            'vehicle_utilization' => $this->vehicle_utilization_rate,
            'maintenance_alerts' => $this->maintenance_triggered,
        ];
    }
}