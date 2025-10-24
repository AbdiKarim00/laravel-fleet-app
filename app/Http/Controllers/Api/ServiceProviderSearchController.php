<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ServiceProviderSearchService;
use App\DataTransferObjects\SearchCriteria;
use App\Models\SavedSearch;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class ServiceProviderSearchController extends Controller
{
    public function __construct(
        private ServiceProviderSearchService $searchService
    ) {}

    /**
     * Perform advanced search
     */
    public function search(Request $request): JsonResponse
    {
        try {
            $criteria = SearchCriteria::fromRequest($request);
            $results = $this->searchService->search($criteria);
            $statistics = $this->searchService->getSearchStatistics($criteria);

            return response()->json([
                'success' => true,
                'data' => $results->items(),
                'pagination' => [
                    'current_page' => $results->currentPage(),
                    'last_page' => $results->lastPage(),
                    'per_page' => $results->perPage(),
                    'total' => $results->total(),
                    'from' => $results->firstItem(),
                    'to' => $results->lastItem(),
                ],
                'statistics' => $statistics,
                'criteria' => $criteria->toArray(),
                'has_filters' => $criteria->hasFilters(),
                'active_filters' => $criteria->getActiveFilters(),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Search failed: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get search suggestions for autocomplete
     */
    public function suggestions(Request $request): JsonResponse
    {
        $request->validate([
            'term' => 'required|string|min:2|max:100',
            'limit' => 'integer|min:1|max:20',
        ]);

        try {
            $suggestions = $this->searchService->getSearchSuggestions(
                $request->input('term'),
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
     * Save a search configuration
     */
    public function saveSearch(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'search_criteria' => 'required|array',
            'is_default' => 'boolean',
            'is_shared' => 'boolean',
        ]);

        try {
            $criteria = SearchCriteria::fromArray($request->input('search_criteria'));
            
            $savedSearch = SavedSearch::create([
                'user_id' => Auth::id(),
                'name' => $request->input('name'),
                'description' => $request->input('description'),
                'search_criteria' => $criteria->toArray(),
                'is_default' => $request->boolean('is_default', false),
                'is_shared' => $request->boolean('is_shared', false),
            ]);

            if ($savedSearch->is_default) {
                $savedSearch->setAsDefault();
            }

            return response()->json([
                'success' => true,
                'message' => 'Search saved successfully',
                'saved_search' => $savedSearch->load('user:id,name'),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to save search: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get user's saved searches
     */
    public function getSavedSearches(Request $request): JsonResponse
    {
        try {
            $userId = Auth::id();
            
            $savedSearches = SavedSearch::forUser($userId)
                ->orderBy('is_default', 'desc')
                ->orderBy('last_used_at', 'desc')
                ->orderBy('created_at', 'desc')
                ->get()
                ->map(function ($search) {
                    return [
                        'id' => $search->id,
                        'name' => $search->name,
                        'description' => $search->description,
                        'is_default' => $search->is_default,
                        'is_shared' => $search->is_shared,
                        'last_used_at' => $search->last_used_at,
                        'created_at' => $search->created_at,
                        'summary' => $search->getSummary(),
                    ];
                });

            $sharedSearches = SavedSearch::getSharedSearches(5)
                ->map(function ($search) {
                    return [
                        'id' => $search->id,
                        'name' => $search->name,
                        'description' => $search->description,
                        'created_by' => $search->user->name,
                        'last_used_at' => $search->last_used_at,
                        'summary' => $search->getSummary(),
                    ];
                });

            return response()->json([
                'success' => true,
                'saved_searches' => $savedSearches,
                'shared_searches' => $sharedSearches,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get saved searches: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Load a saved search
     */
    public function loadSavedSearch(Request $request, int $id): JsonResponse
    {
        try {
            $savedSearch = SavedSearch::where('id', $id)
                ->where(function ($query) {
                    $query->where('user_id', Auth::id())
                          ->orWhere('is_shared', true);
                })
                ->firstOrFail();

            $savedSearch->markAsUsed();
            $criteria = $savedSearch->getSearchCriteriaObject();

            return response()->json([
                'success' => true,
                'saved_search' => [
                    'id' => $savedSearch->id,
                    'name' => $savedSearch->name,
                    'description' => $savedSearch->description,
                ],
                'search_criteria' => $criteria->toArray(),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to load saved search: ' . $e->getMessage(),
            ], 404);
        }
    }

    /**
     * Update a saved search
     */
    public function updateSavedSearch(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'search_criteria' => 'required|array',
            'is_default' => 'boolean',
            'is_shared' => 'boolean',
        ]);

        try {
            $savedSearch = SavedSearch::where('id', $id)
                ->where('user_id', Auth::id())
                ->firstOrFail();

            $criteria = SearchCriteria::fromArray($request->input('search_criteria'));
            
            $savedSearch->update([
                'name' => $request->input('name'),
                'description' => $request->input('description'),
                'search_criteria' => $criteria->toArray(),
                'is_default' => $request->boolean('is_default', false),
                'is_shared' => $request->boolean('is_shared', false),
            ]);

            if ($savedSearch->is_default) {
                $savedSearch->setAsDefault();
            }

            return response()->json([
                'success' => true,
                'message' => 'Search updated successfully',
                'saved_search' => $savedSearch,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update saved search: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Delete a saved search
     */
    public function deleteSavedSearch(int $id): JsonResponse
    {
        try {
            $savedSearch = SavedSearch::where('id', $id)
                ->where('user_id', Auth::id())
                ->firstOrFail();

            $savedSearch->delete();

            return response()->json([
                'success' => true,
                'message' => 'Search deleted successfully',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete saved search: ' . $e->getMessage(),
            ], 404);
        }
    }

    /**
     * Duplicate a shared search
     */
    public function duplicateSharedSearch(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'name' => 'nullable|string|max:255',
        ]);

        try {
            $originalSearch = SavedSearch::where('id', $id)
                ->where('is_shared', true)
                ->firstOrFail();

            $duplicatedSearch = $originalSearch->duplicateForUser(
                Auth::id(),
                $request->input('name')
            );

            return response()->json([
                'success' => true,
                'message' => 'Search duplicated successfully',
                'saved_search' => $duplicatedSearch,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to duplicate search: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Export search results
     */
    public function exportResults(Request $request): JsonResponse
    {
        $request->validate([
            'search_criteria' => 'required|array',
            'format' => 'required|in:excel,pdf,csv',
        ]);

        try {
            $criteria = SearchCriteria::fromArray($request->input('search_criteria'));
            $format = $request->input('format');
            
            // This would integrate with the ExportService
            $exportPath = $this->searchService->exportResults($criteria, $format);

            return response()->json([
                'success' => true,
                'message' => 'Export started successfully',
                'export_path' => $exportPath,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Export failed: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Clear search cache
     */
    public function clearCache(): JsonResponse
    {
        try {
            $this->searchService->clearCache();

            return response()->json([
                'success' => true,
                'message' => 'Search cache cleared successfully',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to clear cache: ' . $e->getMessage(),
            ], 500);
        }
    }
}