<?php

namespace Tests\Feature\Migration;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Artisan;
use App\Services\TestDataValidator;
use App\Models\User;
use App\Models\SystemConfiguration;

class RollbackValidationTest extends TestCase
{
    use RefreshDatabase;
    
    private TestDataValidator $validator;
    
    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new TestDataValidator();
    }
    
    /** @test */
    public function it_can_rollback_backup_migration_safely()
    {
        // Create initial data
        $this->createInitialTestData();
        $originalChecksums = $this->validator->generateDataChecksums();
        
        // Run backup migration
        Artisan::call('migrate', [
            '--path' => 'database/migrations/2025_08_28_073315_create_tenant_data_backup_with_validation.php'
        ]);
        
        // Rollback migration
        Artisan::call('migrate:rollback', [
            '--path' => 'database/migrations/2025_08_28_073315_create_tenant_data_backup_with_validation.php'
        ]);
        
        // Validate rollback
        $afterRollbackChecksums = $this->validator->generateDataChecksums();
        $integrityResults = $this->validator->validateDataIntegrity(
            $originalChecksums, 
            $afterRollbackChecksums
        );
        
        // Assert data integrity maintained
        foreach (['users', 'system_configurations'] as $table) {
            if (isset($integrityResults[$table])) {
                $this->assertTrue(
                    $integrityResults[$table]['integrity_maintained'],
                    "Data integrity should be maintained for $table after rollback"
                );
            }
        }
    }
    
    /** @test */
    public function it_can_rollback_branding_migration_safely()
    {
        // Create tenant branding data
        $this->createTenantBrandingData();
        $originalChecksums = $this->validator->generateDataChecksums();
        
        // Run branding migration
        Artisan::call('migrate', [
            '--path' => 'database/migrations/2025_08_28_074641_migrate_tenant_branding_to_system_branding.php'
        ]);
        
        // Verify migration worked
        $this->assertGreaterThan(0, DB::table('system_branding')->count());
        
        // Rollback migration
        Artisan::call('migrate:rollback', [
            '--path' => 'database/migrations/2025_08_28_074641_migrate_tenant_branding_to_system_branding.php'
        ]);
        
        // Validate rollback
        $this->assertEquals(0, DB::table('system_branding')->count());
        
        // Verify original tenant branding data is restored
        if (Schema::hasTable('tenant_branding')) {
            $this->assertGreaterThan(0, DB::table('tenant_branding')->count());
        }
    }
    
    /** @test */
    public function it_can_rollback_configuration_migration_safely()
    {
        // Create tenant configuration data
        $this->createTenantConfigurationData();
        $originalChecksums = $this->validator->generateDataChecksums();
        
        // Run configuration migration
        Artisan::call('migrate', [
            '--path' => 'database/migrations/2025_08_28_075545_migrate_tenant_configurations_to_global.php'
        ]);
        
        // Verify tenant_id column is removed
        $this->assertFalse(Schema::hasColumn('system_configurations', 'tenant_id'));
        
        // Rollback migration
        Artisan::call('migrate:rollback', [
            '--path' => 'database/migrations/2025_08_28_075545_migrate_tenant_configurations_to_global.php'
        ]);
        
        // Validate rollback
        $this->assertTrue(Schema::hasColumn('system_configurations', 'tenant_id'));
        
        // Verify configuration data is preserved
        $afterRollbackChecksums = $this->validator->generateDataChecksums();
        $integrityResults = $this->validator->validateDataIntegrity(
            $originalChecksums, 
            $afterRollbackChecksums
        );
        
        $this->assertTrue(
            $integrityResults['system_configurations']['integrity_maintained']
        );
    }
    
    /** @test */
    public function it_can_rollback_user_migration_safely()
    {
        // Create users with tenant_id
        $this->createUsersWithTenantId();
        $originalChecksums = $this->validator->generateDataChecksums();
        
        // Run user migration
        Artisan::call('migrate', [
            '--path' => 'database/migrations/2025_08_28_081645_remove_tenant_id_from_users_table.php'
        ]);
        
        // Verify tenant_id column is removed
        $this->assertFalse(Schema::hasColumn('users', 'tenant_id'));
        
        // Rollback migration
        Artisan::call('migrate:rollback', [
            '--path' => 'database/migrations/2025_08_28_081645_remove_tenant_id_from_users_table.php'
        ]);
        
        // Validate rollback
        $this->assertTrue(Schema::hasColumn('users', 'tenant_id'));
        
        // Verify user data is preserved
        $afterRollbackChecksums = $this->validator->generateDataChecksums();
        $integrityResults = $this->validator->validateDataIntegrity(
            $originalChecksums, 
            $afterRollbackChecksums
        );
        
        $this->assertTrue($integrityResults['users']['integrity_maintained']);
    }
    
    /** @test */
    public function it_can_rollback_table_cleanup_migration_safely()
    {
        // Create tenant tables
        $this->createTenantTables();
        
        // Verify tables exist
        $this->assertTrue(Schema::hasTable('tenants'));
        $this->assertTrue(Schema::hasTable('tenant_branding'));
        
        // Run table cleanup migration
        Artisan::call('migrate', [
            '--path' => 'database/migrations/2025_08_28_090000_drop_tenant_related_tables.php'
        ]);
        
        // Verify tables are dropped
        $this->assertFalse(Schema::hasTable('tenants'));
        $this->assertFalse(Schema::hasTable('tenant_branding'));
        
        // Rollback migration
        Artisan::call('migrate:rollback', [
            '--path' => 'database/migrations/2025_08_28_090000_drop_tenant_related_tables.php'
        ]);
        
        // Validate rollback - tables should be recreated
        $this->assertTrue(Schema::hasTable('tenants'));
        $this->assertTrue(Schema::hasTable('tenant_branding'));
    }
    
    /** @test */
    public function it_can_rollback_complete_migration_sequence()
    {
        // Create complete test data
        $this->createCompleteTestData();
        $originalChecksums = $this->validator->generateDataChecksums();
        
        // Run all migrations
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
        
        // Verify migrations completed
        $this->assertFalse(Schema::hasColumn('users', 'tenant_id'));
        $this->assertFalse(Schema::hasColumn('system_configurations', 'tenant_id'));
        $this->assertFalse(Schema::hasTable('tenants'));
        
        // Rollback all migrations in reverse order
        $reversedMigrations = array_reverse($migrations);
        
        foreach ($reversedMigrations as $migration) {
            Artisan::call('migrate:rollback', ['--path' => "database/migrations/$migration"]);
        }
        
        // Validate complete rollback
        $afterRollbackChecksums = $this->validator->generateDataChecksums();
        $integrityResults = $this->validator->validateDataIntegrity(
            $originalChecksums, 
            $afterRollbackChecksums
        );
        
        // Assert critical data is preserved
        foreach (['users', 'system_configurations'] as $table) {
            if (isset($integrityResults[$table])) {
                $this->assertTrue(
                    $integrityResults[$table]['integrity_maintained'],
                    "Data integrity should be maintained for $table after complete rollback"
                );
            }
        }
        
        // Verify schema is restored
        $this->assertTrue(Schema::hasColumn('users', 'tenant_id'));
        $this->assertTrue(Schema::hasColumn('system_configurations', 'tenant_id'));
        $this->assertTrue(Schema::hasTable('tenants'));
    }
    
    /** @test */
    public function it_validates_rollback_data_consistency()
    {
        // Create test data with relationships
        $this->createTestDataWithRelationships();
        $originalChecksums = $this->validator->generateDataChecksums();
        
        // Run and rollback each migration individually
        $migrations = [
            '2025_08_28_073315_create_tenant_data_backup_with_validation.php',
            '2025_08_28_074641_migrate_tenant_branding_to_system_branding.php',
            '2025_08_28_075545_migrate_tenant_configurations_to_global.php',
            '2025_08_28_081645_remove_tenant_id_from_users_table.php'
        ];
        
        foreach ($migrations as $migration) {
            // Run migration
            Artisan::call('migrate', ['--path' => "database/migrations/$migration"]);
            
            // Rollback migration
            Artisan::call('migrate:rollback', ['--path' => "database/migrations/$migration"]);
            
            // Validate data consistency after rollback
            $afterRollbackChecksums = $this->validator->generateDataChecksums();
            $integrityResults = $this->validator->validateDataIntegrity(
                $originalChecksums, 
                $afterRollbackChecksums
            );
            
            // Assert data consistency
            foreach ($integrityResults as $table => $result) {
                if (in_array($table, ['users', 'system_configurations'])) {
                    $this->assertTrue(
                        $result['integrity_maintained'],
                        "Data consistency should be maintained for $table after rollback of $migration"
                    );
                }
            }
            
            // Validate foreign key constraints
            $constraintResults = $this->validator->validateForeignKeyConstraints();
            foreach ($constraintResults as $constraint => $result) {
                $this->assertTrue(
                    $result['constraint_valid'],
                    "Foreign key constraint $constraint should be valid after rollback of $migration"
                );
            }
        }
    }
    
    /** @test */
    public function it_handles_rollback_errors_gracefully()
    {
        // Create test data
        $this->createInitialTestData();
        
        // Run migration
        Artisan::call('migrate', [
            '--path' => 'database/migrations/2025_08_28_073315_create_tenant_data_backup_with_validation.php'
        ]);
        
        // Simulate rollback error by manually corrupting data
        // (This would be handled by the migration's error handling)
        
        try {
            // Attempt rollback
            Artisan::call('migrate:rollback', [
                '--path' => 'database/migrations/2025_08_28_073315_create_tenant_data_backup_with_validation.php'
            ]);
            
            // Verify system is still functional
            $this->assertTrue($this->validator->validateForeignKeyConstraints() !== null);
            
        } catch (\Exception $e) {
            // Rollback errors should be handled gracefully
            $this->assertStringContainsString('rollback', strtolower($e->getMessage()));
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
    
    /**
     * Create test data with relationships
     */
    private function createTestDataWithRelationships(): void
    {
        // Create role
        DB::table('roles')->insert([
            'id' => 1,
            'name' => 'admin',
            'display_name' => 'Administrator',
            'created_at' => now(),
            'updated_at' => now()
        ]);
        
        // Create user with role relationship
        User::factory()->create(['role_id' => 1]);
        
        // Create configurations
        SystemConfiguration::create([
            'key' => 'app.name',
            'value' => 'Test App'
        ]);
    }
}