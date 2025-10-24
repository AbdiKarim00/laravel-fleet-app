<?php

namespace Tests\Unit\Controllers;

use Tests\TestCase;
use App\Http\Controllers\VehicleController;
use App\Services\VehicleMetricsService;
use App\Models\Vehicle;
use App\Models\Pool;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Mockery;

class VehicleControllerTest extends TestCase
{
    use RefreshDatabase;

    protected VehicleController $controller;
    protected $mockMetricsService;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->mockMetricsService = Mockery::mock(VehicleMetricsService::class);
        $this->controller = new VehicleController($this->mockMetricsService);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    /** @test */
    public function index_uses_metrics_service_for_stats_calculation()
    {
        // Create test user with transport officer role
        $transportOfficerRole = \App\Models\Role::where('name', 'transport_officer')->first();
        $user = User::factory()->create(['role_id' => $transportOfficerRole->id]);
        $this->actingAs($user);

        // Create test data
        Vehicle::factory()->count(5)->create(['asset_condition' => Vehicle::CONDITION_SERVICEABLE]);
        Vehicle::factory()->count(3)->create(['asset_condition' => Vehicle::CONDITION_UNSERVICEABLE]);
        Pool::factory()->create();
        Project::factory()->create();

        // Mock the metrics service responses
        $expectedVehicleMetrics = [
            'total' => 8,
            'serviceable' => 5,
            'unserviceable' => 3,
            'maintenance' => 3,
            'marked_for_disposal' => 0,
            'unknown' => 0,
            'filters_applied' => [],
            'last_updated' => now()->toISOString(),
            'cache_key' => 'test_key',
            'calculation_time_ms' => 10.5
        ];

        $expectedAssignmentMetrics = [
            'total' => 8,
            'assigned' => 2,
            'unassigned' => 6,
            'assignment_rate' => 25.0
        ];

        $this->mockMetricsService
            ->shouldReceive('getVehicleMetrics')
            ->once()
            ->with([])
            ->andReturn($expectedVehicleMetrics);

        $this->mockMetricsService
            ->shouldReceive('getAssignmentMetrics')
            ->once()
            ->with([])
            ->andReturn($expectedAssignmentMetrics);

        // Make request
        $request = Request::create('/vehicles', 'GET');
        $response = $this->controller->index($request);

        // Assert response structure
        $this->assertInstanceOf(\Inertia\Response::class, $response);
        
        $props = $response->toResponse(request())->getData(true)['props'];
        
        // Verify stats are from metrics service
        $this->assertEquals(8, $props['stats']['total']);
        $this->assertEquals(5, $props['stats']['serviceable']);
        $this->assertEquals(3, $props['stats']['unserviceable']);
        $this->assertEquals(3, $props['stats']['maintenance']);
        $this->assertEquals(2, $props['stats']['assigned']);
        $this->assertEquals(6, $props['stats']['unassigned']);
    }

    /** @test */
    public function index_applies_filters_correctly()
    {
        // Create test user
        $transportOfficerRole = \App\Models\Role::where('name', 'transport_officer')->first();
        $user = User::factory()->create(['role_id' => $transportOfficerRole->id]);
        $this->actingAs($user);

        // Create test data
        $pool = Pool::factory()->create();
        Vehicle::factory()->create(['asset_condition' => Vehicle::CONDITION_SERVICEABLE, 'pool_id' => $pool->id]);

        $filters = [
            'search' => 'test',
            'condition' => Vehicle::CONDITION_SERVICEABLE,
            'pool_id' => $pool->id,
        ];

        // Mock the metrics service with filters
        $this->mockMetricsService
            ->shouldReceive('getVehicleMetrics')
            ->once()
            ->with($filters)
            ->andReturn([
                'total' => 1,
                'serviceable' => 1,
                'unserviceable' => 0,
                'maintenance' => 0,
                'marked_for_disposal' => 0,
                'unknown' => 0,
            ]);

        $this->mockMetricsService
            ->shouldReceive('getAssignmentMetrics')
            ->once()
            ->with($filters)
            ->andReturn([
                'total' => 1,
                'assigned' => 0,
                'unassigned' => 1,
                'assignment_rate' => 0
            ]);

        // Make request with filters
        $request = Request::create('/vehicles', 'GET', $filters);
        $response = $this->controller->index($request);

        $props = $response->toResponse(request())->getData(true)['props'];
        
        // Verify filters are passed correctly
        $this->assertEquals($filters, $props['filters']);
    }

    /** @test */
    public function get_metrics_returns_json_response()
    {
        // Create test user
        $transportOfficerRole = \App\Models\Role::where('name', 'transport_officer')->first();
        $user = User::factory()->create(['role_id' => $transportOfficerRole->id]);
        $this->actingAs($user);

        $filters = ['condition' => Vehicle::CONDITION_SERVICEABLE];

        $expectedVehicleMetrics = [
            'total' => 5,
            'serviceable' => 5,
            'unserviceable' => 0,
            'maintenance' => 0,
            'marked_for_disposal' => 0,
            'unknown' => 0,
            'filters_applied' => $filters,
            'last_updated' => now()->toISOString(),
            'cache_key' => 'test_key',
            'calculation_time_ms' => 15.2
        ];

        $expectedAssignmentMetrics = [
            'total' => 5,
            'assigned' => 3,
            'unassigned' => 2,
            'assignment_rate' => 60.0
        ];

        $this->mockMetricsService
            ->shouldReceive('getVehicleMetrics')
            ->once()
            ->with($filters)
            ->andReturn($expectedVehicleMetrics);

        $this->mockMetricsService
            ->shouldReceive('getAssignmentMetrics')
            ->once()
            ->with($filters)
            ->andReturn($expectedAssignmentMetrics);

        $this->mockMetricsService
            ->shouldReceive('validateMetricsConsistency')
            ->once()
            ->with($expectedVehicleMetrics)
            ->andReturn(true);

        // Make API request
        $request = Request::create('/vehicles/metrics', 'GET', $filters);
        $response = $this->controller->getMetrics($request);

        // Assert JSON response structure
        $this->assertInstanceOf(\Illuminate\Http\JsonResponse::class, $response);
        
        $data = $response->getData(true);
        
        $this->assertTrue($data['success']);
        $this->assertEquals($expectedVehicleMetrics, $data['data']['vehicle_metrics']);
        $this->assertEquals($expectedAssignmentMetrics, $data['data']['assignment_metrics']);
        $this->assertEquals($filters, $data['meta']['filters_applied']);
        $this->assertTrue($data['meta']['is_consistent']);
    }

    /** @test */
    public function get_metrics_validates_filters()
    {
        // Create test user
        $transportOfficerRole = \App\Models\Role::where('name', 'transport_officer')->first();
        $user = User::factory()->create(['role_id' => $transportOfficerRole->id]);
        $this->actingAs($user);

        // Test with invalid condition
        $response = $this->get('/transport/vehicles/metrics?condition=INVALID_CONDITION');
        
        $response->assertStatus(302); // Validation redirect
    }

    /** @test */
    public function get_metrics_handles_service_exceptions()
    {
        // Create test user
        $transportOfficerRole = \App\Models\Role::where('name', 'transport_officer')->first();
        $user = User::factory()->create(['role_id' => $transportOfficerRole->id]);
        $this->actingAs($user);

        // Mock service to throw exception
        $this->mockMetricsService
            ->shouldReceive('getVehicleMetrics')
            ->once()
            ->andThrow(new \Exception('Database connection failed'));

        // Make API request
        $response = $this->get('/transport/vehicles/metrics');
        
        $response->assertStatus(500);
        
        $data = $response->json();
        $this->assertFalse($data['success']);
        $this->assertEquals('Failed to calculate vehicle metrics', $data['error']);
    }
}