<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class Trip extends Model
{
    use HasFactory;

    // Trip status constants
    public const STATUS_SCHEDULED = 'scheduled';
    public const STATUS_DISPATCHED = 'dispatched';
    public const STATUS_IN_TRANSIT = 'in_transit';
    public const STATUS_IN_PROGRESS = 'in_progress'; // Alias for in_transit
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_DELAYED = 'delayed';
    public const STATUS_INCIDENT = 'incident';

    public const STATUSES = [
        self::STATUS_SCHEDULED => 'Scheduled',
        self::STATUS_DISPATCHED => 'Dispatched',
        self::STATUS_IN_TRANSIT => 'In Transit',
        self::STATUS_IN_PROGRESS => 'In Progress',
        self::STATUS_COMPLETED => 'Completed',
        self::STATUS_CANCELLED => 'Cancelled',
        self::STATUS_DELAYED => 'Delayed',
        self::STATUS_INCIDENT => 'Incident',
    ];

    protected $fillable = [
        'trip_number',
        'assignment_id',
        'departure_location',
        'destinations',
        'scheduled_departure',
        'scheduled_return',
        'actual_departure',
        'actual_return',
        'route_details',
        'estimated_distance_km',
        'actual_distance_km',
        'passenger_list',
        'passenger_count',
        'status',
        'dispatch_document_url',
        'fuel_voucher_number',
        'authorized_fuel_amount',
        'checkpoints',
        'trip_notes',
        'completion_notes',
        'incident_notes',
        'dispatched_by',
        'completed_by',
        'dispatched_at',
        'completed_at',
    ];

    protected $casts = [
        'destinations' => 'array',
        'route_details' => 'array',
        'passenger_list' => 'array',
        'checkpoints' => 'array',
        'scheduled_departure' => 'datetime',
        'scheduled_return' => 'datetime',
        'actual_departure' => 'datetime',
        'actual_return' => 'datetime',
        'dispatched_at' => 'datetime',
        'completed_at' => 'datetime',
        'estimated_distance_km' => 'decimal:2',
        'actual_distance_km' => 'decimal:2',
        'authorized_fuel_amount' => 'decimal:2',
    ];

    /*
    |--------------------------------------------------------------------------
    | RELATIONSHIPS
    |--------------------------------------------------------------------------
    */

    /**
     * Get the assignment this trip belongs to
     */
    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }

    /**
     * Get the user who dispatched this trip
     */
    public function dispatchedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dispatched_by');
    }

    /**
     * Get the user who completed this trip
     */
    public function completedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    /**
     * Get the vehicle through assignment
     */
    public function vehicle()
    {
        return $this->hasOneThrough(
            Vehicle::class,
            Assignment::class,
            'id', // Foreign key on assignments table
            'id', // Foreign key on vehicles table
            'assignment_id', // Local key on trips table
            'vehicle_id' // Local key on assignments table
        );
    }

    /**
     * Get the driver through assignment
     */
    public function driver()
    {
        return $this->hasOneThrough(
            Driver::class,
            Assignment::class,
            'id', // Foreign key on assignments table
            'id', // Foreign key on drivers table
            'assignment_id', // Local key on trips table
            'driver_id' // Local key on assignments table
        );
    }

    /**
     * Get all trip logs for this trip
     */
    public function logs()
    {
        return $this->hasMany(TripLog::class)->orderBy('logged_at', 'desc');
    }

    /**
     * Get the latest trip log
     */
    public function latestLog()
    {
        return $this->hasOne(TripLog::class)->latest('logged_at');
    }

    /**
     * Get major status updates only
     */
    public function majorLogs()
    {
        return $this->hasMany(TripLog::class)
                   ->whereIn('status_update', [
                       TripLog::STATUS_DEPARTURE_CONFIRMED,
                       TripLog::STATUS_ARRIVED_DESTINATION,
                       TripLog::STATUS_RETURNED_BASE,
                       TripLog::STATUS_INCIDENT,
                       TripLog::STATUS_COMPLETED,
                   ])
                   ->orderBy('logged_at', 'desc');
    }

    /**
     * Get the trip completion record
     */
    public function completion()
    {
        return $this->hasOne(TripCompletion::class);
    }

    /*
    |--------------------------------------------------------------------------
    | SCOPES
    |--------------------------------------------------------------------------
    */

    /**
     * Scope for active trips (scheduled, dispatched, in_transit)
     */
    public function scopeActive($query)
    {
        return $query->whereIn('status', [
            self::STATUS_SCHEDULED,
            self::STATUS_DISPATCHED,
            self::STATUS_IN_TRANSIT,
            self::STATUS_DELAYED
        ]);
    }

    /**
     * Scope for completed trips
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', self::STATUS_COMPLETED);
    }

    /**
     * Scope for trips scheduled for today
     */
    public function scopeToday($query)
    {
        return $query->whereDate('scheduled_departure', Carbon::today());
    }

    /**
     * Scope for overdue trips
     */
    public function scopeOverdue($query)
    {
        return $query->where('scheduled_return', '<', Carbon::now())
                    ->whereNotIn('status', [self::STATUS_COMPLETED, self::STATUS_CANCELLED]);
    }

    /*
    |--------------------------------------------------------------------------
    | ACCESSORS & MUTATORS
    |--------------------------------------------------------------------------
    */

    /**
     * Get the trip duration in hours
     */
    public function getDurationAttribute()
    {
        if ($this->actual_departure && $this->actual_return) {
            return $this->actual_departure->diffInHours($this->actual_return);
        }
        
        if ($this->scheduled_departure && $this->scheduled_return) {
            return $this->scheduled_departure->diffInHours($this->scheduled_return);
        }
        
        return null;
    }

    /**
     * Get the trip status badge color
     */
    public function getStatusColorAttribute()
    {
        return match($this->status) {
            self::STATUS_SCHEDULED => 'info',
            self::STATUS_DISPATCHED => 'warning',
            self::STATUS_IN_TRANSIT => 'primary',
            self::STATUS_COMPLETED => 'success',
            self::STATUS_CANCELLED => 'error',
            self::STATUS_DELAYED => 'warning',
            self::STATUS_INCIDENT => 'error',
            default => 'neutral'
        };
    }

    /**
     * Check if trip is overdue
     */
    public function getIsOverdueAttribute()
    {
        return $this->scheduled_return < Carbon::now() && 
               !in_array($this->status, [self::STATUS_COMPLETED, self::STATUS_CANCELLED]);
    }

    /**
     * Get primary destination
     */
    public function getPrimaryDestinationAttribute()
    {
        $destinations = $this->destinations ?? [];
        return $destinations[0] ?? 'Unknown';
    }

    /*
    |--------------------------------------------------------------------------
    | HELPER METHODS
    |--------------------------------------------------------------------------
    */

    /**
     * Generate unique trip number
     */
    public static function generateTripNumber()
    {
        $year = date('Y');
        $lastTrip = self::where('trip_number', 'like', "TRIP-{$year}-%")
                       ->orderBy('trip_number', 'desc')
                       ->first();
        
        if ($lastTrip) {
            $lastNumber = (int) substr($lastTrip->trip_number, -6);
            $newNumber = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }
        
        return 'TRIP-' . $year . '-' . str_pad($newNumber, 6, '0', STR_PAD_LEFT);
    }

    /**
     * Dispatch the trip
     */
    public function dispatch($userId = null)
    {
        $this->update([
            'status' => self::STATUS_DISPATCHED,
            'dispatched_by' => $userId ?? auth()->id(),
            'dispatched_at' => Carbon::now(),
        ]);

        // Update assignment status
        $this->assignment->update([
            'status' => Assignment::STATUS_SCHEDULED
        ]);

        return $this;
    }

    /**
     * Start the trip
     */
    public function start($userId = null)
    {
        $this->update([
            'status' => self::STATUS_IN_TRANSIT,
            'actual_departure' => Carbon::now(),
        ]);

        // Update assignment status
        $this->assignment->update([
            'status' => Assignment::STATUS_IN_PROGRESS
        ]);

        return $this;
    }

    /**
     * Complete the trip
     */
    public function complete($completionData = [], $userId = null)
    {
        $updateData = [
            'status' => self::STATUS_COMPLETED,
            'actual_return' => Carbon::now(),
            'completed_by' => $userId ?? auth()->id(),
            'completed_at' => Carbon::now(),
        ];

        if (isset($completionData['actual_distance_km'])) {
            $updateData['actual_distance_km'] = $completionData['actual_distance_km'];
        }

        if (isset($completionData['completion_notes'])) {
            $updateData['completion_notes'] = $completionData['completion_notes'];
        }

        $this->update($updateData);

        // Update assignment status
        $this->assignment->update([
            'status' => Assignment::STATUS_COMPLETED
        ]);

        return $this;
    }

    /**
     * Cancel the trip
     */
    public function cancel($reason = null, $userId = null)
    {
        $this->update([
            'status' => self::STATUS_CANCELLED,
            'completion_notes' => $reason,
            'completed_by' => $userId ?? auth()->id(),
            'completed_at' => Carbon::now(),
        ]);

        // Update assignment status
        $this->assignment->update([
            'status' => Assignment::STATUS_CANCELLED
        ]);

        return $this;
    }
}