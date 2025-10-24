<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class UserActivity extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'activity_type',
        'resource_type',
        'resource_id',
        'action',
        'description',
        'url',
        'method',
        'metadata',
        'ip_address',
        'user_agent',
        'duration_ms',
    ];

    protected $casts = [
        'metadata' => 'array',
        'created_at' => 'datetime',
    ];

    public $timestamps = false;

    /**
     * Get the user who performed the activity
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope for specific activity type
     */
    public function scopeOfType($query, string $activityType)
    {
        return $query->where('activity_type', $activityType);
    }

    /**
     * Scope for specific resource type
     */
    public function scopeForResource($query, string $resourceType, int $resourceId = null)
    {
        $query = $query->where('resource_type', $resourceType);
        
        if ($resourceId) {
            $query->where('resource_id', $resourceId);
        }
        
        return $query;
    }

    /**
     * Scope for specific user
     */
    public function scopeByUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Scope for recent activities
     */
    public function scopeRecent($query, int $hours = 24)
    {
        return $query->where('created_at', '>=', Carbon::now()->subHours($hours));
    }

    /**
     * Scope for activities from specific IP
     */
    public function scopeFromIp($query, string $ipAddress)
    {
        return $query->where('ip_address', $ipAddress);
    }

    /**
     * Scope for page views
     */
    public function scopePageViews($query)
    {
        return $query->where('activity_type', 'page_view');
    }

    /**
     * Scope for file downloads
     */
    public function scopeDownloads($query)
    {
        return $query->where('activity_type', 'file_download');
    }

    /**
     * Scope for exports
     */
    public function scopeExports($query)
    {
        return $query->where('activity_type', 'export');
    }

    /**
     * Get activity type label
     */
    public function getActivityTypeLabelAttribute(): string
    {
        return match($this->activity_type) {
            'page_view' => 'Page View',
            'file_download' => 'File Download',
            'export' => 'Data Export',
            'search' => 'Search',
            'login' => 'Login',
            'logout' => 'Logout',
            'create' => 'Create Record',
            'update' => 'Update Record',
            'delete' => 'Delete Record',
            'view' => 'View Record',
            default => ucfirst(str_replace('_', ' ', $this->activity_type))
        };
    }

    /**
     * Get resource display name
     */
    public function getResourceDisplayAttribute(): string
    {
        if (!$this->resource_type) {
            return 'N/A';
        }
        
        $display = ucfirst($this->resource_type);
        
        if ($this->resource_id) {
            $display .= " #{$this->resource_id}";
        }
        
        return $display;
    }

    /**
     * Get user activity statistics
     */
    public static function getActivityStats(int $days = 30): array
    {
        $since = Carbon::now()->subDays($days);
        
        return [
            'total_activities' => static::where('created_at', '>=', $since)->count(),
            'page_views' => static::pageViews()->where('created_at', '>=', $since)->count(),
            'downloads' => static::downloads()->where('created_at', '>=', $since)->count(),
            'exports' => static::exports()->where('created_at', '>=', $since)->count(),
            'unique_users' => static::where('created_at', '>=', $since)->distinct('user_id')->count(),
            'unique_ips' => static::where('created_at', '>=', $since)->distinct('ip_address')->count(),
            'avg_session_duration' => static::where('created_at', '>=', $since)
                ->whereNotNull('duration_ms')
                ->avg('duration_ms'),
        ];
    }

    /**
     * Get most popular pages
     */
    public static function getPopularPages(int $days = 7, int $limit = 10): array
    {
        return static::pageViews()
            ->where('created_at', '>=', Carbon::now()->subDays($days))
            ->selectRaw('url, COUNT(*) as view_count')
            ->groupBy('url')
            ->orderByDesc('view_count')
            ->limit($limit)
            ->get()
            ->map(function ($activity) {
                return [
                    'url' => $activity->url,
                    'view_count' => $activity->view_count,
                ];
            })
            ->toArray();
    }

    /**
     * Get user activity summary
     */
    public static function getUserActivitySummary(int $userId, int $days = 30): array
    {
        $since = Carbon::now()->subDays($days);
        
        return [
            'total_activities' => static::byUser($userId)->where('created_at', '>=', $since)->count(),
            'page_views' => static::byUser($userId)->pageViews()->where('created_at', '>=', $since)->count(),
            'downloads' => static::byUser($userId)->downloads()->where('created_at', '>=', $since)->count(),
            'exports' => static::byUser($userId)->exports()->where('created_at', '>=', $since)->count(),
            'last_activity' => static::byUser($userId)->orderByDesc('created_at')->first()?->created_at,
            'most_used_features' => static::byUser($userId)
                ->where('created_at', '>=', $since)
                ->selectRaw('activity_type, COUNT(*) as usage_count')
                ->groupBy('activity_type')
                ->orderByDesc('usage_count')
                ->limit(5)
                ->get()
                ->pluck('usage_count', 'activity_type')
                ->toArray(),
        ];
    }

    /**
     * Get activity heatmap data
     */
    public static function getActivityHeatmap(int $days = 30): array
    {
        $since = Carbon::now()->subDays($days);
        
        return static::where('created_at', '>=', $since)
            ->selectRaw('HOUR(created_at) as hour, DAYOFWEEK(created_at) as day_of_week, COUNT(*) as activity_count')
            ->groupBy('hour', 'day_of_week')
            ->get()
            ->map(function ($activity) {
                return [
                    'hour' => $activity->hour,
                    'day_of_week' => $activity->day_of_week,
                    'activity_count' => $activity->activity_count,
                ];
            })
            ->toArray();
    }

    /**
     * Detect suspicious activity patterns
     */
    public static function detectSuspiciousActivity(int $hours = 24): array
    {
        $since = Carbon::now()->subHours($hours);
        
        // High activity from single IP
        $suspiciousIps = static::where('created_at', '>=', $since)
            ->selectRaw('ip_address, COUNT(*) as activity_count, COUNT(DISTINCT user_id) as user_count')
            ->groupBy('ip_address')
            ->havingRaw('COUNT(*) > 1000 OR COUNT(DISTINCT user_id) > 10')
            ->orderByDesc('activity_count')
            ->get()
            ->toArray();
        
        // Unusual after-hours activity
        $afterHoursActivity = static::where('created_at', '>=', $since)
            ->whereRaw('HOUR(created_at) < 6 OR HOUR(created_at) > 22')
            ->with('user')
            ->selectRaw('user_id, COUNT(*) as activity_count')
            ->groupBy('user_id')
            ->havingRaw('COUNT(*) > 50')
            ->orderByDesc('activity_count')
            ->get()
            ->toArray();
        
        return [
            'suspicious_ips' => $suspiciousIps,
            'after_hours_activity' => $afterHoursActivity,
        ];
    }
}