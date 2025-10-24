<?php

namespace Tests\Feature\Services;

use Tests\TestCase;
use App\Services\BrandingMigrationService;
use App\Models\SystemBranding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;

class BrandingMigrationServiceTest extends TestCase
{
    use RefreshDatabase;

    private BrandingMigrationService $migrationService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->migrationService = new BrandingMigrationService();
    }

    public function test_it_creates_default_system_branding_when_no_tenant_branding_exists()
    {
        $result = $this->migrationService->migrateBrandingData();

        $this->assertTrue($result['success']);
        $this->assertArrayHasKey('metadata', $result);

        // Verify system branding was created
        $systemBranding = SystemBranding::first();
        $this->assertNotNull($systemBranding);
        $this->assertEquals('#0066cc', $systemBranding->primary_color);
        $this->assertEquals('light', $systemBranding->default_theme);
        $this->assertTrue($systemBranding->allow_theme_switching);
    }

    public function test_it_migrates_single_tenant_branding_successfully()
    {
        // Create tenant with branding
        $tenant = Tenant::factory()->create(['name' => 'Test Tenant']);
        $tenantBranding = TenantBranding::factory()->create([
            'tenant_id' => $tenant->id,
            'primary_color' => '#ff0000',
            'secondary_color' => '#00ff00',
            'primary_font' => 'Helvetica',
            'custom_css' => '.test { color: red; }'
        ]);

        $result = $this->migrationService->migrateBrandingData();

        $this->assertTrue($result['success']);

        // Verify system branding was created with tenant data
        $systemBranding = SystemBranding::first();
        $this->assertNotNull($systemBranding);
        $this->assertEquals('#ff0000', $systemBranding->primary_color);
        $this->assertEquals('#00ff00', $systemBranding->secondary_color);
        $this->assertEquals('Helvetica', $systemBranding->primary_font);
        $this->assertEquals('.test { color: red; }', $systemBranding->custom_css);
    }

    public function test_it_resolves_conflicts_using_first_tenant_strategy()
    {
        // Create multiple tenants with branding
        $tenant1 = Tenant::factory()->create(['name' => 'First Tenant']);
        $tenant2 = Tenant::factory()->create(['name' => 'Second Tenant']);

        $branding1 = TenantBranding::factory()->create([
            'tenant_id' => $tenant1->id,
            'primary_color' => '#ff0000'
        ]);

        $branding2 = TenantBranding::factory()->create([
            'tenant_id' => $tenant2->id,
            'primary_color' => '#00ff00'
        ]);

        $result = $this->migrationService->migrateBrandingData(
            BrandingMigrationService::STRATEGY_FIRST_TENANT
        );

        $this->assertTrue($result['success']);

        // Should use first tenant's branding
        $systemBranding = SystemBranding::first();
        $this->assertEquals('#ff0000', $systemBranding->primary_color);
        $this->assertEquals($tenant1->id, $result['metadata']['migrated_branding']['source_tenant_id']);
    }

    public function test_it_resolves_conflicts_using_last_tenant_strategy()
    {
        // Create multiple tenants with branding
        $tenant1 = Tenant::factory()->create(['name' => 'First Tenant']);
        $tenant2 = Tenant::factory()->create(['name' => 'Second Tenant']);

        $branding1 = TenantBranding::factory()->create([
            'tenant_id' => $tenant1->id,
            'primary_color' => '#ff0000',
            'created_at' => now()->subDay()
        ]);

        $branding2 = TenantBranding::factory()->create([
            'tenant_id' => $tenant2->id,
            'primary_color' => '#00ff00',
            'created_at' => now()
        ]);

        $result = $this->migrationService->migrateBrandingData(
            BrandingMigrationService::STRATEGY_LAST_TENANT
        );

        $this->assertTrue($result['success']);

        // Should use last tenant's branding
        $systemBranding = SystemBranding::first();
        $this->assertEquals('#00ff00', $systemBranding->primary_color);
        $this->assertEquals($tenant2->id, $result['metadata']['migrated_branding']['source_tenant_id']);
    }

    public function test_it_resolves_conflicts_using_most_complete_strategy()
    {
        // Create multiple tenants with different completeness levels
        $tenant1 = Tenant::factory()->create(['name' => 'Basic Tenant']);
        $tenant2 = Tenant::factory()->create(['name' => 'Complete Tenant']);

        // Basic branding
        $branding1 = TenantBranding::factory()->create([
            'tenant_id' => $tenant1->id,
            'primary_color' => '#ff0000'
        ]);

        // More complete branding
        $branding2 = TenantBranding::factory()->create([
            'tenant_id' => $tenant2->id,
            'primary_color' => '#00ff00',
            'secondary_color' => '#0000ff',
            'primary_font' => 'Helvetica',
            'custom_css' => '.test { color: blue; }',
            'export_logo_path' => 'logos/test.png',
            'letterhead_config' => ['company_name' => 'Test Company']
        ]);

        $result = $this->migrationService->migrateBrandingData(
            BrandingMigrationService::STRATEGY_MOST_COMPLETE
        );

        $this->assertTrue($result['success']);

        // Should use more complete tenant's branding
        $systemBranding = SystemBranding::first();
        $this->assertEquals('#00ff00', $systemBranding->primary_color);
        $this->assertEquals($tenant2->id, $result['metadata']['migrated_branding']['source_tenant_id']);
    }

    public function test_it_resolves_conflicts_using_manual_selection_strategy()
    {
        // Create multiple tenants with branding
        $tenant1 = Tenant::factory()->create(['name' => 'First Tenant']);
        $tenant2 = Tenant::factory()->create(['name' => 'Second Tenant']);

        $branding1 = TenantBranding::factory()->create([
            'tenant_id' => $tenant1->id,
            'primary_color' => '#ff0000'
        ]);

        $branding2 = TenantBranding::factory()->create([
            'tenant_id' => $tenant2->id,
            'primary_color' => '#00ff00'
        ]);

        $result = $this->migrationService->migrateBrandingData(
            BrandingMigrationService::STRATEGY_MANUAL_SELECT,
            $tenant2->id
        );

        $this->assertTrue($result['success']);

        // Should use manually selected tenant's branding
        $systemBranding = SystemBranding::first();
        $this->assertEquals('#00ff00', $systemBranding->primary_color);
        $this->assertEquals($tenant2->id, $result['metadata']['migrated_branding']['source_tenant_id']);
    }

    public function test_it_fails_manual_selection_without_tenant_id()
    {
        $tenant = Tenant::factory()->create();
        TenantBranding::factory()->create(['tenant_id' => $tenant->id]);

        $result = $this->migrationService->migrateBrandingData(
            BrandingMigrationService::STRATEGY_MANUAL_SELECT
        );

        $this->assertFalse($result['success']);
        $this->assertStringContains('Manual selection strategy requires a selected tenant ID', $result['message']);
    }

    public function test_it_fails_manual_selection_with_invalid_tenant_id()
    {
        $tenant = Tenant::factory()->create();
        TenantBranding::factory()->create(['tenant_id' => $tenant->id]);

        $result = $this->migrationService->migrateBrandingData(
            BrandingMigrationService::STRATEGY_MANUAL_SELECT,
            999 // Non-existent tenant
        );

        $this->assertFalse($result['success']);
        $this->assertStringContains('No branding found for tenant ID: 999', $result['message']);
    }

    public function test_it_preserves_all_branding_settings_including_export_configurations()
    {
        $tenant = Tenant::factory()->create();
        $tenantBranding = TenantBranding::factory()->create([
            'tenant_id' => $tenant->id,
            'primary_color' => '#ff0000',
            'export_logo_path' => 'logos/test.png',
            'export_watermark_path' => 'watermarks/test.png',
            'letterhead_config' => [
                'company_name' => 'Test Company',
                'address' => '123 Test St',
                'logo_width' => 200
            ],
            'watermark_config' => [
                'opacity' => 0.15,
                'rotation' => 30,
                'text' => 'CONFIDENTIAL'
            ],
            'export_font_settings' => [
                'base_font_size' => 14,
                'heading_font_size' => 18
            ]
        ]);

        $result = $this->migrationService->migrateBrandingData();

        $this->assertTrue($result['success']);

        $systemBranding = SystemBranding::first();
        $this->assertEquals('logos/test.png', $systemBranding->export_logo_path);
        $this->assertEquals('watermarks/test.png', $systemBranding->export_watermark_path);
        
        $letterheadConfig = $systemBranding->letterhead_config;
        $this->assertEquals('Test Company', $letterheadConfig['company_name']);
        $this->assertEquals('123 Test St', $letterheadConfig['address']);
        $this->assertEquals(200, $letterheadConfig['logo_width']);

        $watermarkConfig = $systemBranding->watermark_config;
        $this->assertEquals(0.15, $watermarkConfig['opacity']);
        $this->assertEquals(30, $watermarkConfig['rotation']);
        $this->assertEquals('CONFIDENTIAL', $watermarkConfig['text']);

        $fontSettings = $systemBranding->export_font_settings;
        $this->assertEquals(14, $fontSettings['base_font_size']);
        $this->assertEquals(18, $fontSettings['heading_font_size']);
    }

    public function test_it_provides_conflict_resolution_preview()
    {
        // Create multiple tenants with different branding
        $tenant1 = Tenant::factory()->create(['name' => 'Basic Tenant']);
        $tenant2 = Tenant::factory()->create(['name' => 'Complete Tenant']);

        TenantBranding::factory()->create([
            'tenant_id' => $tenant1->id,
            'primary_color' => '#ff0000'
        ]);

        TenantBranding::factory()->create([
            'tenant_id' => $tenant2->id,
            'primary_color' => '#00ff00',
            'custom_css' => '.test { color: blue; }',
            'export_logo_path' => 'logos/test.png'
        ]);

        $preview = $this->migrationService->previewConflictResolution(
            BrandingMigrationService::STRATEGY_MOST_COMPLETE
        );

        $this->assertEquals(2, $preview['tenant_count']);
        $this->assertFalse($preview['will_create_default']);
        $this->assertEquals($tenant2->id, $preview['selected_branding']['tenant_id']);
        $this->assertGreaterThan(0, $preview['selected_branding']['completeness_score']);
        $this->assertCount(2, $preview['all_brandings']);
    }

    public function test_it_provides_available_strategies()
    {
        $strategies = BrandingMigrationService::getAvailableStrategies();

        $this->assertArrayHasKey(BrandingMigrationService::STRATEGY_FIRST_TENANT, $strategies);
        $this->assertArrayHasKey(BrandingMigrationService::STRATEGY_LAST_TENANT, $strategies);
        $this->assertArrayHasKey(BrandingMigrationService::STRATEGY_MOST_COMPLETE, $strategies);
        $this->assertArrayHasKey(BrandingMigrationService::STRATEGY_MANUAL_SELECT, $strategies);

        foreach ($strategies as $strategy) {
            $this->assertArrayHasKey('name', $strategy);
            $this->assertArrayHasKey('description', $strategy);
        }
    }

    public function test_it_validates_migrated_data()
    {
        $tenant = Tenant::factory()->create();
        TenantBranding::factory()->create([
            'tenant_id' => $tenant->id,
            'primary_color' => '#ff0000'
        ]);

        $result = $this->migrationService->migrateBrandingData();

        $this->assertTrue($result['success']);
        $this->assertArrayHasKey('metadata', $result);
        $this->assertEquals('completed', $result['metadata']['migration_status']);
    }

    public function test_it_handles_missing_branding_files_gracefully()
    {
        $tenant = Tenant::factory()->create();
        TenantBranding::factory()->create([
            'tenant_id' => $tenant->id,
            'export_logo_path' => 'non-existent/logo.png',
            'export_watermark_path' => 'non-existent/watermark.png'
        ]);

        $result = $this->migrationService->migrateBrandingData();

        $this->assertTrue($result['success']);
        $this->assertArrayHasKey('missing_files', $result['metadata']);
        $this->assertCount(2, $result['metadata']['missing_files']);
    }

    public function test_it_logs_migration_operations()
    {
        Log::shouldReceive('info')
            ->with('Starting branding data migration', \Mockery::any())
            ->once();

        Log::shouldReceive('info')
            ->with('No tenant branding configurations found, creating default system branding')
            ->once();

        Log::shouldReceive('info')
            ->with('Created default system branding', \Mockery::any())
            ->once();

        Log::shouldReceive('info')
            ->with('Branding data migration completed successfully', \Mockery::any())
            ->once();

        $this->migrationService->migrateBrandingData();
    }
}