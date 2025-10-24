<?php

namespace Tests\Feature\Performance;

use Tests\TestCase;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\Driver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

class QueryPerformanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_queries_do_not_include_tenant_filtering()
    {
        // Create test users
        User::factory(10)->create();
        
        // Enable query logging
        DB::enableQueryLog();
        
        // Perform a typical user query
        $users = User::where('is_active', true)->get();
        
        // Get the executed queries
        $queries = DB::getQueryLog();
        
        // Verify no tenant_id filtering in queries
        foreach ($queries as $query) {
            $this->assertStringNotContainsString(
                'tenant_id',
                $query['query'],
                'Query should not contain tenant_id filtering: ' . $query['query']
            );
        }
        
        DB::disableQueryLog();
    }

    public function test_vehicle_queries_do_not_include_tenant_filtering()
    {
        // Create test vehicles
        Vehicle::factory(5)->create();
        
        DB::enableQueryLog();
        
        // Perform a typical vehicle query
        $vehicles = Vehicle::where('status', 'active')->get();
        
        $queries = DB::getQueryLog();
        
        foreach ($queries as $query) {
            $this->assertStringNotContainsString(
                'tenant_id',
                $query['query'],
                'Vehicle query should not contain tenant_id filtering: ' . $query['query']
            );
        }
        
        DB::disableQueryLog();
    }

    public function test_driver_queries_do_not_include_tenant_filtering()
    {
        // Create test drivers
        Driver::factory(5)->create();
        
        DB::enableQueryLog();
        
        // Perform a typical driver query
        $drivers = Driver::where('status', 'active')->get();
        
        $queries = DB::getQueryLog();
        
        foreach ($queries as $query) {
            $this->assertStringNotContainsString(
                'tenant_id',
                $query['query'],
                'Driver query should not contain tenant_id filtering: ' . $query['query']
            );
        }
        
        DB::disableQueryLog();
    }

    public function test_query_performance_without_tenant_scoping()
    {
        // Create a larger dataset for performance testing
        User::factory(100)->create();
        Vehicle::factory(50)->create();
        Driver::factory(30)->create();
        
        $startTime = microtime(true);
        
        // Perform multiple queries that would have been affected by tenant scoping
        User::all();
        Vehicle::all();
        Driver::all();
        
        $endTime = microtime(true);
        $executionTime = $endTime - $startTime;
        
        // This is a basic performance check - in a real scenario you'd compare with baseline
        $this->assertLessThan(
            5.0, // 5 seconds should be more than enough for these queries
            $executionTime,
            'Queries should execute efficiently without tenant scoping overhead'
        );
    }

    public function test_no_tenant_related_joins_in_queries()
    {
        User::factory(5)->create();
        
        DB::enableQueryLog();
        
        // Perform queries that might have included tenant joins
        User::with(['role'])->get();
        
        $queries = DB::getQueryLog();
        
        foreach ($queries as $query) {
            $this->assertStringNotContainsString(
                'tenants',
                strtolower($query['query']),
                'Query should not join with tenants table: ' . $query['query']
            );
            
            $this->assertStringNotContainsString(
                'tenant_branding',
                strtolower($query['query']),
                'Query should not join with tenant_branding table: ' . $query['query']
            );
        }
        
        DB::disableQueryLog();
    }

    public function test_memory_usage_without_tenant_middleware()
    {
        $initialMemory = memory_get_usage();
        
        // Perform operations that would have triggered tenant resolution
        User::factory(20)->create();
        $users = User::all();
        
        $finalMemory = memory_get_usage();
        $memoryUsed = $finalMemory - $initialMemory;
        
        // Basic memory usage check - should be reasonable without tenant overhead
        $this->assertLessThan(
            50 * 1024 * 1024, // 50MB should be more than enough
            $memoryUsed,
            'Memory usage should be reasonable without tenant middleware overhead'
        );
    }
}