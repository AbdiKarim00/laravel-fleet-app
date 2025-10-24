<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Collection;
use App\Models\Incident;
use App\Models\User;

class EmergencyResponseService
{
    public function __construct()
    {
        // Constructor logic if needed
    }

    /**
     * Handles reporting a new incident.
     *
     * @param array $data Incident data including type, location, description, etc.
     * @param User $reporter The user reporting the incident
     * @return Incident The newly created incident
     */
    public function reportIncident(array $data, User $reporter): Incident
    {
        $incident = $reporter->incidents()->create([
            'type' => $data['type'],
            'description' => $data['description'],
            'location' => $data['location'],
            'status' => Incident::STATUS_REPORTED,
            'priority' => $data['priority'] ?? Incident::PRIORITY_MEDIUM,
        ]);
        Log::info('Incident reported:', ['incident_id' => $incident->id, 'reporter_id' => $reporter->id]);
        return $incident;
    }

    /**
     * Generates an automated emergency alert.
     *
     * @param string $type Type of emergency (e.g., 'accident', 'breakdown')
     * @param array $details Details of the emergency
     * @return bool True if alert was generated successfully, false otherwise
     */
    public function generateEmergencyAlert(string $type, array $details): bool
    {
        Log::warning("Emergency Alert: {$type}", $details);
        // Placeholder for actual alert generation logic (e.g., sending notifications)
        // This could involve creating a new incident or updating an existing one.
        return true;
    }

    /**
     * Suggests alternative vehicles or drivers for an incident.
     *
     * @param array $incidentDetails Details of the current incident
     * @return Collection Collection of suggested alternatives
     */
    public function suggestAlternatives(array $incidentDetails): Collection
    {
        // Placeholder for logic to find alternative vehicles/drivers
        Log::info('Suggesting alternatives for incident:', $incidentDetails);
        return new Collection([
            // Example alternatives
            ['type' => 'vehicle', 'id' => 101, 'name' => 'Spare Van A'],
            ['type' => 'driver', 'id' => 201, 'name' => 'John Doe'],
        ]);
    }

    /**
     * Tracks and provides follow-up for an incident.
     *
     * @param Incident $incident The incident to track
     * @param array $updates New updates for the incident
     * @param User|null $assignee The user assigned to the incident
     * @return Incident The updated incident
     */
    public function trackIncidentFollowUp(Incident $incident, array $updates, ?User $assignee = null): Incident
    {
        $incident->fill($updates);
        if ($assignee) {
            $incident->assigned_to = $assignee->id;
            $incident->status = Incident::STATUS_IN_PROGRESS;
        }
        $incident->save();
        Log::info("Tracking follow-up for incident {$incident->id}", $updates);
        return $incident;
    }

    /**
     * Resolves an incident.
     *
     * @param Incident $incident The incident to resolve
     * @param string $resolutionNotes Notes on how the incident was resolved
     * @param User|null $resolver The user who resolved the incident
     * @return Incident The resolved incident
     */
    public function resolveIncident(Incident $incident, string $resolutionNotes, ?User $resolver = null): Incident
    {
        $incident->update([
            'status' => Incident::STATUS_RESOLVED,
            'resolution_notes' => $resolutionNotes,
            'resolved_at' => now(),
            'assigned_to' => $resolver ? $resolver->id : $incident->assigned_to, // Keep current assignee if no resolver is provided
        ]);
        Log::info("Incident {$incident->id} resolved.", ['resolver_id' => $resolver ? $resolver->id : null]);
        return $incident;
    }

    /**
     * Get all incidents.
     *
     * @return Collection<Incident> A collection of all incidents.
     */
    public function getAllIncidents(): Collection
    {
        return Incident::all();
    }

    /**
     * Get an incident by its ID.
     *
     * @param string $id The ID of the incident.
     * @return Incident|null The incident model or null if not found.
     */
    public function getIncidentById(string $id): ?Incident
    {
        return Incident::find($id);
    }
}
