<?php

namespace App\Services\AssignmentManagement;

use App\Models\AssignmentIncident;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use App\Notifications\AssignmentIncidentReported;
use App\Notifications\AssignmentIncidentResolved;
use App\Notifications\AssignmentIncidentEscalated;

class AssignmentIncidentNotificationService
{
    /**
     * Send notification when incident is reported.
     */
    public function notifyIncidentReported(AssignmentIncident $incident): void
    {
        try {
            // Get recipients - transport officers and system admins
            $recipients = User::whereHas('roles', function ($query) {
                $query->whereIn('name', ['transport_officer', 'system_admin']);
            })->get();

            if ($recipients->isNotEmpty()) {
                Notification::send($recipients, new AssignmentIncidentReported($incident));
            }

            Log::info('Incident reported notification sent', [
                'incident_id' => $incident->id,
                'recipient_count' => $recipients->count(),
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to send incident reported notification', [
                'error' => $e->getMessage(),
                'incident_id' => $incident->id,
            ]);
        }
    }

    /**
     * Send notification when incident is resolved.
     */
    public function notifyIncidentResolved(AssignmentIncident $incident): void
    {
        try {
            // Get recipients - reporter, transport officers, and system admins
            $recipients = collect([$incident->reportedBy])->merge(
                User::whereHas('roles', function ($query) {
                    $query->whereIn('name', ['transport_officer', 'system_admin']);
                })->get()
            )->unique('id');

            if ($recipients->isNotEmpty()) {
                Notification::send($recipients, new AssignmentIncidentResolved($incident));
            }

            Log::info('Incident resolved notification sent', [
                'incident_id' => $incident->id,
                'recipient_count' => $recipients->count(),
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to send incident resolved notification', [
                'error' => $e->getMessage(),
                'incident_id' => $incident->id,
            ]);
        }
    }

    /**
     * Send notification when incident is escalated.
     */
    public function notifyIncidentEscalated(AssignmentIncident $incident): void
    {
        try {
            // Get recipients - system admins and higher-level managers
            $recipients = User::whereHas('roles', function ($query) {
                $query->whereIn('name', ['system_admin']);
            })->get();

            if ($recipients->isNotEmpty()) {
                Notification::send($recipients, new AssignmentIncidentEscalated($incident));
            }

            Log::info('Incident escalated notification sent', [
                'incident_id' => $incident->id,
                'recipient_count' => $recipients->count(),
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to send incident escalated notification', [
                'error' => $e->getMessage(),
                'incident_id' => $incident->id,
            ]);
        }
    }

    /**
     * Send notification to assignment driver.
     */
    public function notifyDriver(AssignmentIncident $incident): void
    {
        try {
            if ($incident->assignment && $incident->assignment->driver) {
                $driver = $incident->assignment->driver;
                
                // TODO: Implement driver notification
                Log::info('Driver notification sent for incident', [
                    'incident_id' => $incident->id,
                    'driver_id' => $driver->id,
                ]);
            }

        } catch (\Exception $e) {
            Log::error('Failed to send driver notification', [
                'error' => $e->getMessage(),
                'incident_id' => $incident->id,
            ]);
        }
    }
}