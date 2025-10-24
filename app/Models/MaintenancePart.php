<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaintenancePart extends Model
{
    use HasFactory;

    protected $fillable = [
        'maintenance_id',
        'inventory_part_id',
        'part_name',
        'part_number',
        'quantity',
        'unit_cost',
        'total_cost',
        'supplier',
        'warranty_period',
        'description',
        'source_type', // 'inventory' or 'external'
    ];

    protected $casts = [
        'quantity' => 'integer',
        'unit_cost' => 'decimal:2',
        'total_cost' => 'decimal:2',
    ];

    /**
     * Get the maintenance this part belongs to
     */
    public function maintenance(): BelongsTo
    {
        return $this->belongsTo(Maintenance::class);
    }

    /**
     * Get the inventory part (if sourced from inventory)
     */
    public function inventoryPart(): BelongsTo
    {
        return $this->belongsTo(PartInventory::class, 'inventory_part_id');
    }

    /**
     * Calculate total cost based on quantity and unit cost
     */
    public function calculateTotalCost(): void
    {
        $this->total_cost = $this->quantity * $this->unit_cost;
    }

    /**
     * Boot method to auto-calculate total cost
     */
    protected static function boot()
    {
        parent::boot();

        static::saving(function ($part) {
            if ($part->quantity && $part->unit_cost) {
                $part->total_cost = $part->quantity * $part->unit_cost;
            }
        });
    }
}