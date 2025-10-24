<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class DriverAvailability extends Model
{
    use HasFactory;

    protected $fillable = [
        'driver_id',
        'status',
        'start_date',
        'end_date',
        'reason',
        'notes',
        'updated_by',
    ];

    protected $casts = [
        'start_date' => 'datetime',
        'end_date' => 'datetime',
    ];

    /**
     * Get the driver that owns the availability record
     */
    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    /**
     * Get the user who updated the availability
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Scope for current availability records
     */
    public function scopeCurrent($query)
    {
        return $query->where('start_date', '<=', Carbon::now())
                    ->where(function($q) {
                        $q->whereNull('end_date')
                          ->orWhere('end_date', '>=', Carbon::now());
                    });
    }

    /**
     * Scope for specific status
     */
    public function scopeStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Scope for active records (not ended)
     */
    public function scopeActive($query)
    {
        return $query->whereNull('end_date')
                    ->orWhere('end_date', '>=', Carbon::now());
    }

    /**
     * Check if availability record is currently active
     */
    public function getIsActiveAttribute(): bool
    {
        $now = Carbon::now();
        return $this->start_date <= $now && 
               ($this->end_date === null || $this->end_date >= $now);
    }

    /**
     * Get duration of availability period
     */
    public function getDurationAttribute(): ?int
    {
        if (!$this->end_date) {
            return Carbon::parse($this->start_date)->diffInDays(Carbon::now());
        }
        
        return Carbon::parse($this->start_date)->diffInDays($this->end_date);
    }

    /**
     * Get status color for UI
     */
    public function getStatusColorAttribute(): string
    {
        return match($this->status) {
            'available' => 'green',
            'assigned' => 'blue',
            'on_leave' => 'yellow',
            'sick_leave' => 'orange',
            'suspended' => 'red',
            'training' => 'purple',
            'inactive' => 'gray',
            default => 'gray',
        };
    }

    /**
     * Get status display name
     */
    public function getStatusDisplayAttribute(): string
    {
        return match($this->status) {
            'available' => 'Available',
            'assigned' => 'Assigned',
            'on_leave' => 'On Leave',
            'sick_leave' => 'Sick Leave',
            'suspended' => 'Suspended',
            'training' => 'In Training',
            'inactive' => 'Inactive',
            default => ucfirst(str_replace('_', ' ', $this->status)),
        };
    }

    /**
     * Check if this is a temporary status
     */
    public function getIsTemporaryAttribute(): bool
    {
        return in_array($this->status, ['on_leave', 'sick_leave', 'training']);
    }

    /**
     * Get remaining days if temporary status
     */
    public function getRemainingDaysAttribute(): ?int
    {
        if (!$this->is_temporary || !$this->end_date) {
            return null;
        }

        $remaining = Carbon::now()->diffInDays($this->end_date, false);
        return max(0, $remaining);
    }
}