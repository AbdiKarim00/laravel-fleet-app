<?php

namespace Tests\Unit\Services;

use Tests\TestCase;
use App\Services\DashboardService;
use App\Services\VehicleMetricsService;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Mockery;

class DashboardServiceTest extends TestCase
{
    use RefreshDatabase;

    private DashboardService $dashboardService;
    private VehicleMetricsService $vehicleMetricsService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dashboardService = app(DashboardService::class);
        $this->vehicleMetricsService = app(VehicleMetricsService::class);
    }

    /** @test */
    public function it_uses_vehicle_metrics_service_for_status_breakdown()
    {
        // Mock Log facade to prevent errors
        Log::shouldReceive('info')->andReturn(true);
        Log::shouldReceive('warning')->andReturn(true);
        Log::shouldReceive('error')->andReturn(true);

        // Create test user with transport officer role
        $transportOfficerRole = \App\Models\Role::where('name', 'transport_officer')->first();
        $user = User::factory()->create([
            'role_id' => $transportOfficerRole->id
        ]);

        // Create test vehicles
        Vehicle::factory()->create(['asset_condition' => Vehicle::CONDITION_SERVICEABLE]);
        Vehicle::factory()->create(['asset_condition' => Vehicle::CONDITION_UNSERVICEABLE]);
        Vehicle::factory()->create(['asset_condition' => Vehicle::CONDITION_MARKED_FOR_DISPOSAL]);

        // Mock the VehicleMetricsService
        $mockMetricsService = Mockery::mock(VehicleMetricsService::class);
        $mockMetricsService->shouldReceive('getVehicleStatusBreakdown')
            ->once()
            ->andReturn([
                'total' => 3,
                'serviceable' => 1,
                'unserviceable' => 1,
                'maintenance' => 1,
                'marked_for_disposal' => 1,
                'unknown' => 0,
                'filters_applied' => [],
                'last_updated' => now()->toISOString(),
                'cache_key' => 'test_key',
                'calculation_time_ms' => 10.5
            ]);

        $mockMetricsService->shouldReceive('validateMetricsConsistency')
            ->once()
            ->andReturn(true);

        $this->app->instance(VehicleMetricsService::class, $mockMetricsService);

        // Get dashboard data
        $dashboardData = $this->dashboardService->getDashboardData($user);

        // Assert that vehicle_status is present and uses the mocked service
        $this->assertArrayHasKey('vehicle_status', $dashboardData);
        $this->assertEquals(3, $dashboardData['vehicle_status']['total']);
        $this->assertEquals(1, $dashboardData['vehicle_status']['serviceable']);
        $this->assertEquals(1, $dashboardData['vehicle_status']['unserviceable']);
    }

    /** @test */
    public function it_falls_back_when_vehicle_metrics_service_fails()
    {
        // Mock Log facade to prevent errors
        Log::shouldReceive('info')->andReturn(true);
        Log::shouldReceive('warning')->andReturn(true);
        Log::shouldReceive('error')->andReturn(true);

        // Create test user with transport officer role
        $transportOfficerRole = \App\Models\Role::where('name', 'transport_officer')->first();
        $user = User::factory()->create([
            'role_id' => $transportOfficerRole->id
        ]);

        // Create test vehicles
        Vehicle::factory()->create(['asset_condition' => Vehicle::CONDITION_SERVICEABLE]);
        Vehicle::factory()->create(['asset_condition' => Vehicle::CONDITION_UNSERVICEABLE]);

        // Mock the VehicleMetricsService to throw an exception
        $mockMetricsService = Mockery::mock(VehicleMetricsService::class);
        $mockMetricsService->shouldReceive('getVehicleStatusBreakdown')
            ->once()
            ->andThrow(new \Exception('Service unavailable'));

        $this->app->instance(VehicleMetricsService::class, $mockMetricsService);

        // Get dashboard data
        $dashboardData = $this->dashboardService->getDashboardData($user);

        // Assert that vehicle_status is present and uses fallback
        $this->assertArrayHasKey('vehicle_status', $dashboardData);
        $this->assertEquals(2, $dashboardData['vehicle_status']['total']);
        $this->assertTrue($dashboardData['vehicle_status']['fallback'] ?? false);
    }

    /** @test */
    public function it_invalidates_vehicle_metrics_cache_when_dashboard_cache_is_invalidated()
    {
        // Create test user
        $transportOfficerRole = \App\Models\Role::where('name', 'transport_officer')->first();
        $user = User::factory()->create([
            'role_id' => $transportOfficerRole->id
        ]);

        // Mock the VehicleMetricsService
        $mockMetricsService = Mockery::mock(VehicleMetricsService::class);
        $mockMetricsService->shouldReceive('invalidateMetricsCache')
            ->once();

        $this->app->instance(VehicleMetricsService::class, $mockMetricsService);

        // Call invalidate dashboard cache
        $this->dashboardService->invalidateDashboardCache($user);

        // The mock expectation will be verified automatically
        $this->assertTrue(true);
    }

    /** @test */
    public function it_logs_metrics_validation_failures()
    {
        Log::shouldReceive('warning')
            ->once()
            ->with('Vehicle status breakdown consistency validation failed in DashboardService', Mockery::type('array'));

        Log::shouldReceive('info')
            ->once()
            ->with('Vehicle status breakdown calculated via VehicleMetricsService', Mockery::type('array'));

        // Allow other log calls
        Log::shouldReceive('error')->andReturn(true);

        // Create test user with transport officer role
        $transportOfficerRole = \App\Models\Role::where('name', 'transport_officer')->first();
        $user = User::factory()->create([
            'role_id' => $transportOfficerRole->id
        ]);

        // Mock the VehicleMetricsService with inconsistent data
        $mockMetricsService = Mockery::mock(VehicleMetricsService::class);
        $mockMetricsService->shouldReceive('getVehicleStatusBreakdown')
            ->once()
            ->andReturn([
                'total' => 5,
                'serviceable' => 1,
                'unserviceable' => 1,
                'maintenance' => 1,
                'marked_for_disposal' => 1,
                'unknown' => 0, // This makes total inconsistent (should be 1)
                'filters_applied' => [],
                'last_updated' => now()->toISOString(),
                'cache_key' => 'test_key',
                'calculation_time_ms' => 10.5
            ]);

        $mockMetricsService->shouldReceive('validateMetricsConsistency')
            ->once()
            ->andReturn(false); // Validation fails

        $this->app->instance(VehicleMetricsService::class, $mockMetricsService);

        // Get dashboard data
        $this->dashboardService->getDashboardData($user);
    }

    /** @test */
    public function it_uses_consistent_cache_keys_for_widget_data()
    {
        // Mock Log facade to prevent errors
        Log::shouldReceive('info')->andReturn(true);
        Log::shouldReceive('warning')->andReturn(true);
        Log::shouldReceive('error')->andReturn(true);

        // Create test user
        $transportOfficerRole = \App\Models\Role::where('name', 'transport_officer')->first();
        $user = User::factory()->create([
            'role_id' => $transportOfficerRole->id
        ]);

        // Create test vehicles
        Vehicle::factory()->create(['asset_condition' => Vehicle::CONDITION_SERVICEABLE]);

        // Mock the VehicleMetricsService
        $mockMetricsService = Mockery::mock(VehicleMetricsService::class);
        $mockMetricsService->shouldReceive('getVehicleStatusBreakdown')
            ->once()
            ->andReturn([
                'total' => 1,
                'serviceable' => 1,
                'unserviceable' => 0,
                'maintenance' => 0,
                'marked_for_disposal' => 0,
                'unknown' => 0,
                'filters_applied' => [],
                'last_updated' => now()->toISOString(),
                'cache_key' => 'vehicle_metrics_no_filters',
                'calculation_time_ms' => 5.0
            ]);

        $mockMetricsService->shouldReceive('validateMetricsConsistency')
            ->once()
            ->andReturn(true);

        $this->app->instance(VehicleMetricsService::class, $mockMetricsService);

        // Get cached widget data
        $widgetData = $this->dashboardService->getCachedWidgetData('vehicle_status');

        // Assert the data is correct
        $this->assertEquals(1, $widgetData['total']);
        $this->assertEquals('vehicle_metrics_no_filters', $widgetData['cache_key']);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}