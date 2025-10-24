<?php

namespace App\Services;

use App\Models\User;
use App\Models\Vehicle;
use App\Models\Driver;
use App\Models\Report;
use App\Models\SearchLog;
use App\Models\SystemPage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Collection;

class SearchService
{
    private const CACHE_TTL = 300; // 5 minutes
    private const MAX_RESULTS_PER_CATEGORY = 10;

    /**
     * Perform global search across multiple entities
     */
    public function search(string $query, string $category = 'all', int $limit = 20, ?User $user = null): array
    {
        $query = trim($query);
        if (strlen($query) < 2) {
            return [];
        }

        $cacheKey = "search:{$category}:" . md5($query) . ":{$limit}";
        
        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($query, $category, $limit, $user) {
            $results = [];

            if ($category === 'all' || $category === 'users') {
                $results = array_merge($results, $this->searchUsers($query, $user));
            }

            if ($category === 'all' || $category === 'vehicles') {
                $results = array_merge($results, $this->searchVehicles($query, $user));
            }

            if ($category === 'all' || $category === 'drivers') {
                $results = array_merge($results, $this->searchDrivers($query, $user));
            }

            if ($category === 'all' || $category === 'reports') {
                $results = array_merge($results, $this->searchReports($query, $user));
            }

            if ($category === 'all' || $category === 'settings') {
                $results = array_merge($results, $this->searchSettings($query, $user));
            }

            // Sort by relevance and limit results
            usort($results, [$this, 'sortByRelevance']);
            
            return array_slice($results, 0, $limit);
        });
    }

    /**
     * Search users
     */
    private function searchUsers(string $query, ?User $user = null): array
    {
        $users = User::query()
            ->where(function ($q) use ($query) {
                $q->whereRaw('LOWER(name) LIKE ?', ['%' . strtolower($query) . '%'])
                  ->orWhereRaw('LOWER(email) LIKE ?', ['%' . strtolower($query) . '%'])
                  ->orWhereRaw('LOWER(personal_number) LIKE ?', ['%' . strtolower($query) . '%'])
                  ->orWhereHas('role', function ($roleQuery) use ($query) {
                      $roleQuery->whereRaw('LOWER(name) LIKE ?', ['%' . strtolower($query) . '%']);
                  });
            })
            ->where('is_active', true)
            ->limit(self::MAX_RESULTS_PER_CATEGORY)
            ->get();

        return $users->map(function ($user) {
            return [
                'id' => "user-{$user->id}",
                'title' => $user->name,
                'subtitle' => $user->email,
                'category' => 'users',
                'url' => "/admin/users/{$user->id}",
                'metadata' => $this->formatRole($user->role?->name ?? 'employee'),
                'relevance' => $this->calculateRelevance($user->name . ' ' . $user->email, request()->input('q', ''))
            ];
        })->toArray();
    }

    /**
     * Search vehicles
     */
    private function searchVehicles(string $query, ?User $user = null): array
    {
        $vehicles = Vehicle::query()
            ->where(function ($q) use ($query) {
                $q->whereRaw('LOWER(registration_number) LIKE ?', ['%' . strtolower($query) . '%'])
                  ->orWhereRaw('LOWER(make_model) LIKE ?', ['%' . strtolower($query) . '%'])
                  ->orWhereRaw('LOWER(chassis_number) LIKE ?', ['%' . strtolower($query) . '%'])
                  ->orWhereRaw('LOWER(engine_number) LIKE ?', ['%' . strtolower($query) . '%'])
                  ->orWhereRaw('LOWER(type) LIKE ?', ['%' . strtolower($query) . '%']);
            })
            ->limit(self::MAX_RESULTS_PER_CATEGORY)
            ->get();

        return $vehicles->map(function ($vehicle) {
            return [
                'id' => "vehicle-{$vehicle->id}",
                'title' => $vehicle->make_model ?: 'Vehicle',
                'subtitle' => $vehicle->registration_number,
                'category' => 'vehicles',
                'url' => "/vehicles/{$vehicle->id}",
                'metadata' => "{$vehicle->type} • {$vehicle->year_of_purchase}",
                'relevance' => $this->calculateRelevance(
                    ($vehicle->make_model ?: '') . ' ' . $vehicle->registration_number, 
                    request()->input('q', '')
                )
            ];
        })->toArray();
    }

    /**
     * Search drivers
     */
    private function searchDrivers(string $query, ?User $user = null): array
    {
        $drivers = Driver::query()
            ->where(function ($q) use ($query) {
                $q->whereRaw('LOWER(name) LIKE ?', ['%' . strtolower($query) . '%'])
                  ->orWhereRaw('LOWER(license_number) LIKE ?', ['%' . strtolower($query) . '%'])
                  ->orWhereRaw('LOWER(personal_number) LIKE ?', ['%' . strtolower($query) . '%'])
                  ->orWhereRaw('LOWER(phone) LIKE ?', ['%' . strtolower($query) . '%']);
            })
            ->limit(self::MAX_RESULTS_PER_CATEGORY)
            ->get();

        return $drivers->map(function ($driver) {
            $experience = $driver->date_hired ? 
                now()->diffInYears($driver->date_hired) . ' years exp.' : 
                'New driver';

            return [
                'id' => "driver-{$driver->id}",
                'title' => $driver->name,
                'subtitle' => "License: {$driver->license_number}",
                'category' => 'drivers',
                'url' => "/drivers/{$driver->id}",
                'metadata' => "{$driver->department} • {$experience}",
                'relevance' => $this->calculateRelevance(
                    $driver->name . ' ' . $driver->license_number, 
                    request()->input('q', '')
                )
            ];
        })->toArray();
    }

    /**
     * Search reports from database
     */
    private function searchReports(string $query, ?User $user = null): array
    {
        $reports = Report::query()
            ->where(function ($q) use ($query) {
                $q->whereRaw('LOWER(title) LIKE ?', ['%' . strtolower($query) . '%'])
                  ->orWhereRaw('LOWER(type) LIKE ?', ['%' . strtolower($query) . '%']);
            })
            ->where('status', 'completed')
            ->orderBy('generated_at', 'desc')
            ->limit(self::MAX_RESULTS_PER_CATEGORY)
            ->get();

        return $reports->map(function ($report) {
            return [
                'id' => "report-{$report->id}",
                'title' => $report->title ?: (ucfirst(str_replace('_', ' ', $report->type)) . ' Report'),
                'subtitle' => $report->type ? ucfirst(str_replace('_', ' ', $report->type)) : 'Report',
                'category' => 'reports',
                'url' => "/reports/{$report->id}",
                'metadata' => $report->generated_at ? 
                    'Generated: ' . $report->generated_at->diffForHumans() : 
                    'Status: ' . ucfirst($report->status),
                'relevance' => $this->calculateRelevance(
                    ($report->title ?: '') . ' ' . $report->type, 
                    request()->input('q', '')
                )
            ];
        })->toArray();
    }

    /**
     * Search settings/configuration pages from database
     */
    private function searchSettings(string $query, ?User $user = null): array
    {
        $pages = SystemPage::active()
            ->where(function ($q) use ($query) {
                $q->whereRaw('LOWER(title) LIKE ?', ['%' . strtolower($query) . '%'])
                  ->orWhereRaw('LOWER(subtitle) LIKE ?', ['%' . strtolower($query) . '%'])
                  ->orWhereRaw('LOWER(description) LIKE ?', ['%' . strtolower($query) . '%']);
            })
            ->orderBy('sort_order')
            ->limit(self::MAX_RESULTS_PER_CATEGORY)
            ->get()
            ->filter(function ($page) use ($user) {
                return $page->userHasAccess($user);
            });

        return $pages->map(function ($page) {
            return [
                'id' => "setting-{$page->id}",
                'title' => $page->title,
                'subtitle' => $page->subtitle,
                'category' => 'settings',
                'url' => $page->url,
                'metadata' => ucfirst($page->category),
                'relevance' => $this->calculateRelevance(
                    $page->getSearchableText(), 
                    request()->input('q', '')
                )
            ];
        })->toArray();
    }

    /**
     * Get search suggestions/autocomplete
     */
    public function getSuggestions(string $query, int $limit = 5, ?User $user = null): array
    {
        $suggestions = [];
        
        // Get popular search terms from logs
        $popularSearches = SearchLog::select('query')
            ->where('query', 'LIKE', "%{$query}%")
            ->groupBy('query')
            ->orderByRaw('COUNT(*) DESC')
            ->limit($limit)
            ->pluck('query')
            ->toArray();

        // Add entity-specific suggestions
        $entitySuggestions = $this->getEntitySuggestions($query, $limit - count($popularSearches));
        
        return array_merge($popularSearches, $entitySuggestions);
    }

    /**
     * Get recent searches for user
     */
    public function getRecentSearches(?User $user = null, int $limit = 5): array
    {
        if (!$user) {
            return [];
        }

        return SearchLog::where('user_id', $user->id)
            ->where('results_count', '>', 0)
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->pluck('query')
            ->unique()
            ->values()
            ->toArray();
    }

    /**
     * Log search for analytics
     */
    public function logSearch(?User $user, string $query, int $resultsCount): void
    {
        if (!$user) {
            return;
        }

        SearchLog::create([
            'user_id' => $user->id,
            'query' => $query,
            'results_count' => $resultsCount,
            'created_at' => now()
        ]);
    }

    /**
     * Clear recent searches for user
     */
    public function clearRecentSearches(?User $user): void
    {
        if (!$user) {
            return;
        }

        SearchLog::where('user_id', $user->id)->delete();
    }

    /**
     * Calculate relevance score for search results
     */
    private function calculateRelevance(string $text, string $query): int
    {
        $text = strtolower($text);
        $query = strtolower($query);
        
        $score = 0;
        
        // Exact match gets highest score
        if (strpos($text, $query) === 0) {
            $score += 100;
        } elseif (strpos($text, $query) !== false) {
            $score += 50;
        }
        
        // Word boundary matches get bonus points
        if (preg_match('/\b' . preg_quote($query, '/') . '\b/', $text)) {
            $score += 25;
        }
        
        return $score;
    }

    /**
     * Sort results by relevance
     */
    private function sortByRelevance(array $a, array $b): int
    {
        return ($b['relevance'] ?? 0) <=> ($a['relevance'] ?? 0);
    }

    /**
     * Format user role for display
     */
    private function formatRole(string $role): string
    {
        return match($role) {
            'system_admin' => 'System Admin',
            'transport_officer' => 'Transport Officer',
            'operational_admin' => 'Operational Admin',
            'driver' => 'Driver',
            'employee' => 'Employee',
            default => ucfirst(str_replace('_', ' ', $role))
        };
    }

    /**
     * Format vehicle status for display
     */
    private function formatVehicleStatus(string $status): string
    {
        return match($status) {
            'available' => 'Available',
            'in_use' => 'In Use',
            'maintenance' => 'Maintenance',
            'out_of_service' => 'Out of Service',
            default => ucfirst(str_replace('_', ' ', $status))
        };
    }

    /**
     * Get entity-specific suggestions
     */
    private function getEntitySuggestions(string $query, int $limit): array
    {
        $suggestions = [];
        
        // User name suggestions
        $users = User::where('name', 'LIKE', "%{$query}%")
            ->where('is_active', true)
            ->limit($limit)
            ->pluck('name')
            ->toArray();
        
        $suggestions = array_merge($suggestions, $users);
        
        // Vehicle make/model suggestions
        $vehicles = Vehicle::where('make_model', 'LIKE', "%{$query}%")
            ->limit($limit - count($suggestions))
            ->pluck('make_model')
            ->filter()
            ->toArray();
        
        $suggestions = array_merge($suggestions, $vehicles);
        
        return array_slice(array_unique($suggestions), 0, $limit);
    }
}