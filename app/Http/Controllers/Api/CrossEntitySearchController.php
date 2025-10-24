<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ServiceProvider;
use App\Models\ServiceProviderWorkOrder;
use App\Models\ServiceProviderDocument;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

class CrossEntitySearchController extends Controller
{
    private const CACHE_TTL = 300; // 5 minutes
    private const MAX_RESULTS_PER_TYPE = 10;

    /**
     * Perform cross-entity search
     */
    public function search(Request $request): JsonResponse
    {
        $request->validate([
            'query' => 'required|string|min:2|max:100',
            'max_results' => 'integer|min:1|max:50',
            'include_categories' => 'boolean',
            'types' => 'array',
            'types.*' => 'in:service_provider,work_order,document',
        ]);

        try {
            $query = $request->input('query');
            $maxResults = $request->input('max_results', 20);
            $includeCategories = $request->boolean('include_categories', true);
            $types = $request->input('types', ['service_provider', 'work_order', 'document']);

            $cacheKey = 'cross_entity_search:' . md5($query . serialize($types) . $maxResults);
            
            $results = Cache::remember($cacheKey, self::CACHE_TTL, function () use ($query, $maxResults, $types) {
                return $this->performSearch($query, $maxResults, $types);
            });

            $categories = $includeCategories ? $this->calculateCategories($results) : [];

            return response()->json([
                'success' => true,
                'results' => $results,
                'categories' => $categories,
                'total_results' => count($results),
                'query' => $query,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Search failed: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get search suggestions across entities
     */
    public function suggestions(Request $request): JsonResponse
    {
        $request->validate([
            'query' => 'required|string|min:1|max:100',
            'limit' => 'integer|min:1|max:20',
        ]);

        try {
            $query = $request->input('query');
            $limit = $request->input('limit', 10);

            $suggestions = $this->getSuggestions($query, $limit);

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
     * Perform the actual search across entities
     */
    private function performSearch(string $query, int $maxResults, array $types): array
    {
        $results = [];
        $resultsPerType = min(self::MAX_RESULTS_PER_TYPE, ceil($maxResults / count($types)));

        if (in_array('service_provider', $types)) {
            $providerResults = $this->searchServiceProviders($query, $resultsPerType);
            $results = array_merge($results, $providerResults);
        }

        if (in_array('work_order', $types)) {
            $workOrderResults = $this->searchWorkOrders($query, $resultsPerType);
            $results = array_merge($results, $workOrderResults);
        }

        if (in_array('document', $types)) {
            $documentResults = $this->searchDocuments($query, $resultsPerType);
            $results = array_merge($results, $documentResults);
        }

        // Sort by relevance score
        usort($results, function ($a, $b) {
            return ($b['relevance_score'] ?? 0) <=> ($a['relevance_score'] ?? 0);
        });

        return array_slice($results, 0, $maxResults);
    }

    /**
     * Search service providers
     */
    private function searchServiceProviders(string $query, int $limit): array
    {
        $providers = ServiceProvider::where(function ($q) use ($query) {
            $q->where('name', 'like', "%{$query}%")
              ->orWhere('contact_person', 'like', "%{$query}%")
              ->orWhere('email', 'like', "%{$query}%")
              ->orWhere('phone', 'like', "%{$query}%")
              ->orWhere('location', 'like', "%{$query}%")
              ->orWhere('address', 'like', "%{$query}%");
        })
        ->with(['workOrders', 'documents'])
        ->limit($limit)
        ->get();

        return $providers->map(function ($provider) use ($query) {
            return [
                'id' => $provider->id,
                'type' => 'service_provider',
                'title' => $provider->name,
                'subtitle' => $provider->contact_person,
                'description' => $this->generateProviderDescription($provider),
                'url' => route('transport.service-providers.show', $provider->id),
                'metadata' => [
                    'location' => $provider->location,
                    'phone' => $provider->phone,
                    'email' => $provider->email,
                    'status' => $provider->status,
                    'average_rating' => $provider->average_rating,
                    'total_jobs' => $provider->total_jobs,
                    'services_offered' => $provider->services_offered_labels,
                ],
                'relevance_score' => $this->calculateProviderRelevance($provider, $query),
                'created_at' => $provider->created_at->toISOString(),
                'updated_at' => $provider->updated_at->toISOString(),
            ];
        })->toArray();
    }

    /**
     * Search work orders
     */
    private function searchWorkOrders(string $query, int $limit): array
    {
        $workOrders = ServiceProviderWorkOrder::where(function ($q) use ($query) {
            $q->where('work_description', 'like', "%{$query}%")
              ->orWhere('notes', 'like', "%{$query}%")
              ->orWhere('completion_notes', 'like', "%{$query}%");
        })
        ->with(['serviceProvider', 'vehicle'])
        ->limit($limit)
        ->get();

        return $workOrders->map(function ($workOrder) use ($query) {
            return [
                'id' => $workOrder->id,
                'type' => 'work_order',
                'title' => "Work Order #{$workOrder->id}",
                'subtitle' => $workOrder->serviceProvider->name ?? 'Unknown Provider',
                'description' => $workOrder->work_description,
                'url' => route('transport.service-providers.work-orders.show', [
                    'serviceProvider' => $workOrder->service_provider_id,
                    'workOrder' => $workOrder->id
                ]),
                'metadata' => [
                    'status' => $workOrder->status,
                    'service_provider' => $workOrder->serviceProvider->name ?? null,
                    'vehicle' => $workOrder->vehicle->registration_number ?? null,
                    'estimated_cost' => $workOrder->estimated_cost,
                    'actual_cost' => $workOrder->actual_cost,
                    'quality_rating' => $workOrder->quality_rating,
                    'scheduled_date' => $workOrder->scheduled_date,
                ],
                'relevance_score' => $this->calculateWorkOrderRelevance($workOrder, $query),
                'created_at' => $workOrder->created_at->toISOString(),
                'updated_at' => $workOrder->updated_at->toISOString(),
            ];
        })->toArray();
    }

    /**
     * Search documents
     */
    private function searchDocuments(string $query, int $limit): array
    {
        $documents = ServiceProviderDocument::where(function ($q) use ($query) {
            $q->where('document_name', 'like', "%{$query}%")
              ->orWhere('description', 'like', "%{$query}%")
              ->orWhere('original_filename', 'like', "%{$query}%");
        })
        ->with(['serviceProvider', 'workOrder'])
        ->limit($limit)
        ->get();

        return $documents->map(function ($document) use ($query) {
            return [
                'id' => $document->id,
                'type' => 'document',
                'title' => $document->document_name,
                'subtitle' => $document->serviceProvider->name ?? 'Unknown Provider',
                'description' => $document->description,
                'url' => route('transport.service-providers.documents.show', [
                    'serviceProvider' => $document->service_provider_id,
                    'document' => $document->id
                ]),
                'metadata' => [
                    'document_category' => $document->document_category ?? $document->document_type,
                    'file_size' => $document->file_size,
                    'mime_type' => $document->mime_type,
                    'is_verified' => $document->is_verified ?? false,
                    'expiry_date' => $document->expiry_date,
                    'service_provider' => $document->serviceProvider->name ?? null,
                    'work_order_id' => $document->work_order_id,
                ],
                'relevance_score' => $this->calculateDocumentRelevance($document, $query),
                'created_at' => $document->created_at->toISOString(),
                'updated_at' => $document->updated_at->toISOString(),
            ];
        })->toArray();
    }

    /**
     * Get search suggestions
     */
    private function getSuggestions(string $query, int $limit): array
    {
        $suggestions = [];

        // Provider name suggestions
        $providerNames = ServiceProvider::where('name', 'like', "%{$query}%")
            ->limit($limit / 3)
            ->pluck('name')
            ->map(function ($name) {
                return [
                    'type' => 'service_provider',
                    'value' => $name,
                    'label' => $name,
                    'category' => 'Service Providers',
                ];
            });

        $suggestions = array_merge($suggestions, $providerNames->toArray());

        // Location suggestions
        $locations = ServiceProvider::where('location', 'like', "%{$query}%")
            ->distinct()
            ->limit($limit / 3)
            ->pluck('location')
            ->map(function ($location) {
                return [
                    'type' => 'location',
                    'value' => $location,
                    'label' => "Location: {$location}",
                    'category' => 'Locations',
                ];
            });

        $suggestions = array_merge($suggestions, $locations->toArray());

        // Document name suggestions
        $documentNames = ServiceProviderDocument::where('document_name', 'like', "%{$query}%")
            ->limit($limit / 3)
            ->pluck('document_name')
            ->map(function ($name) {
                return [
                    'type' => 'document',
                    'value' => $name,
                    'label' => "Document: {$name}",
                    'category' => 'Documents',
                ];
            });

        $suggestions = array_merge($suggestions, $documentNames->toArray());

        return array_slice($suggestions, 0, $limit);
    }

    /**
     * Calculate categories from results
     */
    private function calculateCategories(array $results): array
    {
        $categories = [];
        
        foreach ($results as $result) {
            $type = $result['type'];
            $categories[$type] = ($categories[$type] ?? 0) + 1;
        }

        return $categories;
    }

    /**
     * Generate provider description
     */
    private function generateProviderDescription(ServiceProvider $provider): string
    {
        $parts = [];
        
        if ($provider->location) {
            $parts[] = "Located in {$provider->location}";
        }
        
        if ($provider->services_offered_labels) {
            $services = array_slice($provider->services_offered_labels, 0, 3);
            $parts[] = "Offers " . implode(', ', $services);
            if (count($provider->services_offered_labels) > 3) {
                $parts[] = "and " . (count($provider->services_offered_labels) - 3) . " more services";
            }
        }
        
        if ($provider->average_rating) {
            $parts[] = "Rated {$provider->average_rating}/5";
        }
        
        if ($provider->total_jobs) {
            $parts[] = "{$provider->total_jobs} jobs completed";
        }

        return implode(' • ', $parts);
    }

    /**
     * Calculate provider relevance score
     */
    private function calculateProviderRelevance(ServiceProvider $provider, string $query): float
    {
        $score = 0.0;
        $query = strtolower($query);

        // Name match (highest weight)
        if (stripos($provider->name, $query) !== false) {
            $score += stripos($provider->name, $query) === 0 ? 1.0 : 0.8;
        }

        // Contact person match
        if (stripos($provider->contact_person ?? '', $query) !== false) {
            $score += 0.6;
        }

        // Location match
        if (stripos($provider->location ?? '', $query) !== false) {
            $score += 0.4;
        }

        // Email/phone match
        if (stripos($provider->email ?? '', $query) !== false || 
            stripos($provider->phone ?? '', $query) !== false) {
            $score += 0.3;
        }

        // Performance bonus
        if ($provider->average_rating) {
            $score += ($provider->average_rating / 5) * 0.2;
        }

        return min($score, 1.0);
    }

    /**
     * Calculate work order relevance score
     */
    private function calculateWorkOrderRelevance(ServiceProviderWorkOrder $workOrder, string $query): float
    {
        $score = 0.0;
        $query = strtolower($query);

        // Description match
        if (stripos($workOrder->work_description ?? '', $query) !== false) {
            $score += 0.8;
        }

        // Notes match
        if (stripos($workOrder->notes ?? '', $query) !== false) {
            $score += 0.6;
        }

        // Completion notes match
        if (stripos($workOrder->completion_notes ?? '', $query) !== false) {
            $score += 0.4;
        }

        // Provider name match
        if ($workOrder->serviceProvider && 
            stripos($workOrder->serviceProvider->name, $query) !== false) {
            $score += 0.3;
        }

        // Recency bonus
        $daysSinceCreation = now()->diffInDays($workOrder->created_at);
        $recencyBonus = max(0, (30 - $daysSinceCreation) / 30) * 0.2;
        $score += $recencyBonus;

        return min($score, 1.0);
    }

    /**
     * Calculate document relevance score
     */
    private function calculateDocumentRelevance(ServiceProviderDocument $document, string $query): float
    {
        $score = 0.0;
        $query = strtolower($query);

        // Document name match (highest weight)
        if (stripos($document->document_name, $query) !== false) {
            $score += stripos($document->document_name, $query) === 0 ? 1.0 : 0.8;
        }

        // Original filename match
        if (stripos($document->original_filename ?? '', $query) !== false) {
            $score += 0.6;
        }

        // Description match
        if (stripos($document->description ?? '', $query) !== false) {
            $score += 0.4;
        }

        // Provider name match
        if ($document->serviceProvider && 
            stripos($document->serviceProvider->name, $query) !== false) {
            $score += 0.3;
        }

        // Verification bonus
        if ($document->is_verified ?? false) {
            $score += 0.1;
        }

        return min($score, 1.0);
    }
}