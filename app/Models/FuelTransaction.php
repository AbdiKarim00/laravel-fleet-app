<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FuelTransaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'fuel_card_id',
        'vehicle_id',
        'driver_id',
        'transaction_date',
        'fuel_type',
        'quantity',
        'unit_price',
        'total_amount',
        'odometer_reading',
        'location',
        'vendor',
        'receipt_number',
        'status',
        'approved_by',
        'approved_at',
        'rejection_reason',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'transaction_date' => 'datetime',
            'quantity' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'odometer_reading' => 'integer',
            'approved_at' => 'datetime',
        ];
    }

    // Fuel type constants
    public const FUEL_PETROL = 'petrol';
    public const FUEL_DIESEL = 'diesel';
    public const FUEL_SUPER_PETROL = 'super_petrol';

    public const FUEL_TYPES = [
        self::FUEL_PETROL => 'Petrol',
        self::FUEL_DIESEL => 'Diesel',
        self::FUEL_SUPER_PETROL => 'Super Petrol',
    ];

    // Status constants
    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_FLAGGED = 'flagged';

    public const STATUSES = [
        self::STATUS_PENDING => 'Pending',
        self::STATUS_APPROVED => 'Approved',
        self::STATUS_REJECTED => 'Rejected',
        self::STATUS_FLAGGED => 'Flagged',
    ];

    // Relationships
    public function fuelCard(): BelongsTo
    {
        return $this->belongsTo(FuelCard::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    // Methods
    public function approve(User $user): void
    {
        $this->update([
            'status' => self::STATUS_APPROVED,
            'approved_by' => $user->id,
            'approved_at' => now(),
        ]);
    }

    public function reject(User $user, string $reason): void
    {
        $this->update([
            'status' => self::STATUS_REJECTED,
            'approved_by' => $user->id,
            'approved_at' => now(),
            'rejection_reason' => $reason,
        ]);
    }

    public function flag(string $reason): void
    {
        $this->update([
            'status' => self::STATUS_FLAGGED,
            'rejection_reason' => $reason,
        ]);
    }

    public function calculateFuelEfficiency(): ?float
    {
        if (!$this->quantity || !$this->odometer_reading) {
            return null;
        }

        // Get previous transaction for this vehicle to calculate distance
        $previousTransaction = self::where('vehicle_id', $this->vehicle_id)
            ->where('transaction_date', '<', $this->transaction_date)
            ->where('odometer_reading', '>', 0)
            ->orderBy('transaction_date', 'desc')
            ->first();

        if (!$previousTransaction || !$previousTransaction->odometer_reading) {
            return null;
        }

        $distance = $this->odometer_reading - $previousTransaction->odometer_reading;
        
        if ($distance <= 0) {
            return null;
        }

        return $distance / $this->quantity; // km per liter
    }

    public function isSuspicious(): bool
    {
        $flags = [];

        // Check for unusually high quantity
        if ($this->quantity > 100) {
            $flags[] = 'high_quantity';
        }

        // Check for duplicate transactions
        $duplicates = self::where('fuel_card_id', $this->fuel_card_id)
            ->where('transaction_date', $this->transaction_date)
            ->where('total_amount', $this->total_amount)
            ->where('id', '!=', $this->id)
            ->exists();

        if ($duplicates) {
            $flags[] = 'duplicate_transaction';
        }

        // Check for transactions outside normal hours
        if ($this->transaction_date->hour < 6 || $this->transaction_date->hour > 22) {
            $flags[] = 'unusual_time';
        }

        // Check for rapid consecutive transactions
        $recentTransaction = self::where('fuel_card_id', $this->fuel_card_id)
            ->where('transaction_date', '>', $this->transaction_date->subHours(2))
            ->where('transaction_date', '<', $this->transaction_date->addHours(2))
            ->where('id', '!=', $this->id)
            ->exists();

        if ($recentTransaction) {
            $flags[] = 'rapid_transactions';
        }

        return !empty($flags);
    }

    // Scopes
    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeApproved($query)
    {
        return $query->where('status', self::STATUS_APPROVED);
    }

    public function scopeRejected($query)
    {
        return $query->where('status', self::STATUS_REJECTED);
    }

    public function scopeFlagged($query)
    {
        return $query->where('status', self::STATUS_FLAGGED);
    }

    public function scopeThisMonth($query)
    {
        return $query->whereMonth('transaction_date', now()->month)
                    ->whereYear('transaction_date', now()->year);
    }

    public function scopeByFuelType($query, string $fuelType)
    {
        return $query->where('fuel_type', $fuelType);
    }

    public function scopeByVendor($query, string $vendor)
    {
        return $query->where('vendor', $vendor);
    }

    public function scopeSuspicious($query)
    {
        return $query->where(function ($q) {
            $q->where('quantity', '>', 100)
              ->orWhereTime('transaction_date', '<', '06:00:00')
              ->orWhereTime('transaction_date', '>', '22:00:00');
        });
    }
}