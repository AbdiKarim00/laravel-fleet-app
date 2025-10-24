<?php

namespace Tests\Unit\View\Components;

use App\Models\SystemBranding;
use App\Services\SystemBrandingService;
use App\View\Components\BrandingStyles;
use Mockery;
use Tests\TestCase;

class BrandingStylesTest extends TestCase
{
    protected $mockBrandingService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->mockBrandingService = Mockery::mock(SystemBrandingService::class);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_constructor_with_existing_branding()
    {
        $mockBranding = Mockery::mock(SystemBranding::class);
        $mockBranding->shouldReceive('getColorSchemeWithDefaults')->andReturn([
            'primary' => '#0066cc',
            'secondary' => '#666666',
        ]);
        $mockBranding->shouldReceive('getFontSettingsWithDefaults')->andReturn([
            'primary_font' => 'Arial',
            'base_font_size' => 12,
        ]);
        $mockBranding->shouldReceive('hasCustomBranding')->andReturn(true);

        $this->mockBrandingService->shouldReceive('getSystemBranding')->andReturn($mockBranding);
        $this->mockBrandingService->shouldReceive('generateSystemBrandingCSS')->andReturn(':root { --color-primary: #0066cc; }');

        $component = new BrandingStyles($this->mockBrandingService);

        $this->assertEquals(':root { --color-primary: #0066cc; }', $component->brandingCSS);
        $this->assertEquals(['primary' => '#0066cc', 'secondary' => '#666666'], $component->brandingColors);
        $this->assertTrue($component->hasCustomBranding);
    }

    public function test_constructor_with_no_branding()
    {
        $this->mockBrandingService->shouldReceive('getSystemBranding')->andReturn(null);

        $component = new BrandingStyles($this->mockBrandingService);

        $this->assertIsString($component->brandingCSS);
        $this->assertIsArray($component->brandingColors);
        $this->assertIsArray($component->brandingFonts);
        $this->assertFalse($component->hasCustomBranding);
        $this->assertEquals('#0066cc', $component->brandingColors['primary']);
    }

    public function test_constructor_with_minified_css()
    {
        $mockBranding = Mockery::mock(SystemBranding::class);
        $mockBranding->shouldReceive('getColorSchemeWithDefaults')->andReturn(['primary' => '#0066cc']);
        $mockBranding->shouldReceive('getFontSettingsWithDefaults')->andReturn(['primary_font' => 'Arial']);
        $mockBranding->shouldReceive('hasCustomBranding')->andReturn(false);

        $this->mockBrandingService->shouldReceive('getSystemBranding')->andReturn($mockBranding);
        $this->mockBrandingService->shouldReceive('generateSystemBrandingCSS')->andReturn(":root {\n  --color-primary: #0066cc;\n}");

        $component = new BrandingStyles($this->mockBrandingService, true, true);

        // Check that CSS is minified (no extra whitespace)
        $this->assertStringNotContainsString("\n", $component->brandingCSS);
        $this->assertStringNotContainsString('  ', $component->brandingCSS);
    }

    public function test_constructor_handles_exceptions()
    {
        $this->mockBrandingService->shouldReceive('getSystemBranding')
            ->andThrow(new \Exception('Service error'));

        $component = new BrandingStyles($this->mockBrandingService);

        // Should fall back to defaults
        $this->assertIsString($component->brandingCSS);
        $this->assertIsArray($component->brandingColors);
        $this->assertFalse($component->hasCustomBranding);
    }

    public function test_minify_css_removes_whitespace_and_comments()
    {
        $this->mockBrandingService->shouldReceive('getSystemBranding')->andReturn(null);

        $component = new BrandingStyles($this->mockBrandingService);
        
        $reflection = new \ReflectionClass($component);
        $method = $reflection->getMethod('minifyCSS');
        $method->setAccessible(true);

        $css = ":root {\n  /* This is a comment */\n  --color-primary: #0066cc;\n  --color-secondary: #666666;\n}";
        $minified = $method->invoke($component, $css);

        $this->assertStringNotContainsString('/* This is a comment */', $minified);
        $this->assertStringNotContainsString("\n", $minified);
        $this->assertStringContainsString('--color-primary:#0066cc', $minified);
    }

    public function test_generate_default_css_creates_valid_css()
    {
        $this->mockBrandingService->shouldReceive('getSystemBranding')->andReturn(null);

        $component = new BrandingStyles($this->mockBrandingService);
        
        $reflection = new \ReflectionClass($component);
        $method = $reflection->getMethod('generateDefaultCSS');
        $method->setAccessible(true);

        $css = $method->invoke($component);

        $this->assertStringContainsString(':root {', $css);
        $this->assertStringContainsString('--color-primary:', $css);
        $this->assertStringContainsString('--font-primary:', $css);
        $this->assertStringContainsString('}', $css);
    }

    public function test_render_returns_view()
    {
        $this->mockBrandingService->shouldReceive('getSystemBranding')->andReturn(null);

        $component = new BrandingStyles($this->mockBrandingService);
        $view = $component->render();

        $this->assertInstanceOf(\Illuminate\View\View::class, $view);
        $this->assertEquals('components.branding-styles', $view->getName());
    }
}