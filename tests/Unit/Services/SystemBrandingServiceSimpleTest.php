<?php

namespace Tests\Unit\Services;

use App\DataTransferObjects\Export\BrandingOptions;
use App\Services\SystemBrandingService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SystemBrandingServiceSimpleTest extends TestCase
{
    protected SystemBrandingService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new SystemBrandingService();
    }

    protected function tearDown(): void
    {
        Cache::flush();
        parent::tearDown();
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

    public function test_clear_cache_removes_all_branding_cache_keys()
    {
        // Set up some cache data
        Cache::put('system_branding', 'test data', 3600);
        Cache::put('system_branding:options', 'test options', 3600);
        Cache::put('system_branding:letterhead', 'test letterhead', 3600);
        Cache::put('system_branding:watermark', 'test watermark', 3600);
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

    public function test_apply_to_document_throws_exception_for_missing_file()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Document file not found');
        
        $options = new BrandingOptions();
        $this->service->applyToDocument('/nonexistent/file.pdf', $options);
    }

    public function test_apply_to_document_handles_pdf_files()
    {
        Storage::fake('local');
        $filePath = storage_path('app/test.pdf');
        file_put_contents($filePath, 'fake pdf content');
        
        $options = new BrandingOptions();
        
        Log::shouldReceive('info')
            ->once()
            ->with('Applying system branding to PDF', \Mockery::type('array'));
        
        $this->service->applyToDocument($filePath, $options);
        
        unlink($filePath);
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

    public function test_generate_branding_css_returns_defaults_when_no_branding()
    {
        // Mock the getSystemBranding method to return null
        $service = $this->getMockBuilder(SystemBrandingService::class)
            ->onlyMethods(['getSystemBranding'])
            ->getMock();
        
        $service->method('getSystemBranding')->willReturn(null);
        
        $css = $service->generateSystemBrandingCSS();
        
        $this->assertStringContainsString(':root {', $css);
        $this->assertStringContainsString('--color-primary: #0066cc;', $css);
        $this->assertStringContainsString('--font-primary: \'Arial\';', $css);
    }

    public function test_validate_branding_accepts_rgb_colors()
    {
        $validConfig = [
            'colors' => [
                'primary' => 'rgb(0, 102, 204)',
                'secondary' => 'rgba(102, 102, 102, 0.8)',
            ],
            'fonts' => [
                'primary' => 'Arial',
            ],
        ];
        
        $isValid = $this->service->validateBranding($validConfig);
        
        $this->assertTrue($isValid);
    }

    public function test_validate_branding_checks_asset_paths()
    {
        Storage::fake('local');
        Storage::put('existing-logo.png', 'fake content');
        
        $validConfig = [
            'colors' => ['primary' => '#0066cc'],
            'fonts' => ['primary' => 'Arial'],
            'logo_path' => 'existing-logo.png',
        ];
        
        $invalidConfig = [
            'colors' => ['primary' => '#0066cc'],
            'fonts' => ['primary' => 'Arial'],
            'logo_path' => 'nonexistent-logo.png',
        ];
        
        $this->assertTrue($this->service->validateBranding($validConfig));
        $this->assertFalse($this->service->validateBranding($invalidConfig));
    }
}