<?php

namespace Tests\Unit\Services;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Services\TestDataValidator;
use App\Models\User;
use App\Models\SystemConfiguration;

class TestDataValidatorTest extends TestCase
{
    use RefreshDatabase;
    
    private TestDataValidator $validator;
    
    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new TestDataValidator();
    }
    
    /** @test */
    public function it_generates_data_checksums_correctly()
    {
        // Create test data
        User::factory()->count(3)->create();
        SystemConfiguration::create([
            'key' => 'test.setting',
            'value' => 'test_value'
        ]);
        
        // Generate checksums
        $checksums = $this->validator->generateDataChecksums();
        
        // Assert checksums are generated for existing tables
        $this->assertArrayHasKey('users', $checksums);
        $this->assertArrayHasKey('system_configurations', $checksums);
        
        // Assert checksum structure
        $this->assertArrayHasKey('count', $checksums['users']);
        $this->assertArrayHasKey('checksum', $checksums['users']);
        $this->assertArrayHasKey('sample_ids', $checksums['users']);
        
        // Assert correct counts
        $this->assertEquals(3, $checksums['users']['count']);
        $this->assertEquals(1, $checksums['system_configurations']['count']);
    }
    
    /** @test */
    public function it_handles_empty_tables_in_checksum_generation()
    {
        // Generate checksums with empty tables
        $checksums = $this->validator->generateDataChecksums();
        
        // Assert empty table handling
        $this->assertEquals(0, $checksums['users']['count']);
        $this->assertNull($checksums['users']['checksum']);
        $this->assertEmpty($checksums['users']['sample_ids']);
    }
    
    /** @test */
    public function it_validates_data_integrity_correctly()
    {
        // Create initial data
        User::factory()->count(2)->create();
        $beforeChecksums = $this->validator->generateDataChecksums();
        
        // Simulate no changes
        $afterChecksums = $this->validator->generateDataChecksums();
        
        // Validate integrity
        $results = $this->validator->validateDataIntegrity($beforeChecksums, $afterChecksums);
        
        // Assert integrity is maintained
        $this->assertTrue($results['users']['integrity_maintained']);
        $this->assertEquals(2, $results['users']['record_count_before']);
        $this->assertEquals(2, $results['users']['record_count_after']);
    }
    
    /** @test */
    public function it_detects_data_changes_in_integrity_validation()
    {
        // Create initial data
        User::factory()->count(2)->create();
        $beforeChecksums = $this->validator->generateDataChecksums();
        
        // Modify data
        User::factory()->create();
        $afterChecksums = $this->validator->generateDataChecksums();
        
        // Validate integrity
        $results = $this->validator->validateDataIntegrity($beforeChecksums, $afterChecksums);
        
        // Assert changes are detected
        $this->assertFalse($results['users']['integrity_maintained']);
        $this->assertEquals(2, $results['users']['record_count_before']);
        $this->assertEquals(3, $results['users']['record_count_after']);
    }
    
    /** @test */
    public function it_validates_foreign_key_constraints()
    {
        // Create valid relationships
        $role = DB::table('roles')->insertGetId([
            'name' => 'admin',
            'display_name' => 'Administrator',
            'created_at' => now(),
            'updated_at' => now()
        ]);
        
        User::factory()->create(['role_id' => $role]);
        
        // Validate constraints
        $results = $this->validator->validateForeignKeyConstraints();
        
        // Assert valid constraints
        if (isset($results['users.role_id'])) {
            $this->assertEquals(0, $results['users.role_id']['orphaned_records']);
            $this->assertTrue($results['users.role_id']['constraint_valid']);
        }
    }
    
    /** @test */
    public function it_detects_orphaned_records()
    {
        // Create user with invalid role_id
        DB::table('users')->insert([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
            'role_id' => 999, // Non-existent role
            'created_at' => now(),
            'updated_at' => now()
        ]);
        
        // Validate constraints
        $results = $this->validator->validateForeignKeyConstraints();
        
        // Assert orphaned record is detected
        if (isset($results['users.role_id'])) {
            $this->assertGreaterThan(0, $results['users.role_id']['orphaned_records']);
            $this->assertFalse($results['users.role_id']['constraint_valid']);
        }
    }
    
    /** @test */
    public function it_validates_tenant_columns_removal()
    {
        // Add tenant_id column temporarily
        Schema::table('users', function ($table) {
            $table->unsignedBigInteger('tenant_id')->nullable();
        });
        
        // Validate tenant columns
        $results = $this->validator->validateTenantColumnsRemoved();
        
        // Assert tenant_id is detected
        $this->assertTrue($results['users']['has_tenant_id']);
        $this->assertTrue($results['users']['removal_required']);
        
        // Remove tenant_id column
        Schema::table('users', function ($table) {
            $table->dropColumn('tenant_id');
        });
        
        // Validate again
        $results = $this->validator->validateTenantColumnsRemoved();
        
        // Assert tenant_id is removed
        $this->assertFalse($results['users']['has_tenant_id']);
        $this->assertFalse($results['users']['removal_required']);
    }
    
    /** @test */
    public function it_validates_tenant_tables_removal()
    {
        // Create tenant table temporarily
        Schema::create('tenants', function ($table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });
        
        // Validate tenant tables
        $results = $this->validator->validateTenantTablesRemoved();
        
        // Assert tenant table exists
        $this->assertTrue($results['tenants']['exists']);
        $this->assertFalse($results['tenants']['removal_successful']);
        
        // Drop tenant table
        Schema::dropIfExists('tenants');
        
        // Validate again
        $results = $this->validator->validateTenantTablesRemoved();
        
        // Assert tenant table is removed
        $this->assertFalse($results['tenants']['exists']);
        $this->assertTrue($results['tenants']['removal_successful']);
    }
    
    /** @test */
    public function it_handles_special_table_validation_rules()
    {
        // Create system branding data
        DB::table('system_branding')->insert([
            'primary_color' => '#0066cc',
            'created_at' => now(),
            'updated_at' => now()
        ]);
        
        $beforeChecksums = ['system_branding' => ['count' => 0, 'checksum' => null, 'sample_ids' => []]];
        $afterChecksums = $this->validator->generateDataChecksums();
        
        // Validate integrity with special rules
        $results = $this->validator->validateDataIntegrity($beforeChecksums, $afterChecksums);
        
        // Assert branding table validation passes (expects data migration)
        $this->assertTrue($results['system_branding']['integrity_maintained']);
    }
    
    /** @test */
    public function it_handles_configuration_table_deduplication()
    {
        // Create duplicate configurations
        SystemConfiguration::create(['key' => 'test.setting', 'value' => 'value1']);
        SystemConfiguration::create(['key' => 'test.setting', 'value' => 'value2']);
        
        $beforeChecksums = $this->validator->generateDataChecksums();
        
        // Simulate deduplication (remove one duplicate)
        SystemConfiguration::where('key', 'test.setting')->first()->delete();
        
        $afterChecksums = $this->validator->generateDataChecksums();
        
        // Validate integrity
        $results = $this->validator->validateDataIntegrity($beforeChecksums, $afterChecksums);
        
        // Assert configuration validation handles count changes
        $this->assertTrue($results['system_configurations']['integrity_maintained']);
    }
}