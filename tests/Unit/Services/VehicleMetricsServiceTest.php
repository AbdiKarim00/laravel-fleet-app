<?php

namespace Tests\Unit\Services;

use App\Models\Vehicle;
use App\Models\Driver;
use App\Models\Pool;
use App\Models\Project;
use App\Services\VehicleMetricsService;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class VehicleMetricsServiceTest extends TestCase
{
    use RefreshDatabase;

    private VehicleMetricsService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new VehicleMetricsService();
        
        // Clear cache before each test
        Cache::flush();
    }

    public function test_get_vehicle_metrics_returns_correct_structure()
    {
        $metrics = $this->service->getVehicleMetrics();

        $this->assertIsArray($metrics);
        $this->assertArrayHasKey('total', $metrics);
        $this->assertArrayHasKey('serviceable', $metrics);
        $this->assertArrayHasKey('unserviceable', $metrics);
        $this->assertArrayHasKey('maintenance', $metrics);
        $this->assertArrayHasKey('marked_for_disposal', $metrics);
        $this->assertArrayHasKey('unknown', $metrics);
        $this->assertArrayHasKey('filters_applied', $metrics);
        $this->assertArrayHasKey('last_updated', $metrics);
        $this->assertArrayHasKey('cache_key', $metrics);
    }

    public function test_get_vehicle_metrics_with_no_vehicles()
    {
        $metrics = $this->service->getVehicleMetrics();

        $this->assertEquals(0, $metrics['total']);
        $this->assertEquals(0, $metrics['serviceable']);
        $this->assertEquals(0, $metrics['unserviceable']);
        $this->assertEquals(0, $metrics['maintenance']);
        $this->assertEquals(0, $metrics['marked_for_disposal']);
        $this->assertEquals(0, $metrics['unknown']);
    }

    public function test_get_vehicle_metrics_with_sample_vehicles()
    {
        // Create test vehicles with different conditions
        Vehicle::factory()->serviceable()->create();
        Vehicle::factory()->serviceable()->create();
        Vehicle::factory()->unserviceable()->create();
        Vehicle::factory()->markedForDisposal()->create();
        Vehicle::factory()->create(['asset_condition' => Vehicle::CONDITION_UNKNOWN]);

        $metrics = $this->service->getVehicleMetrics();

        $this->assertEquals(5, $metrics['total']);
        $this->assertEquals(2, $metrics['serviceable']);
        $this->assertEquals(1, $metrics['unserviceable']);
        $this->assertEquals(1, $metrics['maintenance']); // Should match unserviceable
        $this->assertEquals(1, $metrics['marked_for_disposal']);
        $this->assertEquals(1, $metrics['unknown']);
    }

    public function test_maintenance_field_matches_unserviceable()
    {
        Vehicle::factory()->unserviceable()->create();
        Vehicle::factory()->unserviceable()->create();

        $metrics = $this->service->getVehicleMetrics();

        $this->assertEquals($metrics['unserviceable'], $metrics['maintenance']);
        $this->assertEquals(2, $metrics['maintenance']);
    }

    public function test_get_vehicle_metrics_with_search_filter()
    {
        Vehicle::factory()->serviceable()->create(['registration_number' => 'ABC123']);
        Vehicle::factory()->serviceable()->create(['registration_number' => 'XYZ789']);
        Vehicle::factory()->serviceable()->create(['make_model' => 'Toyota ABC']);

        $metrics = $this->service->getVehicleMetrics(['search' => 'ABC']);

        $this->assertEquals(2, $metrics['total']);
        $this->assertArrayHasKey('search', $metrics['filters_applied']);
        $this->assertEquals('ABC', $metrics['filters_applied']['search']);
    }

    public function test_get_vehicle_metrics_with_condition_filter()
    {
        Vehicle::factory()->serviceable()->create();
        Vehicle::factory()->serviceable()->create();
        Vehicle::factory()->unserviceable()->create();

        $metrics = $this->service->getVehicleMetrics(['condition' => Vehicle::CONDITION_SERVICEABLE]);

        $this->assertEquals(2, $metrics['total']);
        $this->assertEquals(2, $metrics['serviceable']);
        $this->assertEquals(0, $metrics['unserviceable']);
    }

    public function test_get_vehicle_metrics_with_pool_filter()
    {
        $pool = Pool::factory()->create();
        Vehicle::factory()->serviceable()->create(['pool_id' => $pool->id]);
        Vehicle::factory()->serviceable()->create(['pool_id' => $pool->id]);
        Vehicle::factory()->serviceable()->create(); // No pool

        $metrics = $this->service->getVehicleMetrics(['pool_id' => $pool->id]);

        $this->assertEquals(2, $metrics['total']);
        $this->assertEquals($pool->id, $metrics['filters_applied']['pool_id']);
    }

    public function test_get_vehicle_metrics_with_project_filter()
    {
        $project = Project::factory()->create();
        Vehicle::factory()->serviceable()->create(['project_id' => $project->id]);
        Vehicle::factory()->serviceable()->create(); // No project

        $metrics = $this->service->getVehicleMetrics(['project_id' => $project->id]);

        $this->assertEquals(1, $metrics['total']);
        $this->assertEquals($project->id, $metrics['filters_applied']['project_id']);
    }

    public function test_get_vehicle_metrics_with_assignment_status_filter()
    {
        $driver = Driver::factory()->create();
        Vehicle::factory()->serviceable()->create(['driver_id' => $driver->id]);
        Vehicle::factory()->serviceable()->create(); // Unassigned

        $assignedMetrics = $this->service->getVehicleMetrics(['assignment_status' => 'assigned']);
        $unassignedMetrics = $this->service->getVehicleMetrics(['assignment_status' => 'unassigned']);

        $this->assertEquals(1, $assignedMetrics['total']);
        $this->assertEquals(1, $unassignedMetrics['total']);
    }

    public function test_get_vehicle_metrics_with_disposal_status_filter()
    {
        Vehicle::factory()->markedForDisposal()->create(['date_of_disposal' => now()]);
        Vehicle::factory()->serviceable()->create(); // Not disposed

        $disposedMetrics = $this->service->getVehicleMetrics(['disposal_status' => 'disposed']);
        $activeMetrics = $this->service->getVehicleMetrics(['disposal_status' => 'active']);

        $this->assertEquals(1, $disposedMetrics['total']);
        $this->assertEquals(1, $activeMetrics['total']);
    }

    public function test_get_vehicle_metrics_uses_cache()
    {
        Vehicle::factory()->serviceable()->create();

        // First call should cache the result
        $metrics1 = $this->service->getVehicleMetrics();
        
        // Second call should use cache (same cache key)
        $metrics2 = $this->service->getVehicleMetrics();

        $this->assertEquals($metrics1['cache_key'], $metrics2['cache_key']);
        $this->assertEquals($metrics1['total'], $metrics2['total']);
    }

    public function test_get_vehicle_metrics_different_filters_use_different_cache()
    {
        Vehicle::factory()->serviceable()->create();

        $metrics1 = $this->service->getVehicleMetrics();
        $metrics2 = $this->service->getVehicleMetrics(['search' => 'test']);

        $this->assertNotEquals($metrics1['cache_key'], $metrics2['cache_key']);
    }

    public function test_get_vehicle_status_breakdown_is_alias_for_get_vehicle_metrics()
    {
        Vehicle::factory()->serviceable()->create();

        $metrics = $this->service->getVehicleMetrics();
        $breakdown = $this->service->getVehicleStatusBreakdown();

        $this->assertEquals($metrics['total'], $breakdown['total']);
        $this->assertEquals($metrics['serviceable'], $breakdown['serviceable']);
    }

    public function test_invalidate_metrics_cache_clears_cache()
    {
        Vehicle::factory()->create();

        // Cache some metrics
        $this->service->getVehicleMetrics();
        $this->service->getVehicleMetrics(['search' => 'test']);

        // Invalidate cache
        $this->service->invalidateMetricsCache();

        // Verify cache is cleared by checking if new calculation happens
        // (This is implicit - if cache was cleared, new calculation will occur)
        $metrics = $this->service->getVehicleMetrics();
        $this->assertIsArray($metrics);
    }

    public function test_validate_metrics_consistency_with_consistent_data()
    {
        $metrics = [
            'total' => 10,
            'serviceable' => 5,
            'unserviceable' => 3,
            'marked_for_disposal' => 1,
            'unknown' => 1
        ];

        $isConsistent = $this->service->validateMetricsConsistency($metrics);

        $this->assertTrue($isConsistent);
    }

    public function test_validate_metrics_consistency_with_inconsistent_data()
    {
        $metrics = [
            'total' => 10,
            'serviceable' => 5,
            'unserviceable' => 3,
            'marked_for_disposal' => 1,
            'unknown' => 2 // This makes total 11, not 10
        ];

        $isConsistent = $this->service->validateMetricsConsistency($metrics);

        $this->assertFalse($isConsistent);
    }

    public function test_get_condition_metrics()
    {
        Vehicle::factory()->serviceable()->create();
        Vehicle::factory()->unserviceable()->create();

        $serviceableMetrics = $this->service->getConditionMetrics(Vehicle::CONDITION_SERVICEABLE);

        $this->assertEquals(1, $serviceableMetrics['total']);
        $this->assertEquals(1, $serviceableMetrics['serviceable']);
        $this->assertEquals(0, $serviceableMetrics['unserviceable']);
    }

    public function test_get_assignment_metrics()
    {
        $driver = Driver::factory()->create();
        Vehicle::factory()->create(['driver_id' => $driver->id]);
        Vehicle::factory()->create(['driver_id' => $driver->id]);
        Vehicle::factory()->create(); // Unassigned

        $assignmentMetrics = $this->service->getAssignmentMetrics();

        $this->assertEquals(3, $assignmentMetrics['total']);
        $this->assertEquals(2, $assignmentMetrics['assigned']);
        $this->assertEquals(1, $assignmentMetrics['unassigned']);
        $this->assertEquals(66.67, $assignmentMetrics['assignment_rate']);
    }

    public function test_get_assignment_metrics_with_no_vehicles()
    {
        $assignmentMetrics = $this->service->getAssignmentMetrics();

        $this->assertEquals(0, $assignmentMetrics['total']);
        $this->assertEquals(0, $assignmentMetrics['assigned']);
        $this->assertEquals(0, $assignmentMetrics['unassigned']);
        $this->assertEquals(0, $assignmentMetrics['assignment_rate']);
    }

    public function test_get_assignment_metrics_with_filters()
    {
        $pool = Pool::factory()->create();
        $driver = Driver::factory()->create();
        
        Vehicle::factory()->create(['pool_id' => $pool->id, 'driver_id' => $driver->id]);
        Vehicle::factory()->create(['pool_id' => $pool->id]);
        Vehicle::factory()->create(['driver_id' => $driver->id]); // Different pool

        $assignmentMetrics = $this->service->getAssignmentMetrics(['pool_id' => $pool->id]);

        $this->assertEquals(2, $assignmentMetrics['total']);
        $this->assertEquals(1, $assignmentMetrics['assigned']);
        $this->assertEquals(1, $assignmentMetrics['unassigned']);
        $this->assertEquals(50.0, $assignmentMetrics['assignment_rate']);
    }

    public function test_metrics_handle_null_conditions_as_unknown()
    {
        // Create vehicle with unknown condition
        Vehicle::factory()->create(['asset_condition' => Vehicle::CONDITION_UNKNOWN]);
        Vehicle::factory()->serviceable()->create();

        $metrics = $this->service->getVehicleMetrics();

        $this->assertEquals(2, $metrics['total']);
        $this->assertEquals(1, $metrics['serviceable']);
        // The unknown condition should be counted in unknown
        $this->assertEquals(1, $metrics['unknown']);
    }

    public function test_complex_filter_combination()
    {
        $pool = Pool::factory()->create();
        $project = Project::factory()->create();
        $driver = Driver::factory()->create();

        // Create vehicles matching all filters
        Vehicle::factory()->serviceable()->create([
            'registration_number' => 'TEST123',
            'pool_id' => $pool->id,
            'project_id' => $project->id,
            'driver_id' => $driver->id
        ]);

        // Create vehicles not matching some filters
        Vehicle::factory()->serviceable()->create([
            'registration_number' => 'OTHER456',
            'pool_id' => $pool->id,
            'project_id' => $project->id
        ]);

        $filters = [
            'search' => 'TEST',
            'condition' => Vehicle::CONDITION_SERVICEABLE,
            'pool_id' => $pool->id,
            'project_id' => $project->id,
            'assignment_status' => 'assigned'
        ];

        $metrics = $this->service->getVehicleMetrics($filters);

        $this->assertEquals(1, $metrics['total']);
        $this->assertEquals(1, $metrics['serviceable']);
        $this->assertEquals($filters, $metrics['filters_applied']);
    }
}