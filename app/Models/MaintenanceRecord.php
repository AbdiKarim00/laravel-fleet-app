<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;
use App\Models\Vehicle;
use App\Models\User;


class MaintenanceRecord extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'vehicle_id',
        'assigned_mechanic_id',
        'maintenance_type',
        'title',
        'description',
        'scheduled_date',
        'started_at',
        'completed_at',
        'status',
        'priority',
        'estimated_cost',
        'actual_cost',
        'current_mileage',
        'parts_used',
        'labor_details',
        'notes',
        'completion_notes',
        'approved_by',
        'approved_at',
        'is_recurring',
        'recurrence_pattern',
        'parent_maintenance_id',
    ];

    protected $casts = [
        'scheduled_date' => 'datetime',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'approved_at' => 'datetime',
        'is_recurring' => 'boolean',
        'estimated_cost' => 'decimal:2',
        'actual_cost' => 'decimal:2',
    ];

    // Relationships
    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function assignedMechanic()
    {
        return $this->belongsTo(User::class, 'assigned_mechanic_id');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }



    public function parentMaintenance()
    {
        return $this->belongsTo(MaintenanceRecord::class, 'parent_maintenance_id');
    }

    public function childMaintenances()
    {
        return $this->hasMany(MaintenanceRecord::class, 'parent_maintenance_id');
    }

    // Scopes
    public function scopePending($query)
    {
        return $query->where('status', 'PENDING');
    }

    public function scopeInProgress($query)
    {
        return $query->where('status', 'IN_PROGRESS');
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'COMPLETED');
    }

    public function scopeOverdue($query)
    {
        return $query->where('scheduled_date', '<', now())
                    ->whereIn('status', ['PENDING', 'IN_PROGRESS']);
    }

    public function scopeUpcoming($query, $days = 7)
    {
        return $query->where('scheduled_date', '>=', now())
                    ->where('scheduled_date', '<=', now()->addDays($days))
                    ->whereIn('status', ['PENDING']);
    }

    // Helpers
    public function isOverdue(): bool
    {
        return $this->scheduled_date < now() && 
               in_array($this->status, ['PENDING', 'IN_PROGRESS']);
    }

    public function isUpcoming($days = 7): bool
    {
        return $this->scheduled_date > now() && 
               $this->scheduled_date <= now()->addDays($days) &&
               $this->status === 'PENDING';
    }

    public function markAsInProgress()
    {
        $this->status = 'IN_PROGRESS';
        $this->started_at = now();
        $this->save();
    }

    public function complete(array $data = [])
    {
        $this->status = 'COMPLETED';
        $this->completed_at = now();
        $this->fill($data);
        $this->save();

        // Update vehicle's last service date and mileage
        if ($this->vehicle) {
            $this->vehicle->last_service_date = now();
            if ($this->current_mileage) {
                $this->vehicle->current_mileage = $this->current_mileage;
            }
            $this->vehicle->save();
        }
    }
}
