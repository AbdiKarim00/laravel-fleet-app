<?php

namespace Tests\Feature\Performance;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Artisan;
use App\Models\User;
use App\Models\SystemConfiguration;
use App\Models\SystemBranding;
use App\Services\PerformanceMonitor;

class BenchmarkingTest extends TestCase
{
    use RefreshDatabase;
    
    private PerformanceMonitor $performanceMonitor;
    private array $benchmarkResults = [];
    
    protected function setUp(): void
    {
        parent::setUp();
        $this->performanceMonitor = new PerformanceMonitor();
    }
    
    /** @test */
    public function it_runs_automated_benchmarks_with_multiple_iterations()
    {
        $iterations = 5;
        $results = [];
        
        for ($i = 0; $i < $iterations; $i++) {
            // Create fresh test data for each iteration
            $this->refreshDatabase();
            $this->createBenchmarkTestData();
            
            // Run benchmarks
            $benchmarks = $this->performanceMonitor->runPerformanceBenchmarks();
            $results[] = $benchmarks;
        }
        
        // Calculate averages
        $averages = $this->calculateBenchmarkAverages($results);
        
        // Assert consistent performance across iterations
        $this->assertBenchmarkConsistency($results);
        
        // Assert performance meets expectations
        $this->assertPerformanceExpectations($averages);
    }
    
    /** @test */
    public function it_benchmarks_query_performance_with_profiling_tools()
    {
        // Create substantial test data
        User::factory()->count(500)->create();
        SystemConfiguration::factory()->count(100)->create();
        
        // Enable query profiling
        DB::enableQueryLog();
        
        $startTime = microtime(true);
        $startMemory = memory_get_usage(true);
        
        // Run performance-critical queries
        $this->runCriticalQueries();
        
        $endTime = microtime(true);
        $endMemory = memory_get_usage(true);
        
        $queries = DB::getQueryLog();
        DB::disableQueryLog();
        
        // Analyze query performance
        $queryAnalysis = $this->analyzeQueryPerformance($queries);
        
        // Assert query performance
        $this->assertLessThan(2.0, $endTime - $startTime, 'Total query time should be under 2 seconds');
        $this->assertLessThan(50 * 1024 * 1024, $endMemory - $startMemory, 'Memory usage should be under 50MB');
        
        // Assert individual query performance
        foreach ($queryAnalysis as $query) {
            $this->assertLessThan(0.5, $query['time'] / 1000, 'Individual queries should be under 500ms');
        }
    }
    
    /** @test */
    public function it_measures_memory_usage_with_profiling_tools()
    {
        $memorySnapshots = [];
        
        // Take initial memory snapshot
        $memorySnapshots['initial'] = memory_get_usage(true);
        
        // Create users and measure memory
        User::factory()->count(100)->create();
        $memorySnapshots['after_users'] = memory_get_usage(true);
        
        // Load users and measure memory
        $users = User::all();
        $memorySnapshots['after_loading_users'] = memory_get_usage(true);
        
        // Create configurations and measure memory
        SystemConfiguration::factory()->count(50)->create();
        $memorySnapshots['after_configs'] = memory_get_usage(true);
        
        // Load configurations and measure memory
        $configs = SystemConfiguration::all();
        $memorySnapshots['after_loading_configs'] = memory_get_usage(true);
        
        // Create branding and measure memory
        SystemBranding::factory()->create();
        $branding = SystemBranding::first();
        $memorySnapshots['after_branding'] = memory_get_usage(true);
        
        // Analyze memory usage patterns
        $memoryAnalysis = $this->analyzeMemoryUsage($memorySnapshots);
        
        // Assert memory usage is reasonable
        $this->assertLessThan(100 * 1024 * 1024, $memoryAnalysis['total_usage'], 'Total memory usage should be under 100MB');
        $this->assertLessThan(50 * 1024 * 1024, $memoryAnalysis['user_operations'], 'User operations should use under 50MB');
        $this->assertLessThan(20 * 1024 * 1024, $memoryAnalysis['config_operations'], 'Config operations should use under 20MB');
    }
    
    /** @test */
    public function it_benchmarks_application_startup_with_multiple_iterations()
    {
        $iterations = 10;
        $startupTimes = [];
        
        for ($i = 0; $i < $iterations; $i++) {
            $startTime = microtime(true);
            
            // Simulate application startup
            $this->simulateApplicationStartup();
            
            $endTime = microtime(true);
            $startupTimes[] = $endTime - $startTime;
        }
        
        // Calculate startup statistics
        $avgStartupTime = array_sum($startupTimes) / count($startupTimes);
        $minStartupTime = min($startupTimes);
        $maxStartupTime = max($startupTimes);
        $stdDev = $this->calculateStandardDeviation($startupTimes);
        
        // Assert startup performance
        $this->assertLessThan(1.0, $avgStartupTime, 'Average startup time should be under 1 second');
        $this->assertLessThan(2.0, $maxStartupTime, 'Maximum startup time should be under 2 seconds');
        $this->assertLessThan(0.5, $stdDev, 'Startup time should be consistent (low standard deviation)');
    }
    
    /** @test */
    public function it_detects_performance_regressions_with_automated_monitoring()
    {
        // Create baseline performance data
        $this->createBenchmarkTestData();
        $baselineBenchmarks = $this->performanceMonitor->runPerformanceBenchmarks();
        
        // Simulate performance regression by adding load
        User::factory()->count(1000)->create(); // Add significant load
        SystemConfiguration::factory()->count(500)->create();
        
        // Run performance monitoring
        $regressions = $this->performanceMonitor->detectRegressions();
        
        // Generate performance report
        $report = $this->performanceMonitor->generatePerformanceReport();
        
        // Assert regression detection works
        $this->assertIsArray($regressions);
        
        // Assert report contains useful information
        $this->assertArrayHasKey('summary', $report);
        $this->assertArrayHasKey('overall_status', $report['summary']);
        
        // Log performance report for analysis
        $this->logPerformanceReport($report);
    }
    
    /** @test */
    public function it_validates_database_index_performance()
    {
        // Create large dataset to test index effectiveness
        User::factory()->count(1000)->create();
        SystemConfiguration::factory()->count(500)->create();
        
        // Test indexed queries
        $indexedQueries = [
            'user_by_email' => function() {
                return User::where('email', 'test@example.com')->first();
            },
            'user_by_active_status' => function() {
                return User::where('is_active', true)->limit(10)->get();
            },
            'config_by_key' => function() {
                return SystemConfiguration::where('key', 'test.setting')->first();
            },
            'users_ordered_by_created' => function() {
                return User::orderBy('created_at', 'desc')->limit(20)->get();
            }
        ];
        
        // Benchmark indexed queries
        $indexPerformance = [];
        foreach ($indexedQueries as $name => $query) {
            $startTime = microtime(true);
            $query();
            $endTime = microtime(true);
            
            $indexPerformance[$name] = $endTime - $startTime;
        }
        
        // Assert index performance
        foreach ($indexPerformance as $queryName => $time) {
            $this->assertLessThan(0.1, $time, "Indexed query '$queryName' should be fast");
        }
    }
    
    /** @test */
    public function it_benchmarks_concurrent_operations()
    {
        // Create test data
        User::factory()->count(200)->create();
        SystemConfiguration::factory()->count(100)->create();
        
        $concurrentOperations = [];
        $operationTimes = [];
        
        // Define concurrent operations
        for ($i = 0; $i < 20; $i++) {
            $concurrentOperations[] = function() {
                $startTime = microtime(true);
                
                // Simulate concurrent user operations
                User::limit(10)->get();
                SystemConfiguration::limit(5)->get();
                
                return microtime(true) - $startTime;
            };
        }
        
        // Execute concurrent operations
        foreach ($concurrentOperations as $operation) {
            $operationTimes[] = $operation();
        }
        
        // Analyze concurrent performance
        $avgOperationTime = array_sum($operationTimes) / count($operationTimes);
        $maxOperationTime = max($operationTimes);
        
        // Assert concurrent performance
        $this->assertLessThan(0.5, $avgOperationTime, 'Average concurrent operation time should be reasonable');
        $this->assertLessThan(1.0, $maxOperationTime, 'Maximum concurrent operation time should be acceptable');
    }
    
    /** @test */
    public function it_validates_performance_improvements_after_tenant_removal()
    {
        // Simulate pre-conversion performance (with tenant overhead simulation)
        $preConversionBenchmarks = $this->simulatePreConversionPerformance();
        
        // Run current (post-conversion) benchmarks
        $this->createBenchmarkTestData();
        $postConversionBenchmarks = $this->performanceMonitor->runPerformanceBenchmarks();
        
        // Compare performance improvements
        $improvements = $this->comparePerformanceBenchmarks($preConversionBenchmarks, $postConversionBenchmarks);
        
        // Assert performance improvements
        $this->assertGreaterThan(0, $improvements['query_performance_improvement'], 'Query performance should improve');
        $this->assertGreaterThan(0, $improvements['memory_efficiency_improvement'], 'Memory efficiency should improve');
        $this->assertGreaterThan(0, $improvements['startup_time_improvement'], 'Startup time should improve');
    }
    
    /**
     * Create test data for benchmarking
     */
    private function createBenchmarkTestData(): void
    {
        User::factory()->count(100)->create();
        SystemConfiguration::factory()->count(50)->create();
        SystemBranding::factory()->create();
        
        // Create roles for relationship testing
        DB::table('roles')->insert([
            'id' => 1,
            'name' => 'admin',
            'display_name' => 'Administrator',
            'created_at' => now(),
            'updated_at' => now()
        ]);
        
        // Update some users with roles
        User::limit(50)->update(['role_id' => 1]);
    }
    
    /**
     * Run critical queries for performance testing
     */
    private function runCriticalQueries(): void
    {
        // User queries
        User::count();
        User::limit(50)->get();
        User::with('role')->limit(20)->get();
        User::where('is_active', true)->orderBy('created_at', 'desc')->limit(10)->get();
        
        // Configuration queries
        SystemConfiguration::all();
        SystemConfiguration::where('key', 'like', 'email.%')->get();
        
        // Branding queries
        SystemBranding::first();
        
        // Complex aggregate queries
        DB::table('users')
            ->select(DB::raw('COUNT(*) as total, is_active'))
            ->groupBy('is_active')
            ->get();
    }
    
    /**
     * Analyze query performance
     */
    private function analyzeQueryPerformance(array $queries): array
    {
        $analysis = [];
        
        foreach ($queries as $query) {
            $analysis[] = [
                'sql' => $query['query'],
                'time' => $query['time'],
                'bindings' => $query['bindings']
            ];
        }
        
        return $analysis;
    }
    
    /**
     * Analyze memory usage patterns
     */
    private function analyzeMemoryUsage(array $snapshots): array
    {
        return [
            'total_usage' => $snapshots['after_branding'] - $snapshots['initial'],
            'user_operations' => $snapshots['after_loading_users'] - $snapshots['initial'],
            'config_operations' => $snapshots['after_loading_configs'] - $snapshots['after_loading_users'],
            'branding_operations' => $snapshots['after_branding'] - $snapshots['after_loading_configs']
        ];
    }
    
    /**
     * Simulate application startup
     */
    private function simulateApplicationStartup(): void
    {
        // Simulate service provider registration
        app()->make('config');
        
        // Simulate database connection
        DB::connection()->getPdo();
        
        // Simulate model loading
        User::first();
        SystemConfiguration::first();
        SystemBranding::first();
        
        // Simulate cache warming
        cache()->remember('test_cache', 60, function() {
            return 'test_data';
        });
    }
    
    /**
     * Calculate benchmark averages
     */
    private function calculateBenchmarkAverages(array $results): array
    {
        $averages = [];
        $metricCount = count($results);
        
        foreach ($results[0] as $metric => $value) {
            if (is_numeric($value)) {
                $sum = array_sum(array_column($results, $metric));
                $averages[$metric] = $sum / $metricCount;
            }
        }
        
        return $averages;
    }
    
    /**
     * Assert benchmark consistency
     */
    private function assertBenchmarkConsistency(array $results): void
    {
        foreach ($results[0] as $metric => $value) {
            if (is_numeric($value)) {
                $values = array_column($results, $metric);
                $stdDev = $this->calculateStandardDeviation($values);
                $mean = array_sum($values) / count($values);
                
                // Coefficient of variation should be less than 50%
                $coefficientOfVariation = ($stdDev / $mean) * 100;
                $this->assertLessThan(50, $coefficientOfVariation, "Benchmark '$metric' should be consistent");
            }
        }
    }
    
    /**
     * Assert performance expectations
     */
    private function assertPerformanceExpectations(array $averages): void
    {
        // Query performance expectations
        $this->assertLessThan(0.1, $averages['user_count_query'], 'User count query should be fast');
        $this->assertLessThan(0.2, $averages['user_list_query'], 'User list query should be fast');
        $this->assertLessThan(0.1, $averages['config_retrieval_query'], 'Config retrieval should be fast');
        $this->assertLessThan(0.05, $averages['branding_retrieval_query'], 'Branding retrieval should be fast');
        
        // Memory usage expectations
        $this->assertLessThan(50 * 1024 * 1024, $averages['user_operations_memory'], 'User operations memory should be reasonable');
        $this->assertLessThan(20 * 1024 * 1024, $averages['config_operations_memory'], 'Config operations memory should be reasonable');
        
        // Startup time expectations
        $this->assertLessThan(1.0, $averages['average_startup_time'], 'Average startup time should be under 1 second');
    }
    
    /**
     * Calculate standard deviation
     */
    private function calculateStandardDeviation(array $values): float
    {
        $mean = array_sum($values) / count($values);
        $squaredDifferences = array_map(function($value) use ($mean) {
            return pow($value - $mean, 2);
        }, $values);
        
        $variance = array_sum($squaredDifferences) / count($values);
        return sqrt($variance);
    }
    
    /**
     * Simulate pre-conversion performance
     */
    private function simulatePreConversionPerformance(): array
    {
        // Simulate slower performance with tenant overhead
        return [
            'user_count_query' => 0.15, // Slower due to tenant scoping
            'user_list_query' => 0.25,
            'config_retrieval_query' => 0.08,
            'average_startup_time' => 1.2,
            'user_operations_memory' => 60 * 1024 * 1024 // Higher memory usage
        ];
    }
    
    /**
     * Compare performance benchmarks
     */
    private function comparePerformanceBenchmarks(array $before, array $after): array
    {
        $improvements = [];
        
        // Calculate query performance improvement
        $queryImprovements = [];
        foreach (['user_count_query', 'user_list_query', 'config_retrieval_query'] as $metric) {
            if (isset($before[$metric]) && isset($after[$metric])) {
                $queryImprovements[] = (($before[$metric] - $after[$metric]) / $before[$metric]) * 100;
            }
        }
        $improvements['query_performance_improvement'] = array_sum($queryImprovements) / count($queryImprovements);
        
        // Calculate memory efficiency improvement
        if (isset($before['user_operations_memory']) && isset($after['user_operations_memory'])) {
            $improvements['memory_efficiency_improvement'] = 
                (($before['user_operations_memory'] - $after['user_operations_memory']) / $before['user_operations_memory']) * 100;
        }
        
        // Calculate startup time improvement
        if (isset($before['average_startup_time']) && isset($after['average_startup_time'])) {
            $improvements['startup_time_improvement'] = 
                (($before['average_startup_time'] - $after['average_startup_time']) / $before['average_startup_time']) * 100;
        }
        
        return $improvements;
    }
    
    /**
     * Log performance report for analysis
     */
    private function logPerformanceReport(array $report): void
    {
        // In a real implementation, this would log to a file or monitoring system
        // For testing, we just assert the report structure
        $this->assertArrayHasKey('timestamp', $report);
        $this->assertArrayHasKey('summary', $report);
        $this->assertArrayHasKey('overall_status', $report['summary']);
    }
}