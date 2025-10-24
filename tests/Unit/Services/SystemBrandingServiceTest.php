<?php

namespace Tests\Unit\Services;

use App\DataTransferObjects\Export\BrandingOptions;
use App\DataTransferObjects\Export\LetterheadConfig;
use App\DataTransferObjects\Export\WatermarkConfig;
use App\Models\SystemBranding;
use App\Services\SystemBrandingService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use Mockery;

class SystemBrandingServiceTest extends TestCase
{

    protected SystemBrandingService $service;
    protected $mockBranding;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->service = new SystemBrandingService();
        
        // Create a mock branding configuration
        $this->mockBranding = Mockery::mock(SystemBranding::class);
        $this->mockBranding->shouldReceive('getLetterheadConfigWithDefaults')->andReturn([
            'company_name' => 'Test Company',
            'address' => '123 Test Street',
            'phone' => '+1-555-0123',
            'email' => 'test@example.com',
            'website' => 'https://example.com',
            'logo_position' => 'top-left',
            'logo_width' => 150,
            'logo_height' => 50,
        ]);
        
        $this->mockBranding->shouldReceive('getWatermarkConfigWithDefaults')->andReturn([
            'text' => 'CONFIDENTIAL',
            'opacity' => 0.12,
            'position' => 'center',
            'rotation' => 45,
            'font_size' => 48,
            'color' => '#cccccc',
        ]);
        
        $this->mockBranding->shouldReceive('getColorSchemeWithDefaults')->andReturn([
            'primary' => '#0066cc',
            'secondary' => '#666666',
            'accent' => '#0099ff',
            'success' => '#28a745',
            'warning' => '#ffc107',
            'error' => '#dc3545',
            'neutral' => '#6c757d',
            'background' => '#ffffff',
            'text' => '#000000',
        ]);
        
        $this->mockBranding->shouldReceive('getFontSettingsWithDefaults')->andReturn([
            'primary_font' => 'Arial',
            'heading_font' => 'Arial Bold',
            'monospace_font' => 'Courier New',
            'base_font_size' => 12,
            'heading_font_size' => 16,
            'small_font_size' => 10,
            'line_height' => 1.4,
            'font_scale' => 1.0,
        ]);
        
        $this->mockBranding->shouldReceive('getAttribute')->with('logo_full_path')->andReturn(null);
        $this->mockBranding->shouldReceive('getAttribute')->with('watermark_full_path')->andReturn(null);
        $this->mockBranding->shouldReceive('getAttribute')->with('default_theme')->andReturn('light');
        $this->mockBranding->shouldReceive('hasLogo')->andReturn(false);
        $this->mockBranding->shouldReceive('hasWatermark')->andReturn(false);
    }

    protected function tearDown(): void
    {
        Cache::flush();
        parent::tearDown();
    }

    public function test_get_letterhead_returns_correct_configuration()
    {
        $letterhead = $this->service->getLetterhead('ignored_tenant_id');
        
        $this->assertInstanceOf(LetterheadConfig::class, $letterhead);
        $this->assertEquals('Test Company', $letterhead->companyName);
        $this->assertEquals('123 Test Street', $letterhead->address);
        $this->assertEquals('+1-555-0123', $letterhead->phone);
        $this->assertEquals('test@example.com', $letterhead->email);
        $this->assertEquals('https://example.com', $letterhead->website);
        $this->assertEquals(150, $letterhead->getStyling('logo_width'));
        $this->assertEquals(50, $letterhead->getStyling('logo_height'));
    }

    public function test_get_letterhead_returns_null_when_no_branding_exists()
    {
        SystemBranding::truncate();
        
        $letterhead = $this->service->getLetterhead('ignored_tenant_id');
        
        $this->assertNull($letterhead);
    }

    public function test_get_watermark_returns_correct_configuration()
    {
        $watermark = $this->service->getWatermark('ignored_tenant_id');
        
        $this->assertInstanceOf(WatermarkConfig::class, $watermark);
        $this->assertEquals('CONFIDENTIAL', $watermark->text);
        $this->assertEquals(0.12, $watermark->opacity);
        $this->assertEquals('center', $watermark->position);
        $this->assertEquals(45, $watermark->rotation);
        $this->assertEquals(48, $watermark->getStyling('font_size'));
        $this->assertEquals('#cccccc', $watermark->getStyling('color'));
    }

    public function test_get_watermark_returns_null_when_no_branding_exists()
    {
        SystemBranding::truncate();
        
        $watermark = $this->service->getWatermark('ignored_tenant_id');
        
        $this->assertNull($watermark);
    }

    public function test_get_branding_options_returns_correct_configuration()
    {
        $options = $this->service->getBrandingOptions('ignored_tenant_id');
        
        $this->assertInstanceOf(BrandingOptions::class, $options);
        $this->assertTrue($options->includeLetterhead);
        $this->assertTrue($options->includeWatermark);
        $this->assertEquals('top-left', $options->logoPosition);
        $this->assertEquals(0.12, $options->watermarkOpacity);
        $this->assertEquals('Test Company', $options->headerText);
        $this->assertEquals('#0066cc', $options->getColor('primary'));
        $this->assertEquals('Arial', $options->getFont('primary'));
    }

    public function test_get_branding_options_returns_defaults_when_no_branding_exists()
    {
        SystemBranding::truncate();
        
        $options = $this->service->getBrandingOptions('ignored_tenant_id');
        
        $this->assertInstanceOf(BrandingOptions::class, $options);
        $this->assertFalse($options->includeLetterhead);
        $this->assertFalse($options->includeWatermark);
        $this->assertEquals('Fleet Management System', $options->headerText);
    }

    public function test_cache_branding_stores_data_in_cache()
    {
        $this->service->cacheBranding('ignored_tenant_id');
        
        $this->assertTrue(Cache::has('system_branding'));
        $this->assertTrue(Cache::has('system_branding:options'));
        $this->assertTrue(Cache::has('system_branding:letterhead'));
        $this->assertTrue(Cache::has('system_branding:watermark'));
    }

    public function test_clear_cache_removes_all_branding_cache_keys()
    {
        // First cache some data
        $this->service->cacheBranding('ignored_tenant_id');
        Cache::put('system_branding:css', 'test css', 3600);
        
        // Verify cache exists
        $this->assertTrue(Cache::has('system_branding'));
        $this->assertTrue(Cache::has('system_branding:css'));
        
        // Clear cache
        $this->service->clearCache('ignored_tenant_id');
        
        // Verify cache is cleared
        $this->assertFalse(Cache::has('system_branding'));
        $this->assertFalse(Cache::has('system_branding:options'));
        $this->assertFalse(Cache::has('system_branding:letterhead'));
        $this->assertFalse(Cache::has('system_branding:watermark'));
        $this->assertFalse(Cache::has('system_branding:css'));
    }

    public function test_get_system_branding_uses_cache()
    {
        // First call should cache the result
        $branding1 = $this->service->getSystemBranding();
        
        // Second call should use cache
        $branding2 = $this->service->getSystemBranding();
        
        $this->assertSame($branding1->id, $branding2->id);
        $this->assertTrue(Cache::has('system_branding'));
    }

    public function test_update_system_branding_updates_configuration()
    {
        $updateData = [
            'primary_color' => '#ff0000',
            'company_name' => 'Updated Company',
        ];
        
        $updatedBranding = $this->service->updateSystemBranding($updateData);
        
        $this->assertEquals('#ff0000', $updatedBranding->primary_color);
        // Note: company_name is in letterhead_config, so we need to check that
        $this->assertArrayHasKey('company_name', $updatedBranding->letterhead_config ?? []);
    }

    public function test_update_system_branding_validates_data()
    {
        $this->expectException(\InvalidArgumentException::class);
        
        $invalidData = [
            'primary_color' => 'invalid-color',
        ];
        
        $this->service->updateSystemBranding($invalidData);
    }

    public function test_update_system_branding_clears_cache()
    {
        // Cache some data first
        $this->service->cacheBranding('ignored_tenant_id');
        $this->assertTrue(Cache::has('system_branding'));
        
        // Update branding
        $this->service->updateSystemBranding(['primary_color' => '#ff0000']);
        
        // Cache should be cleared
        $this->assertFalse(Cache::has('system_branding'));
    }

    public function test_generate_branding_css_returns_valid_css()
    {
        $css = $this->service->generateBrandingCSS();
        
        $this->assertStringContainsString(':root {', $css);
        $this->assertStringContainsString('--color-primary: #0066cc;', $css);
        $this->assertStringContainsString('--font-primary: \'Arial\';', $css);
        $this->assertStringContainsString('--font-scale: 1;', $css);
    }

    public function test_generate_branding_css_uses_cache()
    {
        // First call should cache the result
        $css1 = $this->service->generateBrandingCSS();
        
        // Verify cache exists
        $this->assertTrue(Cache::has('system_branding:css'));
        
        // Second call should use cache
        $css2 = $this->service->generateBrandingCSS();
        
        $this->assertEquals($css1, $css2);
    }

    public function test_generate_branding_css_returns_defaults_when_no_branding()
    {
        SystemBranding::truncate();
        
        $css = $this->service->generateBrandingCSS();
        
        $this->assertStringContainsString(':root {', $css);
        $this->assertStringContainsString('--color-primary: #0066cc;', $css);
        $this->assertStringContainsString('--font-primary: \'Arial\';', $css);
    }

    public function test_reset_to_defaults_resets_branding()
    {
        // Update branding to non-default values
        $this->branding->update(['primary_color' => '#ff0000']);
        
        // Reset to defaults
        $resetBranding = $this->service->resetToDefaults();
        
        $this->assertEquals('#0066cc', $resetBranding->primary_color);
    }

    public function test_reset_to_defaults_clears_cache()
    {
        // Cache some data first
        $this->service->cacheBranding('ignored_tenant_id');
        $this->assertTrue(Cache::has('system_branding'));
        
        // Reset branding
        $this->service->resetToDefaults();
        
        // Cache should be cleared
        $this->assertFalse(Cache::has('system_branding'));
    }

    public function test_validate_system_branding_integrity_returns_empty_array_for_valid_config()
    {
        $errors = $this->service->validateSystemBrandingIntegrity();
        
        $this->assertIsArray($errors);
        $this->assertEmpty($errors);
    }

    public function test_validate_system_branding_integrity_returns_errors_for_invalid_config()
    {
        // Create branding with invalid configuration
        $this->branding->update([
            'primary_color' => 'invalid-color',
            'font_scale' => 5.0, // Invalid scale
        ]);
        
        $errors = $this->service->validateSystemBrandingIntegrity();
        
        $this->assertIsArray($errors);
        $this->assertNotEmpty($errors);
    }

    public function test_validate_system_branding_integrity_handles_missing_branding()
    {
        SystemBranding::truncate();
        
        $errors = $this->service->validateSystemBrandingIntegrity();
        
        $this->assertIsArray($errors);
        $this->assertContains('System branding configuration not found', $errors);
    }

    public function test_process_system_assets_processes_assets()
    {
        Storage::fake('local');
        Storage::put('test-logo.png', 'fake image content');
        
        $assets = [
            'logo' => 'test-logo.png',
        ];
        
        $processedAssets = $this->service->processSystemAssets($assets);
        
        $this->assertIsArray($processedAssets);
        $this->assertArrayHasKey('logo', $processedAssets);
    }

    public function test_validate_branding_accepts_valid_configuration()
    {
        $validConfig = [
            'colors' => [
                'primary' => '#0066cc',
                'secondary' => '#666666',
            ],
            'fonts' => [
                'primary' => 'Arial',
                'heading' => 'Arial Bold',
            ],
        ];
        
        $isValid = $this->service->validateBranding($validConfig);
        
        $this->assertTrue($isValid);
    }

    public function test_validate_branding_rejects_invalid_colors()
    {
        $invalidConfig = [
            'colors' => [
                'primary' => 'invalid-color',
            ],
            'fonts' => [
                'primary' => 'Arial',
            ],
        ];
        
        $isValid = $this->service->validateBranding($invalidConfig);
        
        $this->assertFalse($isValid);
    }

    public function test_validate_branding_rejects_missing_required_fields()
    {
        $invalidConfig = [
            'colors' => [
                'primary' => '#0066cc',
            ],
            // Missing 'fonts' field
        ];
        
        $isValid = $this->service->validateBranding($invalidConfig);
        
        $this->assertFalse($isValid);
    }

    public function test_apply_to_document_handles_pdf_files()
    {
        Storage::fake('local');
        $filePath = storage_path('app/test.pdf');
        file_put_contents($filePath, 'fake pdf content');
        
        $options = $this->service->getBrandingOptions('ignored_tenant_id');
        
        Log::shouldReceive('info')
            ->once()
            ->with('Applying system branding to PDF', \Mockery::type('array'));
        
        $this->service->applyToDocument($filePath, $options);
        
        unlink($filePath);
    }

    public function test_apply_to_document_throws_exception_for_missing_file()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Document file not found');
        
        $options = $this->service->getBrandingOptions('ignored_tenant_id');
        $this->service->applyToDocument('/nonexistent/file.pdf', $options);
    }

    public function test_get_available_templates_returns_template_list()
    {
        $templates = $this->service->getAvailableTemplates();
        
        $this->assertIsArray($templates);
        $this->assertArrayHasKey('default', $templates);
        $this->assertArrayHasKey('minimal', $templates);
        $this->assertArrayHasKey('corporate', $templates);
        
        foreach ($templates as $template) {
            $this->assertArrayHasKey('name', $template);
            $this->assertArrayHasKey('description', $template);
            $this->assertArrayHasKey('preview', $template);
        }
    }
}