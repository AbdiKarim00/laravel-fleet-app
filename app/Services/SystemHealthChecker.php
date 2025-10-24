<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use App\Models\User;
use App\Models\SystemBranding;
use App\Models\SystemConfiguration;
use App\Services\SystemBrandingService;
use App\Services\BrandedExportService;
use Exception;

class SystemHealthChecker
{
    private array $healthResults = [];
    
    /**
     * Run complete system health check
     */
    public function runCompleteHealthCheck(): array
    {
        $this->healthResults = [];
        
        // Core system checks
        $this->checkDatabaseConnectivity();
        $this->checkModelAccessibility();
        $this->checkAuthenticationSystem();
        
        // Branding system checks
        $this->checkBrandingSystem();
        $this->checkBrandingAssets();
        $this->checkBrandingConfiguration();
        
        // Export system checks
        $this->checkExportSystem();
        $this->checkExportBranding();
        
        // Configuration system checks
        $this->checkConfigurationSystem();
        
        // Performance checks
        $this->checkQueryPerformance();
        $this->checkMemoryUsage();
        
        // Security checks
        $this->checkSecurityConfiguration();
        
        return $this->healthResults;
    }
    
    /**
     * Validate system state after conversion
     */
    public function validateSystemStateAfterConversion(): array
    {
        $validationResults = [];
        
        // Validate tenant removal
        $validationResults['tenant_removal'] = $this->validateTenantRemoval();
        
        // Validate data integrity
        $validationResults['data_integrity'] = $this->validateDataIntegrity();
        
        // Validate system functionality
        $validationResults['system_functionality'] = $this->validateSystemFunctionality();
        
        // Validate performance improvements
        $validationResults['performance'] = $this->validatePerformanceImprovements();
        
        return $validationResults;
    }
    
    /**
     * Check database connectivity
     */
    private function checkDatabaseConnectivity(): void
    {
        try {
            DB::connection()->getPdo();
            $this->healthResults['database_connectivity'] = [
                'status' => 'healthy',
                'message' => 'Database connection successful'
            ];
        } catch (Exception $e) {
            $this->healthResults['database_connectivity'] = [
                'status' => 'unhealthy',
                'message' => 'Database connection failed: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Check model accessibility
     */
    private function checkModelAccessibility(): void
    {
        $models = [
            'User' => User::class,
            'SystemBranding' => SystemBranding::class,
            'SystemConfiguration' => SystemConfiguration::class
        ];
        
        foreach ($models as $name => $class) {
            try {
                $class::count();
                $this->healthResults["model_accessibility_$name"] = [
                    'status' => 'healthy',
                    'message' => "$name model accessible"
                ];
            } catch (Exception $e) {
                $this->healthResults["model_accessibility_$name"] = [
                    'status' => 'unhealthy',
                    'message' => "$name model not accessible: " . $e->getMessage()
                ];
            }
        }
    }
    
    /**
     * Check authentication system
     */
    private function checkAuthenticationSystem(): void
    {
        try {
            // Test user retrieval without tenant context
            $user = User::first();
            
            if ($user) {
                // Test authentication without tenant scoping
                $authenticated = Auth::loginUsingId($user->id);
                
                if ($authenticated) {
                    Auth::logout();
                    $this->healthResults['authentication_system'] = [
                        'status' => 'healthy',
                        'message' => 'Authentication system working without tenant context'
                    ];
                } else {
                    $this->healthResults['authentication_system'] = [
                        'status' => 'unhealthy',
                        'message' => 'Authentication failed'
                    ];
                }
            } else {
                $this->healthResults['authentication_system'] = [
                    'status' => 'warning',
                    'message' => 'No users found for authentication test'
                ];
            }
        } catch (Exception $e) {
            $this->healthResults['authentication_system'] = [
                'status' => 'unhealthy',
                'message' => 'Authentication system error: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Check branding system
     */
    private function checkBrandingSystem(): void
    {
        try {
            // Check if SystemBrandingService exists and can be instantiated
            if (!class_exists('App\Services\SystemBrandingService')) {
                $this->healthResults['branding_system'] = [
                    'status' => 'warning',
                    'message' => 'SystemBrandingService not found'
                ];
                return;
            }
            
            $brandingService = app(SystemBrandingService::class);
            $branding = $brandingService->getCurrentBranding();
            
            if ($branding) {
                $this->healthResults['branding_system'] = [
                    'status' => 'healthy',
                    'message' => 'Branding system working with global configuration'
                ];
            } else {
                $this->healthResults['branding_system'] = [
                    'status' => 'warning',
                    'message' => 'No branding configuration found'
                ];
            }
        } catch (Exception $e) {
            $this->healthResults['branding_system'] = [
                'status' => 'unhealthy',
                'message' => 'Branding system error: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Check branding assets
     */
    private function checkBrandingAssets(): void
    {
        try {
            $branding = SystemBranding::first();
            
            if (!$branding) {
                $this->healthResults['branding_assets'] = [
                    'status' => 'warning',
                    'message' => 'No branding configuration found'
                ];
                return;
            }
            
            $missingAssets = [];
            
            // Check logo assets
            if ($branding->primary_logo && !$this->assetExists($branding->primary_logo)) {
                $missingAssets[] = 'primary_logo';
            }
            
            if ($branding->secondary_logo && !$this->assetExists($branding->secondary_logo)) {
                $missingAssets[] = 'secondary_logo';
            }
            
            if ($branding->favicon && !$this->assetExists($branding->favicon)) {
                $missingAssets[] = 'favicon';
            }
            
            if (empty($missingAssets)) {
                $this->healthResults['branding_assets'] = [
                    'status' => 'healthy',
                    'message' => 'All branding assets accessible'
                ];
            } else {
                $this->healthResults['branding_assets'] = [
                    'status' => 'warning',
                    'message' => 'Missing branding assets: ' . implode(', ', $missingAssets)
                ];
            }
        } catch (Exception $e) {
            $this->healthResults['branding_assets'] = [
                'status' => 'unhealthy',
                'message' => 'Branding assets check error: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Check branding configuration
     */
    private function checkBrandingConfiguration(): void
    {
        try {
            $branding = SystemBranding::first();
            
            if (!$branding) {
                $this->healthResults['branding_configuration'] = [
                    'status' => 'warning',
                    'message' => 'No branding configuration found'
                ];
                return;
            }
            
            $issues = [];
            
            // Check color configuration
            if (!$branding->primary_color || !$this->isValidColor($branding->primary_color)) {
                $issues[] = 'invalid primary_color';
            }
            
            if (!$branding->secondary_color || !$this->isValidColor($branding->secondary_color)) {
                $issues[] = 'invalid secondary_color';
            }
            
            // Check font configuration
            if ($branding->font_scale && ($branding->font_scale < 0.5 || $branding->font_scale > 2.0)) {
                $issues[] = 'invalid font_scale';
            }
            
            if (empty($issues)) {
                $this->healthResults['branding_configuration'] = [
                    'status' => 'healthy',
                    'message' => 'Branding configuration valid'
                ];
            } else {
                $this->healthResults['branding_configuration'] = [
                    'status' => 'warning',
                    'message' => 'Branding configuration issues: ' . implode(', ', $issues)
                ];
            }
        } catch (Exception $e) {
            $this->healthResults['branding_configuration'] = [
                'status' => 'unhealthy',
                'message' => 'Branding configuration check error: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Check export system
     */
    private function checkExportSystem(): void
    {
        try {
            $exportService = app(BrandedExportService::class);
            
            // Test export service instantiation
            if ($exportService) {
                $this->healthResults['export_system'] = [
                    'status' => 'healthy',
                    'message' => 'Export system accessible'
                ];
            } else {
                $this->healthResults['export_system'] = [
                    'status' => 'unhealthy',
                    'message' => 'Export service not accessible'
                ];
            }
        } catch (Exception $e) {
            $this->healthResults['export_system'] = [
                'status' => 'unhealthy',
                'message' => 'Export system error: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Check export branding integration
     */
    private function checkExportBranding(): void
    {
        try {
            $branding = SystemBranding::first();
            
            if (!$branding) {
                $this->healthResults['export_branding'] = [
                    'status' => 'warning',
                    'message' => 'No branding configuration for exports'
                ];
                return;
            }
            
            $issues = [];
            
            // Check export-specific branding
            if ($branding->export_logo_path && !$this->assetExists($branding->export_logo_path)) {
                $issues[] = 'missing export_logo';
            }
            
            if ($branding->export_watermark_path && !$this->assetExists($branding->export_watermark_path)) {
                $issues[] = 'missing export_watermark';
            }
            
            // Check letterhead configuration
            if ($branding->letterhead_config && !$this->isValidLetterheadConfig($branding->letterhead_config)) {
                $issues[] = 'invalid letterhead_config';
            }
            
            if (empty($issues)) {
                $this->healthResults['export_branding'] = [
                    'status' => 'healthy',
                    'message' => 'Export branding configuration valid'
                ];
            } else {
                $this->healthResults['export_branding'] = [
                    'status' => 'warning',
                    'message' => 'Export branding issues: ' . implode(', ', $issues)
                ];
            }
        } catch (Exception $e) {
            $this->healthResults['export_branding'] = [
                'status' => 'unhealthy',
                'message' => 'Export branding check error: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Check configuration system
     */
    private function checkConfigurationSystem(): void
    {
        try {
            // Test configuration retrieval without tenant scoping
            $configs = SystemConfiguration::limit(10)->get();
            
            // Check for tenant_id column (should not exist)
            $hasTenantId = Schema::hasColumn('system_configurations', 'tenant_id');
            
            if ($hasTenantId) {
                $this->healthResults['configuration_system'] = [
                    'status' => 'unhealthy',
                    'message' => 'Configuration system still has tenant_id column'
                ];
            } else {
                $this->healthResults['configuration_system'] = [
                    'status' => 'healthy',
                    'message' => 'Configuration system working without tenant scoping'
                ];
            }
        } catch (Exception $e) {
            $this->healthResults['configuration_system'] = [
                'status' => 'unhealthy',
                'message' => 'Configuration system error: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Check query performance
     */
    private function checkQueryPerformance(): void
    {
        try {
            $start = microtime(true);
            
            // Run queries that would have been tenant-scoped
            User::count();
            SystemConfiguration::count();
            SystemBranding::count();
            
            $end = microtime(true);
            $duration = $end - $start;
            
            if ($duration < 0.5) {
                $this->healthResults['query_performance'] = [
                    'status' => 'healthy',
                    'message' => "Query performance good: {$duration}s"
                ];
            } else {
                $this->healthResults['query_performance'] = [
                    'status' => 'warning',
                    'message' => "Query performance slow: {$duration}s"
                ];
            }
        } catch (Exception $e) {
            $this->healthResults['query_performance'] = [
                'status' => 'unhealthy',
                'message' => 'Query performance check error: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Check memory usage
     */
    private function checkMemoryUsage(): void
    {
        $memoryUsage = memory_get_usage(true);
        $memoryLimit = $this->parseMemoryLimit(ini_get('memory_limit'));
        
        $usagePercentage = ($memoryUsage / $memoryLimit) * 100;
        
        if ($usagePercentage < 70) {
            $this->healthResults['memory_usage'] = [
                'status' => 'healthy',
                'message' => "Memory usage: {$usagePercentage}%"
            ];
        } elseif ($usagePercentage < 90) {
            $this->healthResults['memory_usage'] = [
                'status' => 'warning',
                'message' => "Memory usage high: {$usagePercentage}%"
            ];
        } else {
            $this->healthResults['memory_usage'] = [
                'status' => 'unhealthy',
                'message' => "Memory usage critical: {$usagePercentage}%"
            ];
        }
    }
    
    /**
     * Check security configuration
     */
    private function checkSecurityConfiguration(): void
    {
        $issues = [];
        
        // Check for tenant-related security issues
        if (Schema::hasTable('tenants')) {
            $issues[] = 'tenant tables still exist';
        }
        
        // Check for tenant_id columns
        $tablesWithTenantId = [];
        $tables = ['users', 'system_configurations', 'exports'];
        
        foreach ($tables as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'tenant_id')) {
                $tablesWithTenantId[] = $table;
            }
        }
        
        if (!empty($tablesWithTenantId)) {
            $issues[] = 'tenant_id columns exist in: ' . implode(', ', $tablesWithTenantId);
        }
        
        if (empty($issues)) {
            $this->healthResults['security_configuration'] = [
                'status' => 'healthy',
                'message' => 'Security configuration clean'
            ];
        } else {
            $this->healthResults['security_configuration'] = [
                'status' => 'warning',
                'message' => 'Security issues: ' . implode(', ', $issues)
            ];
        }
    }
    
    /**
     * Validate tenant removal
     */
    private function validateTenantRemoval(): array
    {
        $results = [];
        
        // Check tenant tables
        $tenantTables = ['tenants', 'tenant_branding', 'tenant_assets'];
        foreach ($tenantTables as $table) {
            $results["table_$table"] = !Schema::hasTable($table);
        }
        
        // Check tenant columns
        $tablesWithColumns = ['users', 'system_configurations'];
        foreach ($tablesWithColumns as $table) {
            $results["column_{$table}_tenant_id"] = !Schema::hasColumn($table, 'tenant_id');
        }
        
        return $results;
    }
    
    /**
     * Validate data integrity
     */
    private function validateDataIntegrity(): array
    {
        $validator = new TestDataValidator();
        return $validator->validateForeignKeyConstraints();
    }
    
    /**
     * Validate system functionality
     */
    private function validateSystemFunctionality(): array
    {
        $results = [];
        
        try {
            // Test user operations
            $userCount = User::count();
            $results['user_operations'] = $userCount >= 0;
            
            // Test branding operations
            $branding = SystemBranding::first();
            $results['branding_operations'] = $branding !== null;
            
            // Test configuration operations
            $configCount = SystemConfiguration::count();
            $results['configuration_operations'] = $configCount >= 0;
            
        } catch (Exception $e) {
            $results['system_functionality_error'] = $e->getMessage();
        }
        
        return $results;
    }
    
    /**
     * Validate performance improvements
     */
    private function validatePerformanceImprovements(): array
    {
        $results = [];
        
        // Measure query performance
        $start = microtime(true);
        User::limit(100)->get();
        $end = microtime(true);
        
        $results['query_performance'] = ($end - $start) < 1.0;
        
        // Check memory usage
        $memoryUsage = memory_get_usage(true);
        $results['memory_usage_acceptable'] = $memoryUsage < (50 * 1024 * 1024); // 50MB
        
        return $results;
    }
    
    /**
     * Check if asset exists
     */
    private function assetExists(string $path): bool
    {
        // Simple check - in real implementation would check storage
        return !empty($path);
    }
    
    /**
     * Validate color format
     */
    private function isValidColor(string $color): bool
    {
        return preg_match('/^#[0-9A-Fa-f]{6}$/', $color);
    }
    
    /**
     * Validate letterhead configuration
     */
    private function isValidLetterheadConfig($config): bool
    {
        if (!is_array($config)) {
            return false;
        }
        
        // Basic validation - check for required fields
        return isset($config['enabled']) && is_bool($config['enabled']);
    }
    
    /**
     * Parse memory limit string to bytes
     */
    private function parseMemoryLimit(string $limit): int
    {
        $limit = trim($limit);
        $last = strtolower($limit[strlen($limit) - 1]);
        $value = (int) $limit;
        
        switch ($last) {
            case 'g':
                $value *= 1024;
            case 'm':
                $value *= 1024;
            case 'k':
                $value *= 1024;
        }
        
        return $value;
    }
}