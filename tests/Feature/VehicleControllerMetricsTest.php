<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Vehicle;
use App\Models\Pool;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

class VehicleControllerMetricsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create test user with transport officer role
        $transportOfficerRole = \App\Models\Role::where('name', 'transport_officer')->first();
        $this->user = User::factory()->create(['role_id' => $transportOfficerRole->id]);
        $this->actingAs($this->user);
    }

    /** @test */
    public function vehicle_index_uses_consistent_metrics()
    {
        // Create test vehicles with different conditions
        Vehicle::factory()->count(5)->create(['asset_condition' => Vehicle::CONDITION_SERVICEABLE]);
        Vehicle::factory()->count(3)->create(['asset_condition' => Vehicle::CONDITION_UNSERVICEABLE]);
        Vehicle::factory()->count(2)->create(['asset_condition' => Vehicle::CONDITION_MARKED_FOR_DISPOSAL]);

        // Make request to vehicles index
        $response = $this->get('/transport/vehicles');
        
        $response->assertStatus(200);
        
        // Check that stats are present in the response
        $response->assertInertia(fn ($page) => 
            $page->has('stats')
                 ->where('stats.total', 10)
                 ->where('stats.serviceable', 5)
                 ->where('stats.unserviceable', 3)
                 ->where('stats.maintenance', 3) // Should be same as unserviceable
                 ->where('stats.marked_for_disposal', 2)
        );
    }

    /** @test */
    public function vehicle_metrics_api_returns_consistent_data()
    {
        // Create test vehicles
        Vehicle::factory()->count(4)->create(['asset_condition' => Vehicle::CONDITION_SERVICEABLE]);
        Vehicle::factory()->count(2)->create(['asset_condition' => Vehicle::CONDITION_UNSERVICEABLE]);

        // Make API request
        $response = $this->get('/transport/vehicles/metrics');
        
        $response->assertStatus(200)
                 ->assertJson([
                     'success' => true,
                     'data' => [
                         'vehicle_metrics' => [
                             'total' => 6,
                             'serviceable' => 4,
                             'unserviceable' => 2,
                             'maintenance' => 2,
                             'marked_for_disposal' => 0,
                             'unknown' => 0,
                         ],
                         'assignment_metrics' => [
                             'total' => 6,
                             'assigned' => 0,
                             'unassigned' => 6,
                             'assignment_rate' => 0
                         ]
                     ]
                 ]);
    }

    /** @test */
    public function vehicle_metrics_api_applies_filters()
    {
        // Create test data
        $pool = Pool::factory()->create();
        Vehicle::factory()->create([
            'asset_condition' => Vehicle::CONDITION_SERVICEABLE,
            'pool_id' => $pool->id,
            'registration_number' => 'TEST123'
        ]);
        Vehicle::factory()->create([
            'asset_condition' => Vehicle::CONDITION_UNSERVICEABLE,
            'pool_id' => $pool->id,
            'registration_number' => 'OTHER456'
        ]);

        // Test with condition filter
        $response = $this->get('/transport/vehicles/metrics?condition=' . Vehicle::CONDITION_SERVICEABLE);
        
        $response->assertStatus(200)
                 ->assertJson([
                     'success' => true,
                     'data' => [
                         'vehicle_metrics' => [
                             'total' => 1,
                             'serviceable' => 1,
                             'unserviceable' => 0,
                         ]
                     ]
                 ]);

        // Test with pool filter
        $response = $this->get('/transport/vehicles/metrics?pool_id=' . $pool->id);
        
        $response->assertStatus(200)
                 ->assertJson([
                     'success' => true,
                     'data' => [
                         'vehicle_metrics' => [
                             'total' => 2,
                             'serviceable' => 1,
                             'unserviceable' => 1,
                         ]
                     ]
                 ]);
    }

    /** @test */
    public function vehicle_metrics_api_validates_invalid_filters()
    {
        // Test with invalid condition
        $response = $this->get('/transport/vehicles/metrics?condition=INVALID_CONDITION');
        
        $response->assertStatus(302); // Validation redirect
    }

    /** @test */
    public function vehicle_index_and_metrics_api_return_consistent_data()
    {
        // Create test vehicles
        Vehicle::factory()->count(3)->create(['asset_condition' => Vehicle::CONDITION_SERVICEABLE]);
        Vehicle::factory()->count(2)->create(['asset_condition' => Vehicle::CONDITION_UNSERVICEABLE]);

        // Get data from index page
        $indexResponse = $this->get('/transport/vehicles');
        $indexResponse->assertStatus(200);
        
        // Get data from API
        $apiResponse = $this->get('/transport/vehicles/metrics');
        $apiResponse->assertStatus(200);
        
        $apiData = $apiResponse->json();
        
        // Both should return the same metrics
        $indexResponse->assertInertia(fn ($page) => 
            $page->where('stats.total', $apiData['data']['vehicle_metrics']['total'])
                 ->where('stats.serviceable', $apiData['data']['vehicle_metrics']['serviceable'])
                 ->where('stats.unserviceable', $apiData['data']['vehicle_metrics']['unserviceable'])
                 ->where('stats.maintenance', $apiData['data']['vehicle_metrics']['maintenance'])
        );
    }
}