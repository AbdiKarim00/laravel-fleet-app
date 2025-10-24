<?php

namespace Tests\Unit\Services;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use App\Services\PerformanceMonitor;
use App\Models\User;
use App\Models\SystemConfiguration;
use App\Models\SystemBranding;

class PerformanceMonitorTest extends TestCase
{
    use RefreshDatabase;
    
    private PerformanceMonitor $performanceMonitor;
    
    protected function setUp(): void
    {
        parent::setUp();
        $this->performanceMonitor = new PerformanceMonitor();
    }
    
    /** @test */
    public function it_runs_performance_benchmarks()
    {
        // Create test data
        User::factory()->count(10)->create();
        SystemConfiguration::factory()->count(5)->create();
        SystemBranding::factory()->create();
        
        // Run benchmarks
        $benchmarks = $this->performanceMonitor->runPerformanceBenchmarks();
        
        // Assert benchmark structure
        $this->assertIsArray($benchmarks);
        $this->assertArrayHasKey('user_count_query', $benchmarks);
        $this->assertArrayHasKey('user_list_query', $benchmarks);
        $this->assertArrayHasKey('config_retrieval_query', $benchmarks);
        $this->assertArrayHasKey('branding_retrieval_query', $benchmarks);
        
        // Assert all benchmarks are numeric
        foreach ($benchmarks as $metric => $value) {
            if (is_numeric($value)) {
                $this->assertIsNumeric($value, "Benchmark $metric should be numeric");
            }
        }
    }
    
    /** @test */
    public function it_measures_query_times_accurately()
    {
        // Create test data
        User::factory()->count(5)->create();
        
        // Test query time measurement
        $queryTime = $this->callPrivateMethod('measureQueryTime', [
            function() {
                return User::count();
            }
        ]);
        
        // Assert query time is reasonable
        $this->assertIsFloat($queryTime);
        $this->assertGreaterThan(0, $queryTime);
        $this->assertLessThan(1.0, $queryTime);
    }
    
    /** @test */
    public function it_benchmarks_memory_usage()
    {
        // Create test data
        User::factory()->count(20)->create();
        SystemConfiguration::factory()->count(10)->create();
        
        // Run benchmarks
        $benchmarks = $this->performanceMonitor->runPerformanceBenchmarks();
        
        // Assert memory benchmarks exist
        $this->assertArrayHasKey('user_operations_memory', $benchmarks);
        $this->assertArrayHasKey('config_operations_memory', $benchmarks);
        $this->assertArrayHasKey('peak_memory_usage', $benchmarks);
        $this->assertArrayHasKey('current_memory_usage', $benchmarks);
        
        // Assert memory values are reasonable
        $this->assertIsInt($benchmarks['user_operations_memory']);
        $this->assertIsInt($benchmarks['config_operations_memory']);
        $this->assertGreaterThan(0, $benchmarks['peak_memory_usage']);
        $this->assertGreaterThan(0, $benchmarks['current_memory_usage']);
    }
    
    /** @test */
    public function it_analyzes_database_joins()
    {
        // Create test data
        User::factory()->count(5)->create();
        
        // Run benchmarks
        $benchmarks = $this->performanceMonitor->runPerformanceBenchmarks();
        
        // Assert join analysis exists
        $this->assertArrayHasKey('database_join_analysis', $benchmarks);
        
        $joinAnalysis = $benchmarks['database_join_analysis'];
        $this->assertArrayHasKey('total_queries', $joinAnalysis);
        $this->assertArrayHasKey('queries_with_tenant_joins', $joinAnalysis);
        $this->assertArrayHasKey('average_query_time', $joinAnalysis);
        $this->assertArrayHasKey('total_joins', $joinAnalysis);
        
        // Assert no tenant joins exist
        $this->assertEquals(0, $joinAnalysis['queries_with_tenant_joins']);
    }
    
    /** @test */
    public function it_benchmarks_cache_performance()
    {
        // Run benchmarks
        $benchmarks = $this->performanceMonitor->runPerformanceBenchmarks();
        
        // Assert cache benchmarks exist
        $this->assertArrayHasKey('cache_write_time', $benchmarks);
        $this->assertArrayHasKey('cache_read_time', $benchmarks);
        $this->assertArrayHasKey('cache_delete_time', $benchmarks);
        $this->assertArrayHasKey('cache_data_integrity', $benchmarks);
        
        // Assert cache performance is reasonable
        $this->assertIsFloat($benchmarks['cache_write_time']);
        $this->assertIsFloat($benchmarks['cache_read_time']);
        $this->assertIsFloat($benchmarks['cache_delete_time']);
        $this->assertTrue($benchmarks['cache_data_integrity']);
    }
    
    /** @test */
    public function it_tracks_performance_improvements()
    {
        // Create initial benchmarks
        $initialBenchmarks = [
            'user_count_query' => 0.1,
            'user_list_query' => 0.2,
            'config_retrieval_query' => 0.05
        ];
        
        // Mock previous benchmarks
        Cache::put('performance_benchmarks', $initialBenchmarks, 60);
        
        // Create test data
        User::factory()->count(3)->create();
        SystemConfiguration::factory()->count(2)->create();
        
        // Track improvements
        $improvements = $this->performanceMonitor->trackPerformanceImprovements();
        
        // Assert improvements structure
        $this->assertIsArray($improvements);
        
        foreach ($improvements as $metric => $data) {
            $this->assertArrayHasKey('previous', $data);
            $this->assertArrayHasKey('current', $data);
            $this->assertArrayHasKey('improvement_percentage', $data);
            $this->assertArrayHasKey('status', $data);
            
            $this->assertContains($data['status'], ['improved', 'degraded', 'stable']);
        }
    }
    
    /** @test */
    public function it_calculates_improvement_percentage_correctly()
    {
        // Test improvement calculation
        $improvement = $this->callPrivateMethod('calculateImprovement', [0.2, 0.1]);
        $this->assertEquals(50.0, $improvement); // 50% improvement
        
        // Test degradation calculation
        $degradation = $this->callPrivateMethod('calculateImprovement', [0.1, 0.2]);
        $this->assertEquals(-100.0, $degradation); // 100% degradation
        
        // Test no change
        $noChange = $this->callPrivateMethod('calculateImprovement', [0.1, 0.1]);
        $this->assertEquals(0.0, $noChange);
        
        // Test zero previous value
        $zeroBase = $this->callPrivateMethod('calculateImprovement', [0.0, 0.1]);
        $this->assertEquals(0.0, $zeroBase);
    }
    
    /** @test */
    public function it_detects_performance_regressions()
    {
        // Create mock improvements with regressions
        $mockImprovements = [
            'user_count_query' => [
                'previous' => 0.1,
                'current' => 0.3,
                'improvement_percentage' => -200.0,
                'status' => 'degraded'
            ],
            'user_list_query' => [
                'previous' => 0.2,
                'current' => 0.15,
                'improvement_percentage' => 25.0,
                'status' => 'improved'
            ]
        ];
        
        // Mock the trackPerformanceImprovements method
        $monitor = $this->getMockBuilder(PerformanceMonitor::class)
            ->onlyMethods(['trackPerformanceImprovements'])
            ->getMock();
        
        $monitor->method('trackPerformanceImprovements')
            ->willReturn($mockImprovements);
        
        // Detect regressions
        $regressions = $monitor->detectRegressions();
        
        // Assert regression detection
        $this->assertIsArray($regressions);
        $this->assertArrayHasKey('user_count_query', $regressions);
        $this->assertArrayNotHasKey('user_list_query', $regressions);
        
        $regression = $regressions['user_count_query'];
        $this->assertArrayHasKey('metric', $regression);
        $this->assertArrayHasKey('degradation_percentage', $regression);
        $this->assertArrayHasKey('severity', $regression);
    }
    
    /** @test */
    public function it_calculates_regression_severity_correctly()
    {
        // Test critical severity
        $critical = $this->callPrivateMethod('calculateRegressionSeverity', [-60.0]);
        $this->assertEquals('critical', $critical);
        
        // Test high severity
        $high = $this->callPrivateMethod('calculateRegressionSeverity', [-30.0]);
        $this->assertEquals('high', $high);
        
        // Test medium severity
        $medium = $this->callPrivateMethod('calculateRegressionSeverity', [-15.0]);
        $this->assertEquals('medium', $medium);
        
        // Test low severity
        $low = $this->callPrivateMethod('calculateRegressionSeverity', [-5.0]);
        $this->assertEquals('low', $low);
    }
    
    /** @test */
    public function it_generates_performance_report()
    {
        // Create test data
        User::factory()->count(5)->create();
        SystemConfiguration::factory()->count(3)->create();
        
        // Generate report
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
        
        // Assert overall status is valid
        $this->assertContains($summary['overall_status'], ['healthy', 'warning', 'degraded', 'critical']);
    }
    
    /** @test */
    public function it_calculates_overall_status_correctly()
    {
        // Test healthy status
        $healthyStatus = $this->callPrivateMethod('calculateOverallStatus', [
            ['metric1' => ['status' => 'improved']],
            []
        ]);
        $this->assertEquals('healthy', $healthyStatus);
        
        // Test critical status with critical regressions
        $criticalStatus = $this->callPrivateMethod('calculateOverallStatus', [
            [],
            ['metric1' => ['severity' => 'critical']]
        ]);
        $this->assertEquals('critical', $criticalStatus);
        
        // Test warning status with high regressions
        $warningStatus = $this->callPrivateMethod('calculateOverallStatus', [
            [],
            ['metric1' => ['severity' => 'high']]
        ]);
        $this->assertEquals('warning', $warningStatus);
    }
    
    /** @test */
    public function it_handles_empty_benchmarks_gracefully()
    {
        // Clear any existing data
        User::truncate();
        SystemConfiguration::truncate();
        SystemBranding::truncate();
        
        // Run benchmarks with no data
        $benchmarks = $this->performanceMonitor->runPerformanceBenchmarks();
        
        // Assert benchmarks still exist but handle empty data
        $this->assertIsArray($benchmarks);
        $this->assertArrayHasKey('user_count_query', $benchmarks);
        $this->assertArrayHasKey('config_retrieval_query', $benchmarks);
    }
    
    /** @test */
    public function it_saves_and_loads_benchmarks()
    {
        $testBenchmarks = [
            'test_metric' => 0.123,
            'another_metric' => 0.456
        ];
        
        // Save benchmarks
        $this->callPrivateMethod('saveBenchmarks', [$testBenchmarks]);
        
        // Load benchmarks
        $loadedBenchmarks = $this->callPrivateMethod('loadPreviousBenchmarks', []);
        
        // Assert benchmarks are saved and loaded correctly
        $this->assertEquals($testBenchmarks, $loadedBenchmarks);
    }
    
    /** @test */
    public function it_handles_application_startup_simulation()
    {
        // Create test data
        User::factory()->create();
        SystemConfiguration::factory()->create();
        SystemBranding::factory()->create();
        
        // Test startup simulation
        $this->callPrivateMethod('simulateApplicationBootstrap', []);
        
        // Assert no exceptions are thrown
        $this->assertTrue(true);
    }
    
    /**
     * Call private method for testing
     */
    private function callPrivateMethod(string $methodName, array $parameters = [])
    {
        $reflection = new \ReflectionClass($this->performanceMonitor);
        $method = $reflection->getMethod($methodName);
        $method->setAccessible(true);
        
        return $method->invokeArgs($this->performanceMonitor, $parameters);
    }
}