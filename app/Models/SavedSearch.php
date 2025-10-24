<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\DataTransferObjects\SearchCriteria;

class SavedSearch extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'description',
        'search_criteria',
        'is_default',
        'is_shared',
        'last_used_at',
    ];

    protected $casts = [
        'search_criteria' => 'array',
        'is_default' => 'boolean',
        'is_shared' => 'boolean',
        'last_used_at' => 'datetime',
    ];

    /**
     * Get the user who owns this saved search
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the search criteria as SearchCriteria object
     */
    public function getSearchCriteriaObject(): SearchCriteria
    {
        return SearchCriteria::fromArray($this->search_criteria ?? []);
    }

    /**
     * Set the search criteria from SearchCriteria object
     */
    public function setSearchCriteriaObject(SearchCriteria $criteria): void
    {
        $this->search_criteria = $criteria->toArray();
    }

    /**
     * Mark this search as used
     */
    public function markAsUsed(): void
    {
        $this->update(['last_used_at' => now()]);
    }

    /**
     * Set as default search for the user
     */
    public function setAsDefault(): void
    {
        // Remove default from other searches for this user
        static::where('user_id', $this->user_id)
            ->where('id', '!=', $this->id)
            ->update(['is_default' => false]);

        $this->update(['is_default' => true]);
    }

    /**
     * Scope for user's searches
     */
    public function scopeForUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Scope for shared searches
     */
    public function scopeShared($query)
    {
        return $query->where('is_shared', true);
    }

    /**
     * Scope for default searches
     */
    public function scopeDefault($query)
    {
        return $query->where('is_default', true);
    }

    /**
     * Get user's default search
     */
    public static function getDefaultForUser(int $userId): ?self
    {
        return static::forUser($userId)->default()->first();
    }

    /**
     * Get frequently used searches for user
     */
    public static function getFrequentlyUsedForUser(int $userId, int $limit = 5): \Illuminate\Database\Eloquent\Collection
    {
        return static::forUser($userId)
            ->whereNotNull('last_used_at')
            ->orderBy('last_used_at', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * Get shared searches accessible to user
     */
    public static function getSharedSearches(int $limit = 10): \Illuminate\Database\Eloquent\Collection
    {
        return static::shared()
            ->with('user:id,name')
            ->orderBy('last_used_at', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * Duplicate search for another user
     */
    public function duplicateForUser(int $userId, ?string $name = null): self
    {
        return static::create([
            'user_id' => $userId,
            'name' => $name ?? "Copy of {$this->name}",
            'description' => $this->description,
            'search_criteria' => $this->search_criteria,
            'is_default' => false,
            'is_shared' => false,
        ]);
    }

    /**
     * Get search summary for display
     */
    public function getSummary(): array
    {
        $criteria = $this->getSearchCriteriaObject();
        $filters = $criteria->getActiveFilters();
        
        $summary = [];
        
        if (isset($filters['search'])) {
            $summary[] = "Text: \"{$filters['search']}\"";
        }
        
        if (isset($filters['status'])) {
            $status = is_array($filters['status']) ? implode(', ', $filters['status']) : $filters['status'];
            $summary[] = "Status: {$status}";
        }
        
        if (isset($filters['services'])) {
            $count = count($filters['services']);
            $summary[] = "Services: {$count} selected";
        }
        
        if (isset($filters['location'])) {
            $summary[] = "Location: {$filters['location']}";
        }
        
        if (isset($filters['rating_range'])) {
            $min = $filters['rating_range']['min'] ?? 'any';
            $max = $filters['rating_range']['max'] ?? 'any';
            $summary[] = "Rating: {$min} - {$max}";
        }
        
        if (isset($filters['jobs_range'])) {
            $min = $filters['jobs_range']['min'] ?? 'any';
            $max = $filters['jobs_range']['max'] ?? 'any';
            $summary[] = "Jobs: {$min} - {$max}";
        }
        
        if (isset($filters['date_range'])) {
            $after = $filters['date_range']['after'] ?? 'any';
            $before = $filters['date_range']['before'] ?? 'any';
            $summary[] = "Created: {$after} to {$before}";
        }
        
        if (isset($filters['has_active_orders']) && $filters['has_active_orders']) {
            $summary[] = "Has active work orders";
        }
        
        if (isset($filters['has_expiring_docs']) && $filters['has_expiring_docs']) {
            $summary[] = "Has expiring documents";
        }
        
        if (isset($filters['needs_review']) && $filters['needs_review']) {
            $summary[] = "Needs performance review";
        }

        return [
            'filters_count' => count($filters),
            'summary_text' => empty($summary) ? 'No filters applied' : implode(' | ', $summary),
            'sort' => ucfirst(str_replace('_', ' ', $criteria->sortBy)) . ' (' . $criteria->sortDirection . ')'
        ];
    }
}