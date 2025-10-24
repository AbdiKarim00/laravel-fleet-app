<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class FuelCard extends Model
{
    use HasFactory;

    protected $fillable = [
        'card_number',
        'vehicle_id',
        'driver_id',
        'status',
        'daily_limit',
        'monthly_limit',
        'current_balance',
        'fuel_types_allowed',
        'pin_code',
        'issued_date',
        'expiry_date',
        'last_used',
        'issued_by',
        'deactivated_by',
        'deactivated_at',
        'deactivation_reason',
        'notes',
        // Legacy fields
        'card_type',
        'assigned_to_type',
        'assigned_to_id',
        'issue_date',
        'last_transaction_date',
        'pin_number',
        'provider',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'daily_limit' => 'decimal:2',
            'monthly_limit' => 'decimal:2',
            'current_balance' => 'decimal:2',
            'fuel_types_allowed' => 'array',
            'issued_date' => 'date',
            'expiry_date' => 'date',
            'last_used' => 'datetime',
            'deactivated_at' => 'datetime',
            // Legacy casts
            'issue_date' => 'date',
            'last_transaction_date' => 'datetime',
        ];
    }

    /**
     * Fuel card status constants
     */
    const STATUS_ACTIVE = 'active';
    const STATUS_INACTIVE = 'inactive';
    const STATUS_SUSPENDED = 'suspended';
    const STATUS_LOST = 'lost';
    const STATUS_STOLEN = 'stolen';
    const STATUS_EXPIRED = 'expired';
    const STATUS_BLOCKED = 'blocked';

    /**
     * Fuel card statuses
     */
    const STATUSES = [
        'active' => 'Active',
        'inactive' => 'Inactive',
        'suspended' => 'Suspended',
        'lost' => 'Lost',
        'stolen' => 'Stolen',
        'expired' => 'Expired',
        'blocked' => 'Blocked',
    ];

    /**
     * Get the vehicle this card is assigned to
     */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /**
     * Get the driver this card is assigned to
     */
    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'driver_id');
    }

    /**
     * Get the user who issued this card
     */
    public function issuedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    /**
     * Get fuel transactions for this card
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(FuelTransaction::class);
    }

    // Legacy relationships
    public function assignedTo(): MorphTo
    {
        return $this->morphTo();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function deactivator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deactivated_by');
    }

    // Methods
    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE && 
               (!$this->expiry_date || $this->expiry_date > now());
    }

    public function isExpired(): bool
    {
        return $this->expiry_date && $this->expiry_date <= now();
    }

    public function isNearLimit(float $threshold = 0.9): bool
    {
        if (!$this->monthly_limit) {
            return false;
        }
        
        $currentMonthSpending = $this->getCurrentMonthSpending();
        return $currentMonthSpending >= ($this->monthly_limit * $threshold);
    }

    public function getCurrentMonthSpending(): float
    {
        return $this->transactions()
                   ->whereMonth('transaction_date', now()->month)
                   ->whereYear('transaction_date', now()->year)
                   ->where('status', 'approved')
                   ->sum('total_amount');
    }

    public function getRemainingLimit(): float
    {
        if (!$this->monthly_limit) {
            return 0;
        }
        
        return max(0, $this->monthly_limit - $this->getCurrentMonthSpending());
    }

    public function canMakeTransaction(float $amount): bool
    {
        if (!$this->isActive()) {
            return false;
        }
        
        if ($this->monthly_limit && ($this->getCurrentMonthSpending() + $amount) > $this->monthly_limit) {
            return false;
        }
        
        return true;
    }

    public function deactivate(User $user, string $reason): void
    {
        $this->update([
            'status' => self::STATUS_INACTIVE,
            'deactivated_by' => $user->id,
            'deactivated_at' => now(),
            'deactivation_reason' => $reason,
        ]);
    }

    public function suspend(User $user, string $reason): void
    {
        $this->update([
            'status' => self::STATUS_SUSPENDED,
            'deactivated_by' => $user->id,
            'deactivated_at' => now(),
            'deactivation_reason' => $reason,
        ]);
    }

    public function reportLost(User $user): void
    {
        $this->update([
            'status' => self::STATUS_LOST,
            'deactivated_by' => $user->id,
            'deactivated_at' => now(),
            'deactivation_reason' => 'Card reported as lost',
        ]);
    }

    public function reportStolen(User $user): void
    {
        $this->update([
            'status' => self::STATUS_STOLEN,
            'deactivated_by' => $user->id,
            'deactivated_at' => now(),
            'deactivation_reason' => 'Card reported as stolen',
        ]);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ACTIVE)
                    ->where(function ($q) {
                        $q->whereNull('expiry_date')
                          ->orWhere('expiry_date', '>', now());
                    });
    }

    public function scopeInactive($query)
    {
        return $query->where('status', '!=', self::STATUS_ACTIVE);
    }

    public function scopeExpired($query)
    {
        return $query->where('expiry_date', '<=', now());
    }

    public function scopeNearLimit($query, float $threshold = 0.9)
    {
        return $query->whereHas('transactions', function ($q) use ($threshold) {
            $q->selectRaw('fuel_card_id, SUM(total_amount) as monthly_spending')
              ->whereMonth('transaction_date', now()->month)
              ->whereYear('transaction_date', now()->year)
              ->where('status', 'approved')
              ->groupBy('fuel_card_id')
              ->havingRaw('monthly_spending >= (fuel_cards.monthly_limit * ?)', [$threshold]);
        });
    }

    public function scopeForVehicles($query)
    {
        return $query->where('assigned_to_type', 'vehicle');
    }

    public function scopeForDrivers($query)
    {
        return $query->where('assigned_to_type', 'driver');
    }

    public function scopeByProvider($query, string $provider)
    {
        return $query->where('provider', $provider);
    }
}