<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SecurityEvent;
use App\Models\User;
use App\Services\SecurityMonitoringService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class SecurityController extends Controller
{
    public function __construct(
        private SecurityMonitoringService $securityService
    ) {
        // Middleware is applied in routes
    }

    /**
     * Security dashboard
     */
    public function dashboard(Request $request): Response
    {
        $days = $request->get('days', 30);
        
        try {
            $stats = $this->securityService->getDashboardStats($days);
            
            return Inertia::render('Admin/Security/Dashboard', [
                'dashboardStats' => $stats,
                'days' => $days,
            ]);
        } catch (\Exception $e) {
            \Log::error('Security dashboard error: ' . $e->getMessage());
            
            // Return with basic stats if service fails
            return Inertia::render('Admin/Security/Dashboard', [
                'dashboardStats' => $this->getBasicStats(),
                'days' => $days,
                'error' => 'Unable to load complete security statistics',
            ]);
        }
    }

    /**
     * Security alerts page
     */
    public function alerts(): Response
    {
        $alerts = SecurityEvent::where('severity', 'high')
            ->orWhere('severity', 'critical')
            ->with('user')
            ->latest()
            ->paginate(20);

        // Transform alerts to include computed properties
        $alerts->getCollection()->transform(function ($alert) {
            $alert->event_type_label = $alert->getEventTypeLabelAttribute();
            $alert->severity_label = $alert->getSeverityLabelAttribute();
            return $alert;
        });

        return Inertia::render('Admin/Security/Alerts', [
            'alerts' => $alerts,
        ]);
    }

    /**
     * Security events page
     */
    public function eventsPage(Request $request): Response
    {
        $query = SecurityEvent::query();

        // Apply filters
        if ($request->filled('type')) {
            $query->where('event_type', $request->type);
        }

        if ($request->filled('severity')) {
            $query->where('severity', $request->severity);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        if ($request->filled('ip_address')) {
            $query->where('ip_address', $request->ip_address);
        }

        $events = $query->with(['user', 'resolvedBy'])
            ->latest()
            ->paginate(20)
            ->withQueryString();

        // Transform events to include computed properties
        $events->getCollection()->transform(function ($event) {
            $event->event_type_label = $event->getEventTypeLabelAttribute();
            $event->severity_label = $event->getSeverityLabelAttribute();
            $event->severity_color = $event->getSeverityColorAttribute();
            return $event;
        });

        return Inertia::render('Admin/Security/Events', [
            'events' => $events,
            'filters' => $request->only(['type', 'severity', 'date_from', 'date_to', 'ip_address']),
            'eventTypes' => SecurityEvent::getEventTypes(),
            'severityLevels' => SecurityEvent::getSeverityLevels(),
        ]);
    }

    /**
     * Show specific security event
     */
    public function show(int $id): Response
    {
        $event = SecurityEvent::with(['user', 'resolvedBy'])->findOrFail($id);
        
        // Add computed properties
        $event->event_type_label = $event->getEventTypeLabelAttribute();
        $event->severity_label = $event->getSeverityLabelAttribute();
        $event->severity_color = $event->getSeverityColorAttribute();
        $event->resolved_by_user = $event->resolvedBy;

        return Inertia::render('Admin/Security/EventDetail', [
            'event' => $event,
        ]);
    }

    /**
     * Resolve security event
     */
    public function resolve(Request $request, int $id)
    {
        $event = SecurityEvent::findOrFail($id);
        
        $validated = $request->validate([
            'resolution_notes' => 'nullable|string|max:1000',
        ]);

        $event->update([
            'resolved' => true,
            'resolved_at' => now(),
            'resolved_by' => auth()->user()->id,
            'resolution_notes' => $validated['resolution_notes'] ?? null,
        ]);

        return back()->with('success', 'Security event resolved successfully.');
    }

    /**
     * Generate incident report
     */
    public function incidentReport(int $id): Response
    {
        $event = SecurityEvent::with('user')->findOrFail($id);

        return Inertia::render('Admin/Security/IncidentReport', [
            'event' => $event,
        ]);
    }

    /**
     * Failed logins page
     */
    public function failedLogins(): Response
    {
        $failedLogins = SecurityEvent::where('event_type', 'failed_login')
            ->with('user')
            ->latest()
            ->paginate(20);

        // Calculate statistics
        $stats = [
            'total_today' => SecurityEvent::where('event_type', 'failed_login')
                ->whereDate('created_at', today())
                ->count(),
            'total_this_week' => SecurityEvent::where('event_type', 'failed_login')
                ->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()])
                ->count(),
            'unique_ips_today' => SecurityEvent::where('event_type', 'failed_login')
                ->whereDate('created_at', today())
                ->distinct('ip_address')
                ->count('ip_address'),
            'most_targeted_user' => SecurityEvent::where('event_type', 'failed_login')
                ->whereDate('created_at', today())
                ->selectRaw("details->>'attempted_personal_number' as attempted_user, COUNT(*) as count")
                ->whereNotNull(DB::raw("details->>'attempted_personal_number'"))
                ->groupBy('attempted_user')
                ->orderByDesc('count')
                ->first()?->attempted_user ?? null,
        ];

        return Inertia::render('Admin/Security/FailedLogins', [
            'failedLogins' => $failedLogins,
            'stats' => $stats,
        ]);
    }

    /**
     * Suspicious patterns page
     */
    public function suspiciousPatterns(): Response
    {
        $patterns = SecurityEvent::where('event_type', 'suspicious_activity')
            ->with('user')
            ->latest()
            ->paginate(20);

        // Transform patterns to include computed properties
        $patterns->getCollection()->transform(function ($pattern) {
            $pattern->severity_label = $pattern->getSeverityLabelAttribute();
            return $pattern;
        });

        return Inertia::render('Admin/Security/SuspiciousPatterns', [
            'patterns' => $patterns,
        ]);
    }

    /**
     * Security metrics API
     */
    public function metrics(Request $request)
    {
        $days = $request->get('days', 30);
        
        try {
            return response()->json([
                'success' => true,
                'data' => $this->securityService->getMetrics($days),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Unable to load security metrics',
                'data' => [],
            ], 500);
        }
    }

    /**
     * Security statistics API
     */
    public function statistics(Request $request)
    {
        $days = $request->get('days', 30);
        
        try {
            return response()->json([
                'success' => true,
                'data' => $this->securityService->getStatistics($days),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Unable to load security statistics',
                'data' => [],
            ], 500);
        }
    }

    /**
     * Export security data
     */
    public function export(Request $request)
    {
        $validated = $request->validate([
            'type' => 'required|in:events,alerts,failed_logins,patterns',
            'format' => 'required|in:csv,excel,pdf',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
        ]);

        try {
            $exportData = $this->securityService->exportData(
                $validated['type'],
                $validated['date_from'] ?? now()->subDays(30),
                $validated['date_to'] ?? now()
            );

            return response()->json([
                'success' => true,
                'download_url' => $exportData['url'],
                'filename' => $exportData['filename'],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Export failed: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get basic stats when service fails
     */
    private function getBasicStats(): array
    {
        return [
            'total_events' => SecurityEvent::count(),
            'unresolved_events' => SecurityEvent::where('resolved', false)->count(),
            'critical_events' => SecurityEvent::where('severity', 'critical')->count(),
            'high_severity_events' => SecurityEvent::where('severity', 'high')->count(),
            'failed_logins' => SecurityEvent::where('event_type', 'failed_login')->count(),
            'suspicious_activities' => SecurityEvent::where('event_type', 'suspicious_activity')->count(),
            'unauthorized_access' => SecurityEvent::where('event_type', 'unauthorized_access')->count(),
            'resolution_rate' => 0,
            'avg_resolution_time' => 0,
            'events_by_day' => [],
            'events_by_severity' => [
                'critical' => 0,
                'high' => 0,
                'medium' => 0,
                'low' => 0,
            ],
            'events_by_type' => [],
            'top_ip_addresses' => [],
            'recent_critical_events' => [],
        ];
    }
}