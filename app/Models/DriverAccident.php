<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class DriverAccident extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'driver_id',
        'vehicle_id',
        'accident_date',
        'location',
        'description',
        'severity',
        'damage_cost',
        'injuries',
        'police_report_number',
        'insurance_claim_number',
        'status',
        'reported_by',
        'notes'
    ];

    protected $casts = [
        'accident_date' => 'datetime',
        'damage_cost' => 'decimal:2',
        'injuries' => 'boolean',
    ];

    /**
     * Get the driver involved in the accident
     */
    public function driver()
    {
        return $this->belongsTo(Driver::class);
    }

    /**
     * Get the vehicle involved in the accident
     */
    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class);
    }

    /**
     * Get the user who reported the accident
     */
    public function reportedBy()
    {
        return $this->belongsTo(User::class, 'reported_by');
    }
}