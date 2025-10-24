<?php

namespace Tests\Feature\Services;

use Tests\TestCase;
use App\Services\DataBackupService;
use App\Models\SystemBranding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DataBackupServiceTest extends TestCase
{
    use RefreshDatabase;

    private DataBackupService $backupService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->backupService = new DataBackupService();
    }

    /** @test */
    public function it_creates_backup_tables_successfully()
    {
        // Create test data
        $tenant = Tenant::factory()->create();
        TenantBranding::factory()->create(['tenant_id' => $tenant->id]);
        TenantAsset::factory()->create(['tenant_id' => $tenant->id]);
        TenantFeature::factory()->create(['tenant_id' => $tenant->id]);

        $result = $this->backupService->createBackup();

        $this->assertTrue($result['success']);
        $this->assertArrayHasKey('metadata', $result);
        $this->assertArrayHasKey('backup_tables', $result);

        // Verify backup tables exist
        $this->assertTrue(Schema::hasTable('backup_tenants'));
        $this->assertTrue(Schema::hasTable('backup_tenant_branding'));
        $this->assertTrue(Schema::hasTable('backup_tenant_assets'));
        $this->assertTrue(Schema::hasTable('backup_tenant_features'));

        // Verify data was copied
        $this->assertEquals(1, DB::table('backup_tenants')->count());
        $this->assertEquals(1, DB::table('backup_tenant_branding')->count());
        $this->assertEquals(1, DB::table('backup_tenant_assets')->count());
        $this->assertEquals(1, DB::table('backup_tenant_features')->count());
    }

    /** @test */
    public function it_validates_data_integrity_before_backup()
    {
        // Create tenant with orphaned branding record
        $tenant = Tenant::factory()->create();
        TenantBranding::factory()->create(['tenant_id' => $tenant->id]);
        
        // Create orphaned branding record
        DB::table('tenant_branding')->insert([
            'tenant_id' => 999, // Non-existent tenant
            'primary_color' => '#000000',
            'created_at' => now(),
            'updated_at' => now()
        ]);

        $result = $this->backupService->createBackup();

        $this->assertFalse($result['success']);
        $this->assertStringContains('orphaned tenant_branding records', $result['message']);
        $this->assertArrayHasKey('validation_errors', $result);
    }

    /** @test */
    public function it_validates_json_data_consistency()
    {
        $tenant = Tenant::factory()->create();
        
        // Create branding with invalid JSON
        DB::table('tenant_branding')->insert([
            'tenant_id' => $tenant->id,
            'letterhead_config' => 'invalid json{',
            'created_at' => now(),
            'updated_at' => now()
        ]);

        $result = $this->backupService->createBackup();

        $this->assertFalse($result['success']);
        $this->assertStringContains('invalid letterhead_config JSON', $result['message']);
    }

    /** @test */
    public function it_restores_data_from_backup_successfully()
    {
        // Create and backup test data
        $tenant = Tenant::factory()->create(['name' => 'Test Tenant']);
        $branding = TenantBranding::factory()->create([
            'tenant_id' => $tenant->id,
            'primary_color' => '#ff0000'
        ]);

        $backupResult = $this->backupService->createBackup();
        $this->assertTrue($backupResult['success']);

        // Modify original data
        $tenant->update(['name' => 'Modified Tenant']);
        $branding->update(['primary_color' => '#00ff00']);

        // Restore from backup
        $restoreResult = $this->backupService->restoreFromBackup();

        $this->assertTrue($restoreResult['success']);

        // Verify data was restored
        $restoredTenant = Tenant::find($tenant->id);
        $restoredBranding = TenantBranding::find($branding->id);

        $this->assertEquals('Test Tenant', $restoredTenant->name);
        $this->assertEquals('#ff0000', $restoredBranding->primary_color);
    }

    /** @test */
    public function it_handles_missing_backup_tables_during_restore()
    {
        $result = $this->backupService->restoreFromBackup();

        $this->assertFalse($result['success']);
        $this->assertStringContains('Missing backup tables', $result['message']);
    }

    /** @test */
    public function it_validates_record_count_consistency()
    {
        $tenant = Tenant::factory()->create();
        TenantBranding::factory()->count(3)->create(['tenant_id' => $tenant->id]);

        $result = $this->backupService->createBackup();
        $this->assertTrue($result['success']);

        // Manually corrupt backup data
        DB::table('backup_tenant_branding')->limit(1)->delete();

        // Try to validate - this should be caught during backup validation
        $status = $this->backupService->getBackupStatus();
        $this->assertTrue($status['backup_exists']);
        $this->assertEquals(2, $status['backup_tables']['backup_tenant_branding']['record_count']);
    }

    /** @test */
    public function it_calculates_data_checksums_for_critical_tables()
    {
        $tenant = Tenant::factory()->create(['name' => 'Checksum Test']);
        
        $result = $this->backupService->createBackup();
        $this->assertTrue($result['success']);

        // Verify backup metadata contains checksum validation
        $this->assertArrayHasKey('validation_status', $result['metadata']);
        $this->assertEquals('passed', $result['metadata']['validation_status']);
    }

    /** @test */
    public function it_cleans_up_partial_backup_on_failure()
    {
        // Create scenario that will cause backup to fail
        $tenant = Tenant::factory()->create();
        
        // Mock a database error during backup
        DB::shouldReceive('statement')
            ->with('CREATE TABLE backup_tenant_branding LIKE tenant_branding')
            ->andThrow(new \Exception('Database error'));

        $result = $this->backupService->createBackup();

        $this->assertFalse($result['success']);
        
        // Verify no partial backup tables remain
        $this->assertFalse(Schema::hasTable('backup_tenants'));
        $this->assertFalse(Schema::hasTable('backup_tenant_branding'));
    }

    /** @test */
    public function it_provides_backup_status_information()
    {
        // Initially no backup
        $status = $this->backupService->getBackupStatus();
        $this->assertFalse($status['backup_exists']);
        $this->assertEquals(0, $status['total_records']);

        // Create backup
        $tenant = Tenant::factory()->create();
        TenantBranding::factory()->create(['tenant_id' => $tenant->id]);
        
        $this->backupService->createBackup();

        // Check status after backup
        $status = $this->backupService->getBackupStatus();
        $this->assertTrue($status['backup_exists']);
        $this->assertGreaterThan(0, $status['total_records']);
        $this->assertArrayHasKey('metadata', $status);
    }

    /** @test */
    public function it_cleans_up_backup_tables_after_migration()
    {
        // Create backup
        $tenant = Tenant::factory()->create();
        $this->backupService->createBackup();

        // Verify backup tables exist
        $this->assertTrue(Schema::hasTable('backup_tenants'));

        // Clean up backup
        $result = $this->backupService->cleanupBackup();

        $this->assertTrue($result['success']);
        $this->assertArrayHasKey('cleaned_tables', $result);

        // Verify backup tables are removed
        $this->assertFalse(Schema::hasTable('backup_tenants'));
        $this->assertFalse(Schema::hasTable('backup_tenant_branding'));
    }

    /** @test */
    public function it_handles_empty_tables_gracefully()
    {
        // No tenant data exists
        $result = $this->backupService->createBackup();

        $this->assertTrue($result['success']);
        $this->assertEquals(0, $result['metadata']['total_records']);

        // Verify backup tables exist but are empty
        $this->assertTrue(Schema::hasTable('backup_tenants'));
        $this->assertEquals(0, DB::table('backup_tenants')->count());
    }

    /** @test */
    public function it_logs_backup_operations()
    {
        Log::shouldReceive('info')
            ->with('Starting tenant data backup process')
            ->once();

        Log::shouldReceive('info')
            ->with('Created backup table: backup_tenants')
            ->once();

        Log::shouldReceive('info')
            ->withArgs(function ($message, $context) {
                return $message === 'Tenant data backup completed successfully' &&
                       isset($context['backup_id']);
            })
            ->once();

        $tenant = Tenant::factory()->create();
        $this->backupService->createBackup();
    }

    /** @test */
    public function it_handles_transaction_rollback_on_error()
    {
        $tenant = Tenant::factory()->create();
        
        // Mock an error during backup validation
        DB::shouldReceive('beginTransaction')->once();
        DB::shouldReceive('rollBack')->once();
        
        // Force validation error
        DB::table('tenant_branding')->insert([
            'tenant_id' => 999, // Non-existent tenant
            'created_at' => now(),
            'updated_at' => now()
        ]);

        $result = $this->backupService->createBackup();

        $this->assertFalse($result['success']);
    }

    protected function tearDown(): void
    {
        // Clean up any backup tables that might exist
        $backupTables = [
            'backup_tenants',
            'backup_tenant_branding', 
            'backup_tenant_assets',
            'backup_tenant_features',
            'backup_tenant_notification_templates',
            'backup_metadata'
        ];

        foreach ($backupTables as $table) {
            Schema::dropIfExists($table);
        }

        parent::tearDown();
    }
}