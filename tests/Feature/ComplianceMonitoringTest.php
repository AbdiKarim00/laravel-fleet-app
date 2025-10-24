<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ComplianceMonitoringTest extends TestCase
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
    public function transport_officer_can_access_compliance_dashboard()
    {
        $response = $this->actingAs($this->user)
                         ->get('/transport/compliance');

        $response->assertStatus(200);
        $response->assertViewIs('Compliance.Dashboard');
    }

    /** @test */
    public function transport_officer_can_access_driver_compliance_page()
    {
        $response = $this->actingAs($this->user)
                         ->get('/transport/compliance/drivers');

        $response->assertStatus(200);
        $response->assertViewIs('Compliance.Drivers');
    }

    /** @test */
    public function transport_officer_can_access_vehicle_compliance_page()
    {
        $response = $this->actingAs($this->user)
                         ->get('/transport/compliance/vehicles');

        $response->assertStatus(200);
        $response->assertViewIs('Compliance.Vehicles');
    }

    /** @test */
    public function transport_officer_can_access_assignment_compliance_page()
    {
        $response = $this->actingAs($this->user)
                         ->get('/transport/compliance/assignments');

        $response->assertStatus(200);
        $response->assertViewIs('Compliance.Assignments');
    }

    /** @test */
    public function transport_officer_can_run_compliance_check()
    {
        $response = $this->actingAs($this->user)
                         ->post('/transport/compliance/run-check');

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);
    }

    /** @test */
    public function transport_officer_can_generate_compliance_report()
    {
        $response = $this->actingAs($this->user)
                         ->post('/transport/compliance/generate-report');

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);
    }

    /** @test */
    public function transport_officer_can_get_compliance_statistics()
    {
        $response = $this->actingAs($this->user)
                         ->get('/transport/compliance/statistics');

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);
    }

    /** @test */
    public function non_transport_officer_cannot_access_compliance_pages()
    {
        // Create a regular user without transport officer role
        $regularUser = User::factory()->create();

        $response = $this->actingAs($regularUser)
                         ->get('/transport/compliance');

        $response->assertStatus(403);
    }
}