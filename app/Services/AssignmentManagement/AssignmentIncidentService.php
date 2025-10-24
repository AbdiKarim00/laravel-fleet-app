<?php

namespace App\Services\AssignmentManagement;

use App\Models\AssignmentIncident;
use App\Models\Assignment;
use App\Models\User;
use App\Services\AssignmentManagement\AssignmentIncidentNotificationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AssignmentIncidentService
{
    private AssignmentIncidentNotificationService $notificationService;

    public function __construct()
    {
        $this->notificationService = new AssignmentIncidentNotificationService();
    }

    /**
     * Create a new assignment incident.
     */
    public function createIncident(array $data, User $reporter): AssignmentIncident
    {
        return DB::transaction(function () use ($data, $reporter) {
            $incident = AssignmentIncident::create(array_merge($data, [
                'reported_by' => $reporter->id,
                'status' => AssignmentIncident::STATUS_REPORTED,
            ]));

            // Log the incident creation
            Log::info('Assignment incident created', [
                'incident_id' => $incident->id,
                'assignment_id' => $incident->assignment_id,
                'incident_type' => $incident->incident_type,
                'severity' => $incident->severity,
                'reported_by' => $reporter->id,
            ]);

            // Send notifications
            $this->notificationService->notifyIncidentReported($incident);

            return $incident;
        });
    }

    /**
     * Resolve an assignment incident.
     */
    public function resolveIncident(AssignmentIncident $incident, User $resolver, string $notes): AssignmentIncident
    {
        return DB::transaction(function () use ($incident, $resolver, $notes) {
            $incident->resolve($resolver, $notes);

            // Log the incident resolution
            Log::info('Assignment incident resolved', [
                'incident_id' => $incident->id,
                'resolved_by' => $resolver->id,
                'resolution_notes' => $notes,
            ]);

            // Send notifications
            $this->notificationService->notifyIncidentResolved($incident);

            return $incident;
        });
    }

    /**
     * Escalate an assignment incident.
     */
    public function escalateIncident(AssignmentIncident $incident, User $escalator, string $notes): AssignmentIncident
    {
        return DB::transaction(function () use ($incident, $escalator, $notes) {
            $incident->escalate($escalator, $notes);

            // Log the incident escalation
            Log::info('Assignment incident escalated', [
                'incident_id' => $incident->id,
                'escalated_by' => $escalator->id,
                'escalation_notes' => $notes,
            ]);

            // Send notifications
            $this->notificationService->notifyIncidentEscalated($incident);

            return $incident;
        });
    }

    /**
     * Get incident analytics data.
     */
    public function getAnalyticsData(): array
    {
        $data = [
            'total_incidents' => AssignmentIncident::count(),
            'active_incidents' => AssignmentIncident::active()->count(),
            'resolved_incidents' => AssignmentIncident::resolved()->count(),
            'critical_incidents' => AssignmentIncident::bySeverity(AssignmentIncident::SEVERITY_CRITICAL)->count(),
            'incidents_by_type' => $this->getIncidentsByType(),
            'incidents_by_severity' => $this->getIncidentsBySeverity(),
            'incidents_by_status' => $this->getIncidentsByStatus(),
            'monthly_trend' => $this->getMonthlyTrend(),
            'resolution_times' => $this->getResolutionTimes(),
        ];

        return $data;
    }

    /**
     * Get incidents grouped by type.
     */
    private function getIncidentsByType(): array
    {
        return AssignmentIncident::select('incident_type')
            ->selectRaw('COUNT(*) as count')
            ->groupBy('incident_type')
            ->orderBy('count', 'desc')
            ->get()
            ->mapWithKeys(function ($item) {
                return [$item->incident_type => $item->count];
            })
            ->toArray();
    }

    /**
     * Get incidents grouped by severity.
     */
    private function getIncidentsBySeverity(): array
    {
        return AssignmentIncident::select('severity')
            ->selectRaw('COUNT(*) as count')
            ->groupBy('severity')
            ->orderBy('count', 'desc')
            ->get()
            ->mapWithKeys(function ($item) {
                return [$item->severity => $item->count];
            })
            ->toArray();
    }

    /**
     * Get incidents grouped by status.
     */
    private function getIncidentsByStatus(): array
    {
        return AssignmentIncident::select('status')
            ->selectRaw('COUNT(*) as count')
            ->groupBy('status')
            ->orderBy('count', 'desc')
            ->get()
            ->mapWithKeys(function ($item) {
                return [$item->status => $item->count];
            })
            ->toArray();
    }

    /**
     * Get monthly incident trend.
     */
    private function getMonthlyTrend(): array
    {
        return AssignmentIncident::selectRaw('DATE_TRUNC(\'month\', created_at) as month')
            ->selectRaw('COUNT(*) as count')
            ->groupBy('month')
            ->orderBy('month')
            ->get()
            ->map(function ($item) {
                return [
                    'month' => $item->month->format('Y-m'),
                    'count' => $item->count,
                ];
            })
            ->toArray();
    }

    /**
     * Get average resolution times.
     */
    private function getResolutionTimes(): array
    {
        $avgResolutionTime = AssignmentIncident::resolved()
            ->selectRaw('AVG(EXTRACT(EPOCH FROM (resolved_at - created_at))/3600) as avg_hours')
            ->first()
            ->avg_hours ?? 0;

        return [
            'average_hours' => round($avgResolutionTime, 2),
            'by_severity' => AssignmentIncident::resolved()
                ->select('severity')
                ->selectRaw('AVG(EXTRACT(EPOCH FROM (resolved_at - created_at))/3600) as avg_hours')
                ->groupBy('severity')
                ->get()
                ->mapWithKeys(function ($item) {
                    return [$item->severity => round($item->avg_hours, 2)];
                })
                ->toArray(),
        ];
    }


}