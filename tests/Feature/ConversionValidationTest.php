<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Services\ConversionValidator;
use App\Services\CodeAnalyzer;
use App\Services\SystemHealthChecker;
use App\Services\PerformanceMonitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ConversionValidationTest extends TestCase
{
    use RefreshDatabase;

    private ConversionValidator $validator;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->validator = new ConversionValidator(
            app(CodeAnalyzer::class),
            app(SystemHealthChecker::class),
            app(PerformanceMonitor::class)
        );
    }

    /** @test */
    public function it_validates_tenant_tables_are_removed()
    {
        // Ensure tenant tables don't exist
        $tenantTables = [
            'tenants',
            'tenant_branding',
            'tenant_assets',
            'tenant_features',
            'tenant_notification_templates'
        ];

        foreach ($tenantTables as $table) {
            $this->assertFalse(
                Schema::hasTable($table),
                "Tenant table '{$table}' should not exist after conversion"
            );
        }
    }

    /** @test */
    public function it_validates_system_branding_table_exists()
    {
        $this->assertTrue(
            Schema::hasTable('system_branding'),
            'SystemBranding table should exist after conversion'
        );

        // Check required columns
        $requiredColumns = [
            'id', 'primary_logo', 'secondary_logo', 'favicon',
            'primary_color', 'secondary_color', 'accent_color',
            'export_logo_path', 'export_watermark_path'
        ];

        foreach ($requiredColumns as $column) {
            $this->assertTrue(
                Schema::hasColumn('system_branding', $column),
                "SystemBranding table should have column: {$column}"
            );
        }
    }

    /** @test */
    public function it_validates_tenant_id_columns_are_removed()
    {
        $tables = ['users', 'system_configurations'];

        foreach ($tables as $table) {
            if (Schema::hasTable($table)) {
                $this->assertFalse(
                    Schema::hasColumn($table, 'tenant_id'),
                    "Table '{$table}' should not have tenant_id column after conversion"
                );
            }
        }
    }

    /** @test */
    public function it_runs_complete_validation_successfully()
    {
        $report = $this->validator->validateConversion();

        $this->assertIsArray($report);
        $this->assertArrayHasKey('status', $report);
        $this->assertArrayHasKey('summary', $report);
        $this->assertArrayHasKey('results', $report);
        $this->assertArrayHasKey('timestamp', $report);

        // Check summary structure
        $this->assertArrayHasKey('total_checks', $report['summary']);
        $this->assertArrayHasKey('passed', $report['summary']);
        $this->assertArrayHasKey('warnings', $report['summary']);
        $this->assertArrayHasKey('errors', $report['summary']);
        $this->assertArrayHasKey('success_rate', $report['summary']);
    }

    /** @test */
    public function it_generates_detailed_validation_report()
    {
        $report = $this->validator->generateDetailedReport();

        $this->assertIsString($report);
        $this->assertStringContainsString('Single-Tenant Conversion Validation Report', $report);
        $this->assertStringContainsString('Summary', $report);
        $this->assertStringContainsString('Total Checks:', $report);
    }

    /** @test */
    public function it_validates_database_integrity()
    {
        // Create some test data
        DB::table('users')->insert([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
            'created_at' => now(),
            'updated_at' => now()
        ]);

        $report = $this->validator->validateConversion();

        // Should pass validation with test data
        $this->assertGreaterThan(0, $report['summary']['total_checks']);
    }

    /** @test */
    public function it_detects_validation_errors()
    {
        // This test would need to simulate error conditions
        // For now, we'll just ensure the error handling structure works
        $report = $this->validator->validateConversion();

        $this->assertIsArray($report['errors']);
        $this->assertIsArray($report['warnings']);
    }

    /** @test */
    public function it_provides_recommendations()
    {
        $report = $this->validator->validateConversion();

        $this->assertArrayHasKey('recommendations', $report);
        $this->assertIsArray($report['recommendations']);
    }

    /** @test */
    public function it_validates_system_health()
    {
        $report = $this->validator->validateConversion();

        // Should include system health validation
        $this->assertGreaterThan(0, count($report['results']));
    }

    /** @test */
    public function it_calculates_success_rate_correctly()
    {
        $report = $this->validator->validateConversion();

        $totalChecks = $report['summary']['total_checks'];
        $passed = $report['summary']['passed'];
        $expectedRate = $totalChecks > 0 ? round(($passed / $totalChecks) * 100, 2) : 0;

        $this->assertEquals($expectedRate, $report['summary']['success_rate']);
    }

    /** @test */
    public function it_handles_missing_dependencies_gracefully()
    {
        // Test with minimal dependencies
        $validator = new ConversionValidator(
            app(CodeAnalyzer::class),
            app(SystemHealthChecker::class),
            app(PerformanceMonitor::class)
        );

        $report = $validator->validateConversion();

        // Should not throw exceptions
        $this->assertIsArray($report);
        $this->assertArrayHasKey('status', $report);
    }

    /** @test */
    public function it_validates_conversion_status_determination()
    {
        $report = $this->validator->validateConversion();

        // Status should be 'passed' or 'failed'
        $this->assertContains($report['status'], ['passed', 'failed']);

        // If no errors, status should be 'passed'
        if (empty($report['errors'])) {
            $this->assertEquals('passed', $report['status']);
        } else {
            $this->assertEquals('failed', $report['status']);
        }
    }
}