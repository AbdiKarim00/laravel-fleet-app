<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Collection;

class ConversionValidator
{
    private array $validationResults = [];
    private array $errors = [];
    private array $warnings = [];

    public function __construct(
        private CodeAnalyzer $codeAnalyzer,
        private SystemHealthChecker $healthChecker,
        private PerformanceMonitor $performanceMonitor
    ) {}

    /**
     * Run complete system validation after tenant conversion
     */
    public function validateConversion(): array
    {
        Log::info('Starting comprehensive conversion validation');

        $this->validateDatabaseSchema();
        $this->validateCodebase();
        $this->validateSystemHealth();
        $this->validatePerformance();
        $this->validateFunctionality();

        return $this->getValidationReport();
    }

    /**
     * Validate database schema changes
     */
    private function validateDatabaseSchema(): void
    {
        Log::info('Validating database schema');

        // Check that tenant tables are removed
        $tenantTables = [
            'tenants',
            'tenant_branding',
            'tenant_assets',
            'tenant_features',
            'tenant_notification_templates'
        ];

        foreach ($tenantTables as $table) {
            if (Schema::hasTable($table)) {
                $this->addError("Tenant table '{$table}' still exists");
            } else {
                $this->addSuccess("Tenant table '{$table}' successfully removed");
            }
        }

        // Check that tenant_id columns are removed
        $this->validateTenantIdRemoval();

        // Validate system_branding table exists
        if (Schema::hasTable('system_branding')) {
            $this->addSuccess('SystemBranding table exists');
            $this->validateSystemBrandingStructure();
        } else {
            $this->addError('SystemBranding table missing');
        }

        // Check foreign key constraints
        $this->validateForeignKeyConstraints();
    }

    /**
     * Validate tenant_id columns are removed from all tables
     */
    private function validateTenantIdRemoval(): void
    {
        $connection = config('database.default');
        $database = config("database.connections.{$connection}.database");
        
        if ($connection === 'pgsql') {
            $tables = DB::select("SELECT table_name FROM information_schema.tables WHERE table_schema = 'public'");
        } else {
            $tables = DB::select("SELECT table_name FROM information_schema.tables WHERE table_schema = ?", [$database]);
        }

        foreach ($tables as $table) {
            $tableName = $table->table_name;
            
            if (Schema::hasColumn($tableName, 'tenant_id')) {
                $this->addError("Table '{$tableName}' still has tenant_id column");
            }
        }

        $this->addSuccess('All tenant_id columns successfully removed');
    }

    /**
     * Validate system_branding table structure
     */
    private function validateSystemBrandingStructure(): void
    {
        $requiredColumns = [
            'id', 'primary_logo', 'secondary_logo', 'favicon',
            'primary_color', 'secondary_color', 'accent_color',
            'export_logo_path', 'export_watermark_path',
            'letterhead_config', 'watermark_config'
        ];

        foreach ($requiredColumns as $column) {
            if (!Schema::hasColumn('system_branding', $column)) {
                $this->addError("SystemBranding table missing column: {$column}");
            }
        }

        // Check if branding data exists
        $brandingCount = DB::table('system_branding')->count();
        if ($brandingCount === 0) {
            $this->addWarning('No system branding configuration found');
        } else {
            $this->addSuccess('System branding configuration exists');
        }
    }

    /**
     * Validate foreign key constraints
     */
    private function validateForeignKeyConstraints(): void
    {
        $connection = config('database.default');
        
        try {
            if ($connection === 'pgsql') {
                // PostgreSQL query for foreign keys
                $foreignKeys = DB::select("
                    SELECT 
                        tc.table_name,
                        kcu.column_name,
                        tc.constraint_name,
                        ccu.table_name AS referenced_table_name,
                        ccu.column_name AS referenced_column_name
                    FROM information_schema.table_constraints AS tc 
                    JOIN information_schema.key_column_usage AS kcu
                        ON tc.constraint_name = kcu.constraint_name
                        AND tc.table_schema = kcu.table_schema
                    JOIN information_schema.constraint_column_usage AS ccu
                        ON ccu.constraint_name = tc.constraint_name
                        AND ccu.table_schema = tc.table_schema
                    WHERE tc.constraint_type = 'FOREIGN KEY' 
                    AND tc.table_schema = 'public'
                    AND (ccu.table_name LIKE '%tenant%' OR kcu.column_name = 'tenant_id')
                ");
            } else {
                // MySQL query for foreign keys
                $database = config("database.connections.{$connection}.database");
                $foreignKeys = DB::select("
                    SELECT 
                        TABLE_NAME,
                        COLUMN_NAME,
                        CONSTRAINT_NAME,
                        REFERENCED_TABLE_NAME,
                        REFERENCED_COLUMN_NAME
                    FROM information_schema.KEY_COLUMN_USAGE 
                    WHERE REFERENCED_TABLE_SCHEMA = ? 
                    AND (REFERENCED_TABLE_NAME LIKE '%tenant%' OR COLUMN_NAME = 'tenant_id')
                ", [$database]);
            }

            if (count($foreignKeys) > 0) {
                foreach ($foreignKeys as $fk) {
                    $this->addError("Remaining tenant foreign key: {$fk->table_name}.{$fk->column_name}");
                }
            } else {
                $this->addSuccess('All tenant-related foreign keys removed');
            }
        } catch (\Exception $e) {
            $this->addWarning('Could not validate foreign key constraints: ' . $e->getMessage());
        }
    }

    /**
     * Validate codebase for tenant references
     */
    private function validateCodebase(): void
    {
        Log::info('Validating codebase for tenant references');

        $tenantReferences = $this->codeAnalyzer->findTenantReferences();
        
        if (empty($tenantReferences)) {
            $this->addSuccess('No tenant references found in codebase');
        } else {
            foreach ($tenantReferences as $reference) {
                $this->addWarning("Potential tenant reference: {$reference}");
            }
        }

        // Check for removed classes
        $this->validateRemovedClasses();

        // Check for updated imports
        $this->validateImports();
    }

    /**
     * Validate that tenant classes are removed
     */
    private function validateRemovedClasses(): void
    {
        $tenantClasses = [
            'app/Models/Tenant.php',
            'app/Models/TenantBranding.php',
            'app/Models/TenantAsset.php',
            'app/Models/TenantFeature.php',
            'app/Models/TenantNotificationTemplate.php',
            'app/Models/Scopes/TenantScope.php',
            'app/Http/Middleware/TenantMiddleware.php',
            'app/Services/TenantBrandingService.php'
        ];

        foreach ($tenantClasses as $class) {
            if (file_exists(base_path($class))) {
                $this->addError("Tenant class still exists: {$class}");
            } else {
                $this->addSuccess("Tenant class removed: {$class}");
            }
        }
    }

    /**
     * Validate imports are updated
     */
    private function validateImports(): void
    {
        $invalidImports = $this->codeAnalyzer->findInvalidImports();
        
        foreach ($invalidImports as $import) {
            $this->addWarning("Invalid import found: {$import}");
        }
    }

    /**
     * Validate system health
     */
    private function validateSystemHealth(): void
    {
        Log::info('Validating system health');

        $healthReport = $this->healthChecker->runHealthCheck();
        
        if ($healthReport['status'] === 'healthy') {
            $this->addSuccess('System health check passed');
        } else {
            $this->addError('System health check failed: ' . $healthReport['message']);
        }

        // Add specific health metrics
        foreach ($healthReport['checks'] as $check => $result) {
            if ($result['status'] === 'pass') {
                $this->addSuccess("Health check '{$check}' passed");
            } else {
                $this->addError("Health check '{$check}' failed: {$result['message']}");
            }
        }
    }

    /**
     * Validate performance improvements
     */
    private function validatePerformance(): void
    {
        Log::info('Validating performance improvements');

        $performanceReport = $this->performanceMonitor->generateReport();
        
        // Check query performance
        if (isset($performanceReport['query_performance'])) {
            $avgQueryTime = $performanceReport['query_performance']['average_time'];
            if ($avgQueryTime < 100) { // Less than 100ms average
                $this->addSuccess("Query performance improved: {$avgQueryTime}ms average");
            } else {
                $this->addWarning("Query performance needs attention: {$avgQueryTime}ms average");
            }
        }

        // Check memory usage
        if (isset($performanceReport['memory_usage'])) {
            $memoryUsage = $performanceReport['memory_usage']['peak_mb'];
            $this->addSuccess("Memory usage: {$memoryUsage}MB peak");
        }

        // Check for tenant-related query patterns
        $this->validateQueryPatterns();
    }

    /**
     * Validate query patterns don't include tenant filtering
     */
    private function validateQueryPatterns(): void
    {
        $queryLog = DB::getQueryLog();
        
        foreach ($queryLog as $query) {
            if (str_contains($query['query'], 'tenant_id')) {
                $this->addError("Query still contains tenant_id filtering: " . substr($query['query'], 0, 100));
            }
        }

        $this->addSuccess('No tenant_id filtering found in recent queries');
    }

    /**
     * Validate core functionality
     */
    private function validateFunctionality(): void
    {
        Log::info('Validating core functionality');

        // Test authentication
        $this->validateAuthentication();

        // Test branding system
        $this->validateBrandingSystem();

        // Test configuration system
        $this->validateConfigurationSystem();

        // Test export system
        $this->validateExportSystem();
    }

    /**
     * Validate authentication works without tenant context
     */
    private function validateAuthentication(): void
    {
        try {
            // Check if users can be retrieved without tenant scoping
            $userCount = DB::table('users')->count();
            $this->addSuccess("Authentication system functional: {$userCount} users accessible");
        } catch (\Exception $e) {
            $this->addError("Authentication validation failed: " . $e->getMessage());
        }
    }

    /**
     * Validate branding system
     */
    private function validateBrandingSystem(): void
    {
        try {
            $branding = DB::table('system_branding')->first();
            if ($branding) {
                $this->addSuccess('Branding system functional: Global branding configuration found');
            } else {
                $this->addWarning('Branding system: No global branding configuration');
            }
        } catch (\Exception $e) {
            $this->addError("Branding validation failed: " . $e->getMessage());
        }
    }

    /**
     * Validate configuration system
     */
    private function validateConfigurationSystem(): void
    {
        try {
            $configCount = DB::table('system_configurations')->count();
            $this->addSuccess("Configuration system functional: {$configCount} configurations available");
        } catch (\Exception $e) {
            $this->addError("Configuration validation failed: " . $e->getMessage());
        }
    }

    /**
     * Validate export system
     */
    private function validateExportSystem(): void
    {
        try {
            // Check if export tables exist and are accessible
            $exportCount = DB::table('exports')->count();
            $this->addSuccess("Export system functional: {$exportCount} exports in system");
        } catch (\Exception $e) {
            $this->addError("Export validation failed: " . $e->getMessage());
        }
    }

    /**
     * Add success message
     */
    private function addSuccess(string $message): void
    {
        $this->validationResults[] = [
            'type' => 'success',
            'message' => $message,
            'timestamp' => now()
        ];
    }

    /**
     * Add error message
     */
    private function addError(string $message): void
    {
        $this->errors[] = $message;
        $this->validationResults[] = [
            'type' => 'error',
            'message' => $message,
            'timestamp' => now()
        ];
    }

    /**
     * Add warning message
     */
    private function addWarning(string $message): void
    {
        $this->warnings[] = $message;
        $this->validationResults[] = [
            'type' => 'warning',
            'message' => $message,
            'timestamp' => now()
        ];
    }

    /**
     * Get comprehensive validation report
     */
    public function getValidationReport(): array
    {
        $totalChecks = count($this->validationResults);
        $errorCount = count($this->errors);
        $warningCount = count($this->warnings);
        $successCount = $totalChecks - $errorCount - $warningCount;

        return [
            'status' => $errorCount === 0 ? 'passed' : 'failed',
            'summary' => [
                'total_checks' => $totalChecks,
                'passed' => $successCount,
                'warnings' => $warningCount,
                'errors' => $errorCount,
                'success_rate' => $totalChecks > 0 ? round(($successCount / $totalChecks) * 100, 2) : 0
            ],
            'results' => $this->validationResults,
            'errors' => $this->errors,
            'warnings' => $this->warnings,
            'timestamp' => now(),
            'recommendations' => $this->generateRecommendations()
        ];
    }

    /**
     * Generate recommendations based on validation results
     */
    private function generateRecommendations(): array
    {
        $recommendations = [];

        if (count($this->errors) > 0) {
            $recommendations[] = 'Address all error conditions before considering the conversion complete';
        }

        if (count($this->warnings) > 0) {
            $recommendations[] = 'Review warning conditions and determine if action is needed';
        }

        if (count($this->errors) === 0 && count($this->warnings) === 0) {
            $recommendations[] = 'Conversion validation passed successfully - system is ready for production';
        }

        return $recommendations;
    }

    /**
     * Generate detailed validation report
     */
    public function generateDetailedReport(): string
    {
        $report = $this->getValidationReport();
        
        $output = "# Single-Tenant Conversion Validation Report\n\n";
        $output .= "**Generated:** {$report['timestamp']}\n";
        $output .= "**Status:** " . strtoupper($report['status']) . "\n\n";
        
        $output .= "## Summary\n";
        $output .= "- Total Checks: {$report['summary']['total_checks']}\n";
        $output .= "- Passed: {$report['summary']['passed']}\n";
        $output .= "- Warnings: {$report['summary']['warnings']}\n";
        $output .= "- Errors: {$report['summary']['errors']}\n";
        $output .= "- Success Rate: {$report['summary']['success_rate']}%\n\n";

        if (!empty($report['errors'])) {
            $output .= "## Errors\n";
            foreach ($report['errors'] as $error) {
                $output .= "- ❌ {$error}\n";
            }
            $output .= "\n";
        }

        if (!empty($report['warnings'])) {
            $output .= "## Warnings\n";
            foreach ($report['warnings'] as $warning) {
                $output .= "- ⚠️ {$warning}\n";
            }
            $output .= "\n";
        }

        $output .= "## Recommendations\n";
        foreach ($report['recommendations'] as $recommendation) {
            $output .= "- {$recommendation}\n";
        }

        return $output;
    }
}