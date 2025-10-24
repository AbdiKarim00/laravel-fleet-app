<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class Budget extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'fiscal_year',
        'total_amount',
        'currency',
        'start_date',
        'end_date',
        'status',
        'budget_type',
        'ministry_code',
        'vote_head',
        'program_code',
        'description',
        'created_by',
        'approved_by',
        'approved_at',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'approved_at' => 'datetime',
            'total_amount' => 'decimal:2',
            'fiscal_year' => 'integer',
            'metadata' => 'array',
        ];
    }

    // Relationships
    public function allocations(): HasMany
    {
        return $this->hasMany(BudgetAllocation::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(BudgetTransaction::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeForFiscalYear($query, int $year)
    {
        return $query->where('fiscal_year', $year);
    }

    public function scopeByType($query, string $type)
    {
        return $query->where('budget_type', $type);
    }

    public function scopeByMinistry($query, string $ministryCode)
    {
        return $query->where('ministry_code', $ministryCode);
    }

    // Accessors & Mutators
    public function getTotalSpentAttribute(): float
    {
        return $this->transactions()->sum('amount');
    }

    public function getTotalRemainingAttribute(): float
    {
        return $this->total_amount - $this->total_spent;
    }

    public function getAbsorptionRateAttribute(): float
    {
        return $this->total_amount > 0 ? ($this->total_spent / $this->total_amount) * 100 : 0;
    }

    public function getIsActiveAttribute(): bool
    {
        return $this->status === 'active' && 
               $this->start_date <= now() && 
               $this->end_date >= now();
    }

    public function getDaysRemainingAttribute(): int
    {
        return max(0, now()->diffInDays($this->end_date, false));
    }

    public function getProgressPercentageAttribute(): float
    {
        $totalDays = $this->start_date->diffInDays($this->end_date);
        $elapsedDays = $this->start_date->diffInDays(now());
        return $totalDays > 0 ? min(100, ($elapsedDays / $totalDays) * 100) : 0;
    }

    // Helper methods
    public function canBeModified(): bool
    {
        return in_array($this->status, ['draft', 'active']);
    }

    public function getCurrentQuarter(): int
    {
        $monthsElapsed = $this->start_date->diffInMonths(now());
        return min(4, intval($monthsElapsed / 3) + 1);
    }

    public function getQuarterlyAllocation(int $quarter): float
    {
        return $this->allocations->sum("quarter_{$quarter}_amount");
    }

    public function getQuarterlySpending(int $quarter): float
    {
        $quarterStart = $this->start_date->copy()->addMonths(($quarter - 1) * 3);
        $quarterEnd = $quarterStart->copy()->addMonths(3)->subDay();
        
        return $this->transactions()
            ->whereBetween('transaction_date', [$quarterStart, $quarterEnd])
            ->sum('amount');
    }
}
