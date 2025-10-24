<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetValuation extends Model
{
    use HasFactory;

    protected $fillable = [
        'asset_disposal_id',
        'valuator_id',
        'valuation_method',
        'book_value',
        'market_value',
        'salvage_value',
        'scrap_value',
        'market_comparisons',
        'depreciation_factors',
        'valuation_notes',
        'confidence_level',
        'valuation_date',
        'valid_until',
        'status',
    ];

    protected $casts = [
        'book_value' => 'decimal:2',
        'market_value' => 'decimal:2',
        'salvage_value' => 'decimal:2',
        'scrap_value' => 'decimal:2',
        'market_comparisons' => 'array',
        'depreciation_factors' => 'array',
        'valuation_date' => 'datetime',
        'valid_until' => 'datetime',
    ];

    const VALUATION_METHODS = [
        'market_comparison' => 'Market Comparison Approach',
        'cost_approach' => 'Cost Approach',
        'income_approach' => 'Income Approach',
        'depreciated_replacement' => 'Depreciated Replacement Cost',
    ];

    const CONFIDENCE_LEVELS = [
        'high' => 'High Confidence',
        'medium' => 'Medium Confidence',
        'low' => 'Low Confidence',
    ];

    const STATUSES = [
        'draft' => 'Draft',
        'final' => 'Final',
        'expired' => 'Expired',
        'superseded' => 'Superseded',
    ];

    public function assetDisposal(): BelongsTo
    {
        return $this->belongsTo(AssetDisposal::class);
    }

    public function valuator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'valuator_id');
    }

    public function getValuationMethodLabelAttribute(): string
    {
        return self::VALUATION_METHODS[$this->valuation_method] ?? ucfirst(str_replace('_', ' ', $this->valuation_method));
    }

    public function getConfidenceLevelLabelAttribute(): string
    {
        return self::CONFIDENCE_LEVELS[$this->confidence_level] ?? ucfirst($this->confidence_level);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    public function getIsExpiredAttribute(): bool
    {
        return $this->valid_until && $this->valid_until->isPast();
    }

    public function getDepreciationRateAttribute(): ?float
    {
        if (!$this->book_value || $this->book_value == 0) {
            return null;
        }

        return (($this->book_value - $this->market_value) / $this->book_value) * 100;
    }

    public function getRecoveryRateAttribute(): ?float
    {
        if (!$this->book_value || $this->book_value == 0) {
            return null;
        }

        return ($this->market_value / $this->book_value) * 100;
    }

    public function getValuationSummaryAttribute(): array
    {
        return [
            'book_value' => $this->book_value,
            'market_value' => $this->market_value,
            'salvage_value' => $this->salvage_value,
            'scrap_value' => $this->scrap_value,
            'depreciation_rate' => $this->depreciation_rate,
            'recovery_rate' => $this->recovery_rate,
            'confidence_level' => $this->confidence_level,
            'is_expired' => $this->is_expired,
        ];
    }

    public function scopeFinal($query)
    {
        return $query->where('status', 'final');
    }

    public function scopeValid($query)
    {
        return $query->where('valid_until', '>', now());
    }

    public function scopeByMethod($query, $method)
    {
        return $query->where('valuation_method', $method);
    }

    public function scopeByConfidence($query, $confidence)
    {
        return $query->where('confidence_level', $confidence);
    }
}