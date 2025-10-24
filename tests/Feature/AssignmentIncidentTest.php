<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Assignment;
use App\Models\AssignmentIncident;
use Illuminate\Foundation\Testing\RefreshDatabase;

class AssignmentIncidentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create a transport officer user
        $this->user = User::factory()->create();
        $this->user->assignRole('transport_officer');
    }

    /** @test */
    public function transport_officer_can_access_incidents_index()
    {
        $response = $this->actingAs($this->user)
                         ->get('/transport/incidents');

        $response->assertStatus(200);
    }

    /** @test */
    public function transport_officer_can_view_create_incident_page()
    {
        $response = $this->actingAs($this->user)
                         ->get('/transport/incidents/create');

        $response->assertStatus(200);
    }

    /** @test */
    public function transport_officer_can_report_incident()
    {
        // Create an assignment
        $assignment = Assignment::factory()->create();
        
        $incidentData = [
            'assignment_id' => $assignment->id,
            'incident_type' => AssignmentIncident::TYPE_ACCIDENT,
            'description' => 'Vehicle was involved in a minor accident',
            'severity' => AssignmentIncident::SEVERITY_MEDIUM,
            'location_latitude' => 1.234567,
            'location_longitude' => 36.789012,
            'requires_assistance' => true,
        ];

        $response = $this->actingAs($this->user)
                         ->post('/transport/incidents', $incidentData);

        $response->assertStatus(201);
        $this->assertDatabaseHas('assignment_incidents', [
            'assignment_id' => $assignment->id,
            'incident_type' => AssignmentIncident::TYPE_ACCIDENT,
            'severity' => AssignmentIncident::SEVERITY_MEDIUM,
        ]);
    }

    /** @test */
    public function transport_officer_can_resolve_incident()
    {
        // Create an incident
        $incident = AssignmentIncident::factory()->create([
            'status' => AssignmentIncident::STATUS_REPORTED,
        ]);
        
        $resolutionData = [
            'resolution_notes' => 'Incident has been resolved and vehicle is operational',
        ];

        $response = $this->actingAs($this->user)
                         ->post("/transport/incidents/{$incident->id}/resolve", $resolutionData);

        $response->assertStatus(200);
        $this->assertDatabaseHas('assignment_incidents', [
            'id' => $incident->id,
            'status' => AssignmentIncident::STATUS_RESOLVED,
            'resolution_notes' => 'Incident has been resolved and vehicle is operational',
        ]);
    }

    /** @test */
    public function transport_officer_can_escalate_incident()
    {
        // Create an incident
        $incident = AssignmentIncident::factory()->create([
            'status' => AssignmentIncident::STATUS_REPORTED,
        ]);
        
        $escalationData = [
            'notes' => 'This incident requires immediate management attention',
        ];

        $response = $this->actingAs($this->user)
                         ->post("/transport/incidents/{$incident->id}/escalate", $escalationData);

        $response->assertStatus(200);
        $this->assertDatabaseHas('assignment_incidents', [
            'id' => $incident->id,
            'status' => AssignmentIncident::STATUS_ESCALATED,
        ]);
    }

    /** @test */
    public function non_transport_officer_cannot_access_incidents()
    {
        // Create a regular user without transport officer role
        $regularUser = User::factory()->create();

        $response = $this->actingAs($regularUser)
                         ->get('/transport/incidents');

        $response->assertStatus(403);
    }
}