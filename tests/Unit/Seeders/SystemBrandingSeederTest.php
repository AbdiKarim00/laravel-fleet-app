<?php

namespace Tests\Unit\Seeders;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Database\Seeders\SystemBrandingSeeder;
use App\Models\SystemBranding;

class SystemBrandingSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_default_system_branding_configuration()
    {
        // Ensure no branding exists initially
        $this->assertDatabaseEmpty('system_branding');

        // Run the seeder
        $this->seed(SystemBrandingSeeder::class);

        // Verify branding was created
        $this->assertDatabaseCount('system_branding', 1);
        
        $branding = SystemBranding::first();
        $this->assertNotNull($branding);

        // Verify default colors are set
        $this->assertEquals('#0066cc', $branding->primary_color);
        $this->assertEquals('#666666', $branding->secondary_color);
        $this->assertEquals('#0099ff', $branding->accent_color);
        $this->assertEquals('#28a745', $branding->success_color);
        $this->assertEquals('#ffc107', $branding->warning_color);
        $this->assertEquals('#dc3545', $branding->error_color);
        $this->assertEquals('#6c757d', $branding->neutral_color);

        // Verify default fonts are set
        $this->assertEquals('Arial', $branding->primary_font);
        $this->assertEquals('Arial Bold', $branding->heading_font);
        $this->assertEquals('1.00', $branding->font_scale);

        // Verify default theme settings
        $this->assertEquals('light', $branding->default_theme);
        $this->assertTrue($branding->allow_theme_switching);

        // Verify export settings are configured
        $this->assertIsArray($branding->letterhead_config);
        $this->assertArrayHasKey('company_name', $branding->letterhead_config);
        $this->assertEquals('Fleet Management System', $branding->letterhead_config['company_name']);

        $this->assertIsArray($branding->watermark_config);
        $this->assertArrayHasKey('opacity', $branding->watermark_config);
        $this->assertEquals(0.12, $branding->watermark_config['opacity']);
    }

    public function test_does_not_duplicate_branding_on_multiple_runs()
    {
        // Run seeder twice
        $this->seed(SystemBrandingSeeder::class);
        $this->seed(SystemBrandingSeeder::class);

        // Verify only one branding configuration exists
        $this->assertDatabaseCount('system_branding', 1);
    }

    public function test_branding_configuration_has_no_tenant_references()
    {
        // Run the seeder
        $this->seed(SystemBrandingSeeder::class);

        $branding = SystemBranding::first();
        $this->assertNotNull($branding);

        // Verify no tenant-related fields exist
        $brandingAttributes = $branding->getAttributes();
        $this->assertArrayNotHasKey('tenant_id', $brandingAttributes);
        
        // Verify branding can be retrieved without tenant scoping
        $foundBranding = SystemBranding::find($branding->id);
        $this->assertNotNull($foundBranding);
        $this->assertEquals($branding->primary_color, $foundBranding->primary_color);
    }

    public function test_branding_configuration_supports_export_functionality()
    {
        // Run the seeder
        $this->seed(SystemBrandingSeeder::class);

        $branding = SystemBranding::first();
        $this->assertNotNull($branding);

        // Verify export-related configurations are present
        $this->assertNotNull($branding->letterhead_config);
        $this->assertNotNull($branding->watermark_config);

        // Test letterhead configuration
        $letterhead = $branding->letterhead_config;
        $this->assertArrayHasKey('company_name', $letterhead);
        $this->assertArrayHasKey('logo_position', $letterhead);
        $this->assertArrayHasKey('logo_width', $letterhead);
        $this->assertArrayHasKey('logo_height', $letterhead);

        // Test watermark configuration
        $watermark = $branding->watermark_config;
        $this->assertArrayHasKey('opacity', $watermark);
        $this->assertArrayHasKey('position', $watermark);
        $this->assertArrayHasKey('rotation', $watermark);
    }

    public function test_branding_provides_color_scheme_with_defaults()
    {
        // Run the seeder
        $this->seed(SystemBrandingSeeder::class);

        $branding = SystemBranding::first();
        $this->assertNotNull($branding);

        // Test the color scheme method
        $colorScheme = $branding->getColorSchemeWithDefaults();
        
        $this->assertIsArray($colorScheme);
        $this->assertArrayHasKey('primary', $colorScheme);
        $this->assertArrayHasKey('secondary', $colorScheme);
        $this->assertArrayHasKey('accent', $colorScheme);
        $this->assertArrayHasKey('success', $colorScheme);
        $this->assertArrayHasKey('warning', $colorScheme);
        $this->assertArrayHasKey('error', $colorScheme);
        $this->assertArrayHasKey('neutral', $colorScheme);

        // Verify colors match the seeded values
        $this->assertEquals('#0066cc', $colorScheme['primary']);
        $this->assertEquals('#666666', $colorScheme['secondary']);
        $this->assertEquals('#0099ff', $colorScheme['accent']);
    }
}