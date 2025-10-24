<?php

namespace App\View\Components;

use App\Services\SystemBrandingService;
use Illuminate\View\Component;
use Illuminate\Support\Facades\Log;

class BrandingStyles extends Component
{
    public string $brandingCSS;
    public array $brandingColors;
    public array $brandingFonts;
    public bool $hasCustomBranding;

    public function __construct(
        protected SystemBrandingService $brandingService,
        public bool $includeDefaults = true,
        public bool $minified = false
    ) {
        try {
            $branding = $this->brandingService->getSystemBranding();
            
            if ($branding) {
                $this->brandingCSS = $this->brandingService->generateSystemBrandingCSS();
                $this->brandingColors = $branding->getColorSchemeWithDefaults();
                $this->brandingFonts = $branding->getFontSettingsWithDefaults();
                $this->hasCustomBranding = $branding->hasCustomBranding();
            } else {
                $this->setDefaults();
            }
            
            if ($this->minified) {
                $this->brandingCSS = $this->minifyCSS($this->brandingCSS);
            }
        } catch (\Exception $e) {
            Log::error('Failed to load branding styles', [
                'error' => $e->getMessage(),
            ]);
            
            $this->setDefaults();
        }
    }

    /**
     * Set default branding values.
     */
    protected function setDefaults(): void
    {
        $this->brandingColors = [
            'primary' => '#0066cc',
            'secondary' => '#666666',
            'accent' => '#0099ff',
            'success' => '#28a745',
            'warning' => '#ffc107',
            'error' => '#dc3545',
            'neutral' => '#6c757d',
            'background' => '#ffffff',
            'text' => '#000000',
        ];
        
        $this->brandingFonts = [
            'primary_font' => 'Arial',
            'heading_font' => 'Arial Bold',
            'base_font_size' => 12,
            'heading_font_size' => 16,
            'font_scale' => 1.0,
        ];
        
        $this->brandingCSS = $this->generateDefaultCSS();
        $this->hasCustomBranding = false;
    }

    /**
     * Generate default CSS.
     */
    protected function generateDefaultCSS(): string
    {
        $css = ":root {\n";
        
        foreach ($this->brandingColors as $name => $value) {
            $css .= "  --color-{$name}: {$value};\n";
        }
        
        $css .= "  --font-primary: '{$this->brandingFonts['primary_font']}';\n";
        $css .= "  --font-heading: '{$this->brandingFonts['heading_font']}';\n";
        $css .= "  --font-scale: {$this->brandingFonts['font_scale']};\n";
        
        $css .= "}\n";
        
        return $css;
    }

    /**
     * Minify CSS by removing whitespace and comments.
     */
    protected function minifyCSS(string $css): string
    {
        // Remove comments
        $css = preg_replace('/\/\*.*?\*\//s', '', $css);
        
        // Remove extra whitespace
        $css = preg_replace('/\s+/', ' ', $css);
        
        // Remove whitespace around specific characters
        $css = str_replace([' {', '{ ', ' }', '} ', ': ', ' :', '; ', ' ;'], ['{', '{', '}', '}', ':', ':', ';', ';'], $css);
        
        return trim($css);
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render()
    {
        return view('components.branding-styles', [
            'brandingCSS' => $this->brandingCSS,
            'brandingColors' => $this->brandingColors,
            'brandingFonts' => $this->brandingFonts,
            'hasCustomBranding' => $this->hasCustomBranding,
        ]);
    }
}