<?php

namespace Tests\Feature\Performance;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use App\Models\SystemConfiguration;
use App\Models\SystemBranding;
use App\Services\PerformanceMonitor;

class PerformanceValidationTest extends TestCase
{
    use RefreshDatabase;
    
    private PerformanceMonitor $performanceMonitor;
    
    protected function setUp(): void
    {
        parent::setUp();
        $this->performanceMonitor = new PerformanceMonitor();
    }
    
    /** @test */
    public function it_measures_query_performance_without_tenant_scoping()
    {
        // Create test data
        User::factory()->count(100)->create();
        SystemConfiguration::factory()->count(50)->create();
        SystemBranding::factory()->create();
        
        // Run performance benchmarks
        $benchmarks = $this->performanceMonitor->runPerformanceBenchmarks();
        
        // Assert query performance metrics exist
        $this->assertArrayHasKey('user_count_query', $benchmarks);
        $this->assertArrayHasKey('user_list_query', $benchmarks);
        $this->assertArrayHasKey('config_retrieval_query', $benchmarks);
        $this->assertArrayHasKey('branding_retrieval_query', $benchmarks);
        
        // Assert query times are reasonable (under 1 second)
        $this->assertLessThan(1.0, $benchmarks['user_count_query']);
        $this->assertLessThan(1.0, $benchmarks['user_list_query']);
        $this->assertLessThan(1.0, $benchmarks['config_retrieval_query']);
        $this->assertLessThan(1.0, $benchmarks['branding_retrieval_query']);
    }
    
    /** @test */
    public function it_verifies_removal_of_tenant_related_database_joins()
    {
        // Create test data
        User::factory()->count(20)->create();
        
        // Run join analysis
        $benchmarks = $this->performanceMonitor->runPerformanceBenchmarks();
        
        // Assert join analysis exists
        $this->assertArrayHasKey('database_join_analysis', $benchmarks);
        
        $joinAnalysis = $benchmarks['database_join_analysis'];
        
        // Assert no tenant-related joins exist
        $this->assertEquals(0, $joinAnalysis['queries_with_tenant_joins']);
        
        // Assert reasonable query performance
        $this->assertLessThan(0.1, $joinAnalysis['average_query_time']);
    }
    
    /** @test */
    public function it_tests_application_startup_time_without_tenant_middleware()
    {
        // Run startup benchmarks
        $benchmarks = $this->performanceMonitor->runPerformanceBenchmarks();
        
        // Assert startup time metrics exist
        $this->assertArrayHasKey('average_startup_time', $benchmarks);
        $this->assertArrayHasKey('min_startup_time', $benchmarks);
        $this->assertArrayHasKey('max_startup_time', $benchmarks);
        
        // Assert startup times are reasonable
        $this->assertLessThan(2.0, $benchmarks['average_startup_time']);
        $this->assertLessThan(3.0, $benchmarks['max_startup_time']);
        $this->assertGreaterThan(0, $benchmarks['min_startup_time']);
    }
    
    /** @test */
    public function it_benchmarks_memory_usage_improvements()
    {
        // Create substantial test data
        User::factory()->count(200)->create();
        SystemConfiguration::factory()->count(100)->create();
        
        // Run memory benchmarks
        $benchmarks = $this->performanceMonitor->runPerformanceBenchmarks();
        
        // Assert memory metrics exist
        $this->assertArrayHasKey('user_operations_memory', $benchmarks);
        $this->assertArrayHasKey('config_operations_memory', $benchmarks);
        $this->assertArrayHasKey('branding_operations_memory', $benchmarks);
        $this->assertArrayHasKey('peak_memory_usage', $benchmarks);
        $this->assertArrayHasKey('current_memory_usage', $benchmarks);
        
        // Assert memory usage is reasonable
        $this->assertLessThan(50 * 1024 * 1024, $benchmarks['user_operations_memory']); // 50MB
        $this->assertLessThan(10 * 1024 * 1024, $benchmarks['config_operations_memory']); // 10MB
        $this->assertLessThan(5 * 1024 * 1024, $benchmarks['branding_operations_memory']); // 5MB
    }
    
    /** @test */
    public function it_tracks_performance_improvements_over_time()
    {
        // Create initial test data
        User::factory()->count(50)->create();
        
        // Run initial benchmarks
        $initialBenchmarks = $this->performanceMonitor->runPerformanceBenchmarks();
        
        // Simulate time passing and system optimization
        sleep(1);
        
        // Run performance tracking
        $improvements = $this->performanceMonitor->trackPerformanceImprovements();
        
        // Assert improvement tracking works
        $this->assertIsArray($improvements);
        
        // Check that metrics are being tracked
        foreach ($improvements as $metric => $data) {
            $this->assertArrayHasKey('previous', $data);
            $this->assertArrayHasKey('current', $data);
            $this->assertArrayHasKey('improvement_percentage', $data);
            $this->assertArrayHasKey('status', $data);
            
            $this->assertContains($data['status'], ['improved', 'degraded', 'stable']);
        }
    }
    
    /** @test */
    public function it_detects_performance_regressions()
    {
        // Create test data
        User::factory()->count(30)->create();
        
        // Run regression detection
        $regressions = $this->performanceMonitor->detectRegressions();
        
        // Assert regression detection works
        $this->assertIsArray($regressions);
        
        // If regressions exist, validate their structure
        foreach ($regressions as $metric => $regression) {
            $this->assertArrayHasKey('metric', $regression);
            $this->assertArrayHasKey('degradation_percentage', $regression);
            $this->assertArrayHasKey('previous_value', $regression);
            $this->assertArrayHasKey('current_value', $regression);
            $this->assertArrayHasKey('severity', $regression);
            
            $this->assertContains($regression['severity'], ['low', 'medium', 'high', 'critical']);
        }
    }
    
    /** @test */
    public function it_generates_comprehensive_performance_report()
    {
        // Create test data
        User::factory()->count(75)->create();
        SystemConfiguration::factory()->count(25)->create();
        SystemBranding::factory()->create();
        
        // Generate performance report
        $report = $this->performanceMonitor->generatePerformanceReport();
        
        // Assert report structure
        $this->assertArrayHasKey('timestamp', $report);
        $this->assertArrayHasKey('benchmarks', $report);
        $this->assertArrayHasKey('improvements', $report);
        $this->assertArrayHasKey('regressions', $report);
        $this->assertArrayHasKey('summary', $report);
        
        // Assert summary structure
        $summary = $report['summary'];
        $this->assertArrayHasKey('total_metrics', $summary);
        $this->assertArrayHasKey('improved_metrics', $summary);
        $this->assertArrayHasKey('degraded_metrics', $summary);
        $this->assertArrayHasKey('stable_metrics', $summary);
        $this->assertArrayHasKey('overall_status', $summary);
        
        $this->assertContains($summary['overall_status'], ['healthy', 'warning', 'degraded', 'critical']);
    }
    
    /** @test */
    public function it_validates_query_performance_with_large_datasets()
    {
        // Create large dataset
        User::factory()->count(1000)->create();
        SystemConfiguration::factory()->count(500)->create();
        
        // Measure query performance
        $start = microtime(true);
        
        // Run queries that would have been tenant-scoped
        User::count();
        User::limit(100)->get();
        SystemConfiguration::all();
        
        $end = microtime(true);
        $totalTime = $end - $start;
        
        // Assert performance is acceptable even with large datasets
        $this->assertLessThan(5.0, $totalTime, 'Query performance should be acceptable with large datasets');
    }
    
    /** @test */
    public function it_benchmarks_complex_query_performance()
    {
        // Create test data with relationships
        $users = User::factory()->count(100)->create();
        
        // Create roles
        $roleId = DB::table('roles')->insertGetId([
            'name' => 'test_role',
            'display_name' => 'Test Role',
            'created_at' => now(),
            'updated_at' => now()
        ]);
        
        // Update users with role
        User::whereIn('id', $users->pluck('id'))->update(['role_id' => $roleId]);
        
        // Benchmark complex queries
        $start = microtime(true);
        
        // Complex query that would have included tenant scoping
        $result = User::with('role')
            ->where('is_active', true)
            ->orderBy('created_at', 'desc')
            ->limit(50)
            ->get();
        
        $end = microtime(true);
        $queryTime = $end - $start;
        
        // Assert complex query performance
        $this->assertLessThan(1.0, $queryTime, 'Complex queries should perform well without tenant scoping');
        $this->assertGreaterThan(0, $result->count());
    }
    
    /** @test */
    public function it_measures_cache_performance_improvements()
    {
        // Run cache benchmarks
        $benchmarks = $this->performanceMonitor->runPerformanceBenchmarks();
        
        // Assert cache performance metrics
        $this->assertArrayHasKey('cache_write_time', $benchmarks);
        $this->assertArrayHasKey('cache_read_time', $benchmarks);
        $this->assertArrayHasKey('cache_delete_time', $benchmarks);
        $this->assertArrayHasKey('cache_data_integrity', $benchmarks);
        
        // Assert cache operations are fast
        $this->assertLessThan(0.1, $benchmarks['cache_write_time']);
        $this->assertLessThan(0.1, $benchmarks['cache_read_time']);
        $this->assertLessThan(0.1, $benchmarks['cache_delete_time']);
        
        // Assert cache data integrity
        $this->assertTrue($benchmarks['cache_data_integrity']);
    }
    
    /** @test */
    public function it_validates_memory_efficiency_without_tenant_overhead()
    {
        $initialMemory = memory_get_usage(true);
        
        // Perform operations that would have included tenant overhead
        User::factory()->count(100)->create();
        $users = User::all();
        
        $configs = SystemConfiguration::factory()->count(50)->create();
        $allConfigs = SystemConfiguration::all();
        
        $branding = SystemBranding::factory()->create();
        $currentBranding = SystemBranding::first();
        
        $finalMemory = memory_get_usage(true);
        $memoryUsed = $finalMemory - $initialMemory;
        
        // Assert memory usage is reasonable
        $this->assertLessThan(100 * 1024 * 1024, $memoryUsed, 'Memory usage should be efficient without tenant overhead');
    }
    
    /** @test */
    public function it_benchmarks_concurrent_query_performance()
    {
        // Create test data
        User::factory()->count(200)->create();
        SystemConfiguration::factory()->count(100)->create();
        
        $startTime = microtime(true);
        
        // Simulate concurrent queries
        $queries = [];
        for ($i = 0; $i < 10; $i++) {
            $queries[] = function() {
                User::limit(20)->get();
                SystemConfiguration::limit(10)->get();
            };
        }
        
        // Execute queries
        foreach ($queries as $query) {
            $query();
        }
        
        $endTime = microtime(true);
        $totalTime = $endTime - $startTime;
        
        // Assert concurrent performance is acceptable
        $this->assertLessThan(3.0, $totalTime, 'Concurrent queries should perform well');
    }
    
    /** @test */
    public function it_validates_database_index_effectiveness()
    {
        // Create large dataset to test index effectiveness
        User::factory()->count(500)->create();
        
        // Enable query logging
        DB::enableQueryLog();
        
        // Run queries that should benefit from indexes
        User::where('email', 'test@example.com')->first();
        User::where('is_active', true)->limit(10)->get();
        User::orderBy('created_at', 'desc')->limit(5)->get();
        
        $queries = DB::getQueryLog();
        DB::disableQueryLog();
        
        // Assert queries are using indexes effectively
        foreach ($queries as $query) {
            $this->assertLessThan(0.1, $query['time'] / 1000, 'Indexed queries should be fast');
        }
    }
    
    /** @test */
    public function it_measures_application_response_time_improvements()
    {
        // Create test data
        User::factory()->count(50)->create();
        SystemBranding::factory()->create();
        
        // Measure application response time
        $start = microtime(true);
        
        // Simulate typical application operations
        $user = User::first();
        $branding = SystemBranding::first();
        $configs = SystemConfiguration::limit(10)->get();
        
        $end = microtime(true);
        $responseTime = $end - $start;
        
        // Assert response time is acceptable
        $this->assertLessThan(0.5, $responseTime, 'Application response time should be fast');
    }
    
    /** @test */
    public function it_validates_performance_under_stress_conditions()
    {
        // Create stress test data
        User::factory()->count(1000)->create();
        SystemConfiguration::factory()->count(200)->create();
        
        $startTime = microtime(true);
        $peakMemory = memory_get_usage(true);
        
        // Simulate stress conditions
        for ($i = 0; $i < 50; $i++) {
            User::limit(20)->get();
            SystemConfiguration::limit(5)->get();
            
            $currentMemory = memory_get_usage(true);
            if ($currentMemory > $peakMemory) {
                $peakMemory = $currentMemory;
            }
        }
        
        $endTime = microtime(true);
        $stressTestTime = $endTime - $startTime;
        
        // Assert system handles stress well
        $this->assertLessThan(10.0, $stressTestTime, 'System should handle stress conditions');
        $this->assertLessThan(200 * 1024 * 1024, $peakMemory, 'Memory usage should remain reasonable under stress');
    }
}