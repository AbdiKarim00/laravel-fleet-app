<?php

namespace Tests\Feature\Migration;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Artisan;
use App\Services\TestDataValidator;
use App\Models\User;
use App\Models\SystemBranding;
use App\Models\SystemConfiguration;

class TenantConversionMigrationTest extends TestCase
{
    use RefreshDatabase;
    
    private TestDataValidator $validator;
    private array $beforeChecksums = [];
    
    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new TestDataValidator();
    }
    
    /** @test */
    public function it_preserves_user_data_during_tenant_removal()
    {
        // Create test users with tenant_id (simulating pre-migration state)
        $this->createTestUsersWithTenantId();
        
        // Generate checksums before migration
        $this->beforeChecksums = $this->validator->generateDataChecksums();
        
        // Run tenant removal migration
        Artisan::call('migrate', [
            '--path' => 'database/migrations/2025_08_28_081645_remove_tenant_id_from_users_table.php'
        ]);
        
        // Generate checksums after migration
        $afterChecksums = $this->validator->generateDataChecksums();
        
        // Validate data integrity
        $integrityResults = $this->validator->validateDataIntegrity(
            $this->beforeChecksums, 
            $afterChecksums
        );
        
        // Assert user data is preserved
        $this->assertTrue($integrityResults['users']['integrity_maintained']);
        $this->assertEquals(
            $integrityResults['users']['record_count_before'],
            $integrityResults['users']['record_count_after']
        );
        
        // Assert tenant_id column is removed
        $this->assertFalse(Schema::hasColumn('users', 'tenant_id'));
        
        // Verify users can still be retrieved
        $this->assertGreaterThan(0, User::count());
    }
    
    /** @test */
    public function it_migrates_tenant_branding_to_system_branding()
    {
        // Create test tenant branding data
        $this->createTestTenantBranding();
        
        // Generate checksums before migration
        $this->beforeChecksums = $this->validator->generateDataChecksums();
        
        // Run branding migration
        Artisan::call('migrate', [
            '--path' => 'database/migrations/2025_08_28_074641_migrate_tenant_branding_to_system_branding.php'
        ]);
        
        // Validate system branding was created
        $this->assertGreaterThan(0, SystemBranding::count());
        
        // Verify branding data was migrated correctly
        $systemBranding = SystemBranding::first();
        $this->assertNotNull($systemBranding);
        $this->assertNotNull($systemBranding->primary_color);
        $this->assertNotNull($systemBranding->primary_logo);
    }
    
    /** @test */
    public function it_migrates_tenant_configurations_to_global()
    {
        // Create test tenant configurations
        $this->createTestTenantConfigurations();
        
        // Generate checksums before migration
        $this->beforeChecksums = $this->validator->generateDataChecksums();
        
        // Run configuration migration
        Artisan::call('migrate', [
            '--path' => 'database/migrations/2025_08_28_075545_migrate_tenant_configurations_to_global.php'
        ]);
        
        // Validate configurations exist without tenant_id
        $this->assertFalse(Schema::hasColumn('system_configurations', 'tenant_id'));
        $this->assertGreaterThan(0, SystemConfiguration::count());
        
        // Verify specific configurations were preserved
        $emailConfig = SystemConfiguration::where('key', 'email.smtp_host')->first();
        $this->assertNotNull($emailConfig);
    }
    
    /** @test */
    public function it_removes_tenant_tables_completely()
    {
        // Create tenant tables (simulating pre-migration state)
        $this->createTenantTables();
        
        // Verify tables exist before migration
        $this->assertTrue(Schema::hasTable('tenants'));
        $this->assertTrue(Schema::hasTable('tenant_branding'));
        
        // Run table removal migration
        Artisan::call('migrate', [
            '--path' => 'database/migrations/2025_08_28_090000_drop_tenant_related_tables.php'
        ]);
        
        // Validate tenant tables are removed
        $tenantTablesResults = $this->validator->validateTenantTablesRemoved();
        
        foreach ($tenantTablesResults as $table => $result) {
            $this->assertTrue($result['removal_successful'], "Table $table should be removed");
        }
    }
    
    /** @test */
    public function it_validates_foreign_key_constraints_after_migration()
    {
        // Create test data with proper relationships
        $this->createTestDataWithRelationships();
        
        // Run all tenant conversion migrations
        $this->runAllTenantConversionMigrations();
        
        // Validate foreign key constraints
        $constraintResults = $this->validator->validateForeignKeyConstraints();
        
        foreach ($constraintResults as $constraint => $result) {
            $this->assertTrue(
                $result['constraint_valid'], 
                "Foreign key constraint $constraint should be valid"
            );
            $this->assertEquals(
                0, 
                $result['orphaned_records'], 
                "No orphaned records should exist for $constraint"
            );
        }
    }
    
    /** @test */
    public function it_can_rollback_migrations_safely()
    {
        // Create initial test data
        $this->createCompleteTestData();
        
        // Generate checksums before any migrations
        $originalChecksums = $this->validator->generateDataChecksums();
        
        // Run migrations
        $this->runAllTenantConversionMigrations();
        
        // Rollback migrations (in reverse order)
        $this->rollbackTenantConversionMigrations();
        
        // Generate checksums after rollback
        $afterRollbackChecksums = $this->validator->generateDataChecksums();
        
        // Validate data integrity after rollback
        $integrityResults = $this->validator->validateDataIntegrity(
            $originalChecksums, 
            $afterRollbackChecksums
        );
        
        // Assert critical data is preserved
        foreach (['users', 'vehicles', 'drivers'] as $table) {
            if (isset($integrityResults[$table])) {
                $this->assertTrue(
                    $integrityResults[$table]['integrity_maintained'],
                    "Data integrity should be maintained for $table after rollback"
                );
            }
        }
    }
    
    /** @test */
    public function it_runs_automated_smoke_tests_after_each_migration()
    {
        // Create test data
        $this->createCompleteTestData();
        
        $migrations = [
            '2025_08_28_073315_create_tenant_data_backup_with_validation.php',
            '2025_08_28_074641_migrate_tenant_branding_to_system_branding.php',
            '2025_08_28_075545_migrate_tenant_configurations_to_global.php',
            '2025_08_28_081645_remove_tenant_id_from_users_table.php',
            '2025_08_28_090000_drop_tenant_related_tables.php'
        ];
        
        foreach ($migrations as $migration) {
            // Run individual migration
            Artisan::call('migrate', ['--path' => "database/migrations/$migration"]);
            
            // Run smoke tests
            $smokeTestResults = $this->runSmokeTests();
            
            $this->assertTrue(
                $smokeTestResults['database_accessible'],
                "Database should be accessible after $migration"
            );
            
            $this->assertTrue(
                $smokeTestResults['basic_queries_work'],
                "Basic queries should work after $migration"
            );
        }
    }
    
    /**
     * Create test users with tenant_id for migration testing
     */
    private function createTestUsersWithTenantId(): void
    {
        // Temporarily add tenant_id column for testing
        if (!Schema::hasColumn('users', 'tenant_id')) {
            Schema::table('users', function ($table) {
                $table->unsignedBigInteger('tenant_id')->nullable();
            });
        }
        
        DB::table('users')->insert([
            [
                'name' => 'Test User 1',
                'email' => 'test1@example.com',
                'password' => bcrypt('password'),
                'tenant_id' => 1,
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'name' => 'Test User 2', 
                'email' => 'test2@example.com',
                'password' => bcrypt('password'),
                'tenant_id' => 1,
                'created_at' => now(),
                'updated_at' => now()
            ]
        ]);
    }
    
    /**
     * Create test tenant branding data
     */
    private function createTestTenantBranding(): void
    {
        // Create tenant_branding table for testing
        if (!Schema::hasTable('tenant_branding')) {
            Schema::create('tenant_branding', function ($table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id');
                $table->string('primary_logo')->nullable();
                $table->string('primary_color')->default('#0066cc');
                $table->timestamps();
            });
        }
        
        DB::table('tenant_branding')->insert([
            'tenant_id' => 1,
            'primary_logo' => 'logo.png',
            'primary_color' => '#ff0000',
            'created_at' => now(),
            'updated_at' => now()
        ]);
    }
    
    /**
     * Create test tenant configurations
     */
    private function createTestTenantConfigurations(): void
    {
        // Add tenant_id column temporarily for testing
        if (!Schema::hasColumn('system_configurations', 'tenant_id')) {
            Schema::table('system_configurations', function ($table) {
                $table->unsignedBigInteger('tenant_id')->nullable();
            });
        }
        
        DB::table('system_configurations')->insert([
            [
                'key' => 'email.smtp_host',
                'value' => 'smtp.example.com',
                'tenant_id' => 1,
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'key' => 'app.name',
                'value' => 'Test App',
                'tenant_id' => 1,
                'created_at' => now(),
                'updated_at' => now()
            ]
        ]);
    }
    
    /**
     * Create tenant tables for testing
     */
    private function createTenantTables(): void
    {
        if (!Schema::hasTable('tenants')) {
            Schema::create('tenants', function ($table) {
                $table->id();
                $table->string('name');
                $table->string('domain');
                $table->timestamps();
            });
        }
        
        if (!Schema::hasTable('tenant_branding')) {
            Schema::create('tenant_branding', function ($table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id');
                $table->string('primary_color')->default('#0066cc');
                $table->timestamps();
            });
        }
    }
    
    /**
     * Create test data with proper relationships
     */
    private function createTestDataWithRelationships(): void
    {
        // Create roles first
        DB::table('roles')->insert([
            'id' => 1,
            'name' => 'admin',
            'display_name' => 'Administrator',
            'created_at' => now(),
            'updated_at' => now()
        ]);
        
        // Create users with role relationship
        DB::table('users')->insert([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => bcrypt('password'),
            'role_id' => 1,
            'created_at' => now(),
            'updated_at' => now()
        ]);
    }
    
    /**
     * Create complete test data set
     */
    private function createCompleteTestData(): void
    {
        $this->createTestUsersWithTenantId();
        $this->createTestTenantBranding();
        $this->createTestTenantConfigurations();
        $this->createTestDataWithRelationships();
    }
    
    /**
     * Run all tenant conversion migrations
     */
    private function runAllTenantConversionMigrations(): void
    {
        $migrations = [
            '2025_08_28_073315_create_tenant_data_backup_with_validation.php',
            '2025_08_28_074641_migrate_tenant_branding_to_system_branding.php', 
            '2025_08_28_075545_migrate_tenant_configurations_to_global.php',
            '2025_08_28_081645_remove_tenant_id_from_users_table.php',
            '2025_08_28_090000_drop_tenant_related_tables.php'
        ];
        
        foreach ($migrations as $migration) {
            Artisan::call('migrate', ['--path' => "database/migrations/$migration"]);
        }
    }
    
    /**
     * Rollback tenant conversion migrations
     */
    private function rollbackTenantConversionMigrations(): void
    {
        $migrations = [
            '2025_08_28_090000_drop_tenant_related_tables.php',
            '2025_08_28_081645_remove_tenant_id_from_users_table.php',
            '2025_08_28_075545_migrate_tenant_configurations_to_global.php',
            '2025_08_28_074641_migrate_tenant_branding_to_system_branding.php',
            '2025_08_28_073315_create_tenant_data_backup_with_validation.php'
        ];
        
        foreach ($migrations as $migration) {
            Artisan::call('migrate:rollback', ['--path' => "database/migrations/$migration"]);
        }
    }
    
    /**
     * Run smoke tests after migration
     */
    private function runSmokeTests(): array
    {
        $results = [];
        
        try {
            // Test database accessibility
            DB::connection()->getPdo();
            $results['database_accessible'] = true;
        } catch (\Exception $e) {
            $results['database_accessible'] = false;
        }
        
        try {
            // Test basic queries
            User::count();
            $results['basic_queries_work'] = true;
        } catch (\Exception $e) {
            $results['basic_queries_work'] = false;
        }
        
        try {
            // Test system branding access
            SystemBranding::first();
            $results['branding_accessible'] = true;
        } catch (\Exception $e) {
            $results['branding_accessible'] = false;
        }
        
        return $results;
    }
}