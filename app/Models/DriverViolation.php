<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class DriverViolation extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'driver_id',
        'violation_type',
        'description',
        'violation_date',
        'fine_amount',
        'points',
        'status',
        'reported_by',
        'notes'
    ];

    protected $casts = [
        'violation_date' => 'datetime',
        'fine_amount' => 'decimal:2',
    ];

    /**
     * Get the driver that owns the violation
     */
    public function driver()
    {
        return $this->belongsTo(Driver::class);
    }

    /**
     * Get the user who reported the violation
     */
    public function reportedBy()
    {
        return $this->belongsTo(User::class, 'reported_by');
    }
}