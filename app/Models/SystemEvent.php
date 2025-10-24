<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class SystemEvent extends Model
{
    use HasFactory;

    protected $fillable = [
        'event_type',
        'category',
        'severity',
        'title',
        'description',
        'metadata',
        'affected_users_count',
        'source',
        'resolved',
        'resolved_at',
        'resolved_by',
        'resolution_notes',
    ];

    protected $casts = [
        'metadata' => 'array',
        'resolved' => 'boolean',
        'resolved_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the user who resolved the event
     */
    public function resolvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    /**
     * Scope for unresolved events
     */
    public function scopeUnresolved($query)
    {
        return $query->where('resolved', false);
    }

    /**
     * Scope for resolved events
     */
    public function scopeResolved($query)
    {
        return $query->where('resolved', true);
    }

    /**
     * Scope for specific severity
     */
    public function scopeBySeverity($query, string $severity)
    {
        return $query->where('severity', $severity);
    }

    /**
     * Scope for critical events
     */
    public function scopeCritical($query)
    {
        return $query->where('severity', 'critical');
    }

    /**
     * Scope for error events
     */
    public function scopeErrors($query)
    {
        return $query->where('severity', 'error');
    }

    /**
     * Scope for warning events
     */
    public function scopeWarnings($query)
    {
        return $query->where('severity', 'warning');
    }

    /**
     * Scope for specific category
     */
    public function scopeByCategory($query, string $category)
    {
        return $query->where('category', $category);
    }

    /**
     * Scope for security events
     */
    public function scopeSecurity($query)
    {
        return $query->where('category', 'security');
    }

    /**
     * Scope for system events
     */
    public function scopeSystem($query)
    {
        return $query->where('category', 'system');
    }

    /**
     * Scope for recent events
     */
    public function scopeRecent($query, int $hours = 24)
    {
        return $query->where('created_at', '>=', Carbon::now()->subHours($hours));
    }

    /**
     * Get severity color for UI
     */
    public function getSeverityColorAttribute(): string
    {
        return match($this->severity) {
            'critical' => 'red',
            'error' => 'red',
            'warning' => 'yellow',
            'info' => 'blue',
            default => 'gray'
        };
    }

    /**
     * Get category label
     */
    public function getCategoryLabelAttribute(): string
    {
        return match($this->category) {
            'system' => 'System',
            'security' => 'Security',
            'maintenance' => 'Maintenance',
            'performance' => 'Performance',
            'backup' => 'Backup',
            'configuration' => 'Configuration',
            'database' => 'Database',
            'network' => 'Network',
            default => ucfirst($this->category)
        };
    }

    /**
     * Get severity label
     */
    public function getSeverityLabelAttribute(): string
    {
        return ucfirst($this->severity);
    }

    /**
     * Mark event as resolved
     */
    public function markAsResolved(int $resolvedBy, string $notes = null): bool
    {
        return $this->update([
            'resolved' => true,
            'resolved_at' => Carbon::now(),
            'resolved_by' => $resolvedBy,
            'resolution_notes' => $notes,
        ]);
    }

    /**
     * Get system event statistics
     */
    public static function getEventStats(int $days = 30): array
    {
        $since = Carbon::now()->subDays($days);
        
        return [
            'total_events' => static::where('created_at', '>=', $since)->count(),
            'critical_events' => static::critical()->where('created_at', '>=', $since)->count(),
            'error_events' => static::errors()->where('created_at', '>=', $since)->count(),
            'warning_events' => static::warnings()->where('created_at', '>=', $since)->count(),
            'unresolved_events' => static::unresolved()->where('created_at', '>=', $since)->count(),
            'security_events' => static::security()->where('created_at', '>=', $since)->count(),
            'avg_resolution_time' => static::resolved()
                ->where('created_at', '>=', $since)
                ->whereNotNull('resolved_at')
                ->selectRaw('AVG(TIMESTAMPDIFF(MINUTE, created_at, resolved_at)) as avg_minutes')
                ->value('avg_minutes'),
        ];
    }

    /**
     * Get active alerts for dashboard
     */
    public static function getActiveAlerts(): array
    {
        return static::unresolved()
            ->whereIn('severity', ['critical', 'error'])
            ->orderByDesc('created_at')
            ->limit(10)
            ->get()
            ->map(function ($event) {
                return [
                    'id' => $event->id,
                    'title' => $event->title,
                    'severity' => $event->severity,
                    'category' => $event->category,
                    'description' => $event->description,
                    'affected_users' => $event->affected_users_count,
                    'created_at' => $event->created_at->toISOString(),
                    'age_hours' => $event->created_at->diffInHours(Carbon::now()),
                ];
            })
            ->toArray();
    }

    /**
     * Get system health summary
     */
    public static function getSystemHealthSummary(int $hours = 24): array
    {
        $since = Carbon::now()->subHours($hours);
        
        $criticalEvents = static::critical()->where('created_at', '>=', $since)->count();
        $errorEvents = static::errors()->where('created_at', '>=', $since)->count();
        $warningEvents = static::warnings()->where('created_at', '>=', $since)->count();
        
        // Determine overall health status
        $healthStatus = 'healthy';
        if ($criticalEvents > 0) {
            $healthStatus = 'critical';
        } elseif ($errorEvents > 5) {
            $healthStatus = 'degraded';
        } elseif ($warningEvents > 10) {
            $healthStatus = 'warning';
        }
        
        return [
            'status' => $healthStatus,
            'critical_events' => $criticalEvents,
            'error_events' => $errorEvents,
            'warning_events' => $warningEvents,
            'total_events' => static::where('created_at', '>=', $since)->count(),
            'unresolved_count' => static::unresolved()->where('created_at', '>=', $since)->count(),
            'last_critical_event' => static::critical()
                ->orderByDesc('created_at')
                ->first()?->created_at,
        ];
    }

    /**
     * Get event trends for charts
     */
    public static function getEventTrends(int $days = 7): array
    {
        $since = Carbon::now()->subDays($days);
        
        return static::where('created_at', '>=', $since)
            ->selectRaw('DATE(created_at) as date, severity, COUNT(*) as count')
            ->groupBy('date', 'severity')
            ->orderBy('date')
            ->get()
            ->groupBy('date')
            ->map(function ($events, $date) {
                $counts = $events->pluck('count', 'severity')->toArray();
                return [
                    'date' => $date,
                    'critical' => $counts['critical'] ?? 0,
                    'error' => $counts['error'] ?? 0,
                    'warning' => $counts['warning'] ?? 0,
                    'info' => $counts['info'] ?? 0,
                ];
            })
            ->values()
            ->toArray();
    }

    /**
     * Create a system event
     */
    public static function createEvent(
        string $eventType,
        string $severity,
        string $title,
        string $description,
        array $metadata = [],
        string $category = 'system',
        int $affectedUsersCount = 0,
        string $source = null
    ): self {
        return static::create([
            'event_type' => $eventType,
            'category' => $category,
            'severity' => $severity,
            'title' => $title,
            'description' => $description,
            'metadata' => $metadata,
            'affected_users_count' => $affectedUsersCount,
            'source' => $source ?? 'system',
        ]);
    }
}