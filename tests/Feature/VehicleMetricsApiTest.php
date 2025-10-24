<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vehicle;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VehicleMetricsApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create roles
        Role::create(['name' => 'transport_officer']);
        Role::create(['name' => 'employee']);
    }

    /** @test */
    public function transport_officer_can_get_vehicle_metrics()
    {
        // Create transport officer user
        $transportRole = Role::where('name', 'transport_officer')->first();
        $user = User::factory()->create([
            'role_id' => $transportRole->id,
        ]);

        // Create test vehicles with different conditions
        Vehicle::factory()->create(['asset_condition' => 'SERVICEABLE']);
        Vehicle::factory()->create(['asset_condition' => 'SERVICEABLE']);
        Vehicle::factory()->create(['asset_condition' => 'UNSERVICEABLE']);
        Vehicle::factory()->create(['asset_condition' => 'MARKED FOR DISPOSAL']);

        // Make API request
        $response = $this->actingAs($user)
            ->getJson('/transport/vehicles/metrics');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'vehicle_metrics' => [
                        'total',
                        'serviceable',
                        'unserviceable',
                        'maintenance',
                        'marked_for_disposal',
                        'unknown'
                    ],
                    'assignment_metrics' => [
                        'assigned',
                        'unassigned'
                    ],
                    'combined_stats'
                ],
                'meta' => [
                    'filters_applied',
                    'is_consistent',
                    'last_updated'
                ]
            ]);

        $data = $response->json('data');
        
        // Verify metrics are correct
        $this->assertEquals(4, $data['vehicle_metrics']['total']);
        $this->assertEquals(2, $data['vehicle_metrics']['serviceable']);
        $this->assertEquals(1, $data['vehicle_metrics']['unserviceable']);
        $this->assertEquals(1, $data['vehicle_metrics']['marked_for_disposal']);
        $this->assertTrue($response->json('success'));
    }

    /** @test */
    public function vehicle_metrics_api_respects_filters()
    {
        // Create transport officer user
        $transportRole = Role::where('name', 'transport_officer')->first();
        $user = User::factory()->create([
            'role_id' => $transportRole->id,
        ]);

        // Create test vehicles
        Vehicle::factory()->create([
            'asset_condition' => 'SERVICEABLE',
            'registration_number' => 'TEST-001'
        ]);
        Vehicle::factory()->create([
            'asset_condition' => 'UNSERVICEABLE',
            'registration_number' => 'TEST-002'
        ]);

        // Test with condition filter
        $response = $this->actingAs($user)
            ->getJson('/transport/vehicles/metrics?condition=SERVICEABLE');

        $response->assertStatus(200);
        $data = $response->json('data');
        
        // Should only count serviceable vehicles when filtered
        $this->assertEquals(1, $data['vehicle_metrics']['total']);
        $this->assertEquals(1, $data['vehicle_metrics']['serviceable']);
        $this->assertEquals(0, $data['vehicle_metrics']['unserviceable']);
    }

    /** @test */
    public function non_transport_officer_cannot_access_vehicle_metrics()
    {
        // Create regular employee
        $employeeRole = Role::where('name', 'employee')->first();
        $user = User::factory()->create([
            'role_id' => $employeeRole->id,
        ]);

        $response = $this->actingAs($user)
            ->getJson('/transport/vehicles/metrics');

        $response->assertStatus(403);
    }

    /** @test */
    public function transport_dashboard_realtime_metrics_work()
    {
        // Create transport officer user
        $transportRole = Role::where('name', 'transport_officer')->first();
        $user = User::factory()->create([
            'role_id' => $transportRole->id,
        ]);

        // Create test data
        Vehicle::factory()->create(['asset_condition' => 'SERVICEABLE']);
        Vehicle::factory()->create(['asset_condition' => 'UNSERVICEABLE']);

        $response = $this->actingAs($user)
            ->getJson('/transport/metrics/realtime');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'fleet_overview',
                    'vehicle_status',
                    'driver_status'
                ],
                'lastUpdated'
            ]);

        $this->assertTrue($response->json('success'));
    }
}