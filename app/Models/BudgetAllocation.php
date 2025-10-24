<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BudgetAllocation extends Model
{
    use HasFactory;

    protected $fillable = [
        'budget_id',
        'category',
        'subcategory',
        'allocated_amount',
        'spent_amount',
        'committed_amount',
        'department_id',
        'pool_id',
        'project_id',
        'vehicle_type',
        'quarter_1_amount',
        'quarter_2_amount',
        'quarter_3_amount',
        'quarter_4_amount',
        'economic_code',
        'item_code',
        'funding_source',
        'threshold_warning',
        'threshold_critical',
        'is_active',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'allocated_amount' => 'decimal:2',
            'spent_amount' => 'decimal:2',
            'committed_amount' => 'decimal:2',
            'quarter_1_amount' => 'decimal:2',
            'quarter_2_amount' => 'decimal:2',
            'quarter_3_amount' => 'decimal:2',
            'quarter_4_amount' => 'decimal:2',
            'threshold_warning' => 'decimal:2',
            'threshold_critical' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    // Relationships
    public function budget(): BelongsTo
    {
        return $this->belongsTo(Budget::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function pool(): BelongsTo
    {
        return $this->belongsTo(Pool::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(BudgetTransaction::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeByCategory($query, string $category)
    {
        return $query->where('category', $category);
    }

    public function scopeByDepartment($query, int $departmentId)
    {
        return $query->where('department_id', $departmentId);
    }

    public function scopeByProject($query, int $projectId)
    {
        return $query->where('project_id', $projectId);
    }

    public function scopeByFundingSource($query, string $source)
    {
        return $query->where('funding_source', $source);
    }

    public function scopeOverThreshold($query, string $threshold = 'warning')
    {
        return $query->whereRaw(
            'spent_amount >= (allocated_amount * threshold_' . $threshold . ' / 100)'
        );
    }

    // Accessors & Mutators
    public function getRemainingAmountAttribute(): float
    {
        return max(0, $this->allocated_amount - $this->spent_amount);
    }

    public function getAvailableAmountAttribute(): float
    {
        return max(0, $this->allocated_amount - $this->spent_amount - $this->committed_amount);
    }

    public function getSpentPercentageAttribute(): float
    {
        return $this->allocated_amount > 0 ? ($this->spent_amount / $this->allocated_amount) * 100 : 0;
    }

    public function getAbsorptionRateAttribute(): float
    {
        return $this->getSpentPercentageAttribute();
    }

    public function getCommittedPercentageAttribute(): float
    {
        return $this->allocated_amount > 0 ? ($this->committed_amount / $this->allocated_amount) * 100 : 0;
    }

    public function getStatusAttribute(): string
    {
        $spentPercentage = $this->spent_percentage;
        
        if ($spentPercentage >= 100) return 'exceeded';
        if ($spentPercentage >= $this->threshold_critical) return 'critical';
        if ($spentPercentage >= $this->threshold_warning) return 'warning';
        if ($spentPercentage >= 50) return 'moderate';
        return 'low';
    }

    public function getIsOverBudgetAttribute(): bool
    {
        return $this->spent_amount > $this->allocated_amount;
    }

    public function getIsNearLimitAttribute(): bool
    {
        return $this->spent_percentage >= $this->threshold_warning;
    }

    // Helper methods
    public function canSpend(float $amount): bool
    {
        return ($this->spent_amount + $this->committed_amount + $amount) <= $this->allocated_amount;
    }

    public function getQuarterlyAmount(int $quarter): float
    {
        return match($quarter) {
            1 => $this->quarter_1_amount ?? 0,
            2 => $this->quarter_2_amount ?? 0,
            3 => $this->quarter_3_amount ?? 0,
            4 => $this->quarter_4_amount ?? 0,
            default => 0,
        };
    }

    public function getQuarterlySpending(int $quarter): float
    {
        $budget = $this->budget;
        $quarterStart = $budget->start_date->copy()->addMonths(($quarter - 1) * 3);
        $quarterEnd = $quarterStart->copy()->addMonths(3)->subDay();
        
        return $this->transactions()
            ->whereBetween('transaction_date', [$quarterStart, $quarterEnd])
            ->sum('amount');
    }

    public function commitAmount(float $amount): bool
    {
        if (!$this->canSpend($amount)) {
            return false;
        }
        
        $this->increment('committed_amount', $amount);
        return true;
    }

    public function releaseCommitment(float $amount): void
    {
        $this->decrement('committed_amount', min($amount, $this->committed_amount));
    }

    public function recordSpending(float $amount): void
    {
        $this->increment('spent_amount', $amount);
        $this->decrement('committed_amount', min($amount, $this->committed_amount));
    }
}
