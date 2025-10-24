<?php

namespace Tests\Unit\Services;

use Tests\TestCase;
use App\Services\DataBackupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class DataBackupServiceTest extends TestCase
{
    use RefreshDatabase;

    private DataBackupService $backupService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->backupService = new DataBackupService();
    }

    public function test_it_handles_empty_tables_gracefully()
    {
        // No tenant data exists
        $result = $this->backupService->createBackup();

        $this->assertTrue($result['success']);
        $this->assertEquals(0, $result['metadata']['total_records']);

        // Verify backup tables exist but are empty
        if (Schema::hasTable('tenants')) {
            $this->assertTrue(Schema::hasTable('backup_tenants'));
            $this->assertEquals(0, DB::table('backup_tenants')->count());
        }
    }

    public function test_it_provides_backup_status_information()
    {
        // Clean up any existing backup tables first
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

        // Initially no backup
        $status = $this->backupService->getBackupStatus();
        $this->assertFalse($status['backup_exists']);
        $this->assertEquals(0, $status['total_records']);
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