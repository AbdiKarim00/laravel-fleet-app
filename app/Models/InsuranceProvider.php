<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class InsuranceProvider extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'code',
        'contact_person',
        'phone',
        'email',
        'address',
        'claims_hotline',
        'claims_email',
        'online_portal_url',
        'response_time_hours',
        'inspection_time_days',
        'settlement_time_days',
        'average_settlement_ratio',
        'average_processing_days',
        'customer_satisfaction_rating',
        'contract_start_date',
        'contract_end_date',
        'is_active',
        'coverage_types',
        'policy_terms',
    ];

    protected function casts(): array
    {
        return [
            'contract_start_date' => 'date',
            'contract_end_date' => 'date',
            'is_active' => 'boolean',
            'average_settlement_ratio' => 'decimal:2',
            'customer_satisfaction_rating' => 'decimal:2',
            'coverage_types' => 'array',
            'policy_terms' => 'array',
        ];
    }

    // Relationships
    public function insuranceClaims(): HasMany
    {
        return $this->hasMany(InsuranceClaim::class, 'insurance_provider', 'code');
    }

    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class, 'insurance_provider', 'code');
    }

    // Methods
    public function getPerformanceMetrics(): array
    {
        $claims = $this->insuranceClaims();
        
        return [
            'total_claims' => $claims->count(),
            'settled_claims' => $claims->where('status', InsuranceClaim::STATUS_SETTLED)->count(),
            'average_settlement_amount' => $claims->where('status', InsuranceClaim::STATUS_SETTLED)->avg('settlement_amount') ?? 0,
            'average_processing_time' => $this->calculateAverageProcessingTime(),
            'settlement_ratio' => $this->calculateSettlementRatio(),
            'customer_satisfaction' => $this->customer_satisfaction_rating,
        ];
    }

    public function calculateAverageProcessingTime(): int
    {
        $settledClaims = $this->insuranceClaims()
            ->where('status', InsuranceClaim::STATUS_SETTLED)
            ->whereNotNull('submitted_at')
            ->whereNotNull('settlement_date')
            ->get();

        if ($settledClaims->isEmpty()) {
            return 0;
        }

        $totalDays = $settledClaims->sum(function ($claim) {
            return $claim->submitted_at->diffInDays($claim->settlement_date);
        });

        return round($totalDays / $settledClaims->count());
    }

    public function calculateSettlementRatio(): float
    {
        $totalClaims = $this->insuranceClaims()->count();
        
        if ($totalClaims === 0) {
            return 0;
        }

        $settledClaims = $this->insuranceClaims()
            ->where('status', InsuranceClaim::STATUS_SETTLED)
            ->count();

        return round(($settledClaims / $totalClaims) * 100, 2);
    }

    public function isContractActive(): bool
    {
        if (!$this->is_active) {
            return false;
        }

        $now = now()->toDateString();
        
        if ($this->contract_start_date && $this->contract_start_date > $now) {
            return false;
        }

        if ($this->contract_end_date && $this->contract_end_date < $now) {
            return false;
        }

        return true;
    }

    public function getContractStatus(): string
    {
        if (!$this->is_active) {
            return 'inactive';
        }

        $now = now();

        if ($this->contract_start_date && $this->contract_start_date > $now) {
            return 'pending';
        }

        if ($this->contract_end_date && $this->contract_end_date < $now) {
            return 'expired';
        }

        if ($this->contract_end_date && $this->contract_end_date->diffInDays($now) <= 30) {
            return 'expiring_soon';
        }

        return 'active';
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeWithActiveContract($query)
    {
        $now = now()->toDateString();
        
        return $query->where('is_active', true)
                    ->where(function ($q) use ($now) {
                        $q->whereNull('contract_start_date')
                          ->orWhere('contract_start_date', '<=', $now);
                    })
                    ->where(function ($q) use ($now) {
                        $q->whereNull('contract_end_date')
                          ->orWhere('contract_end_date', '>=', $now);
                    });
    }

    public function scopeExpiringContracts($query, int $days = 30)
    {
        $futureDate = now()->addDays($days)->toDateString();
        
        return $query->where('is_active', true)
                    ->whereNotNull('contract_end_date')
                    ->whereBetween('contract_end_date', [now()->toDateString(), $futureDate]);
    }
}