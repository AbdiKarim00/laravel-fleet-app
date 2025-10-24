<?php

namespace App\Services;

use App\Models\UserActivity;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;
use Carbon\Carbon;

class ActivityTrackingService
{
    /**
     * Track page view
     */
    public static function trackPageView(string $page, array $metadata = []): UserActivity
    {
        return AuditService::logActivity(
            'page_view',
            "Viewed page: {$page}",
            'page',
            null,
            array_merge($metadata, [
                'page' => $page,
                'referrer' => Request::header('referer'),
                'load_time' => $metadata['load_time'] ?? null,
            ])
        );
    }

    /**
     * Track file download
     */
    public static function trackFileDownload(string $filename, string $type, array $metadata = []): UserActivity
    {
        return AuditService::logActivity(
            'file_download',
            "Downloaded file: {$filename}",
            'file',
            null,
            array_merge($metadata, [
                'filename' => $filename,
                'file_type' => $type,
                'file_size' => $metadata['file_size'] ?? null,
                'download_method' => $metadata['download_method'] ?? 'direct',
            ])
        );
    }

    /**
     * Track export action
     */
    public static function trackExportAction(string $exportType, array $options = []): UserActivity
    {
        return AuditService::logActivity(
            'export',
            "Exported data: {$exportType}",
            'export',
            null,
            array_merge($options, [
                'export_type' => $exportType,
                'format' => $options['format'] ?? 'unknown',
                'sections' => $options['sections'] ?? [],
                'date_range' => $options['date_range'] ?? null,
                'record_count' => $options['record_count'] ?? null,
            ])
        );
    }

    /**
     * Track resource access
     */
    public static function trackResourceAccess(
        string $resourceType,
        int $resourceId,
        string $action,
        array $metadata = []
    ): UserActivity {
        return AuditService::logActivity(
            $action,
            "Performed {$action} on {$resourceType} #{$resourceId}",
            $resourceType,
            $resourceId,
            array_merge($metadata, [
                'action_type' => $action,
                'resource_name' => $metadata['resource_name'] ?? null,
            ])
        );
    }

    /**
     * Track search activity
     */
    public static function trackSearch(string $query, string $type = 'general', array $metadata = []): UserActivity
    {
        return AuditService::logActivity(
            'search',
            "Searched for: {$query}",
            'search',
            null,
            array_merge($metadata, [
                'search_query' => $query,
                'search_type' => $type,
                'results_count' => $metadata['results_count'] ?? null,
                'filters_applied' => $metadata['filters'] ?? [],
            ])
        );
    }

    /**
     * Track API usage
     */
    public static function trackApiUsage(string $endpoint, string $method, array $metadata = []): UserActivity
    {
        return AuditService::logActivity(
            'api_call',
            "API call: {$method} {$endpoint}",
            'api',
            null,
            array_merge($metadata, [
                'endpoint' => $endpoint,
                'http_method' => $method,
                'response_status' => $metadata['status_code'] ?? null,
                'response_time' => $metadata['response_time'] ?? null,
                'payload_size' => $metadata['payload_size'] ?? null,
            ])
        );
    }

    /**
     * Track feature usage
     */
    public static function trackFeatureUsage(string $feature, string $action = 'used', array $metadata = []): UserActivity
    {
        return AuditService::logActivity(
            'feature_usage',
            "Used feature: {$feature}",
            'feature',
            null,
            array_merge($metadata, [
                'feature_name' => $feature,
                'feature_action' => $action,
                'duration' => $metadata['duration'] ?? null,
            ])
        );
    }

    /**
     * Get user activity summary
     */
    public static function getUserActivitySummary(int $userId, int $days = 30): array
    {
        return UserActivity::getUserActivitySummary($userId, $days);
    }

    /**
     * Get popular resources
     */
    public static function getPopularResources(int $days = 7): array
    {
        $since = Carbon::now()->subDays($days);
        
        return UserActivity::where('created_at', '>=', $since)
            ->whereNotNull('resource_type')
            ->whereNotNull('resource_id')
            ->selectRaw('resource_type, resource_id, COUNT(*) as access_count')
            ->groupBy('resource_type', 'resource_id')
            ->orderByDesc('access_count')
            ->limit(20)
            ->get()
            ->map(function ($activity) {
                return [
                    'resource_type' => $activity->resource_type,
                    'resource_id' => $activity->resource_id,
                    'access_count' => $activity->access_count,
                ];
            })
            ->toArray();
    }

    /**
     * Get activity heatmap
     */
    public static function getActivityHeatmap(int $days = 30): array
    {
        return UserActivity::getActivityHeatmap($days);
    }

    /**
     * Get feature usage statistics
     */
    public static function getFeatureUsageStats(int $days = 30): array
    {
        $since = Carbon::now()->subDays($days);
        
        return UserActivity::where('activity_type', 'feature_usage')
            ->where('created_at', '>=', $since)
            ->selectRaw('JSON_EXTRACT(metadata, "$.feature_name") as feature_name, COUNT(*) as usage_count')
            ->groupBy('feature_name')
            ->orderByDesc('usage_count')
            ->get()
            ->map(function ($usage) {
                return [
                    'feature' => trim($usage->feature_name, '"'),
                    'usage_count' => $usage->usage_count,
                ];
            })
            ->toArray();
    }

    /**
     * Get export statistics
     */
    public static function getExportStats(int $days = 30): array
    {
        $since = Carbon::now()->subDays($days);
        
        $exports = UserActivity::exports()
            ->where('created_at', '>=', $since)
            ->get();
        
        return [
            'total_exports' => $exports->count(),
            'by_type' => $exports->groupBy(function ($export) {
                return $export->metadata['export_type'] ?? 'unknown';
            })->map->count()->toArray(),
            'by_format' => $exports->groupBy(function ($export) {
                return $export->metadata['format'] ?? 'unknown';
            })->map->count()->toArray(),
            'by_user' => $exports->groupBy('user_id')->map->count()->sortDesc()->take(10)->toArray(),
            'average_size' => $exports->whereNotNull('metadata.record_count')
                ->avg(function ($export) {
                    return $export->metadata['record_count'] ?? 0;
                }),
        ];
    }

    /**
     * Get download statistics
     */
    public static function getDownloadStats(int $days = 30): array
    {
        $since = Carbon::now()->subDays($days);
        
        $downloads = UserActivity::downloads()
            ->where('created_at', '>=', $since)
            ->get();
        
        return [
            'total_downloads' => $downloads->count(),
            'by_file_type' => $downloads->groupBy(function ($download) {
                return $download->metadata['file_type'] ?? 'unknown';
            })->map->count()->toArray(),
            'most_downloaded' => $downloads->groupBy(function ($download) {
                return $download->metadata['filename'] ?? 'unknown';
            })->map->count()->sortDesc()->take(10)->toArray(),
            'total_size' => $downloads->sum(function ($download) {
                return $download->metadata['file_size'] ?? 0;
            }),
        ];
    }

    /**
     * Get search statistics
     */
    public static function getSearchStats(int $days = 30): array
    {
        $since = Carbon::now()->subDays($days);
        
        $searches = UserActivity::where('activity_type', 'search')
            ->where('created_at', '>=', $since)
            ->get();
        
        return [
            'total_searches' => $searches->count(),
            'unique_queries' => $searches->pluck('metadata.search_query')->unique()->count(),
            'popular_queries' => $searches->groupBy(function ($search) {
                return $search->metadata['search_query'] ?? 'unknown';
            })->map->count()->sortDesc()->take(10)->toArray(),
            'by_type' => $searches->groupBy(function ($search) {
                return $search->metadata['search_type'] ?? 'general';
            })->map->count()->toArray(),
            'average_results' => $searches->whereNotNull('metadata.results_count')
                ->avg(function ($search) {
                    return $search->metadata['results_count'] ?? 0;
                }),
        ];
    }

    /**
     * Detect unusual activity patterns
     */
    public static function detectUnusualPatterns(int $userId = null, int $hours = 24): array
    {
        $since = Carbon::now()->subHours($hours);
        $query = UserActivity::where('created_at', '>=', $since);
        
        if ($userId) {
            $query->where('user_id', $userId);
        }
        
        $activities = $query->get();
        
        $patterns = [];
        
        // High activity volume
        $activityCount = $activities->count();
        if ($activityCount > 1000) {
            $patterns[] = [
                'type' => 'high_activity_volume',
                'severity' => 'medium',
                'details' => "Detected {$activityCount} activities in {$hours} hours",
                'user_id' => $userId,
            ];
        }
        
        // Rapid sequential actions
        $rapidActions = $activities->groupBy('user_id')->filter(function ($userActivities) {
            return $userActivities->count() > 100;
        });
        
        foreach ($rapidActions as $userActivities) {
            $patterns[] = [
                'type' => 'rapid_sequential_actions',
                'severity' => 'medium',
                'details' => "User performed {$userActivities->count()} actions rapidly",
                'user_id' => $userActivities->first()->user_id,
            ];
        }
        
        // Unusual resource access patterns
        $resourceAccess = $activities->whereNotNull('resource_type')
            ->groupBy(['user_id', 'resource_type'])
            ->filter(function ($accesses) {
                return $accesses->count() > 50;
            });
        
        foreach ($resourceAccess as $accesses) {
            $patterns[] = [
                'type' => 'unusual_resource_access',
                'severity' => 'low',
                'details' => "High access to {$accesses->first()->resource_type} resources",
                'user_id' => $accesses->first()->user_id,
            ];
        }
        
        return $patterns;
    }

    /**
     * Track session duration
     */
    public static function trackSessionDuration(int $durationMs): void
    {
        $user = Auth::user();
        if (!$user) return;
        
        AuditService::logActivity(
            'session_end',
            'User session ended',
            'session',
            null,
            [
                'duration_ms' => $durationMs,
                'duration_minutes' => round($durationMs / 60000, 2),
                'session_id' => session()->getId(),
            ]
        );
    }
}