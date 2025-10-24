<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\SearchAnalyticsService;
use App\Services\SearchOptimizationService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class SearchAnalyticsController extends Controller
{
    public function __construct(
        private SearchAnalyticsService $analyticsService,
        private SearchOptimizationService $optimizationService
    ) {}

    /**
     * Get search analytics dashboard data
     */
    public function dashboard(Request $request): JsonResponse
    {
        $request->validate([
            'days' => 'integer|min:1|max:365',
        ]);

        try {
            $days = $request->input('days', 30);
            $analytics = $this->analyticsService->getDashboardAnalytics($days);

            return response()->json([
                'success' => true,
                'data' => $analytics,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get analytics data: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get intelligent search suggestions
     */
    public function suggestions(Request $request): JsonResponse
    {
        $request->validate([
            'term' => 'required|string|min:1|max:100',
            'limit' => 'integer|min:1|max:20',
        ]);

        try {
            $suggestions = $this->analyticsService->getIntelligentSuggestions(
                $request->input('term'),
                Auth::id(),
                $request->input('limit', 10)
            );

            return response()->json([
                'success' => true,
                'suggestions' => $suggestions,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get suggestions: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get user behavior patterns
     */
    public function userBehavior(Request $request): JsonResponse
    {
        $request->validate([
            'user_id' => 'nullable|integer|exists:users,id',
            'days' => 'integer|min:1|max:365',
        ]);

        try {
            $userId = $request->input('user_id', Auth::id());
            $days = $request->input('days', 30);
            
            $patterns = $this->analyticsService->getUserBehaviorPatterns($userId, $days);

            return response()->json([
                'success' => true,
                'data' => $patterns,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get behavior patterns: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get search performance insights
     */
    public function performance(Request $request): JsonResponse
    {
        $request->validate([
            'days' => 'integer|min:1|max:30',
        ]);

        try {
            $days = $request->input('days', 7);
            $insights = $this->analyticsService->getPerformanceInsights($days);

            return response()->json([
                'success' => true,
                'data' => $insights,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get performance insights: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get query optimization analysis
     */
    public function queryOptimization(): JsonResponse
    {
        try {
            $analysis = $this->optimizationService->analyzeQueryPerformance();

            return response()->json([
                'success' => true,
                'data' => $analysis,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to analyze query performance: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get index optimization recommendations
     */
    public function indexOptimization(): JsonResponse
    {
        try {
            $recommendations = $this->optimizationService->createOptimalIndexes();

            return response()->json([
                'success' => true,
                'data' => $recommendations,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get index recommendations: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get cache performance analysis
     */
    public function cachePerformance(): JsonResponse
    {
        try {
            $analysis = $this->optimizationService->optimizeCachePerformance();

            return response()->json([
                'success' => true,
                'data' => $analysis,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to analyze cache performance: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Log search query for analytics
     */
    public function logSearch(Request $request): JsonResponse
    {
        $request->validate([
            'criteria' => 'required|array',
            'results_count' => 'required|integer|min:0',
            'execution_time' => 'required|numeric|min:0',
        ]);

        try {
            $this->analyticsService->logSearch(
                $request->input('criteria'),
                ['count' => $request->input('results_count')],
                Auth::id()
            );

            return response()->json([
                'success' => true,
                'message' => 'Search logged successfully',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to log search: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get search trends over time
     */
    public function trends(Request $request): JsonResponse
    {
        $request->validate([
            'days' => 'integer|min:1|max:365',
            'granularity' => 'in:hour,day,week,month',
        ]);

        try {
            $days = $request->input('days', 30);
            $analytics = $this->analyticsService->getDashboardAnalytics($days);
            
            return response()->json([
                'success' => true,
                'data' => [
                    'trends' => $analytics['search_trends'] ?? [],
                    'popular_terms' => $analytics['popular_search_terms'] ?? [],
                    'popular_filters' => $analytics['popular_filters'] ?? [],
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get search trends: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get search result relevance scoring
     */
    public function relevanceScoring(Request $request): JsonResponse
    {
        $request->validate([
            'providers' => 'required|array',
            'criteria' => 'required|array',
        ]);

        try {
            $providers = $request->input('providers');
            $criteria = $request->input('criteria');
            
            $scoredProviders = array_map(function ($provider) use ($criteria) {
                $score = $this->analyticsService->calculateRelevanceScore($provider, $criteria);
                return array_merge($provider, ['relevance_score' => $score]);
            }, $providers);

            // Sort by relevance score
            usort($scoredProviders, function ($a, $b) {
                return $b['relevance_score'] <=> $a['relevance_score'];
            });

            return response()->json([
                'success' => true,
                'data' => $scoredProviders,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to calculate relevance scores: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get search optimization recommendations
     */
    public function optimizationRecommendations(Request $request): JsonResponse
    {
        $request->validate([
            'criteria' => 'required|array',
        ]);

        try {
            $recommendations = $this->analyticsService->optimizeSearchQuery(
                $request->input('criteria')
            );

            return response()->json([
                'success' => true,
                'data' => $recommendations,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get optimization recommendations: ' . $e->getMessage(),
            ], 500);
        }
    }
}