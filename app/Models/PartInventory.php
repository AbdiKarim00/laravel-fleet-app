<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PartInventory extends Model
{
    use HasFactory;

    protected $table = 'parts_inventory';

    protected $fillable = [
        'part_name',
        'part_number',
        'category',
        'description',
        'unit_cost',
        'stock_quantity',
        'minimum_stock_level',
        'maximum_stock_level',
        'supplier',
        'supplier_part_number',
        'location',
        'warranty_period',
        'is_active',
        'last_restocked_at',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'unit_cost' => 'decimal:2',
        'stock_quantity' => 'integer',
        'minimum_stock_level' => 'integer',
        'maximum_stock_level' => 'integer',
        'is_active' => 'boolean',
        'last_restocked_at' => 'datetime',
    ];

    /**
     * Categories for parts organization
     */
    const CATEGORIES = [
        'engine' => 'Engine Parts',
        'transmission' => 'Transmission Parts',
        'brakes' => 'Brake System',
        'suspension' => 'Suspension & Steering',
        'electrical' => 'Electrical Components',
        'filters' => 'Filters & Fluids',
        'tires' => 'Tires & Wheels',
        'body' => 'Body & Interior',
        'hvac' => 'HVAC System',
        'tools' => 'Tools & Equipment',
        'consumables' => 'Consumables',
        'other' => 'Other',
    ];

    /**
     * Get maintenance parts that used this inventory item
     */
    public function maintenanceParts(): HasMany
    {
        return $this->hasMany(MaintenancePart::class, 'inventory_part_id');
    }

    /**
     * Check if part is low stock
     */
    public function isLowStock(): bool
    {
        return $this->stock_quantity <= $this->minimum_stock_level;
    }

    /**
     * Check if part is out of stock
     */
    public function isOutOfStock(): bool
    {
        return $this->stock_quantity <= 0;
    }

    /**
     * Check if part is overstocked
     */
    public function isOverstocked(): bool
    {
        return $this->stock_quantity >= $this->maximum_stock_level;
    }

    /**
     * Get stock status
     */
    public function getStockStatus(): string
    {
        if ($this->isOutOfStock()) {
            return 'out_of_stock';
        } elseif ($this->isLowStock()) {
            return 'low_stock';
        } elseif ($this->isOverstocked()) {
            return 'overstocked';
        }
        return 'normal';
    }

    /**
     * Get stock status label
     */
    public function getStockStatusLabel(): string
    {
        return match($this->getStockStatus()) {
            'out_of_stock' => 'Out of Stock',
            'low_stock' => 'Low Stock',
            'overstocked' => 'Overstocked',
            default => 'Normal'
        };
    }

    /**
     * Reduce stock quantity (when part is used)
     */
    public function reduceStock(int $quantity): bool
    {
        if ($this->stock_quantity >= $quantity) {
            $this->stock_quantity -= $quantity;
            $this->save();
            return true;
        }
        return false;
    }

    /**
     * Increase stock quantity (when restocking)
     */
    public function increaseStock(int $quantity): void
    {
        $this->stock_quantity += $quantity;
        $this->last_restocked_at = now();
        $this->save();
    }

    /**
     * Get estimated reorder quantity
     */
    public function getReorderQuantity(): int
    {
        return max($this->maximum_stock_level - $this->stock_quantity, 0);
    }

    /**
     * Scope for active parts
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope for low stock parts
     */
    public function scopeLowStock($query)
    {
        return $query->whereRaw('stock_quantity <= minimum_stock_level');
    }

    /**
     * Scope for out of stock parts
     */
    public function scopeOutOfStock($query)
    {
        return $query->where('stock_quantity', '<=', 0);
    }

    /**
     * Scope for parts by category
     */
    public function scopeByCategory($query, string $category)
    {
        return $query->where('category', $category);
    }

    /**
     * Search parts by name or part number
     */
    public function scopeSearch($query, string $search)
    {
        return $query->where(function($q) use ($search) {
            $q->where('part_name', 'ILIKE', "%{$search}%")
              ->orWhere('part_number', 'ILIKE', "%{$search}%")
              ->orWhere('description', 'ILIKE', "%{$search}%");
        });
    }

    /**
     * Get total inventory value
     */
    public static function getTotalInventoryValue(): float
    {
        return static::active()
            ->selectRaw('SUM(stock_quantity * unit_cost) as total_value')
            ->value('total_value') ?? 0;
    }

    /**
     * Get low stock count
     */
    public static function getLowStockCount(): int
    {
        return static::active()->lowStock()->count();
    }

    /**
     * Get out of stock count
     */
    public static function getOutOfStockCount(): int
    {
        return static::active()->outOfStock()->count();
    }
}