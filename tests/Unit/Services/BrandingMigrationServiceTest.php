<?php

namespace Tests\Unit\Services;

use Tests\TestCase;
use App\Services\BrandingMigrationService;
use App\Models\SystemBranding;
use Illuminate\Foundation\Testing\RefreshDatabase;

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

    public function test_it_provides_conflict_resolution_preview_for_empty_data()
    {
        $preview = $this->migrationService->previewConflictResolution(
            BrandingMigrationService::STRATEGY_MOST_COMPLETE
        );

        $this->assertEquals(0, $preview['tenant_count']);
        $this->assertTrue($preview['will_create_default']);
        $this->assertNull($preview['selected_branding']);
    }
}