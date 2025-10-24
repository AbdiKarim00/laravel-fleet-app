<?php

namespace App\Services;

use App\DataTransferObjects\Export\BrandingOptions;
use App\DataTransferObjects\Export\LetterheadConfig;
use App\DataTransferObjects\Export\WatermarkConfig;
use App\Models\SystemBranding;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class SystemBrandingService extends AbstractBrandingService
{
    protected const SYSTEM_CACHE_KEY = 'system_branding';

    /**
     * Get letterhead configuration for the system.
     */
    public function getLetterhead(string $tenantId): ?LetterheadConfig
    {
        $branding = $this->getSystemBranding();
        
        if (!$branding) {
            return null;
        }

        $letterheadConfig = $branding->getLetterheadConfigWithDefaults();
        
        return new LetterheadConfig(
            logoPath: $branding->logo_full_path,
            companyName: $letterheadConfig['company_name'] ?? '',
            address: $letterheadConfig['address'] ?? '',
            phone: $letterheadConfig['phone'] ?? '',
            email: $letterheadConfig['email'] ?? '',
            website: $letterheadConfig['website'] ?? '',
            styling: [
                'logo_height' => $letterheadConfig['logo_height'] ?? 60,
                'logo_width' => $letterheadConfig['logo_width'] ?? 200,
                'header_height' => $letterheadConfig['header_height'] ?? 80,
                'include_border' => $letterheadConfig['include_border'] ?? false,
                'border_color' => $letterheadConfig['border_color'] ?? '#000000',
                'text_color' => $letterheadConfig['text_color'] ?? '#000000',
                'background_color' => $letterheadConfig['background_color'] ?? '#ffffff',
                'font_size' => 10,
                'line_height' => 1.2,
                'margin_top' => 20,
                'margin_bottom' => 20,
            ]
        );
    }

    /**
     * Get watermark configuration for the system.
     */
    public function getWatermark(string $tenantId): ?WatermarkConfig
    {
        $branding = $this->getSystemBranding();
        
        if (!$branding) {
            return null;
        }

        $watermarkConfig = $branding->getWatermarkConfigWithDefaults();
        
        return new WatermarkConfig(
            text: $watermarkConfig['text'] ?? '',
            logoPath: $branding->watermark_full_path,
            opacity: $watermarkConfig['opacity'] ?? 0.12,
            position: $watermarkConfig['position'] ?? 'center',
            rotation: $watermarkConfig['rotation'] ?? 0,
            styling: [
                'font_size' => $watermarkConfig['font_size'] ?? 48,
                'font_family' => $watermarkConfig['font_family'] ?? 'Arial',
                'font_weight' => 'bold',
                'color' => $watermarkConfig['color'] ?? '#cccccc',
                'logo_width' => 300,
                'logo_height' => 300,
            ]
        );
    }

    /**
     * Get branding options for the system.
     */
    public function getBrandingOptions(string $tenantId): BrandingOptions
    {
        $branding = $this->getSystemBranding();
        
        if (!$branding) {
            return $this->getDefaultBrandingOptions();
        }

        $letterheadConfig = $branding->getLetterheadConfigWithDefaults();
        $watermarkConfig = $branding->getWatermarkConfigWithDefaults();
        $colors = $branding->getColorSchemeWithDefaults();
        $fonts = $branding->getFontSettingsWithDefaults();

        return new BrandingOptions(
            includeLetterhead: !empty($letterheadConfig['company_name']) || $branding->hasLogo(),
            includeWatermark: !empty($watermarkConfig['text']) || $branding->hasWatermark(),
            logoPosition: $letterheadConfig['logo_position'] ?? 'top-left',
            watermarkOpacity: $watermarkConfig['opacity'] ?? 0.12,
            headerText: $letterheadConfig['company_name'] ?? '',
            footerText: $this->buildFooterText($letterheadConfig),
            colors: [
                'primary' => $colors['primary'],
                'secondary' => $colors['secondary'],
                'accent' => $colors['accent'],
                'background' => $colors['background'],
                'text' => $colors['text'],
            ],
            fonts: [
                'primary' => $fonts['primary_font'],
                'heading' => $fonts['heading_font'],
                'monospace' => $fonts['monospace_font'],
                'size' => [
                    'heading' => $fonts['heading_font_size'],
                    'subheading' => 14,
                    'body' => $fonts['base_font_size'],
                    'caption' => $fonts['small_font_size'],
                ],
            ],
            customStyling: [
                'font_scale' => $fonts['font_scale'],
                'line_height' => $fonts['line_height'],
                'theme' => $branding->default_theme ?? 'light',
            ]
        );
    }

    /**
     * Cache branding configuration for the system.
     */
    public function cacheBranding(string $tenantId): void
    {
        $branding = SystemBranding::current();
        
        if ($branding) {
            Cache::put(static::SYSTEM_CACHE_KEY, $branding, static::CACHE_TTL);
            Cache::put(static::SYSTEM_CACHE_KEY . ':options', $this->getBrandingOptions($tenantId), static::CACHE_TTL);
            Cache::put(static::SYSTEM_CACHE_KEY . ':letterhead', $this->getLetterhead($tenantId), static::CACHE_TTL);
            Cache::put(static::SYSTEM_CACHE_KEY . ':watermark', $this->getWatermark($tenantId), static::CACHE_TTL);
            
            Log::info('System branding cached successfully');
        }
    }

    /**
     * Clear branding cache for the system.
     */
    public function clearCache(string $tenantId): void
    {
        $keys = [
            static::SYSTEM_CACHE_KEY,
            static::SYSTEM_CACHE_KEY . ':options',
            static::SYSTEM_CACHE_KEY . ':letterhead',
            static::SYSTEM_CACHE_KEY . ':watermark',
            static::SYSTEM_CACHE_KEY . ':css',
        ];
        
        foreach ($keys as $key) {
            Cache::forget($key);
        }
        
        Log::info('System branding cache cleared');
    }

    /**
     * Get the current system branding with caching.
     */
    public function getSystemBranding(): ?SystemBranding
    {
        return Cache::remember(static::SYSTEM_CACHE_KEY, static::CACHE_TTL, function () {
            return SystemBranding::current();
        });
    }

    /**
     * Update system branding configuration.
     */
    public function updateSystemBranding(array $data): SystemBranding
    {
        $branding = SystemBranding::current();
        
        // Validate the configuration
        if (!$this->validateBrandingData($data)) {
            throw new \InvalidArgumentException('Invalid branding configuration provided');
        }
        
        $branding->updateBranding($data);
        
        // Clear cache after update
        $this->clearCache('system');
        
        Log::info('System branding updated', [
            'updated_fields' => array_keys($data),
        ]);
        
        return $branding;
    }

    /**
     * Generate CSS for system branding.
     */
    public function generateSystemBrandingCSS(): string
    {
        return Cache::remember(static::SYSTEM_CACHE_KEY . ':css', static::CACHE_TTL, function () {
            $branding = $this->getSystemBranding();
            
            if (!$branding) {
                return $this->getDefaultCSS();
            }
            
            return $branding->getCssVariables();
        });
    }

    /**
     * Reset system branding to defaults.
     */
    public function resetToDefaults(): SystemBranding
    {
        $branding = SystemBranding::current();
        $branding->resetToDefaults();
        
        // Clear cache after reset
        $this->clearCache('system');
        
        Log::info('System branding reset to defaults');
        
        return $branding;
    }

    /**
     * Validate system branding integrity.
     */
    public function validateSystemBrandingIntegrity(): array
    {
        $branding = $this->getSystemBranding();
        
        if (!$branding) {
            return ['System branding configuration not found'];
        }
        
        return $branding->validateIntegrity();
    }

    /**
     * Process and optimize system branding assets.
     */
    public function processSystemAssets(array $assets): array
    {
        return $this->processAssets('system', $assets);
    }

    /**
     * Apply branding to PDF file with system configuration.
     */
    protected function applyBrandingToPdf(string $filePath, BrandingOptions $options): void
    {
        // Implementation for PDF branding application
        Log::info("Applying system branding to PDF", [
            'file' => $filePath,
            'include_letterhead' => $options->includeLetterhead,
            'include_watermark' => $options->includeWatermark,
        ]);
        
        // Here you would implement the actual PDF manipulation
        // This might involve libraries like TCPDF, FPDF, or similar
    }

    /**
     * Apply branding to DOCX file with system configuration.
     */
    protected function applyBrandingToDocx(string $filePath, BrandingOptions $options): void
    {
        // Implementation for DOCX branding application
        Log::info("Applying system branding to DOCX", [
            'file' => $filePath,
            'colors' => $options->colors,
            'fonts' => $options->fonts,
        ]);
        
        // Here you would implement the actual DOCX manipulation
        // This might involve libraries like PhpOffice/PhpWord
    }

    /**
     * Apply branding to XLSX file with system configuration.
     */
    protected function applyBrandingToXlsx(string $filePath, BrandingOptions $options): void
    {
        // Implementation for XLSX branding application
        Log::info("Applying system branding to XLSX", [
            'file' => $filePath,
            'header_text' => $options->headerText,
            'footer_text' => $options->footerText,
        ]);
        
        // Here you would implement the actual XLSX manipulation
        // This might involve libraries like PhpOffice/PhpSpreadsheet
    }

    /**
     * Get default branding options when no system branding is configured.
     */
    protected function getDefaultBrandingOptions(): BrandingOptions
    {
        $defaultColors = SystemBranding::getDefaultColors();
        
        return new BrandingOptions(
            includeLetterhead: false,
            includeWatermark: false,
            logoPosition: 'top-left',
            watermarkOpacity: 0.12,
            headerText: 'Fleet Management System',
            footerText: '',
            colors: [
                'primary' => $defaultColors['primary_color'],
                'secondary' => $defaultColors['secondary_color'],
                'accent' => $defaultColors['accent_color'],
                'background' => '#ffffff',
                'text' => '#000000',
            ],
            fonts: [
                'primary' => 'Arial',
                'heading' => 'Arial Bold',
                'monospace' => 'Courier New',
                'size' => [
                    'heading' => 16,
                    'subheading' => 14,
                    'body' => 12,
                    'caption' => 10,
                ],
            ]
        );
    }

    /**
     * Build footer text from letterhead configuration.
     */
    protected function buildFooterText(array $letterheadConfig): string
    {
        $footerParts = [];
        
        if (!empty($letterheadConfig['address'])) {
            $footerParts[] = $letterheadConfig['address'];
        }
        
        if (!empty($letterheadConfig['phone'])) {
            $footerParts[] = 'Tel: ' . $letterheadConfig['phone'];
        }
        
        if (!empty($letterheadConfig['email'])) {
            $footerParts[] = 'Email: ' . $letterheadConfig['email'];
        }
        
        if (!empty($letterheadConfig['website'])) {
            $footerParts[] = $letterheadConfig['website'];
        }
        
        return implode(' | ', $footerParts);
    }

    /**
     * Validate branding data before update.
     */
    protected function validateBrandingData(array $data): bool
    {
        // Use the base validation from the abstract class
        if (!$this->validateBranding($data)) {
            return false;
        }
        
        // Additional system-specific validations
        if (isset($data['custom_css']) && !empty($data['custom_css'])) {
            if ($this->containsDangerousCSS($data['custom_css'])) {
                Log::warning('Dangerous CSS content detected in branding update');
                return false;
            }
        }
        
        if (isset($data['custom_js']) && !empty($data['custom_js'])) {
            if ($this->containsDangerousJS($data['custom_js'])) {
                Log::warning('Dangerous JS content detected in branding update');
                return false;
            }
        }
        
        return true;
    }

    /**
     * Check for dangerous CSS content.
     */
    protected function containsDangerousCSS(string $css): bool
    {
        $dangerousPatterns = [
            '/javascript:/i',
            '/expression\s*\(/i',
            '/behavior\s*:/i',
            '/@import/i',
            '/url\s*\(\s*["\']?\s*javascript:/i',
        ];
        
        foreach ($dangerousPatterns as $pattern) {
            if (preg_match($pattern, $css)) {
                return true;
            }
        }
        
        return false;
    }

    /**
     * Check for dangerous JS content.
     */
    protected function containsDangerousJS(string $js): bool
    {
        $dangerousPatterns = [
            '/eval\s*\(/i',
            '/Function\s*\(/i',
            '/setTimeout\s*\(\s*["\'][^"\']*["\']/i',
            '/setInterval\s*\(\s*["\'][^"\']*["\']/i',
            '/document\.write/i',
            '/innerHTML/i',
            '/outerHTML/i',
        ];
        
        foreach ($dangerousPatterns as $pattern) {
            if (preg_match($pattern, $js)) {
                return true;
            }
        }
        
        return false;
    }

    /**
     * Get default CSS when no branding is configured.
     */
    protected function getDefaultCSS(): string
    {
        $defaultColors = SystemBranding::getDefaultColors();
        
        $css = ":root {\n";
        foreach ($defaultColors as $name => $value) {
            $colorName = str_replace('_color', '', $name);
            $css .= "  --color-{$colorName}: {$value};\n";
        }
        $css .= "  --font-primary: 'Arial';\n";
        $css .= "  --font-heading: 'Arial Bold';\n";
        $css .= "  --font-scale: 1.0;\n";
        $css .= "}\n";
        
        return $css;
    }
}