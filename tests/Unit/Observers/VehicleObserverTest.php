<?php

namespace Tests\Unit\Observers;

use App\Models\Vehicle;
use App\Observers\VehicleObserver;
use App\Services\VehicleMetricsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Mockery;
use Tests\TestCase;

class VehicleObserverTest extends TestCase
{
    use RefreshDatabase;

    protected VehicleObserver $observer;
    protected $mockMetricsService;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->observer = new VehicleObserver();
        
        // Mock the VehicleMetricsService
        $this->mockMetricsService = Mockery::mock(VehicleMetricsService::class);
        $this->app->instance(VehicleMetricsService::class, $this->mockMetricsService);
        
        // Clear cache before each test
        Cache::flush();
    }

    /** @test */
    public function it_invalidates_cache_when_vehicle_is_created()
    {
        $this->mockMetricsService
            ->shouldReceive('invalidateMetricsCache')
            ->once();

        $vehicle = Vehicle::factory()->make();
        
        $this->observer->created($vehicle);
        
        $this->assertTrue(true); // Assert that no exception was thrown
    }

    /** @test */
    public function it_invalidates_cache_when_vehicle_condition_is_updated()
    {
        $vehicle = Vehicle::factory()->create([
            'asset_condition' => Vehicle::CONDITION_SERVICEABLE
        ]);

        $this->mockMetricsService
            ->shouldReceive('invalidateMetricsCache')
            ->once();

        // Simulate condition change by calling the observer directly
        $vehicle->asset_condition = Vehicle::CONDITION_UNSERVICEABLE;
        $this->observer->updated($vehicle);
        
        $this->assertTrue(true); // Assert that no exception was thrown
    }

    /** @test */
    public function it_invalidates_cache_when_vehicle_assignment_changes()
    {
        $vehicle = Vehicle::factory()->create(['driver_id' => null]);

        $this->mockMetricsService
            ->shouldReceive('invalidateMetricsCache')
            ->once();

        // Simulate assignment change by calling the observer directly
        // to avoid foreign key constraint issues in tests
        $vehicle->driver_id = 1;
        $this->observer->updated($vehicle);
        
        $this->assertTrue(true); // Assert that no exception was thrown
    }

    /** @test */
    public function it_does_not_invalidate_cache_for_irrelevant_changes()
    {
        $vehicle = Vehicle::factory()->create();

        $this->mockMetricsService
            ->shouldNotReceive('invalidateMetricsCache');

        // Simulate irrelevant change by calling the observer directly
        $vehicle->notes = 'Updated notes';
        $this->observer->updated($vehicle);
        
        $this->assertTrue(true); // Assert that no exception was thrown
    }

    /** @test */
    public function it_invalidates_cache_when_vehicle_is_deleted()
    {
        $vehicle = Vehicle::factory()->create();

        $this->mockMetricsService
            ->shouldReceive('invalidateMetricsCache')
            ->once();

        $this->observer->deleted($vehicle);
        
        $this->assertTrue(true); // Assert that no exception was thrown
    }

    /** @test */
    public function it_invalidates_cache_when_vehicle_is_restored()
    {
        $vehicle = Vehicle::factory()->create();

        $this->mockMetricsService
            ->shouldReceive('invalidateMetricsCache')
            ->once();

        $this->observer->restored($vehicle);
        
        $this->assertTrue(true); // Assert that no exception was thrown
    }

    /** @test */
    public function it_handles_cache_invalidation_errors_gracefully()
    {
        $vehicle = Vehicle::factory()->create();

        $this->mockMetricsService
            ->shouldReceive('invalidateMetricsCache')
            ->once()
            ->andThrow(new \Exception('Cache service unavailable'));

        Log::shouldReceive('error')
            ->once()
            ->with('Failed to invalidate vehicle metrics cache in observer', Mockery::type('array'));

        // Should not throw exception
        $this->observer->created($vehicle);
        
        $this->assertTrue(true); // Assert that no exception was thrown
    }

    /** @test */
    public function it_logs_cache_invalidation_events()
    {
        $vehicle = Vehicle::factory()->create([
            'registration_number' => 'TEST123'
        ]);

        $this->mockMetricsService
            ->shouldReceive('invalidateMetricsCache')
            ->once();

        Log::shouldReceive('info')
            ->once()
            ->with('Vehicle metrics cache invalidated due to vehicle change', Mockery::type('array'));

        $this->observer->created($vehicle);
        
        $this->assertTrue(true); // Assert that no exception was thrown
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}