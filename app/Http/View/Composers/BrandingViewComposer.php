<?php

namespace App\Http\View\Composers;

use App\Services\SystemBrandingService;
use Illuminate\View\View;
use Illuminate\Support\Facades\Log;

class BrandingViewComposer
{
    protected SystemBrandingService $brandingService;

    public function __construct(SystemBrandingService $brandingService)
    {
        $this->brandingService = $brandingService;
    }

    /**
     * Bind data to the view.
     */
    public function compose(View $view): void
    {
        try {
            $branding = $this->brandingService->getSystemBranding();
            
            if ($branding) {
                $view->with([
                    'systemBranding' => $branding,
                    'brandingColors' => $branding->getColorSchemeWithDefaults(),
                    'brandingFonts' => $branding->getFontSettingsWithDefaults(),
                    'brandingCSS' => $this->brandingService->generateSystemBrandingCSS(),
                    'hasCustomBranding' => $branding->hasCustomBranding(),
                    'brandingOptions' => $this->brandingService->getBrandingOptions('system'),
                ]);
            } else {
                // Provide fallback defaults when no branding is configured
                $view->with([
                    'systemBranding' => null,
                    'brandingColors' => $this->getDefaultColors(),
                    'brandingFonts' => $this->getDefaultFonts(),
                    'brandingCSS' => $this->getDefaultCSS(),
                    'hasCustomBranding' => false,
                    'brandingOptions' => $this->brandingService->getBrandingOptions('system'),
                ]);
            }
        } catch (\Exception $e) {
            Log::error('Failed to compose branding data for view', [
                'view' => $view->getName(),
                'error' => $e->getMessage(),
            ]);
            
            // Provide safe fallbacks on error
            $view->with([
                'systemBranding' => null,
                'brandingColors' => $this->getDefaultColors(),
                'brandingFonts' => $this->getDefaultFonts(),
                'brandingCSS' => $this->getDefaultCSS(),
                'hasCustomBranding' => false,
                'brandingOptions' => null,
            ]);
        }
    }

    /**
     * Get default color scheme.
     */
    protected function getDefaultColors(): array
    {
        return [
            'primary' => '#0066cc',
            'secondary' => '#666666',
            'accent' => '#0099ff',
            'success' => '#28a745',
            'warning' => '#ffc107',
            'error' => '#dc3545',
            'neutral' => '#6c757d',
            'background' => '#ffffff',
            'text' => '#000000',
            'border' => '#cccccc',
            'header' => '#f8f9fa',
            'footer' => '#f8f9fa',
        ];
    }

    /**
     * Get default font settings.
     */
    protected function getDefaultFonts(): array
    {
        return [
            'primary_font' => 'Arial',
            'heading_font' => 'Arial Bold',
            'monospace_font' => 'Courier New',
            'base_font_size' => 12,
            'heading_font_size' => 16,
            'small_font_size' => 10,
            'line_height' => 1.4,
            'font_scale' => 1.0,
        ];
    }

    /**
     * Get default CSS.
     */
    protected function getDefaultCSS(): string
    {
        $colors = $this->getDefaultColors();
        $fonts = $this->getDefaultFonts();
        
        $css = ":root {\n";
        
        // Color variables
        foreach ($colors as $name => $value) {
            $css .= "  --color-{$name}: {$value};\n";
        }
        
        // Font variables
        $css .= "  --font-primary: '{$fonts['primary_font']}';\n";
        $css .= "  --font-heading: '{$fonts['heading_font']}';\n";
        $css .= "  --font-monospace: '{$fonts['monospace_font']}';\n";
        $css .= "  --font-scale: {$fonts['font_scale']};\n";
        $css .= "  --font-size-base: {$fonts['base_font_size']}px;\n";
        $css .= "  --font-size-heading: {$fonts['heading_font_size']}px;\n";
        $css .= "  --font-size-small: {$fonts['small_font_size']}px;\n";
        $css .= "  --line-height: {$fonts['line_height']};\n";
        
        $css .= "}\n";
        
        return $css;
    }
}