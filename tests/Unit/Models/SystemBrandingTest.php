<?php

namespace Tests\Unit\Models;

use App\Models\SystemBranding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SystemBrandingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Run the migration
        $this->artisan('migrate');
    }

    /** @test */
    public function it_can_create_a_system_branding_instance()
    {
        $branding = SystemBranding::factory()->create();
        
        $this->assertInstanceOf(SystemBranding::class, $branding);
        $this->assertDatabaseHas('system_branding', [
            'id' => $branding->id,
        ]);
    }

    /** @test */
    public function it_can_get_current_branding_configuration()
    {
        // Test when no branding exists - should create default
        $branding = SystemBranding::current();
        
        $this->assertInstanceOf(SystemBranding::class, $branding);
        $this->assertEquals('#0066cc', $branding->primary_color);
        $this->assertEquals('light', $branding->default_theme);
        $this->assertTrue($branding->allow_theme_switching);
    }

    /** @test */
    public function it_returns_existing_branding_when_current_is_called()
    {
        $existingBranding = SystemBranding::factory()->create([
            'primary_color' => '#ff0000',
        ]);
        
        $currentBranding = SystemBranding::current();
        
        $this->assertEquals($existingBranding->id, $currentBranding->id);
        $this->assertEquals('#ff0000', $currentBranding->primary_color);
    }

    /** @test */
    public function it_can_create_default_branding_configuration()
    {
        $branding = SystemBranding::createDefault();
        
        $this->assertInstanceOf(SystemBranding::class, $branding);
        $this->assertEquals('#0066cc', $branding->primary_color);
        $this->assertEquals('#666666', $branding->secondary_color);
        $this->assertEquals('#0099ff', $branding->accent_color);
        $this->assertEquals('Arial', $branding->primary_font);
        $this->assertEquals('Arial Bold', $branding->heading_font);
        $this->assertEquals(1.0, $branding->font_scale);
        $this->assertEquals('light', $branding->default_theme);
        $this->assertTrue($branding->allow_theme_switching);
        
        // Check letterhead config
        $letterheadConfig = $branding->letterhead_config;
        $this->assertEquals('Fleet Management System', $letterheadConfig['company_name']);
        $this->assertEquals('top-left', $letterheadConfig['logo_position']);
        $this->assertEquals(150, $letterheadConfig['logo_width']);
        
        // Check watermark config
        $watermarkConfig = $branding->watermark_config;
        $this->assertEquals('CONFIDENTIAL', $watermarkConfig['text']);
        $this->assertEquals(0.12, $watermarkConfig['opacity']);
        $this->assertEquals('center', $watermarkConfig['position']);
    }

    /** @test */
    public function it_can_update_branding_configuration()
    {
        $branding = SystemBranding::factory()->create();
        
        $updateData = [
            'primary_color' => '#ff0000',
            'secondary_color' => '#00ff00',
            'primary_font' => 'Helvetica',
        ];
        
        $result = $branding->updateBranding($updateData);
        
        $this->assertTrue($result);
        $this->assertEquals('#ff0000', $branding->fresh()->primary_color);
        $this->assertEquals('#00ff00', $branding->fresh()->secondary_color);
        $this->assertEquals('Helvetica', $branding->fresh()->primary_font);
    }

    /** @test */
    public function it_validates_configuration_before_updating()
    {
        $branding = SystemBranding::factory()->create();
        
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid branding configuration');
        
        $branding->updateBranding([
            'primary_color' => 'invalid-color',
        ]);
    }

    /** @test */
    public function it_can_reset_to_default_values()
    {
        $branding = SystemBranding::factory()->create([
            'primary_color' => '#ff0000',
            'custom_css' => 'body { background: red; }',
        ]);
        
        $result = $branding->resetToDefaults();
        
        $this->assertTrue($result);
        $this->assertEquals('#0066cc', $branding->fresh()->primary_color);
        $this->assertNull($branding->fresh()->custom_css);
    }

    /** @test */
    public function it_can_detect_custom_branding()
    {
        // Default branding should not be considered custom
        $defaultBranding = SystemBranding::createDefault();
        $this->assertFalse($defaultBranding->hasCustomBranding());
        
        // Branding with custom colors should be considered custom
        $customBranding = SystemBranding::factory()->create([
            'primary_color' => '#ff0000',
        ]);
        $this->assertTrue($customBranding->hasCustomBranding());
        
        // Branding with custom CSS should be considered custom
        $cssCustomBranding = SystemBranding::factory()->create([
            'custom_css' => 'body { background: blue; }',
        ]);
        $this->assertTrue($cssCustomBranding->hasCustomBranding());
    }

    /** @test */
    public function it_can_get_letterhead_config_with_defaults()
    {
        $branding = SystemBranding::factory()->create([
            'letterhead_config' => [
                'company_name' => 'Test Company',
                'logo_width' => 200,
            ],
        ]);
        
        $config = $branding->getLetterheadConfigWithDefaults();
        
        $this->assertEquals('Test Company', $config['company_name']);
        $this->assertEquals(200, $config['logo_width']);
        $this->assertEquals('top-left', $config['logo_position']); // Default value
        $this->assertEquals(50, $config['logo_height']); // Default value
    }

    /** @test */
    public function it_can_get_watermark_config_with_defaults()
    {
        $branding = SystemBranding::factory()->create([
            'watermark_config' => [
                'text' => 'DRAFT',
                'opacity' => 0.2,
            ],
        ]);
        
        $config = $branding->getWatermarkConfigWithDefaults();
        
        $this->assertEquals('DRAFT', $config['text']);
        $this->assertEquals(0.2, $config['opacity']);
        $this->assertEquals('center', $config['position']); // Default value
        $this->assertEquals(45, $config['rotation']); // Default value
    }

    /** @test */
    public function it_can_get_color_scheme_with_defaults()
    {
        $branding = SystemBranding::factory()->create([
            'primary_color' => '#ff0000',
            'secondary_color' => null,
        ]);
        
        $colors = $branding->getColorSchemeWithDefaults();
        
        $this->assertEquals('#ff0000', $colors['primary']);
        $this->assertEquals('#666666', $colors['secondary']); // Default value
        $this->assertEquals('#ffffff', $colors['background']); // Always default
    }

    /** @test */
    public function it_can_get_font_settings_with_defaults()
    {
        $branding = SystemBranding::factory()->create([
            'primary_font' => 'Helvetica',
            'font_scale' => 1.2,
            'export_font_settings' => [
                'base_font_size' => 14,
            ],
        ]);
        
        $fonts = $branding->getFontSettingsWithDefaults();
        
        $this->assertEquals('Helvetica', $fonts['primary_font']);
        $this->assertEquals(1.2, $fonts['font_scale']);
        $this->assertEquals(14, $fonts['base_font_size']);
        $this->assertEquals(16, $fonts['heading_font_size']); // Default value
    }

    /** @test */
    public function it_can_generate_css_variables()
    {
        $branding = SystemBranding::factory()->create([
            'primary_color' => '#ff0000',
            'primary_font' => 'Helvetica',
            'custom_css' => '.custom { color: blue; }',
        ]);
        
        $css = $branding->getCssVariables();
        
        $this->assertStringContainsString('--color-primary: #ff0000;', $css);
        $this->assertStringContainsString('--font-primary: \'Helvetica\';', $css);
        $this->assertStringContainsString('.custom { color: blue; }', $css);
    }

    /** @test */
    public function it_validates_configuration_integrity()
    {
        $branding = SystemBranding::factory()->make([
            'primary_color' => 'invalid-color',
            'font_scale' => 3.0, // Out of range
            'custom_css' => 'body { background: url(javascript:alert("xss")); }',
        ]);
        
        $errors = $branding->validateIntegrity();
        
        $this->assertNotEmpty($errors);
        $this->assertContains('Invalid color format for primary_color: invalid-color', $errors);
        $this->assertContains('Font scale must be between 0.5 and 2.0', $errors);
        $this->assertContains('Custom CSS contains potentially dangerous content', $errors);
    }

    /** @test */
    public function it_detects_dangerous_css_content()
    {
        $branding = SystemBranding::factory()->create([
            'custom_css' => 'body { background: url(javascript:alert("xss")); }',
        ]);
        
        $errors = $branding->validateIntegrity();
        
        $this->assertContains('Custom CSS contains potentially dangerous content', $errors);
    }

    /** @test */
    public function it_detects_dangerous_js_content()
    {
        $branding = SystemBranding::factory()->create([
            'custom_js' => 'eval("alert(\'xss\')");',
        ]);
        
        $errors = $branding->validateIntegrity();
        
        $this->assertContains('Custom JS contains potentially dangerous content', $errors);
    }

    /** @test */
    public function it_can_check_if_logo_exists()
    {
        // Create a temporary file for testing
        $logoPath = 'test-logo.png';
        $fullPath = storage_path('app/' . $logoPath);
        
        // Ensure directory exists
        $directory = dirname($fullPath);
        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }
        
        file_put_contents($fullPath, 'fake-image-content');
        
        $branding = SystemBranding::factory()->create([
            'export_logo_path' => $logoPath,
        ]);
        
        $this->assertTrue($branding->hasLogo());
        
        // Clean up
        unlink($fullPath);
        
        $this->assertFalse($branding->hasLogo());
    }

    /** @test */
    public function it_can_check_if_watermark_exists()
    {
        // Create a temporary file for testing
        $watermarkPath = 'test-watermark.png';
        $fullPath = storage_path('app/' . $watermarkPath);
        
        // Ensure directory exists
        $directory = dirname($fullPath);
        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }
        
        file_put_contents($fullPath, 'fake-image-content');
        
        $branding = SystemBranding::factory()->create([
            'export_watermark_path' => $watermarkPath,
        ]);
        
        $this->assertTrue($branding->hasWatermark());
        
        // Clean up
        unlink($fullPath);
        
        $this->assertFalse($branding->hasWatermark());
    }

    /** @test */
    public function it_can_get_logo_and_watermark_paths()
    {
        $branding = SystemBranding::factory()->create([
            'export_logo_path' => 'logos/test-logo.png',
            'export_watermark_path' => 'watermarks/test-watermark.png',
        ]);
        
        $this->assertEquals(storage_path('app/logos/test-logo.png'), $branding->logo_full_path);
        $this->assertEquals(storage_path('app/watermarks/test-watermark.png'), $branding->watermark_full_path);
        $this->assertEquals(asset('storage/logos/test-logo.png'), $branding->logo_url);
        $this->assertEquals(asset('storage/watermarks/test-watermark.png'), $branding->watermark_url);
    }

    /** @test */
    public function it_returns_default_colors()
    {
        $colors = SystemBranding::getDefaultColors();
        
        $this->assertIsArray($colors);
        $this->assertEquals('#0066cc', $colors['primary_color']);
        $this->assertEquals('#666666', $colors['secondary_color']);
        $this->assertEquals('#0099ff', $colors['accent_color']);
        $this->assertEquals('#28a745', $colors['success_color']);
        $this->assertEquals('#ffc107', $colors['warning_color']);
        $this->assertEquals('#dc3545', $colors['error_color']);
        $this->assertEquals('#6c757d', $colors['neutral_color']);
    }

    /** @test */
    public function it_returns_validation_rules()
    {
        $rules = SystemBranding::getValidationRules();
        
        $this->assertIsArray($rules);
        $this->assertArrayHasKey('primary_color', $rules);
        $this->assertArrayHasKey('primary_font', $rules);
        $this->assertArrayHasKey('font_scale', $rules);
        $this->assertArrayHasKey('default_theme', $rules);
    }

    /** @test */
    public function it_casts_attributes_correctly()
    {
        $branding = SystemBranding::factory()->create([
            'letterhead_config' => ['test' => 'value'],
            'watermark_config' => ['opacity' => 0.5],
            'export_font_settings' => ['size' => 12],
            'metadata' => ['version' => '1.0'],
            'font_scale' => 1.25,
            'allow_theme_switching' => true,
        ]);
        
        $this->assertIsArray($branding->letterhead_config);
        $this->assertIsArray($branding->watermark_config);
        $this->assertIsArray($branding->export_font_settings);
        $this->assertIsArray($branding->metadata);
        $this->assertTrue(is_numeric($branding->font_scale));
        $this->assertIsBool($branding->allow_theme_switching);
    }
}