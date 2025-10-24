<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'description',
        'funding_source',
        'total_budget',
        'start_date',
        'end_date',
        'status',
        'project_manager',
        'implementing_agency',
        'donor_agency',
        'counties',
        'objectives',
        'project_category',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'total_budget' => 'decimal:2',
            'counties' => 'array',
        ];
    }

    // Status constants
    public const STATUS_ACTIVE = 'active';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_SUSPENDED = 'suspended';
    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [
        self::STATUS_ACTIVE => 'Active',
        self::STATUS_COMPLETED => 'Completed',
        self::STATUS_SUSPENDED => 'Suspended',
        self::STATUS_CANCELLED => 'Cancelled',
    ];

    // Category constants
    public const CATEGORY_MAIN_PROGRAMME = 'MAIN_PROGRAMME';
    public const CATEGORY_DEVELOPMENT = 'DEVELOPMENT';
    public const CATEGORY_EMERGENCY = 'EMERGENCY';
    public const CATEGORY_RESEARCH = 'RESEARCH';

    public const CATEGORIES = [
        self::CATEGORY_MAIN_PROGRAMME => 'Main Programme',
        self::CATEGORY_DEVELOPMENT => 'Development',
        self::CATEGORY_EMERGENCY => 'Emergency',
        self::CATEGORY_RESEARCH => 'Research',
    ];

    // Relationships
    public function drivers(): HasMany
    {
        return $this->hasMany(Driver::class);
    }

    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class);
    }

    // Accessors
    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? 'Unknown';
    }

    public function getCategoryLabelAttribute(): string
    {
        return self::CATEGORIES[$this->project_category] ?? 'Unknown';
    }

    public function getDurationInDaysAttribute(): ?int
    {
        if (!$this->start_date || !$this->end_date) {
            return null;
        }

        return $this->start_date->diffInDays($this->end_date);
    }

    public function getDaysRemainingAttribute(): ?int
    {
        if (!$this->end_date || $this->end_date->isPast()) {
            return null;
        }

        return now()->diffInDays($this->end_date);
    }

    public function getProgressPercentageAttribute(): float
    {
        if (!$this->start_date || !$this->end_date) {
            return 0;
        }

        $totalDays = $this->start_date->diffInDays($this->end_date);
        $elapsedDays = $this->start_date->diffInDays(now());

        if ($totalDays <= 0) {
            return 100;
        }

        return min(100, max(0, ($elapsedDays / $totalDays) * 100));
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    public function isOverdue(): bool
    {
        return $this->end_date && $this->end_date->isPast() && $this->isActive();
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', self::STATUS_COMPLETED);
    }

    public function scopeOverdue($query)
    {
        return $query->where('status', self::STATUS_ACTIVE)
                    ->where('end_date', '<', now());
    }

    public function scopeByCategory($query, string $category)
    {
        return $query->where('project_category', $category);
    }

    public function scopeByFundingSource($query, string $fundingSource)
    {
        return $query->where('funding_source', $fundingSource);
    }

    public function scopeWithBudgetRange($query, float $minBudget, float $maxBudget)
    {
        return $query->whereBetween('total_budget', [$minBudget, $maxBudget]);
    }
}
