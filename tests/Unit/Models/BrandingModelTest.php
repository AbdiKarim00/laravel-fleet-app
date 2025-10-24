<?php

namespace Tests\Unit\Models;

use App\Models\BrandingModel;
use App\Models\SystemBranding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BrandingModelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Run the migration
        $this->artisan('migrate');
    }

    /** @test */
    public function it_provides_default_letterhead_configuration()
    {
        $branding = SystemBranding::factory()->create([
            'letterhead_config' => null,
        ]);
        
        $config = $branding->getLetterheadConfigWithDefaults();
        
        $this->assertIsArray($config);
        $this->assertEquals('', $config['company_name']);
        $this->assertEquals('', $config['address']);
        $this->assertEquals('top-left', $config['logo_position']);
        $this->assertEquals(150, $config['logo_width']);
        $this->assertEquals(50, $config['logo_height']);
        $this->assertEquals(80, $config['header_height']);
        $this->assertFalse($config['include_border']);
        $this->assertEquals('#000000', $config['border_color']);
        $this->assertEquals('#000000', $config['text_color']);
        $this->assertEquals('#ffffff', $config['background_color']);
    }

    /** @test */
    public function it_merges_custom_letterhead_configuration_with_defaults()
    {
        $customConfig = [
            'company_name' => 'Test Company',
            'logo_width' => 200,
            'include_border' => true,
        ];
        
        $branding = SystemBranding::factory()->create([
            'letterhead_config' => $customConfig,
        ]);
        
        $config = $branding->getLetterheadConfigWithDefaults();
        
        $this->assertEquals('Test Company', $config['company_name']);
        $this->assertEquals(200, $config['logo_width']);
        $this->assertTrue($config['include_border']);
        $this->assertEquals(50, $config['logo_height']); // Default value
        $this->assertEquals('top-left', $config['logo_position']); // Default value
    }

    /** @test */
    public function it_provides_default_watermark_configuration()
    {
        $branding = SystemBranding::factory()->create([
            'watermark_config' => null,
        ]);
        
        $config = $branding->getWatermarkConfigWithDefaults();
        
        $this->assertIsArray($config);
        $this->assertEquals('', $config['text']);
        $this->assertEquals(0.12, $config['opacity']);
        $this->assertEquals('center', $config['position']);
        $this->assertEquals(45, $config['rotation']);
        $this->assertEquals(48, $config['font_size']);
        $this->assertEquals('Arial', $config['font_family']);
        $this->assertEquals('#cccccc', $config['color']);
        $this->assertFalse($config['repeat']);
        $this->assertEquals(200, $config['spacing_x']);
        $this->assertEquals(200, $config['spacing_y']);
    }

    /** @test */
    public function it_merges_custom_watermark_configuration_with_defaults()
    {
        $customConfig = [
            'text' => 'CONFIDENTIAL',
            'opacity' => 0.25,
            'rotation' => 30,
        ];
        
        $branding = SystemBranding::factory()->create([
            'watermark_config' => $customConfig,
        ]);
        
        $config = $branding->getWatermarkConfigWithDefaults();
        
        $this->assertEquals('CONFIDENTIAL', $config['text']);
        $this->assertEquals(0.25, $config['opacity']);
        $this->assertEquals(30, $config['rotation']);
        $this->assertEquals('center', $config['position']); // Default value
        $this->assertEquals(48, $config['font_size']); // Default value
    }

    /** @test */
    public function it_provides_default_color_scheme()
    {
        $branding = SystemBranding::factory()->make([
            'primary_color' => null,
            'secondary_color' => null,
            'accent_color' => null,
        ]);
        
        $colors = $branding->getColorSchemeWithDefaults();
        
        $this->assertIsArray($colors);
        $this->assertEquals('#0066cc', $colors['primary']);
        $this->assertEquals('#666666', $colors['secondary']);
        $this->assertEquals('#0099ff', $colors['accent']);
        $this->assertEquals('#28a745', $colors['success']);
        $this->assertEquals('#ffc107', $colors['warning']);
        $this->assertEquals('#dc3545', $colors['error']);
        $this->assertEquals('#6c757d', $colors['neutral']);
        $this->assertEquals('#ffffff', $colors['background']);
        $this->assertEquals('#000000', $colors['text']);
        $this->assertEquals('#cccccc', $colors['border']);
        $this->assertEquals('#f8f9fa', $colors['header']);
        $this->assertEquals('#f8f9fa', $colors['footer']);
    }

    /** @test */
    public function it_uses_custom_colors_when_available()
    {
        $branding = SystemBranding::factory()->create([
            'primary_color' => '#ff0000',
            'secondary_color' => '#00ff00',
            'accent_color' => '#0000ff',
        ]);
        
        $colors = $branding->getColorSchemeWithDefaults();
        
        $this->assertEquals('#ff0000', $colors['primary']);
        $this->assertEquals('#00ff00', $colors['secondary']);
        $this->assertEquals('#0000ff', $colors['accent']);
        $this->assertEquals('#28a745', $colors['success']); // Default value
    }

    /** @test */
    public function it_provides_default_font_settings()
    {
        $branding = SystemBranding::factory()->make([
            'primary_font' => null,
            'heading_font' => null,
            'font_scale' => null,
            'export_font_settings' => null,
        ]);
        
        $fonts = $branding->getFontSettingsWithDefaults();
        
        $this->assertIsArray($fonts);
        $this->assertEquals('Arial', $fonts['primary_font']);
        $this->assertEquals('Arial Bold', $fonts['heading_font']);
        $this->assertEquals('Courier New', $fonts['monospace_font']);
        $this->assertEquals(12, $fonts['base_font_size']);
        $this->assertEquals(16, $fonts['heading_font_size']);
        $this->assertEquals(10, $fonts['small_font_size']);
        $this->assertEquals(1.4, $fonts['line_height']);
        $this->assertEquals(1.0, $fonts['font_scale']);
    }

    /** @test */
    public function it_merges_custom_font_settings_with_defaults()
    {
        $branding = SystemBranding::factory()->create([
            'primary_font' => 'Helvetica',
            'heading_font' => 'Helvetica Bold',
            'font_scale' => 1.2,
            'export_font_settings' => [
                'base_font_size' => 14,
                'line_height' => 1.6,
            ],
        ]);
        
        $fonts = $branding->getFontSettingsWithDefaults();
        
        $this->assertEquals('Helvetica', $fonts['primary_font']);
        $this->assertEquals('Helvetica Bold', $fonts['heading_font']);
        $this->assertEquals(1.2, $fonts['font_scale']);
        $this->assertEquals(14, $fonts['base_font_size']);
        $this->assertEquals(1.6, $fonts['line_height']);
        $this->assertEquals(16, $fonts['heading_font_size']); // Default value
    }

    /** @test */
    public function it_validates_logo_file_existence()
    {
        $branding = SystemBranding::factory()->create([
            'export_logo_path' => 'non-existent-logo.png',
        ]);
        
        $errors = $branding->validateConfiguration();
        
        $this->assertContains('Export logo file does not exist', $errors);
    }

    /** @test */
    public function it_validates_watermark_file_existence()
    {
        $branding = SystemBranding::factory()->create([
            'export_watermark_path' => 'non-existent-watermark.png',
        ]);
        
        $errors = $branding->validateConfiguration();
        
        $this->assertContains('Export watermark file does not exist', $errors);
    }

    /** @test */
    public function it_validates_letterhead_logo_dimensions()
    {
        $branding = SystemBranding::factory()->create([
            'letterhead_config' => [
                'logo_width' => -10,
                'logo_height' => 0,
            ],
        ]);
        
        $errors = $branding->validateConfiguration();
        
        $this->assertContains('Logo width must be a positive number', $errors);
        $this->assertContains('Logo height must be a positive number', $errors);
    }

    /** @test */
    public function it_validates_watermark_opacity_range()
    {
        $branding = SystemBranding::factory()->create([
            'watermark_config' => [
                'opacity' => 1.5,
            ],
        ]);
        
        $errors = $branding->validateConfiguration();
        
        $this->assertContains('Watermark opacity must be between 0 and 1', $errors);
    }

    /** @test */
    public function it_validates_watermark_rotation_range()
    {
        $branding = SystemBranding::factory()->create([
            'watermark_config' => [
                'rotation' => 400,
            ],
        ]);
        
        $errors = $branding->validateConfiguration();
        
        $this->assertContains('Watermark rotation must be between -360 and 360 degrees', $errors);
    }

    /** @test */
    public function it_validates_color_format()
    {
        $branding = SystemBranding::factory()->make([
            'primary_color' => 'invalid-color',
            'secondary_color' => '#gggggg',
            'accent_color' => '#12345',
        ]);
        
        $errors = $branding->validateConfiguration();
        
        $this->assertContains('Invalid color format for primary_color: invalid-color', $errors);
        $this->assertContains('Invalid color format for secondary_color: #gggggg', $errors);
        $this->assertContains('Invalid color format for accent_color: #12345', $errors);
    }

    /** @test */
    public function it_validates_font_scale_range()
    {
        $branding = SystemBranding::factory()->create([
            'font_scale' => 3.0,
        ]);
        
        $errors = $branding->validateConfiguration();
        
        $this->assertContains('Font scale must be between 0.5 and 2.0', $errors);
    }

    /** @test */
    public function it_validates_export_font_size_range()
    {
        $branding = SystemBranding::factory()->create([
            'export_font_settings' => [
                'base_font_size' => 100,
            ],
        ]);
        
        $errors = $branding->validateConfiguration();
        
        $this->assertContains('Base font size must be between 8 and 72', $errors);
    }

    /** @test */
    public function it_returns_empty_errors_for_valid_configuration()
    {
        $branding = SystemBranding::factory()->make([
            'primary_color' => '#ff0000',
            'secondary_color' => '#00ff00',
            'accent_color' => '#0000ff',
            'success_color' => '#28a745',
            'warning_color' => '#ffc107',
            'error_color' => '#dc3545',
            'neutral_color' => '#6c757d',
            'font_scale' => 1.2,
            'export_logo_path' => null,
            'export_watermark_path' => null,
            'letterhead_config' => [
                'logo_width' => 150,
                'logo_height' => 50,
            ],
            'watermark_config' => [
                'opacity' => 0.15,
                'rotation' => 45,
            ],
            'export_font_settings' => [
                'base_font_size' => 12,
            ],
        ]);
        
        $errors = $branding->validateConfiguration();
        
        $this->assertEmpty($errors);
    }

    /** @test */
    public function it_returns_default_colors_array()
    {
        $colors = BrandingModel::getDefaultColors();
        
        $this->assertIsArray($colors);
        $this->assertArrayHasKey('primary_color', $colors);
        $this->assertArrayHasKey('secondary_color', $colors);
        $this->assertArrayHasKey('accent_color', $colors);
        $this->assertArrayHasKey('success_color', $colors);
        $this->assertArrayHasKey('warning_color', $colors);
        $this->assertArrayHasKey('error_color', $colors);
        $this->assertArrayHasKey('neutral_color', $colors);
        
        // Verify color format
        foreach ($colors as $color) {
            $this->assertMatchesRegularExpression('/^#[0-9A-Fa-f]{6}$/', $color);
        }
    }

    /** @test */
    public function it_returns_base_validation_rules()
    {
        $rules = BrandingModel::getBaseValidationRules();
        
        $this->assertIsArray($rules);
        $this->assertArrayHasKey('primary_color', $rules);
        $this->assertArrayHasKey('secondary_color', $rules);
        $this->assertArrayHasKey('primary_font', $rules);
        $this->assertArrayHasKey('font_scale', $rules);
        $this->assertArrayHasKey('default_theme', $rules);
        $this->assertArrayHasKey('allow_theme_switching', $rules);
        $this->assertArrayHasKey('letterhead_config', $rules);
        $this->assertArrayHasKey('watermark_config', $rules);
        $this->assertArrayHasKey('export_font_settings', $rules);
    }
}