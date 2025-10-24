<?php

namespace Tests\Integration;

use Tests\TestCase;
use App\Services\DashboardService;
use App\Services\VehicleMetricsService;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;

class DashboardVehicleMetricsIntegrationTest extends TestCase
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
    public function dashboard_service_uses_vehicle_metrics_service_for_consistent_data()
    {
        // Create test user with transport officer role
        $transportOfficerRole = \App\Models\Role::where('name', 'transport_officer')->first();
        $user = User::factory()->create([
            'role_id' => $transportOfficerRole->id
        ]);

        // Create test vehicles with different conditions
        Vehicle::factory()->create(['asset_condition' => Vehicle::CONDITION_SERVICEABLE]);
        Vehicle::factory()->create(['asset_condition' => Vehicle::CONDITION_SERVICEABLE]);
        Vehicle::factory()->create(['asset_condition' => Vehicle::CONDITION_UNSERVICEABLE]);
        Vehicle::factory()->create(['asset_condition' => Vehicle::CONDITION_MARKED_FOR_DISPOSAL]);
        Vehicle::factory()->create(['asset_condition' => Vehicle::CONDITION_UNKNOWN]);

        // Clear any existing cache
        Cache::flush();

        // Get metrics directly from VehicleMetricsService
        $directMetrics = $this->vehicleMetricsService->getVehicleStatusBreakdown();

        // Get metrics through DashboardService
        $dashboardData = $this->dashboardService->getDashboardData($user);
        $dashboardMetrics = $dashboardData['vehicle_status'];

        // Assert that both services return the same data
        $this->assertEquals($directMetrics['total'], $dashboardMetrics['total']);
        $this->assertEquals($directMetrics['serviceable'], $dashboardMetrics['serviceable']);
        $this->assertEquals($directMetrics['unserviceable'], $dashboardMetrics['unserviceable']);
        $this->assertEquals($directMetrics['maintenance'], $dashboardMetrics['maintenance']);
        $this->assertEquals($directMetrics['marked_for_disposal'], $dashboardMetrics['marked_for_disposal']);
        $this->assertEquals($directMetrics['unknown'], $dashboardMetrics['unknown']);

        // Verify expected values
        $this->assertEquals(5, $dashboardMetrics['total']);
        $this->assertEquals(2, $dashboardMetrics['serviceable']);
        $this->assertEquals(1, $dashboardMetrics['unserviceable']);
        $this->assertEquals(1, $dashboardMetrics['maintenance']); // Should match unserviceable
        $this->assertEquals(1, $dashboardMetrics['marked_for_disposal']);
        $this->assertEquals(1, $dashboardMetrics['unknown']);
    }

    /** @test */
    public function dashboard_cache_invalidation_clears_vehicle_metrics_cache()
    {
        // Create test user
        $transportOfficerRole = \App\Models\Role::where('name', 'transport_officer')->first();
        $user = User::factory()->create([
            'role_id' => $transportOfficerRole->id
        ]);

        // Create test vehicle
        Vehicle::factory()->create(['asset_condition' => Vehicle::CONDITION_SERVICEABLE]);

        // Populate cache by getting metrics
        $this->vehicleMetricsService->getVehicleStatusBreakdown();
        $this->dashboardService->getDashboardData($user);

        // Verify cache is populated
        $this->assertTrue(Cache::has('vehicle_metrics_no_filters'));

        // Invalidate dashboard cache
        $this->dashboardService->invalidateDashboardCache($user);

        // Verify vehicle metrics cache is also cleared
        $this->assertFalse(Cache::has('vehicle_metrics_no_filters'));
    }

    /** @test */
    public function widget_data_uses_same_metrics_as_dashboard()
    {
        // Create test user
        $transportOfficerRole = \App\Models\Role::where('name', 'transport_officer')->first();
        $user = User::factory()->create([
            'role_id' => $transportOfficerRole->id
        ]);

        // Create test vehicles
        Vehicle::factory()->create(['asset_condition' => Vehicle::CONDITION_SERVICEABLE]);
        Vehicle::factory()->create(['asset_condition' => Vehicle::CONDITION_UNSERVICEABLE]);

        // Clear cache
        Cache::flush();

        // Get dashboard data
        $dashboardData = $this->dashboardService->getDashboardData($user);
        $dashboardVehicleStatus = $dashboardData['vehicle_status'];

        // Get widget data
        $widgetData = $this->dashboardService->getCachedWidgetData('vehicle_status');

        // Assert they match
        $this->assertEquals($dashboardVehicleStatus['total'], $widgetData['total']);
        $this->assertEquals($dashboardVehicleStatus['serviceable'], $widgetData['serviceable']);
        $this->assertEquals($dashboardVehicleStatus['unserviceable'], $widgetData['unserviceable']);
        $this->assertEquals($dashboardVehicleStatus['maintenance'], $widgetData['maintenance']);
    }

    /** @test */
    public function metrics_consistency_validation_works_across_services()
    {
        // Create test vehicles
        Vehicle::factory()->create(['asset_condition' => Vehicle::CONDITION_SERVICEABLE]);
        Vehicle::factory()->create(['asset_condition' => Vehicle::CONDITION_UNSERVICEABLE]);

        // Get metrics from VehicleMetricsService
        $metrics = $this->vehicleMetricsService->getVehicleStatusBreakdown();

        // Validate consistency using the service method
        $isConsistent = $this->vehicleMetricsService->validateMetricsConsistency($metrics);

        // Should be consistent
        $this->assertTrue($isConsistent);

        // Verify the actual values
        $this->assertEquals(2, $metrics['total']);
        $this->assertEquals(1, $metrics['serviceable']);
        $this->assertEquals(1, $metrics['unserviceable']);
        $this->assertEquals(1, $metrics['maintenance']); // Should match unserviceable
        $this->assertEquals(0, $metrics['marked_for_disposal']);
        $this->assertEquals(0, $metrics['unknown']);
    }
}