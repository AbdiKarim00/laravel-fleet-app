<?php

namespace App\Services;

use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\File;

class TestSuiteRunner
{
    private array $testResults = [];
    private array $failedTests = [];
    private array $testSuites = [
        'unit' => 'tests/Unit',
        'feature' => 'tests/Feature',
        'migration' => 'tests/Feature/Migration',
        'performance' => 'tests/Feature/Performance',
        'system' => 'tests/Feature/System'
    ];

    /**
     * Run complete test suite with automated reporting
     */
    public function runCompleteTestSuite(): array
    {
        Log::info('Starting complete test suite execution');

        $startTime = microtime(true);
        
        // Run PHPUnit tests
        $this->runPhpUnitTests();
        
        // Run JavaScript tests if they exist
        $this->runJavaScriptTests();
        
        // Run specific conversion validation tests
        $this->runConversionTests();

        $endTime = microtime(true);
        $totalTime = round($endTime - $startTime, 2);

        $report = $this->generateTestReport($totalTime);
        $this->saveTestReport($report);

        return $report;
    }

    /**
     * Run PHPUnit tests
     */
    private function runPhpUnitTests(): void
    {
        Log::info('Running PHPUnit tests');

        foreach ($this->testSuites as $suite => $path) {
            if (!is_dir(base_path($path))) {
                continue;
            }

            $result = Process::run("php artisan test {$path} --json");
            
            $this->testResults[$suite] = [
                'exit_code' => $result->exitCode(),
                'output' => $result->output(),
                'error' => $result->errorOutput(),
                'success' => $result->successful()
            ];

            if (!$result->successful()) {
                $this->failedTests[$suite] = $result->errorOutput();
            }
        }
    }

    /**
     * Run JavaScript tests
     */
    private function runJavaScriptTests(): void
    {
        if (!file_exists(base_path('package.json'))) {
            return;
        }

        Log::info('Running JavaScript tests');

        $result = Process::run('npm test -- --run');
        
        $this->testResults['javascript'] = [
            'exit_code' => $result->exitCode(),
            'output' => $result->output(),
            'error' => $result->errorOutput(),
            'success' => $result->successful()
        ];

        if (!$result->successful()) {
            $this->failedTests['javascript'] = $result->errorOutput();
        }
    }

    /**
     * Run conversion-specific tests
     */
    private function runConversionTests(): void
    {
        Log::info('Running conversion-specific tests');

        // Test database schema
        $this->testDatabaseSchema();
        
        // Test authentication without tenant
        $this->testAuthenticationSystem();
        
        // Test branding system
        $this->testBrandingSystem();
        
        // Test configuration system
        $this->testConfigurationSystem();
    }

    /**
     * Test database schema
     */
    private function testDatabaseSchema(): void
    {
        try {
            $result = Process::run('php artisan test tests/Feature/Migration/TenantConversionMigrationTest.php');
            
            $this->testResults['database_schema'] = [
                'exit_code' => $result->exitCode(),
                'output' => $result->output(),
                'error' => $result->errorOutput(),
                'success' => $result->successful()
            ];

            if (!$result->successful()) {
                $this->failedTests['database_schema'] = $result->errorOutput();
            }
        } catch (\Exception $e) {
            $this->testResults['database_schema'] = [
                'exit_code' => 1,
                'output' => '',
                'error' => $e->getMessage(),
                'success' => false
            ];
            $this->failedTests['database_schema'] = $e->getMessage();
        }
    }

    /**
     * Test authentication system
     */
    private function testAuthenticationSystem(): void
    {
        try {
            $result = Process::run('php artisan test tests/Feature/System/SystemFunctionalityTest.php --filter=testAuthenticationWithoutTenant');
            
            $this->testResults['authentication'] = [
                'exit_code' => $result->exitCode(),
                'output' => $result->output(),
                'error' => $result->errorOutput(),
                'success' => $result->successful()
            ];

            if (!$result->successful()) {
                $this->failedTests['authentication'] = $result->errorOutput();
            }
        } catch (\Exception $e) {
            $this->testResults['authentication'] = [
                'exit_code' => 1,
                'output' => '',
                'error' => $e->getMessage(),
                'success' => false
            ];
            $this->failedTests['authentication'] = $e->getMessage();
        }
    }

    /**
     * Test branding system
     */
    private function testBrandingSystem(): void
    {
        try {
            $result = Process::run('php artisan test tests/Unit/Services/SystemBrandingServiceTest.php');
            
            $this->testResults['branding'] = [
                'exit_code' => $result->exitCode(),
                'output' => $result->output(),
                'error' => $result->errorOutput(),
                'success' => $result->successful()
            ];

            if (!$result->successful()) {
                $this->failedTests['branding'] = $result->errorOutput();
            }
        } catch (\Exception $e) {
            $this->testResults['branding'] = [
                'exit_code' => 1,
                'output' => '',
                'error' => $e->getMessage(),
                'success' => false
            ];
            $this->failedTests['branding'] = $e->getMessage();
        }
    }

    /**
     * Test configuration system
     */
    private function testConfigurationSystem(): void
    {
        try {
            $result = Process::run('php artisan test tests/Unit/SystemConfigurationGlobalTest.php');
            
            $this->testResults['configuration'] = [
                'exit_code' => $result->exitCode(),
                'output' => $result->output(),
                'error' => $result->errorOutput(),
                'success' => $result->successful()
            ];

            if (!$result->successful()) {
                $this->failedTests['configuration'] = $result->errorOutput();
            }
        } catch (\Exception $e) {
            $this->testResults['configuration'] = [
                'exit_code' => 1,
                'output' => '',
                'error' => $e->getMessage(),
                'success' => false
            ];
            $this->failedTests['configuration'] = $e->getMessage();
        }
    }

    /**
     * Generate comprehensive test report
     */
    private function generateTestReport(float $totalTime): array
    {
        $totalTests = 0;
        $passedTests = 0;
        $failedTestCount = count($this->failedTests);

        foreach ($this->testResults as $suite => $result) {
            if ($result['success']) {
                $passedTests++;
            }
            $totalTests++;
        }

        $successRate = $totalTests > 0 ? round(($passedTests / $totalTests) * 100, 2) : 0;

        return [
            'summary' => [
                'total_suites' => $totalTests,
                'passed_suites' => $passedTests,
                'failed_suites' => $failedTestCount,
                'success_rate' => $successRate,
                'execution_time' => $totalTime
            ],
            'results' => $this->testResults,
            'failed_tests' => $this->failedTests,
            'recommendations' => $this->generateTestRecommendations(),
            'timestamp' => now(),
            'status' => $failedTestCount === 0 ? 'passed' : 'failed'
        ];
    }

    /**
     * Generate test recommendations
     */
    private function generateTestRecommendations(): array
    {
        $recommendations = [];

        if (count($this->failedTests) > 0) {
            $recommendations[] = 'Address all failing tests before proceeding with deployment';
            $recommendations[] = 'Review test failures for potential conversion issues';
        }

        if (count($this->failedTests) === 0) {
            $recommendations[] = 'All tests passed - system is ready for production';
            $recommendations[] = 'Consider adding additional integration tests for edge cases';
        }

        // Check for specific test patterns
        foreach ($this->testResults as $suite => $result) {
            if (!$result['success'] && str_contains($result['error'], 'tenant')) {
                $recommendations[] = "Review {$suite} tests for remaining tenant dependencies";
            }
        }

        return $recommendations;
    }

    /**
     * Save test report to file
     */
    private function saveTestReport(array $report): void
    {
        $reportPath = storage_path('logs/test-report-' . date('Y-m-d-H-i-s') . '.json');
        File::put($reportPath, json_encode($report, JSON_PRETTY_PRINT));
        
        Log::info("Test report saved to: {$reportPath}");
    }

    /**
     * Generate HTML test report
     */
    public function generateHtmlReport(array $report): string
    {
        $html = '<!DOCTYPE html>
<html>
<head>
    <title>Test Suite Report</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .header { background: #f8f9fa; padding: 20px; border-radius: 5px; }
        .summary { display: flex; gap: 20px; margin: 20px 0; }
        .metric { background: #e9ecef; padding: 15px; border-radius: 5px; text-align: center; }
        .success { color: #28a745; }
        .error { color: #dc3545; }
        .warning { color: #ffc107; }
        .test-result { margin: 10px 0; padding: 10px; border-left: 4px solid #ccc; }
        .test-result.passed { border-left-color: #28a745; }
        .test-result.failed { border-left-color: #dc3545; }
        pre { background: #f8f9fa; padding: 10px; border-radius: 3px; overflow-x: auto; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Single-Tenant Conversion Test Report</h1>
        <p><strong>Generated:</strong> ' . $report['timestamp'] . '</p>
        <p><strong>Status:</strong> <span class="' . ($report['status'] === 'passed' ? 'success' : 'error') . '">' . strtoupper($report['status']) . '</span></p>
    </div>

    <div class="summary">
        <div class="metric">
            <h3>' . $report['summary']['total_suites'] . '</h3>
            <p>Total Suites</p>
        </div>
        <div class="metric">
            <h3 class="success">' . $report['summary']['passed_suites'] . '</h3>
            <p>Passed</p>
        </div>
        <div class="metric">
            <h3 class="error">' . $report['summary']['failed_suites'] . '</h3>
            <p>Failed</p>
        </div>
        <div class="metric">
            <h3>' . $report['summary']['success_rate'] . '%</h3>
            <p>Success Rate</p>
        </div>
        <div class="metric">
            <h3>' . $report['summary']['execution_time'] . 's</h3>
            <p>Execution Time</p>
        </div>
    </div>

    <h2>Test Results</h2>';

        foreach ($report['results'] as $suite => $result) {
            $status = $result['success'] ? 'passed' : 'failed';
            $html .= '<div class="test-result ' . $status . '">
                <h3>' . ucfirst($suite) . ' Tests</h3>
                <p><strong>Status:</strong> <span class="' . ($result['success'] ? 'success' : 'error') . '">' . strtoupper($status) . '</span></p>';
            
            if (!$result['success'] && !empty($result['error'])) {
                $html .= '<pre>' . htmlspecialchars($result['error']) . '</pre>';
            }
            
            $html .= '</div>';
        }

        if (!empty($report['recommendations'])) {
            $html .= '<h2>Recommendations</h2><ul>';
            foreach ($report['recommendations'] as $recommendation) {
                $html .= '<li>' . htmlspecialchars($recommendation) . '</li>';
            }
            $html .= '</ul>';
        }

        $html .= '</body></html>';

        return $html;
    }
}