<?php

namespace App\Services;

use App\Models\SecurityEvent;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class SecurityMonitoringService
{
    /**
     * Get dashboard statistics
     */
    public function getDashboardStats(int $days = 30): array
    {
        $startDate = Carbon::now()->subDays($days);

        try {
            return [
            'total_events' => SecurityEvent::where('created_at', '>=', $startDate)->count(),
            'unresolved_events' => SecurityEvent::where('created_at', '>=', $startDate)
                ->where('resolved', false)
                ->count(),
            'critical_events' => SecurityEvent::where('severity', 'critical')
                ->where('created_at', '>=', $startDate)
                ->count(),
            'high_severity_events' => SecurityEvent::where('severity', 'high')
                ->where('created_at', '>=', $startDate)
                ->count(),
            'failed_logins' => SecurityEvent::where('event_type', 'failed_login')
                ->where('created_at', '>=', $startDate)
                ->count(),
            'suspicious_activities' => SecurityEvent::where('event_type', 'suspicious_activity')
                ->where('created_at', '>=', $startDate)
                ->count(),
            'unauthorized_access' => SecurityEvent::where('event_type', 'unauthorized_access')
                ->where('created_at', '>=', $startDate)
                ->count(),
            'resolution_rate' => $this->getResolutionRate($days),
            'avg_resolution_time' => $this->getAverageResponseTime($days),
            'events_by_day' => $this->getEventsByDay($days),
            'events_by_severity' => $this->getSeverityBreakdown($days),
            'events_by_type' => $this->getEventsByTypeFormatted($days),
            'top_ip_addresses' => $this->getTopIpAddresses($days),
            'recent_critical_events' => SecurityEvent::where('severity', 'critical')
                ->where('created_at', '>=', $startDate)
                ->with('user')
                ->latest()
                ->limit(10)
                ->get(),
            ];
        } catch (\Exception $e) {
            \Log::error('SecurityMonitoringService::getDashboardStats error: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Get security metrics
     */
    public function getMetrics(int $days = 30): array
    {
        $startDate = Carbon::now()->subDays($days);

        return [
            'security_score' => $this->calculateSecurityScore($days),
            'threat_level' => $this->calculateThreatLevel($days),
            'incident_response_time' => $this->getAverageResponseTime($days),
            'resolution_rate' => $this->getResolutionRate($days),
            'trends' => $this->getSecurityTrends($days),
        ];
    }

    /**
     * Get security statistics
     */
    public function getStatistics(int $days = 30): array
    {
        $startDate = Carbon::now()->subDays($days);

        return [
            'event_distribution' => $this->getEventDistribution($days),
            'severity_breakdown' => $this->getSeverityBreakdown($days),
            'hourly_patterns' => $this->getHourlyPatterns($days),
            'user_activity_patterns' => $this->getUserActivityPatterns($days),
            'geographic_distribution' => $this->getGeographicDistribution($days),
        ];
    }

    /**
     * Export security data
     */
    public function exportData(string $type, Carbon $dateFrom, Carbon $dateTo): array
    {
        $query = SecurityEvent::whereBetween('created_at', [$dateFrom, $dateTo]);

        switch ($type) {
            case 'alerts':
                $query->whereIn('severity', ['high', 'critical']);
                break;
            case 'failed_logins':
                $query->where('event_type', 'failed_login');
                break;
            case 'patterns':
                $query->where('event_type', 'suspicious_activity');
                break;
        }

        $data = $query->with('user')->get();
        
        // Generate export file (simplified)
        $filename = "security_{$type}_" . now()->format('Y-m-d_H-i-s') . '.csv';
        $url = "/exports/{$filename}"; // Placeholder URL

        return [
            'filename' => $filename,
            'url' => $url,
            'count' => $data->count(),
        ];
    }

    /**
     * Get events by day for charts
     */
    private function getEventsByDay(int $days): array
    {
        $startDate = Carbon::now()->subDays($days);

        try {
            $events = SecurityEvent::select(
                    DB::raw('DATE(created_at) as date'),
                    DB::raw('COUNT(*) as total'),
                    DB::raw("SUM(CASE WHEN severity = 'critical' THEN 1 ELSE 0 END) as critical"),
                    DB::raw("SUM(CASE WHEN severity = 'high' THEN 1 ELSE 0 END) as high"),
                    DB::raw("SUM(CASE WHEN severity = 'medium' THEN 1 ELSE 0 END) as medium"),
                    DB::raw("SUM(CASE WHEN severity = 'low' THEN 1 ELSE 0 END) as low")
                )
                ->where('created_at', '>=', $startDate)
                ->groupBy('date')
                ->orderBy('date')
                ->get();

            return $events->map(function ($event) {
                return [
                    'date' => $event->date,
                    'total' => (int) $event->total,
                    'critical' => (int) $event->critical,
                    'high' => (int) $event->high,
                    'medium' => (int) $event->medium,
                    'low' => (int) $event->low,
                ];
            })->toArray();
        } catch (\Exception $e) {
            \Log::error('SecurityMonitoringService::getEventsByDay error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Get events by type
     */
    private function getEventsByType(int $days): array
    {
        $startDate = Carbon::now()->subDays($days);

        return SecurityEvent::select('event_type', DB::raw('COUNT(*) as count'))
            ->where('created_at', '>=', $startDate)
            ->groupBy('event_type')
            ->orderByDesc('count')
            ->get()
            ->toArray();
    }

    /**
     * Get top risk users
     */
    private function getTopRiskUsers(int $days): array
    {
        $startDate = Carbon::now()->subDays($days);

        return SecurityEvent::select('user_id', DB::raw('COUNT(*) as event_count'))
            ->where('created_at', '>=', $startDate)
            ->whereNotNull('user_id')
            ->groupBy('user_id')
            ->orderByDesc('event_count')
            ->limit(10)
            ->with('user:id,name,email')
            ->get()
            ->toArray();
    }

    /**
     * Calculate security score (0-100)
     */
    private function calculateSecurityScore(int $days): int
    {
        $startDate = Carbon::now()->subDays($days);
        
        $totalEvents = SecurityEvent::where('created_at', '>=', $startDate)->count();
        $criticalEvents = SecurityEvent::where('severity', 'critical')
            ->where('created_at', '>=', $startDate)
            ->count();

        if ($totalEvents === 0) {
            return 100;
        }

        $score = 100 - (($criticalEvents / $totalEvents) * 100);
        return max(0, min(100, (int) $score));
    }

    /**
     * Calculate threat level
     */
    private function calculateThreatLevel(int $days): string
    {
        $score = $this->calculateSecurityScore($days);

        if ($score >= 80) return 'low';
        if ($score >= 60) return 'medium';
        if ($score >= 40) return 'high';
        return 'critical';
    }

    /**
     * Get average response time in hours
     */
    private function getAverageResponseTime(int $days): float
    {
        $startDate = Carbon::now()->subDays($days);

        $resolvedEvents = SecurityEvent::where('created_at', '>=', $startDate)
            ->whereNotNull('resolved_at')
            ->get();

        if ($resolvedEvents->isEmpty()) {
            return 0;
        }

        $totalHours = $resolvedEvents->sum(function ($event) {
            return $event->created_at->diffInHours($event->resolved_at);
        });

        return round($totalHours / $resolvedEvents->count(), 2);
    }

    /**
     * Get resolution rate percentage
     */
    private function getResolutionRate(int $days): float
    {
        $startDate = Carbon::now()->subDays($days);

        $totalEvents = SecurityEvent::where('created_at', '>=', $startDate)->count();
        $resolvedEvents = SecurityEvent::where('created_at', '>=', $startDate)
            ->whereNotNull('resolved_at')
            ->count();

        if ($totalEvents === 0) {
            return 100;
        }

        return round(($resolvedEvents / $totalEvents) * 100, 2);
    }

    /**
     * Get security trends
     */
    private function getSecurityTrends(int $days): array
    {
        // Simplified trend calculation
        $currentPeriod = $this->getDashboardStats($days);
        $previousPeriod = $this->getDashboardStats($days * 2);

        return [
            'events_trend' => $this->calculateTrend(
                $currentPeriod['total_events'],
                $previousPeriod['total_events']
            ),
            'alerts_trend' => $this->calculateTrend(
                $currentPeriod['critical_alerts'],
                $previousPeriod['critical_alerts']
            ),
        ];
    }

    /**
     * Calculate trend percentage
     */
    private function calculateTrend(int $current, int $previous): float
    {
        if ($previous === 0) {
            return $current > 0 ? 100 : 0;
        }

        return round((($current - $previous) / $previous) * 100, 2);
    }

    /**
     * Get event distribution
     */
    private function getEventDistribution(int $days): array
    {
        return $this->getEventsByType($days);
    }

    /**
     * Get severity breakdown
     */
    private function getSeverityBreakdown(int $days): array
    {
        $startDate = Carbon::now()->subDays($days);

        $severities = SecurityEvent::select('severity', DB::raw('COUNT(*) as count'))
            ->where('created_at', '>=', $startDate)
            ->groupBy('severity')
            ->get();

        $result = [
            'critical' => 0,
            'high' => 0,
            'medium' => 0,
            'low' => 0,
        ];

        foreach ($severities as $severity) {
            if (isset($result[$severity->severity])) {
                $result[$severity->severity] = (int) $severity->count;
            }
        }

        return $result;
    }

    /**
     * Get hourly patterns
     */
    private function getHourlyPatterns(int $days): array
    {
        $startDate = Carbon::now()->subDays($days);

        return SecurityEvent::select(
                DB::raw('EXTRACT(HOUR FROM created_at) as hour'),
                DB::raw('COUNT(*) as count')
            )
            ->where('created_at', '>=', $startDate)
            ->groupBy('hour')
            ->orderBy('hour')
            ->get()
            ->toArray();
    }

    /**
     * Get user activity patterns
     */
    private function getUserActivityPatterns(int $days): array
    {
        return $this->getTopRiskUsers($days);
    }

    /**
     * Get geographic distribution (placeholder)
     */
    private function getGeographicDistribution(int $days): array
    {
        // Placeholder - would need IP geolocation data
        return [
            ['country' => 'Kenya', 'count' => 150],
            ['country' => 'Unknown', 'count' => 25],
        ];
    }

    /**
     * Get events by type formatted for frontend
     */
    private function getEventsByTypeFormatted(int $days): array
    {
        $startDate = Carbon::now()->subDays($days);

        $events = SecurityEvent::select('event_type', DB::raw('COUNT(*) as count'))
            ->where('created_at', '>=', $startDate)
            ->groupBy('event_type')
            ->orderByDesc('count')
            ->get();

        $result = [];
        foreach ($events as $event) {
            $result[$event->event_type] = [
                'label' => ucwords(str_replace('_', ' ', $event->event_type)),
                'count' => (int) $event->count,
            ];
        }

        return $result;
    }

    /**
     * Get top IP addresses with security events
     */
    private function getTopIpAddresses(int $days): array
    {
        $startDate = Carbon::now()->subDays($days);

        try {
            $ipAddresses = SecurityEvent::select(
                    'ip_address',
                    DB::raw('COUNT(*) as event_count'),
                    DB::raw("SUM(CASE WHEN severity = 'critical' THEN 1 ELSE 0 END) as critical_count"),
                    DB::raw("SUM(CASE WHEN severity = 'high' THEN 1 ELSE 0 END) as high_count"),
                    DB::raw('MAX(created_at) as latest_event')
                )
                ->where('created_at', '>=', $startDate)
                ->whereNotNull('ip_address')
                ->groupBy('ip_address')
                ->orderByDesc('event_count')
                ->limit(10)
                ->get();

            return $ipAddresses->map(function ($ip) {
                return [
                    'ip_address' => $ip->ip_address,
                    'event_count' => (int) $ip->event_count,
                    'critical_count' => (int) $ip->critical_count,
                    'high_count' => (int) $ip->high_count,
                    'latest_event' => $ip->latest_event,
                ];
            })->toArray();
        } catch (\Exception $e) {
            \Log::error('SecurityMonitoringService::getTopIpAddresses error: ' . $e->getMessage());
            return [];
        }
    }
}