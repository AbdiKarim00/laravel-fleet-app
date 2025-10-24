<?php

namespace App\Services;

use App\Models\ServiceProvider;
use App\DataTransferObjects\SearchCriteria;
use App\Services\SearchAnalyticsService;
use App\Services\SearchOptimizationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ServiceProviderSearchService
{
    private const CACHE_TTL = 300; // 5 minutes
    private const CACHE_PREFIX = 'sp_search:';

    private ?SearchAnalyticsService $analyticsService = null;
    private ?SearchOptimizationService $optimizationService = null;

    public function __construct()
    {
        // Lazy load services to avoid circular dependencies
    }

    private function getAnalyticsService(): SearchAnalyticsService
    {
        if (!$this->analyticsService) {
            $this->analyticsService = app(SearchAnalyticsService::class);
        }
        return $this->analyticsService;
    }

    private function getOptimizationService(): SearchOptimizationService
    {
        if (!$this->optimizationService) {
            $this->optimizationService = app(SearchOptimizationService::class);
        }
        return $this->optimizationService;
    }

    /**
     * Perform advanced search with multiple criteria
     */
    public function search(SearchCriteria $criteria, ?int $userId = null): LengthAwarePaginator
    {
        $startTime = microtime(true);
        $cacheKey = $this->generateCacheKey($criteria);
        
        $results = Cache::remember($cacheKey, self::CACHE_TTL, function () use ($criteria) {
            $query = $this->buildSearchQuery($criteria);
            
            // Apply relevance scoring if search term is provided
            if ($criteria->searchTerm) {
                $query = $this->applyRelevanceScoring($query, $criteria);
            }
            
            return $query->paginate(
                $criteria->perPage,
                ['*'],
                'page',
                $criteria->page
            );
        });

        // Log search for analytics
        $executionTime = (microtime(true) - $startTime) * 1000; // Convert to milliseconds
        $this->logSearchAnalytics($criteria, $results, $executionTime, $userId);

        return $results;
    }

    /**
     * Build the search query based on criteria
     */
    private function buildSearchQuery(SearchCriteria $criteria): Builder
    {
        $query = ServiceProvider::query()
            ->with(['workOrders', 'documents', 'createdBy']);

        // Text search across multiple fields
        if ($criteria->searchTerm) {
            $query->where(function ($q) use ($criteria) {
                $q->where('name', 'like', "%{$criteria->searchTerm}%")
                  ->orWhere('contact_person', 'like', "%{$criteria->searchTerm}%")
                  ->orWhere('email', 'like', "%{$criteria->searchTerm}%")
                  ->orWhere('phone', 'like', "%{$criteria->searchTerm}%")
                  ->orWhere('address', 'like', "%{$criteria->searchTerm}%")
                  ->orWhere('location', 'like', "%{$criteria->searchTerm}%");
            });
        }

        // Status filter
        if ($criteria->status) {
            if (is_array($criteria->status)) {
                $query->whereIn('status', $criteria->status);
            } else {
                $query->where('status', $criteria->status);
            }
        }

        // Services offered filter
        if ($criteria->servicesOffered) {
            foreach ($criteria->servicesOffered as $service) {
                $query->whereJsonContains('services_offered', $service);
            }
        }

        // Location filter
        if ($criteria->location) {
            $query->where('location', 'like', "%{$criteria->location}%");
        }

        // Rating range filter
        if ($criteria->minRating !== null) {
            $query->where('average_rating', '>=', $criteria->minRating);
        }
        if ($criteria->maxRating !== null) {
            $query->where('average_rating', '<=', $criteria->maxRating);
        }

        // Total jobs range filter
        if ($criteria->minJobs !== null) {
            $query->where('total_jobs', '>=', $criteria->minJobs);
        }
        if ($criteria->maxJobs !== null) {
            $query->where('total_jobs', '<=', $criteria->maxJobs);
        }

        // Total spent range filter
        if ($criteria->minSpent !== null) {
            $query->where('total_spent', '>=', $criteria->minSpent);
        }
        if ($criteria->maxSpent !== null) {
            $query->where('total_spent', '<=', $criteria->maxSpent);
        }

        // Date range filters
        if ($criteria->createdAfter) {
            $query->where('created_at', '>=', $criteria->createdAfter);
        }
        if ($criteria->createdBefore) {
            $query->where('created_at', '<=', $criteria->createdBefore);
        }

        // Work order status filters
        if ($criteria->hasActiveWorkOrders !== null) {
            if ($criteria->hasActiveWorkOrders) {
                $query->whereHas('workOrders', function ($q) {
                    $q->whereIn('status', ['assigned', 'in_progress']);
                });
            } else {
                $query->whereDoesntHave('workOrders', function ($q) {
                    $q->whereIn('status', ['assigned', 'in_progress']);
                });
            }
        }

        // Document expiry filters
        if ($criteria->hasExpiringDocuments !== null) {
            if ($criteria->hasExpiringDocuments) {
                $query->whereHas('documents', function ($q) {
                    $q->where('expiry_date', '<=', now()->addDays(30))
                      ->where('expiry_date', '>', now());
                });
            }
        }

        // Performance filters
        if ($criteria->needsPerformanceReview !== null) {
            if ($criteria->needsPerformanceReview) {
                $query->where(function ($q) {
                    $q->where(function ($subQ) {
                        $subQ->where('average_rating', '<', 3)
                             ->where('total_jobs', '>', 3);
                    })->orWhere(function ($subQ) {
                        $subQ->where('total_jobs', '>', 10)
                             ->where('average_rating', '<', 3.5);
                    });
                });
            }
        }

        // Sorting
        $this->applySorting($query, $criteria);

        return $query;
    }

    /**
     * Apply sorting to the query
     */
    private function applySorting(Builder $query, SearchCriteria $criteria): void
    {
        switch ($criteria->sortBy) {
            case 'name':
                $query->orderBy('name', $criteria->sortDirection);
                break;
            case 'rating':
                $query->orderBy('average_rating', $criteria->sortDirection);
                break;
            case 'total_jobs':
                $query->orderBy('total_jobs', $criteria->sortDirection);
                break;
            case 'total_spent':
                $query->orderBy('total_spent', $criteria->sortDirection);
                break;
            case 'created_at':
                $query->orderBy('created_at', $criteria->sortDirection);
                break;
            case 'performance':
                // Custom performance score sorting
                $query->orderByRaw(
                    '(COALESCE(average_rating, 2.5) * 2 + LEAST(COALESCE(total_jobs, 0) / 10, 2)) ' . 
                    $criteria->sortDirection
                );
                break;
            default:
                $query->orderBy('created_at', 'desc');
        }
    }

    /**
     * Get search suggestions for autocomplete with intelligent learning
     */
    public function getSearchSuggestions(string $term, ?int $userId = null, int $limit = 10): array
    {
        // Use intelligent suggestions from analytics service
        $intelligentSuggestions = $this->getAnalyticsService()->getIntelligentSuggestions($term, $userId, $limit);
        
        if (!empty($intelligentSuggestions)) {
            return $intelligentSuggestions;
        }

        // Fallback to basic suggestions
        $cacheKey = self::CACHE_PREFIX . 'suggestions:' . md5($term);
        
        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($term, $limit) {
            $suggestions = [];

            // Provider names with fuzzy matching
            $names = ServiceProvider::where('name', 'like', "%{$term}%")
                ->orderByRaw("CASE WHEN name LIKE '{$term}%' THEN 1 WHEN name LIKE '%{$term}%' THEN 2 ELSE 3 END")
                ->limit($limit)
                ->pluck('name')
                ->toArray();
            
            foreach ($names as $name) {
                $suggestions[] = [
                    'type' => 'provider_name',
                    'value' => $name,
                    'label' => $name,
                    'relevance' => $this->calculateSuggestionRelevance($name, $term)
                ];
            }

            // Locations with popularity weighting
            $locations = ServiceProvider::where('location', 'like', "%{$term}%")
                ->select('location', DB::raw('COUNT(*) as provider_count'))
                ->groupBy('location')
                ->orderBy('provider_count', 'desc')
                ->limit($limit)
                ->get();
            
            foreach ($locations as $location) {
                $suggestions[] = [
                    'type' => 'location',
                    'value' => $location->location,
                    'label' => "Location: {$location->location} ({$location->provider_count} providers)",
                    'relevance' => $this->calculateSuggestionRelevance($location->location, $term)
                ];
            }

            // Services with intelligent matching
            $services = ServiceProvider::AVAILABLE_SERVICES;
            foreach ($services as $key => $label) {
                if (stripos($label, $term) !== false) {
                    $suggestions[] = [
                        'type' => 'service',
                        'value' => $key,
                        'label' => "Service: {$label}",
                        'relevance' => $this->calculateSuggestionRelevance($label, $term)
                    ];
                }
            }

            // Sort by relevance
            usort($suggestions, function ($a, $b) {
                return ($b['relevance'] ?? 0) <=> ($a['relevance'] ?? 0);
            });

            return array_slice($suggestions, 0, $limit);
        });
    }

    /**
     * Get aggregated search statistics
     */
    public function getSearchStatistics(SearchCriteria $criteria): array
    {
        $cacheKey = self::CACHE_PREFIX . 'stats:' . $this->generateCacheKey($criteria);
        
        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($criteria) {
            $query = $this->buildSearchQuery($criteria);
            
            return [
                'total_providers' => $query->count(),
                'active_providers' => (clone $query)->where('status', 'active')->count(),
                'inactive_providers' => (clone $query)->where('status', 'inactive')->count(),
                'avg_rating' => round($query->avg('average_rating') ?? 0, 2),
                'total_jobs' => $query->sum('total_jobs') ?? 0,
                'total_spent' => $query->sum('total_spent') ?? 0,
                'providers_with_active_orders' => (clone $query)->whereHas('workOrders', function ($q) {
                    $q->whereIn('status', ['assigned', 'in_progress']);
                })->count(),
                'providers_needing_review' => (clone $query)->where(function ($q) {
                    $q->where(function ($subQ) {
                        $subQ->where('average_rating', '<', 3)
                             ->where('total_jobs', '>', 3);
                    })->orWhere(function ($subQ) {
                        $subQ->where('total_jobs', '>', 10)
                             ->where('average_rating', '<', 3.5);
                    });
                })->count(),
            ];
        });
    }

    /**
     * Clear search cache
     */
    public function clearCache(): void
    {
        $keys = Cache::getRedis()->keys(self::CACHE_PREFIX . '*');
        if (!empty($keys)) {
            Cache::getRedis()->del($keys);
        }
    }

    /**
     * Generate cache key for search criteria
     */
    private function generateCacheKey(SearchCriteria $criteria): string
    {
        return self::CACHE_PREFIX . md5(serialize($criteria->toArray()));
    }

    /**
     * Apply relevance scoring to search results
     */
    private function applyRelevanceScoring(Builder $query, SearchCriteria $criteria): Builder
    {
        if (!$criteria->searchTerm) {
            return $query;
        }

        // Add relevance scoring using SQL
        $searchTerm = $criteria->searchTerm;
        
        return $query->selectRaw('
            service_providers.*,
            (
                CASE 
                    WHEN name LIKE ? THEN 10
                    WHEN name LIKE ? THEN 8
                    ELSE 0
                END +
                CASE 
                    WHEN contact_person LIKE ? THEN 6
                    WHEN contact_person LIKE ? THEN 4
                    ELSE 0
                END +
                CASE 
                    WHEN location LIKE ? THEN 4
                    WHEN location LIKE ? THEN 2
                    ELSE 0
                END +
                CASE 
                    WHEN email LIKE ? THEN 3
                    ELSE 0
                END +
                (COALESCE(average_rating, 0) * 2) +
                (LEAST(COALESCE(total_jobs, 0) / 10, 5))
            ) as relevance_score
        ', [
            "{$searchTerm}%",     // Exact start match for name
            "%{$searchTerm}%",    // Contains match for name
            "{$searchTerm}%",     // Exact start match for contact
            "%{$searchTerm}%",    // Contains match for contact
            "{$searchTerm}%",     // Exact start match for location
            "%{$searchTerm}%",    // Contains match for location
            "%{$searchTerm}%",    // Contains match for email
        ])->orderBy('relevance_score', 'desc');
    }

    /**
     * Log search analytics
     */
    private function logSearchAnalytics(SearchCriteria $criteria, $results, float $executionTime, ?int $userId): void
    {
        try {
            $this->getAnalyticsService()->logSearch(
                $criteria->toArray(),
                $results->items(),
                $userId
            );
        } catch (\Exception $e) {
            // Log error but don't fail the search
            \Log::warning('Failed to log search analytics: ' . $e->getMessage());
        }
    }

    /**
     * Calculate suggestion relevance score
     */
    private function calculateSuggestionRelevance(string $suggestion, string $term): float
    {
        $suggestion = strtolower($suggestion);
        $term = strtolower($term);
        
        // Exact match gets highest score
        if ($suggestion === $term) {
            return 1.0;
        }
        
        // Starts with term gets high score
        if (strpos($suggestion, $term) === 0) {
            return 0.9;
        }
        
        // Contains term gets medium score
        if (strpos($suggestion, $term) !== false) {
            return 0.7;
        }
        
        // Similar length gets some score
        $lengthDiff = abs(strlen($suggestion) - strlen($term));
        if ($lengthDiff <= 2) {
            return 0.5;
        }
        
        return 0.1;
    }

    /**
     * Get search performance metrics
     */
    public function getPerformanceMetrics(): array
    {
        return [
            'cache_hit_rate' => $this->calculateCacheHitRate(),
            'average_query_time' => $this->getAverageQueryTime(),
            'popular_searches' => $this->getPopularSearches(),
            'optimization_suggestions' => $this->getOptimizationSuggestions(),
        ];
    }

    /**
     * Calculate cache hit rate
     */
    private function calculateCacheHitRate(): float
    {
        // This would be implemented with proper cache monitoring
        return 0.85; // 85% placeholder
    }

    /**
     * Get average query execution time
     */
    private function getAverageQueryTime(): float
    {
        // This would query the search logs
        return 150.0; // 150ms placeholder
    }

    /**
     * Get popular search terms
     */
    private function getPopularSearches(int $limit = 10): array
    {
        return Cache::remember(self::CACHE_PREFIX . 'popular_searches', 3600, function () use ($limit) {
            return DB::table('search_logs')
                ->where('created_at', '>=', now()->subDays(7))
                ->whereNotNull('search_criteria->searchTerm')
                ->select(DB::raw('search_criteria->>"$.searchTerm" as term'), DB::raw('COUNT(*) as count'))
                ->groupBy('term')
                ->orderBy('count', 'desc')
                ->limit($limit)
                ->get()
                ->toArray();
        });
    }

    /**
     * Get optimization suggestions
     */
    private function getOptimizationSuggestions(): array
    {
        return $this->getOptimizationService()->analyzeQueryPerformance();
    }

    /**
     * Export search results
     */
    public function exportResults(SearchCriteria $criteria, string $format = 'excel'): string
    {
        $query = $this->buildSearchQuery($criteria);
        $providers = $query->get();

        // This would integrate with the ExportService
        // For now, return a placeholder
        return "export_file_path_{$format}";
    }
}