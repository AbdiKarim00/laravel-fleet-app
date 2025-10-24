<?php

namespace App\Http\Controllers;

use App\Services\SearchService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class SearchController extends Controller
{
    public function __construct(
        private SearchService $searchService
    ) {}

    /**
     * Global search across multiple entities
     */
    public function search(Request $request): JsonResponse
    {
        $request->validate([
            'q' => 'required|string|min:2|max:100',
            'category' => 'nullable|string|in:users,vehicles,drivers,reports,settings,all',
            'limit' => 'nullable|integer|min:1|max:50'
        ]);

        $query = $request->input('q');
        $category = $request->input('category', 'all');
        $limit = $request->input('limit', 20);
        $user = Auth::user();

        try {
            $results = $this->searchService->search($query, $category, $limit, $user);
            
            // Log search for analytics
            $this->searchService->logSearch($user, $query, count($results));

            return response()->json([
                'success' => true,
                'query' => $query,
                'category' => $category,
                'results' => $results,
                'total' => count($results),
                'timestamp' => now()->toISOString()
            ]);

        } catch (\Exception $e) {
            Log::error('Search failed', [
                'query' => $query,
                'category' => $category,
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Search failed. Please try again.',
                'results' => [],
                'total' => 0
            ], 500);
        }
    }

    /**
     * Get search suggestions/autocomplete
     */
    public function suggestions(Request $request): JsonResponse
    {
        $request->validate([
            'q' => 'required|string|min:1|max:50',
            'limit' => 'nullable|integer|min:1|max:10'
        ]);

        $query = $request->input('q');
        $limit = $request->input('limit', 5);
        $user = Auth::user();

        try {
            $suggestions = $this->searchService->getSuggestions($query, $limit, $user);

            return response()->json([
                'success' => true,
                'query' => $query,
                'suggestions' => $suggestions
            ]);

        } catch (\Exception $e) {
            Log::error('Search suggestions failed', [
                'query' => $query,
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'suggestions' => []
            ], 500);
        }
    }

    /**
     * Get recent searches for the user
     */
    public function recent(Request $request): JsonResponse
    {
        $user = Auth::user();
        $limit = $request->input('limit', 5);

        try {
            $recentSearches = $this->searchService->getRecentSearches($user, $limit);

            return response()->json([
                'success' => true,
                'recent_searches' => $recentSearches
            ]);

        } catch (\Exception $e) {
            Log::error('Recent searches failed', [
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'recent_searches' => []
            ], 500);
        }
    }

    /**
     * Clear user's recent searches
     */
    public function clearRecent(Request $request): JsonResponse
    {
        $user = Auth::user();

        try {
            $this->searchService->clearRecentSearches($user);

            return response()->json([
                'success' => true,
                'message' => 'Recent searches cleared successfully'
            ]);

        } catch (\Exception $e) {
            Log::error('Clear recent searches failed', [
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to clear recent searches'
            ], 500);
        }
    }
}