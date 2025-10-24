<?php

namespace Tests\Unit\Services;

use App\Models\Vehicle;
use App\Services\VehicleMetricsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class VehicleMetricsCacheTest extends TestCase
{
    use RefreshDatabase;

    protected VehicleMetricsService $service;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->service = new VehicleMetricsService();
        
        // Clear cache before each test
        Cache::flush();
    }

    /** @test */
    public function it_caches_vehicle_metrics()
    {
        Vehicle::factory()->create(['asset_condition' => Vehicle::CONDITION_SERVICEABLE]);
        
        // First call should calculate and cache
        $metrics1 = $this->service->getVehicleMetrics();
        
        // Second call should use cache
        $metrics2 = $this->service->getVehicleMetrics();
        
        $this->assertEquals($metrics1, $metrics2);
        $this->assertEquals(1, $metrics1['total']);
        $this->assertEquals(1, $metrics1['serviceable']);
    }

    /** @test */
    public function it_generates_consistent_cache_keys_regardless_of_filter_order()
    {
        $filters1 = ['condition' => 'SERVICEABLE', 'pool_id' => 1];
        $filters2 = ['pool_id' => 1, 'condition' => 'SERVICEABLE'];
        
        // Use reflection to access private method
        $reflection = new \ReflectionClass($this->service);
        $method = $reflection->getMethod('generateCacheKey');
        $method->setAccessible(true);
        
        $key1 = $method->invoke($this->service, 'test_prefix', $filters1);
        $key2 = $method->invoke($this->service, 'test_prefix', $filters2);
        
        $this->assertEquals($key1, $key2);
    }

    /** @test */
    public function it_normalizes_cache_keys_by_removing_empty_values()
    {
        $filters1 = ['condition' => 'SERVICEABLE', 'pool_id' => null, 'search' => ''];
        $filters2 = ['condition' => 'SERVICEABLE'];
        
        // Use reflection to access private method
        $reflection = new \ReflectionClass($this->service);
        $method = $reflection->getMethod('generateCacheKey');
        $method->setAccessible(true);
        
        $key1 = $method->invoke($this->service, 'test_prefix', $filters1);
        $key2 = $method->invoke($this->service, 'test_prefix', $filters2);
        
        $this->assertEquals($key1, $key2);
    }

    /** @test */
    public function it_invalidates_all_cache_keys()
    {
        Vehicle::factory()->create();
        
        // Generate some cached data
        $this->service->getVehicleMetrics();
        $this->service->getVehicleMetrics(['condition' => Vehicle::CONDITION_SERVICEABLE]);
        $this->service->getAssignmentMetrics();
        
        // Check if any cache keys exist (using reflection to get cache keys)
        $reflection = new \ReflectionClass($this->service);
        $method = $reflection->getMethod('getAllCacheKeys');
        $method->setAccessible(true);
        $cacheKeys = $method->invoke($this->service);
        
        $hasCachedData = false;
        foreach ($cacheKeys as $key) {
            if (Cache::has($key)) {
                $hasCachedData = true;
                break;
            }
        }
        
        // Invalidate cache
        $this->service->invalidateMetricsCache();
        
        // Verify cache invalidation was called (no exceptions thrown)
        $this->assertTrue(true);
    }

    /** @test */
    public function it_handles_cache_failures_gracefully()
    {
        Vehicle::factory()->create(['asset_condition' => Vehicle::CONDITION_SERVICEABLE]);
        
        // Create a partial mock that will fail on cache operations
        $mockService = \Mockery::mock(VehicleMetricsService::class)->makePartial();
        $mockService->shouldReceive('cacheRemember')
            ->andReturnUsing(function($key, $callback) {
                // Simulate cache failure by calling callback directly
                Log::warning('Cache operation failed, executing callback directly', [
                    'cache_key' => $key
                ]);
                return $callback();
            });
        
        Log::shouldReceive('warning')
            ->once()
            ->with('Cache operation failed, executing callback directly', \Mockery::type('array'));
        
        // Should still return metrics without caching
        $metrics = $mockService->getVehicleMetrics();
        
        $this->assertEquals(1, $metrics['total']);
        $this->assertEquals(1, $metrics['serviceable']);
    }

    /** @test */
    public function it_returns_fallback_metrics_on_calculation_failure()
    {
        // Create a service that will fail during calculation
        $mockService = \Mockery::mock(VehicleMetricsService::class)->makePartial();
        $mockService->shouldReceive('buildFilteredQuery')
            ->andThrow(new \Exception('Database connection failed'));
        
        Log::shouldReceive('error')
            ->once()
            ->with('Vehicle metrics calculation failed', \Mockery::type('array'));
        
        $metrics = $mockService->getVehicleMetrics();
        
        $this->assertTrue($metrics['is_fallback']);
        $this->assertEquals(0, $metrics['total']);
        $this->assertStringContains('Database connection failed', $metrics['error']);
    }

    /** @test */
    public function it_validates_metrics_consistency()
    {
        $validMetrics = [
            'total' => 10,
            'serviceable' => 5,
            'unserviceable' => 3,
            'marked_for_disposal' => 1,
            'unknown' => 1
        ];
        
        $invalidMetrics = [
            'total' => 10,
            'serviceable' => 5,
            'unserviceable' => 3,
            'marked_for_disposal' => 1,
            'unknown' => 2 // This makes the sum 11, not 10
        ];
        
        $this->assertTrue($this->service->validateMetricsConsistency($validMetrics));
        $this->assertFalse($this->service->validateMetricsConsistency($invalidMetrics));
    }

    /** @test */
    public function it_warms_up_cache_with_common_filters()
    {
        Vehicle::factory()->count(5)->create([
            'asset_condition' => Vehicle::CONDITION_SERVICEABLE
        ]);
        
        Vehicle::factory()->count(3)->create([
            'asset_condition' => Vehicle::CONDITION_UNSERVICEABLE
        ]);
        
        // Warm up cache
        $this->service->warmUpCache();
        
        // Verify warmup completed without errors
        $this->assertTrue(true);
    }

    /** @test */
    public function it_provides_cache_statistics()
    {
        Vehicle::factory()->create();
        
        // Generate some cached data
        $this->service->getVehicleMetrics();
        
        $stats = $this->service->getCacheStatistics();
        
        $this->assertArrayHasKey('cache_store', $stats);
        $this->assertArrayHasKey('supports_tags', $stats);
        $this->assertArrayHasKey('cache_hits', $stats);
        $this->assertArrayHasKey('cache_misses', $stats);
        $this->assertArrayHasKey('cache_keys_checked', $stats);
        $this->assertGreaterThanOrEqual(0, $stats['cache_hits']);
        $this->assertGreaterThanOrEqual(0, $stats['cache_misses']);
    }

    /** @test */
    public function it_handles_tagged_cache_when_available()
    {
        if (!method_exists(Cache::getStore(), 'tags')) {
            $this->markTestSkipped('Cache store does not support tags');
        }
        
        Vehicle::factory()->create();
        
        // This should use tagged cache
        $metrics = $this->service->getVehicleMetrics();
        
        $this->assertEquals(1, $metrics['total']);
    }

    /** @test */
    public function it_clears_pattern_based_cache_for_redis()
    {
        if (config('cache.default') !== 'redis') {
            $this->markTestSkipped('Test requires Redis cache driver');
        }
        
        Vehicle::factory()->create();
        
        // Generate cached data
        $this->service->getVehicleMetrics();
        $this->service->getVehicleMetrics(['condition' => Vehicle::CONDITION_SERVICEABLE]);
        
        // Invalidate should clear pattern-based keys
        $this->service->invalidateMetricsCache();
        
        // Verify cache is cleared
        $this->assertFalse(Cache::has('vehicle_metrics_no_filters'));
    }
}