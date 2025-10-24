<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SearchLog extends Model
{
    protected $fillable = [
        'user_id',
        'query',
        'results_count',
        'created_at'
    ];

    protected $casts = [
        'results_count' => 'integer',
        'created_at' => 'datetime'
    ];

    public $timestamps = false; // We only need created_at

    /**
     * Get the user who performed the search
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope to get popular searches
     */
    public function scopePopular($query, int $limit = 10)
    {
        return $query->select('query')
            ->selectRaw('COUNT(*) as search_count')
            ->groupBy('query')
            ->orderByDesc('search_count')
            ->limit($limit);
    }

    /**
     * Scope to get recent searches for a user
     */
    public function scopeRecentForUser($query, int $userId, int $limit = 5)
    {
        return $query->where('user_id', $userId)
            ->where('results_count', '>', 0)
            ->orderByDesc('created_at')
            ->limit($limit);
    }

    /**
     * Scope to get searches within date range
     */
    public function scopeWithinDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('created_at', [$startDate, $endDate]);
    }
}