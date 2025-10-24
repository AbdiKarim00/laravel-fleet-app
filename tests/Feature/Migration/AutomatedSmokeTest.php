<?php

namespace Tests\Feature\Migration;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Artisan;
use App\Models\User;
use App\Models\SystemBranding;
use App\Models\SystemConfiguration;
use App\Services\TestDataValidator;

class AutomatedSmokeTest extends TestCase
{
    use RefreshDatabase;
    
    private TestDataValidator $validator;
    
    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new TestDataValidator();
    }
    
    /** @test */
    public function it_runs_smoke_tests_after_backup_migration()
    {
        // Create initial test data
        $this->createInitialTestData();
        
        // Run backup migration
        Artisan::call('migrate', [
            '--path' => 'database/migrations/2025_08_28_073315_create_tenant_data_backup_with_validation.php'
        ]);
        
        // Run smoke tests
        $results = $this->runComprehensiveSmokeTests();
        
        // Assert all smoke tests pass
        $this->assertSmokeTestsPass($results, 'backup_migration');
    }
    
    /** @test */
    public function it_runs_smoke_tests_after_branding_migration()
    {
        // Create test data with tenant branding
        $this->createTenantBrandingData();
        
        // Run branding migration
        Artisan::call('migrate', [
            '--path' => 'database/migrations/2025_08_28_074641_migrate_tenant_branding_to_system_branding.php'
        ]);
        
        // Run smoke tests
        $results = $this->runComprehensiveSmokeTests();
        
        // Assert all smoke tests pass
        $this->assertSmokeTestsPass($results, 'branding_migration');
        
        // Additional branding-specific tests
        $this->assertTrue($results['system_branding_accessible']);
        $this->assertTrue($results['branding_data_migrated']);
    }
    
    /** @test */
    public function it_runs_smoke_tests_after_configuration_migration()
    {
        // Create test configurations with tenant_id
        $this->createTenantConfigurationData();
        
        // Run configuration migration
        Artisan::call('migrate', [
            '--path' => 'database/migrations/2025_08_28_075545_migrate_tenant_configurations_to_global.php'
        ]);
        
        // Run smoke tests
        $results = $this->runComprehensiveSmokeTests();
        
        // Assert all smoke tests pass
        $this->assertSmokeTestsPass($results, 'configuration_migration');
        
        // Additional configuration-specific tests
        $this->assertTrue($results['configurations_accessible']);
        $this->assertFalse($results['tenant_id_exists_in_configurations']);
    }
    
    /** @test */
    public function it_runs_smoke_tests_after_user_migration()
    {
        // Create users with tenant_id
        $this->createUsersWithTenantId();
        
        // Run user migration
        Artisan::call('migrate', [
            '--path' => 'database/migrations/2025_08_28_081645_remove_tenant_id_from_users_table.php'
        ]);
        
        // Run smoke tests
        $results = $this->runComprehensiveSmokeTests();
        
        // Assert all smoke tests pass
        $this->assertSmokeTestsPass($results, 'user_migration');
        
        // Additional user-specific tests
        $this->assertTrue($results['users_accessible']);
        $this->assertFalse($results['tenant_id_exists_in_users']);
    }
    
    /** @test */
    public function it_runs_smoke_tests_after_table_cleanup()
    {
        // Create tenant tables
        $this->createTenantTables();
        
        // Run table cleanup migration
        Artisan::call('migrate', [
            '--path' => 'database/migrations/2025_08_28_090000_drop_tenant_related_tables.php'
        ]);
        
        // Run smoke tests
        $results = $this->runComprehensiveSmokeTests();
        
        // Assert all smoke tests pass
        $this->assertSmokeTestsPass($results, 'table_cleanup');
        
        // Additional cleanup-specific tests
        $this->assertTrue($results['tenant_tables_removed']);
    }
    
    /** @test */
    public function it_runs_complete_migration_smoke_test_suite()
    {
        // Create complete test data
        $this->createCompleteTestData();
        
        // Run all migrations in sequence
        $migrations = [
            '2025_08_28_073315_create_tenant_data_backup_with_validation.php',
            '2025_08_28_074641_migrate_tenant_branding_to_system_branding.php',
            '2025_08_28_075545_migrate_tenant_configurations_to_global.php',
            '2025_08_28_081645_remove_tenant_id_from_users_table.php',
            '2025_08_28_090000_drop_tenant_related_tables.php'
        ];
        
        foreach ($migrations as $migration) {
            // Run migration
            Artisan::call('migrate', ['--path' => "database/migrations/$migration"]);
            
            // Run smoke tests after each migration
            $results = $this->runComprehensiveSmokeTests();
            
            // Assert smoke tests pass
            $this->assertSmokeTestsPass($results, $migration);
        }
        
        // Run final comprehensive validation
        $finalResults = $this->runFinalValidationTests();
        $this->assertFinalValidationPasses($finalResults);
    }
    
    /**
     * Run comprehensive smoke tests
     */
    private function runComprehensiveSmokeTests(): array
    {
        $results = [];
        
        // Database connectivity tests
        $results['database_accessible'] = $this->testDatabaseAccessibility();
        $results['basic_queries_work'] = $this->testBasicQueries();
        
        // Model accessibility tests
        $results['users_accessible'] = $this->testUserModelAccessibility();
        $results['system_branding_accessible'] = $this->testSystemBrandingAccessibility();
        $results['configurations_accessible'] = $this->testConfigurationAccessibility();
        
        // Schema validation tests
        $results['tenant_id_exists_in_users'] = $this->testTenantIdInUsers();
        $results['tenant_id_exists_in_configurations'] = $this->testTenantIdInConfigurations();
        $results['tenant_tables_removed'] = $this->testTenantTablesRemoved();
        
        // Data integrity tests
        $results['foreign_keys_valid'] = $this->testForeignKeyIntegrity();
        $results['branding_data_migrated'] = $this->testBrandingDataMigration();
        
        // Performance tests
        $results['query_performance_acceptable'] = $this->testQueryPerformance();
        
        return $results;
    }
    
    /**
     * Test database accessibility
     */
    private function testDatabaseAccessibility(): bool
    {
        try {
            DB::connection()->getPdo();
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }
    
    /**
     * Test basic database queries
     */
    private function testBasicQueries(): bool
    {
        try {
            DB::select('SELECT 1');
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }
    
    /**
     * Test User model accessibility
     */
    private function testUserModelAccessibility(): bool
    {
        try {
            User::count();
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }
    
    /**
     * Test SystemBranding accessibility
     */
    private function testSystemBrandingAccessibility(): bool
    {
        try {
            SystemBranding::count();
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }
    
    /**
     * Test SystemConfiguration accessibility
     */
    private function testConfigurationAccessibility(): bool
    {
        try {
            SystemConfiguration::count();
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }
    
    /**
     * Test if tenant_id exists in users table
     */
    private function testTenantIdInUsers(): bool
    {
        return Schema::hasColumn('users', 'tenant_id');
    }
    
    /**
     * Test if tenant_id exists in system_configurations table
     */
    private function testTenantIdInConfigurations(): bool
    {
        return Schema::hasColumn('system_configurations', 'tenant_id');
    }
    
    /**
     * Test if tenant tables are removed
     */
    private function testTenantTablesRemoved(): bool
    {
        $tenantTables = ['tenants', 'tenant_branding', 'tenant_assets'];
        
        foreach ($tenantTables as $table) {
            if (Schema::hasTable($table)) {
                return false;
            }
        }
        
        return true;
    }
    
    /**
     * Test foreign key integrity
     */
    private function testForeignKeyIntegrity(): bool
    {
        $constraintResults = $this->validator->validateForeignKeyConstraints();
        
        foreach ($constraintResults as $result) {
            if (!$result['constraint_valid']) {
                return false;
            }
        }
        
        return true;
    }
    
    /**
     * Test branding data migration
     */
    private function testBrandingDataMigration(): bool
    {
        try {
            $branding = SystemBranding::first();
            return $branding !== null;
        } catch (\Exception $e) {
            return false;
        }
    }
    
    /**
     * Test query performance
     */
    private function testQueryPerformance(): bool
    {
        try {
            $start = microtime(true);
            User::limit(100)->get();
            $end = microtime(true);
            
            // Query should complete within 1 second
            return ($end - $start) < 1.0;
        } catch (\Exception $e) {
            return false;
        }
    }
    
    /**
     * Run final validation tests
     */
    private function runFinalValidationTests(): array
    {
        return [
            'all_tenant_columns_removed' => $this->validateAllTenantColumnsRemoved(),
            'all_tenant_tables_removed' => $this->validateAllTenantTablesRemoved(),
            'data_integrity_maintained' => $this->validateDataIntegrityMaintained(),
            'system_functionality_works' => $this->validateSystemFunctionality(),
            'performance_improved' => $this->validatePerformanceImprovement()
        ];
    }
    
    /**
     * Validate all tenant columns are removed
     */
    private function validateAllTenantColumnsRemoved(): bool
    {
        $results = $this->validator->validateTenantColumnsRemoved();
        
        foreach ($results as $result) {
            if ($result['has_tenant_id']) {
                return false;
            }
        }
        
        return true;
    }
    
    /**
     * Validate all tenant tables are removed
     */
    private function validateAllTenantTablesRemoved(): bool
    {
        $results = $this->validator->validateTenantTablesRemoved();
        
        foreach ($results as $result) {
            if (!$result['removal_successful']) {
                return false;
            }
        }
        
        return true;
    }
    
    /**
     * Validate data integrity is maintained
     */
    private function validateDataIntegrityMaintained(): bool
    {
        $constraintResults = $this->validator->validateForeignKeyConstraints();
        
        foreach ($constraintResults as $result) {
            if (!$result['constraint_valid']) {
                return false;
            }
        }
        
        return true;
    }
    
    /**
     * Validate system functionality works
     */
    private function validateSystemFunctionality(): bool
    {
        try {
            // Test user authentication flow
            $user = User::first();
            if (!$user) {
                return false;
            }
            
            // Test branding system
            $branding = SystemBranding::first();
            if (!$branding) {
                return false;
            }
            
            // Test configuration system
            $config = SystemConfiguration::first();
            if (!$config) {
                return false;
            }
            
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }
    
    /**
     * Validate performance improvement
     */
    private function validatePerformanceImprovement(): bool
    {
        try {
            // Measure query performance without tenant scoping
            $start = microtime(true);
            
            // Run multiple queries that would have been tenant-scoped
            User::count();
            SystemConfiguration::count();
            
            $end = microtime(true);
            
            // Performance should be acceptable
            return ($end - $start) < 0.5;
        } catch (\Exception $e) {
            return false;
        }
    }
    
    /**
     * Assert smoke tests pass
     */
    private function assertSmokeTestsPass(array $results, string $context): void
    {
        foreach ($results as $test => $passed) {
            $this->assertTrue(
                $passed, 
                "Smoke test '$test' failed after $context"
            );
        }
    }
    
    /**
     * Assert final validation passes
     */
    private function assertFinalValidationPasses(array $results): void
    {
        foreach ($results as $validation => $passed) {
            $this->assertTrue(
                $passed,
                "Final validation '$validation' failed"
            );
        }
    }
    
    /**
     * Create initial test data
     */
    private function createInitialTestData(): void
    {
        User::factory()->count(2)->create();
        
        SystemConfiguration::create([
            'key' => 'test.setting',
            'value' => 'test_value'
        ]);
    }
    
    /**
     * Create tenant branding data
     */
    private function createTenantBrandingData(): void
    {
        if (!Schema::hasTable('tenant_branding')) {
            Schema::create('tenant_branding', function ($table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id');
                $table->string('primary_color')->default('#0066cc');
                $table->timestamps();
            });
        }
        
        DB::table('tenant_branding')->insert([
            'tenant_id' => 1,
            'primary_color' => '#ff0000',
            'created_at' => now(),
            'updated_at' => now()
        ]);
    }
    
    /**
     * Create tenant configuration data
     */
    private function createTenantConfigurationData(): void
    {
        if (!Schema::hasColumn('system_configurations', 'tenant_id')) {
            Schema::table('system_configurations', function ($table) {
                $table->unsignedBigInteger('tenant_id')->nullable();
            });
        }
        
        SystemConfiguration::create([
            'key' => 'email.smtp_host',
            'value' => 'smtp.example.com'
        ]);
        
        DB::table('system_configurations')
            ->where('key', 'email.smtp_host')
            ->update(['tenant_id' => 1]);
    }
    
    /**
     * Create users with tenant_id
     */
    private function createUsersWithTenantId(): void
    {
        if (!Schema::hasColumn('users', 'tenant_id')) {
            Schema::table('users', function ($table) {
                $table->unsignedBigInteger('tenant_id')->nullable();
            });
        }
        
        User::factory()->count(2)->create();
        
        DB::table('users')->update(['tenant_id' => 1]);
    }
    
    /**
     * Create tenant tables
     */
    private function createTenantTables(): void
    {
        if (!Schema::hasTable('tenants')) {
            Schema::create('tenants', function ($table) {
                $table->id();
                $table->string('name');
                $table->timestamps();
            });
        }
        
        if (!Schema::hasTable('tenant_branding')) {
            Schema::create('tenant_branding', function ($table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id');
                $table->string('primary_color');
                $table->timestamps();
            });
        }
    }
    
    /**
     * Create complete test data
     */
    private function createCompleteTestData(): void
    {
        $this->createInitialTestData();
        $this->createTenantBrandingData();
        $this->createTenantConfigurationData();
        $this->createUsersWithTenantId();
        $this->createTenantTables();
    }
}