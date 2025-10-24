<?php

namespace App\Services;

use App\Models\SearchLog;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;

class SearchAnalyticsService
{
    private const CACHE_TTL = 3600; // 1 hour
    private const CACHE_PREFIX = 'search_analytics:';

    /**
     * Log a search query with analytics data
     */
    public function logSearch(array $criteria, array $results, ?int $userId = null): void
    {
        $searchLog = SearchLog::create([
            'user_id' => $userId,
            'search_type' => 'service_providers',
            'search_criteria' => $criteria,
            'results_count' => count($results),
            'execution_time' => $this->calculateExecutionTime(),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'session_id' => session()->getId(),
        ]);

        // Update search suggestions cache
        $this->updateSearchSuggestions($criteria);
        
        // Track popular search terms
        $this->trackPopularTerms($criteria);
    }

    /**
     * Get search analytics dashboard data
     */
    public function getDashboardAnalytics(int $days = 30): array
    {
        $cacheKey = self::CACHE_PREFIX . "dashboard:{$days}";
        
        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($days) {
            $startDate = now()->subDays($days);
            
            return [
                'total_searches' => $this->getTotalSearches($startDate),
                'unique_users' => $this->getUniqueUsers($startDate),
                'avg_results_per_search' => $this->getAverageResultsPerSearch($startDate),
                'avg_execution_time' => $this->getAverageExecutionTime($startDate),
                'popular_search_terms' => $this->getPopularSearchTerms($startDate, 10),
                'popular_filters' => $this->getPopularFilters($startDate, 10),
                'search_trends' => $this->getSearchTrends($startDate),
                'user_engagement' => $this->getUserEngagement($startDate),
                'performance_metrics' => $this->getPerformanceMetrics($startDate),
            ];
        });
    }

    /**
     * Get intelligent search suggestions based on user behavior
     */
    public function getIntelligentSuggestions(string $term, ?int $userId = null, int $limit = 10): array
    {
        $cacheKey = self::CACHE_PREFIX . "suggestions:{$term}:" . ($userId ?? 'guest');
        
        return Cache::remember($cacheKey, self::CACHE_TTL / 2, function () use ($term, $userId, $limit) {
            $suggestions = [];

            // Personal suggestions based on user's search history
            if ($userId) {
                $personalSuggestions = $this->getPersonalSuggestions($term, $userId, $limit / 2);
                $suggestions = array_merge($suggestions, $personalSuggestions);
            }

            // Popular suggestions from all users
            $popularSuggestions = $this->getPopularSuggestions($term, $limit - count($suggestions));
            $suggestions = array_merge($suggestions, $popularSuggestions);

            // Contextual suggestions based on current filters
            $contextualSuggestions = $this->getContextualSuggestions($term, $limit - count($suggestions));
            $suggestions = array_merge($suggestions, $contextualSuggestions);

            return array_slice($suggestions, 0, $limit);
        });
    }

    /**
     * Get search performance insights
     */
    public function getPerformanceInsights(int $days = 7): array
    {
        $cacheKey = self::CACHE_PREFIX . "performance:{$days}";
        
        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($days) {
            $startDate = now()->subDays($days);
            
            return [
                'slow_queries' => $this->getSlowQueries($startDate),
                'query_optimization_suggestions' => $this->getOptimizationSuggestions(),
                'index_usage_stats' => $this->getIndexUsageStats(),
                'cache_hit_rates' => $this->getCacheHitRates(),
                'resource_usage' => $this->getResourceUsage($startDate),
            ];
        });
    }

    /**
     * Get user search behavior patterns
     */
    public function getUserBehaviorPatterns(?int $userId = null, int $days = 30): array
    {
        $cacheKey = self::CACHE_PREFIX . "behavior:" . ($userId ?? 'all') . ":{$days}";
        
        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($userId, $days) {
            $startDate = now()->subDays($days);
            $query = SearchLog::where('created_at', '>=', $startDate);
            
            if ($userId) {
                $query->where('user_id', $userId);
            }

            $searches = $query->get();

            return [
                'search_frequency' => $this->calculateSearchFrequency($searches),
                'preferred_filters' => $this->getPreferredFilters($searches),
                'search_patterns' => $this->getSearchPatterns($searches),
                'result_interaction' => $this->getResultInteraction($searches),
                'time_patterns' => $this->getTimePatterns($searches),
            ];
        });
    }

    /**
     * Optimize search queries based on analytics
     */
    public function optimizeSearchQuery(array $criteria): array
    {
        // Analyze query patterns and suggest optimizations
        $optimizations = [];

        // Check for commonly used filter combinations
        $commonCombinations = $this->getCommonFilterCombinations();
        foreach ($commonCombinations as $combination) {
            if ($this->matchesCriteria($criteria, $combination['filters'])) {
                $optimizations[] = [
                    'type' => 'index_suggestion',
                    'message' => 'Consider adding composite index for this filter combination',
                    'filters' => $combination['filters'],
                    'usage_count' => $combination['count'],
                ];
            }
        }

        // Check for inefficient filter orders
        $filterOrder = $this->getOptimalFilterOrder($criteria);
        if ($filterOrder !== array_keys($criteria)) {
            $optimizations[] = [
                'type' => 'filter_order',
                'message' => 'Reorder filters for better performance',
                'suggested_order' => $filterOrder,
            ];
        }

        // Check for redundant filters
        $redundantFilters = $this->findRedundantFilters($criteria);
        if (!empty($redundantFilters)) {
            $optimizations[] = [
                'type' => 'redundant_filters',
                'message' => 'Remove redundant filters',
                'filters' => $redundantFilters,
            ];
        }

        return $optimizations;
    }

    /**
     * Get search result relevance scoring
     */
    public function calculateRelevanceScore(array $provider, array $criteria): float
    {
        $score = 0.0;
        $maxScore = 0.0;

        // Text search relevance
        if (!empty($criteria['searchTerm'])) {
            $textScore = $this->calculateTextRelevance($provider, $criteria['searchTerm']);
            $score += $textScore * 0.3; // 30% weight
            $maxScore += 0.3;
        }

        // Exact match bonuses
        if (!empty($criteria['status']) && $provider['status'] === $criteria['status']) {
            $score += 0.2; // 20% weight
        }
        $maxScore += 0.2;

        // Service match relevance
        if (!empty($criteria['servicesOffered'])) {
            $serviceScore = $this->calculateServiceRelevance($provider, $criteria['servicesOffered']);
            $score += $serviceScore * 0.2; // 20% weight
            $maxScore += 0.2;
        }

        // Performance-based scoring
        $performanceScore = $this->calculatePerformanceScore($provider);
        $score += $performanceScore * 0.15; // 15% weight
        $maxScore += 0.15;

        // Recency bonus
        $recencyScore = $this->calculateRecencyScore($provider);
        $score += $recencyScore * 0.1; // 10% weight
        $maxScore += 0.1;

        // Activity bonus
        $activityScore = $this->calculateActivityScore($provider);
        $score += $activityScore * 0.05; // 5% weight
        $maxScore += 0.05;

        return $maxScore > 0 ? $score / $maxScore : 0.0;
    }

    /**
     * Get total searches count
     */
    private function getTotalSearches(\Carbon\Carbon $startDate): int
    {
        return SearchLog::where('created_at', '>=', $startDate)->count();
    }

    /**
     * Get unique users count
     */
    private function getUniqueUsers(\Carbon\Carbon $startDate): int
    {
        return SearchLog::where('created_at', '>=', $startDate)
            ->whereNotNull('user_id')
            ->distinct('user_id')
            ->count();
    }

    /**
     * Get average results per search
     */
    private function getAverageResultsPerSearch(\Carbon\Carbon $startDate): float
    {
        return SearchLog::where('created_at', '>=', $startDate)
            ->avg('results_count') ?? 0.0;
    }

    /**
     * Get average execution time
     */
    private function getAverageExecutionTime(\Carbon\Carbon $startDate): float
    {
        return SearchLog::where('created_at', '>=', $startDate)
            ->avg('execution_time') ?? 0.0;
    }

    /**
     * Get popular search terms
     */
    private function getPopularSearchTerms(\Carbon\Carbon $startDate, int $limit): array
    {
        return SearchLog::where('created_at', '>=', $startDate)
            ->whereNotNull('search_criteria->searchTerm')
            ->select(DB::raw('search_criteria->>"$.searchTerm" as term'), DB::raw('COUNT(*) as count'))
            ->groupBy('term')
            ->orderBy('count', 'desc')
            ->limit($limit)
            ->get()
            ->toArray();
    }

    /**
     * Get popular filters
     */
    private function getPopularFilters(\Carbon\Carbon $startDate, int $limit): array
    {
        $filters = [];
        
        // Status filters
        $statusFilters = SearchLog::where('created_at', '>=', $startDate)
            ->whereNotNull('search_criteria->status')
            ->select(DB::raw('search_criteria->>"$.status" as filter_value'), DB::raw('COUNT(*) as count'))
            ->groupBy('filter_value')
            ->get();

        foreach ($statusFilters as $filter) {
            $filters[] = [
                'type' => 'status',
                'value' => $filter->filter_value,
                'count' => $filter->count,
            ];
        }

        // Location filters
        $locationFilters = SearchLog::where('created_at', '>=', $startDate)
            ->whereNotNull('search_criteria->location')
            ->select(DB::raw('search_criteria->>"$.location" as filter_value'), DB::raw('COUNT(*) as count'))
            ->groupBy('filter_value')
            ->get();

        foreach ($locationFilters as $filter) {
            $filters[] = [
                'type' => 'location',
                'value' => $filter->filter_value,
                'count' => $filter->count,
            ];
        }

        return collect($filters)
            ->sortByDesc('count')
            ->take($limit)
            ->values()
            ->toArray();
    }

    /**
     * Get search trends over time
     */
    private function getSearchTrends(\Carbon\Carbon $startDate): array
    {
        return SearchLog::where('created_at', '>=', $startDate)
            ->select(
                DB::raw('DATE(created_at) as date'),
                DB::raw('COUNT(*) as searches'),
                DB::raw('COUNT(DISTINCT user_id) as unique_users'),
                DB::raw('AVG(results_count) as avg_results'),
                DB::raw('AVG(execution_time) as avg_time')
            )
            ->groupBy('date')
            ->orderBy('date')
            ->get()
            ->toArray();
    }

    /**
     * Get user engagement metrics
     */
    private function getUserEngagement(\Carbon\Carbon $startDate): array
    {
        return [
            'repeat_users' => SearchLog::where('created_at', '>=', $startDate)
                ->select('user_id')
                ->groupBy('user_id')
                ->havingRaw('COUNT(*) > 1')
                ->count(),
            'avg_searches_per_user' => SearchLog::where('created_at', '>=', $startDate)
                ->whereNotNull('user_id')
                ->select('user_id', DB::raw('COUNT(*) as search_count'))
                ->groupBy('user_id')
                ->avg('search_count') ?? 0,
            'search_abandonment_rate' => $this->calculateAbandonmentRate($startDate),
        ];
    }

    /**
     * Get performance metrics
     */
    private function getPerformanceMetrics(\Carbon\Carbon $startDate): array
    {
        return [
            'slow_queries_count' => SearchLog::where('created_at', '>=', $startDate)
                ->where('execution_time', '>', 1000) // > 1 second
                ->count(),
            'zero_result_searches' => SearchLog::where('created_at', '>=', $startDate)
                ->where('results_count', 0)
                ->count(),
            'high_result_searches' => SearchLog::where('created_at', '>=', $startDate)
                ->where('results_count', '>', 100)
                ->count(),
        ];
    }

    /**
     * Calculate execution time for current request
     */
    private function calculateExecutionTime(): float
    {
        return (microtime(true) - LARAVEL_START) * 1000; // Convert to milliseconds
    }

    /**
     * Update search suggestions cache
     */
    private function updateSearchSuggestions(array $criteria): void
    {
        if (!empty($criteria['searchTerm'])) {
            $term = strtolower($criteria['searchTerm']);
            $cacheKey = self::CACHE_PREFIX . 'term_frequency:' . $term;
            
            Cache::increment($cacheKey, 1);
            Cache::expire($cacheKey, 86400); // 24 hours
        }
    }

    /**
     * Track popular search terms
     */
    private function trackPopularTerms(array $criteria): void
    {
        if (!empty($criteria['searchTerm'])) {
            $term = strtolower($criteria['searchTerm']);
            $cacheKey = self::CACHE_PREFIX . 'popular_terms';
            
            $popularTerms = Cache::get($cacheKey, []);
            $popularTerms[$term] = ($popularTerms[$term] ?? 0) + 1;
            
            // Keep only top 100 terms
            arsort($popularTerms);
            $popularTerms = array_slice($popularTerms, 0, 100, true);
            
            Cache::put($cacheKey, $popularTerms, 86400); // 24 hours
        }
    }

    /**
     * Get personal suggestions for user
     */
    private function getPersonalSuggestions(string $term, int $userId, int $limit): array
    {
        return SearchLog::where('user_id', $userId)
            ->where('search_criteria->searchTerm', 'like', "%{$term}%")
            ->select(DB::raw('search_criteria->>"$.searchTerm" as term'), DB::raw('COUNT(*) as frequency'))
            ->groupBy('term')
            ->orderBy('frequency', 'desc')
            ->limit($limit)
            ->get()
            ->map(function ($item) {
                return [
                    'type' => 'personal',
                    'value' => $item->term,
                    'label' => $item->term,
                    'frequency' => $item->frequency,
                ];
            })
            ->toArray();
    }

    /**
     * Get popular suggestions from all users
     */
    private function getPopularSuggestions(string $term, int $limit): array
    {
        $cacheKey = self::CACHE_PREFIX . 'popular_terms';
        $popularTerms = Cache::get($cacheKey, []);
        
        $suggestions = [];
        foreach ($popularTerms as $popularTerm => $frequency) {
            if (stripos($popularTerm, $term) !== false && count($suggestions) < $limit) {
                $suggestions[] = [
                    'type' => 'popular',
                    'value' => $popularTerm,
                    'label' => $popularTerm,
                    'frequency' => $frequency,
                ];
            }
        }
        
        return $suggestions;
    }

    /**
     * Get contextual suggestions
     */
    private function getContextualSuggestions(string $term, int $limit): array
    {
        // This could be enhanced with ML-based suggestions
        return [];
    }

    /**
     * Calculate text relevance score
     */
    private function calculateTextRelevance(array $provider, string $searchTerm): float
    {
        $score = 0.0;
        $term = strtolower($searchTerm);
        
        // Exact matches get highest score
        if (stripos($provider['name'] ?? '', $term) !== false) {
            $score += 1.0;
        }
        
        if (stripos($provider['contact_person'] ?? '', $term) !== false) {
            $score += 0.8;
        }
        
        if (stripos($provider['email'] ?? '', $term) !== false) {
            $score += 0.6;
        }
        
        if (stripos($provider['location'] ?? '', $term) !== false) {
            $score += 0.4;
        }
        
        return min($score, 1.0);
    }

    /**
     * Calculate service relevance score
     */
    private function calculateServiceRelevance(array $provider, array $requestedServices): float
    {
        $providerServices = $provider['services_offered'] ?? [];
        $matches = array_intersect($providerServices, $requestedServices);
        
        return count($requestedServices) > 0 ? count($matches) / count($requestedServices) : 0.0;
    }

    /**
     * Calculate performance score
     */
    private function calculatePerformanceScore(array $provider): float
    {
        $rating = $provider['average_rating'] ?? 0;
        $jobs = $provider['total_jobs'] ?? 0;
        
        // Normalize rating (0-5 to 0-1)
        $ratingScore = $rating / 5.0;
        
        // Normalize jobs (logarithmic scale)
        $jobsScore = $jobs > 0 ? min(log($jobs + 1) / log(101), 1.0) : 0.0;
        
        return ($ratingScore * 0.7) + ($jobsScore * 0.3);
    }

    /**
     * Calculate recency score
     */
    private function calculateRecencyScore(array $provider): float
    {
        $createdAt = $provider['created_at'] ?? null;
        if (!$createdAt) return 0.0;
        
        $daysSinceCreation = now()->diffInDays($createdAt);
        
        // More recent providers get higher scores
        return max(0.0, 1.0 - ($daysSinceCreation / 365));
    }

    /**
     * Calculate activity score
     */
    private function calculateActivityScore(array $provider): float
    {
        $activeOrders = $provider['active_work_orders_count'] ?? 0;
        $recentOrders = $provider['recent_orders_count'] ?? 0;
        
        return min(($activeOrders * 0.6) + ($recentOrders * 0.4), 1.0);
    }
}