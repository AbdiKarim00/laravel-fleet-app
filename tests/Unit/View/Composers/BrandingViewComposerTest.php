<?php

namespace Tests\Unit\View\Composers;

use App\Http\View\Composers\BrandingViewComposer;
use App\Models\SystemBranding;
use App\Services\SystemBrandingService;
use Illuminate\View\View;
use Mockery;
use Tests\TestCase;

class BrandingViewComposerTest extends TestCase
{
    protected BrandingViewComposer $composer;
    protected $mockBrandingService;
    protected $mockView;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->mockBrandingService = Mockery::mock(SystemBrandingService::class);
        $this->composer = new BrandingViewComposer($this->mockBrandingService);
        $this->mockView = Mockery::mock(View::class);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_compose_with_existing_branding()
    {
        $mockBranding = Mockery::mock(SystemBranding::class);
        $mockBranding->shouldReceive('getColorSchemeWithDefaults')->andReturn([
            'primary' => '#0066cc',
            'secondary' => '#666666',
        ]);
        $mockBranding->shouldReceive('getFontSettingsWithDefaults')->andReturn([
            'primary_font' => 'Arial',
            'heading_font' => 'Arial Bold',
        ]);
        $mockBranding->shouldReceive('hasCustomBranding')->andReturn(true);

        $mockBrandingOptions = Mockery::mock(\App\DataTransferObjects\Export\BrandingOptions::class);
        
        $this->mockBrandingService->shouldReceive('getSystemBranding')->andReturn($mockBranding);
        $this->mockBrandingService->shouldReceive('generateSystemBrandingCSS')->andReturn(':root { --color-primary: #0066cc; }');
        $this->mockBrandingService->shouldReceive('getBrandingOptions')->with('system')->andReturn($mockBrandingOptions);

        $this->mockView->shouldReceive('with')->once()->with([
            'systemBranding' => $mockBranding,
            'brandingColors' => ['primary' => '#0066cc', 'secondary' => '#666666'],
            'brandingFonts' => ['primary_font' => 'Arial', 'heading_font' => 'Arial Bold'],
            'brandingCSS' => ':root { --color-primary: #0066cc; }',
            'hasCustomBranding' => true,
            'brandingOptions' => $mockBrandingOptions,
        ]);

        $this->composer->compose($this->mockView);
    }

    public function test_compose_with_no_branding()
    {
        $mockBrandingOptions = Mockery::mock(\App\DataTransferObjects\Export\BrandingOptions::class);
        
        $this->mockBrandingService->shouldReceive('getSystemBranding')->andReturn(null);
        $this->mockBrandingService->shouldReceive('getBrandingOptions')->with('system')->andReturn($mockBrandingOptions);

        $this->mockView->shouldReceive('with')->once()->with([
            'systemBranding' => null,
            'brandingColors' => Mockery::type('array'),
            'brandingFonts' => Mockery::type('array'),
            'brandingCSS' => Mockery::type('string'),
            'hasCustomBranding' => false,
            'brandingOptions' => $mockBrandingOptions,
        ]);

        $this->composer->compose($this->mockView);
    }

    public function test_compose_handles_exceptions_gracefully()
    {
        $this->mockBrandingService->shouldReceive('getSystemBranding')
            ->andThrow(new \Exception('Database error'));

        $this->mockView->shouldReceive('getName')->andReturn('test.view');
        $this->mockView->shouldReceive('with')->once()->with([
            'systemBranding' => null,
            'brandingColors' => Mockery::type('array'),
            'brandingFonts' => Mockery::type('array'),
            'brandingCSS' => Mockery::type('string'),
            'hasCustomBranding' => false,
            'brandingOptions' => null,
        ]);

        $this->composer->compose($this->mockView);
    }

    public function test_get_default_colors_returns_expected_colors()
    {
        $reflection = new \ReflectionClass($this->composer);
        $method = $reflection->getMethod('getDefaultColors');
        $method->setAccessible(true);

        $colors = $method->invoke($this->composer);

        $this->assertIsArray($colors);
        $this->assertArrayHasKey('primary', $colors);
        $this->assertArrayHasKey('secondary', $colors);
        $this->assertArrayHasKey('accent', $colors);
        $this->assertEquals('#0066cc', $colors['primary']);
    }

    public function test_get_default_fonts_returns_expected_fonts()
    {
        $reflection = new \ReflectionClass($this->composer);
        $method = $reflection->getMethod('getDefaultFonts');
        $method->setAccessible(true);

        $fonts = $method->invoke($this->composer);

        $this->assertIsArray($fonts);
        $this->assertArrayHasKey('primary_font', $fonts);
        $this->assertArrayHasKey('heading_font', $fonts);
        $this->assertArrayHasKey('base_font_size', $fonts);
        $this->assertEquals('Arial', $fonts['primary_font']);
        $this->assertEquals(12, $fonts['base_font_size']);
    }

    public function test_get_default_css_returns_valid_css()
    {
        $reflection = new \ReflectionClass($this->composer);
        $method = $reflection->getMethod('getDefaultCSS');
        $method->setAccessible(true);

        $css = $method->invoke($this->composer);

        $this->assertIsString($css);
        $this->assertStringContainsString(':root {', $css);
        $this->assertStringContainsString('--color-primary:', $css);
        $this->assertStringContainsString('--font-primary:', $css);
        $this->assertStringContainsString('}', $css);
    }
}