<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class MaintenanceSchedule extends Model
{
    use HasFactory;

    protected $fillable = [
        'vehicle_id',
        'schedule_name',
        'maintenance_type',
        'frequency_type',
        'frequency_value',
        'frequency_mileage',
        'frequency_days',
        'last_performed',
        'next_due_date',
        'next_due_mileage',
        'is_active',
        'description',
        'estimated_cost',
        'created_by',
    ];

    protected $casts = [
        'last_performed' => 'date',
        'next_due_date' => 'date',
        'frequency_value' => 'integer',
        'frequency_mileage' => 'integer',
        'frequency_days' => 'integer',
        'next_due_mileage' => 'integer',
        'is_active' => 'boolean',
        'estimated_cost' => 'decimal:2',
    ];

    const MAINTENANCE_TYPES = [
        'preventive' => 'Preventive Maintenance',
        'inspection' => 'Inspection',
        'oil_change' => 'Oil Change',
        'tire_rotation' => 'Tire Rotation',
        'brake_inspection' => 'Brake Inspection',
        'engine_service' => 'Engine Service',
        'transmission_service' => 'Transmission Service',
    ];

    const FREQUENCY_TYPES = [
        'mileage' => 'Mileage-based',
        'time' => 'Time-based',
        'both' => 'Both Mileage and Time',
    ];

    /**
     * Get the vehicle this schedule belongs to
     */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /**
     * Get the user who created this schedule
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Check if maintenance is due based on mileage
     */
    public function isDueBymileage($currentMileage): bool
    {
        if (!$this->next_due_mileage || !$currentMileage) {
            return false;
        }

        return $currentMileage >= $this->next_due_mileage;
    }

    /**
     * Check if maintenance is due based on date
     */
    public function isDueByDate(): bool
    {
        if (!$this->next_due_date) {
            return false;
        }

        return $this->next_due_date <= now();
    }

    /**
     * Check if maintenance is due (either by mileage or date)
     */
    public function isDue($currentMileage = null): bool
    {
        switch ($this->frequency_type) {
            case 'mileage':
                return $this->isDueBymileage($currentMileage);
            case 'time':
                return $this->isDueByDate();
            case 'both':
                return $this->isDueBymileage($currentMileage) || $this->isDueByDate();
            default:
                return false;
        }
    }

    /**
     * Calculate next due date based on frequency
     */
    public function calculateNextDueDate(): ?Carbon
    {
        if (!$this->last_performed || !$this->frequency_days) {
            return null;
        }

        return Carbon::parse($this->last_performed)->addDays($this->frequency_days);
    }

    /**
     * Calculate next due mileage based on frequency
     */
    public function calculateNextDueMileage($currentMileage): ?int
    {
        if (!$currentMileage || !$this->frequency_mileage) {
            return null;
        }

        return $currentMileage + $this->frequency_mileage;
    }

    /**
     * Update next due dates after maintenance completion
     */
    public function updateNextDue($currentMileage = null): void
    {
        $this->last_performed = now();
        
        if ($this->frequency_type === 'time' || $this->frequency_type === 'both') {
            $this->next_due_date = $this->calculateNextDueDate();
        }
        
        if (($this->frequency_type === 'mileage' || $this->frequency_type === 'both') && $currentMileage) {
            $this->next_due_mileage = $this->calculateNextDueMileage($currentMileage);
        }
        
        $this->save();
    }

    /**
     * Scope for active schedules
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope for schedules due for specific vehicle
     */
    public function scopeDueForVehicle($query, $vehicleId, $currentMileage = null)
    {
        return $query->where('vehicle_id', $vehicleId)
                    ->where('is_active', true)
                    ->where(function ($q) use ($currentMileage) {
                        // Time-based due
                        $q->where(function ($subQ) {
                            $subQ->where('frequency_type', 'time')
                                 ->where('next_due_date', '<=', now());
                        })
                        // Mileage-based due
                        ->orWhere(function ($subQ) use ($currentMileage) {
                            if ($currentMileage) {
                                $subQ->where('frequency_type', 'mileage')
                                     ->where('next_due_mileage', '<=', $currentMileage);
                            }
                        })
                        // Both conditions
                        ->orWhere(function ($subQ) use ($currentMileage) {
                            $subQ->where('frequency_type', 'both')
                                 ->where(function ($bothQ) use ($currentMileage) {
                                     $bothQ->where('next_due_date', '<=', now());
                                     if ($currentMileage) {
                                         $bothQ->orWhere('next_due_mileage', '<=', $currentMileage);
                                     }
                                 });
                        });
                    });
    }
}