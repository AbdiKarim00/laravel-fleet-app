<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;

class SystemBranding extends BrandingModel
{
    use HasFactory;

    protected $table = 'system_branding';

    protected $fillable = [
        'primary_logo',
        'secondary_logo',
        'favicon',
        'login_background',
        'primary_color',
        'secondary_color',
        'accent_color',
        'success_color',
        'warning_color',
        'error_color',
        'neutral_color',
        'primary_font',
        'heading_font',
        'font_scale',
        'default_theme',
        'allow_theme_switching',
        'custom_css',
        'custom_js',
        'export_logo_path',
        'export_watermark_path',
        'letterhead_config',
        'watermark_config',
        'export_font_settings',
        'metadata',
    ];

    /**
     * Get the current system branding configuration.
     * Creates a default configuration if none exists.
     */
    public static function current(): self
    {
        $branding = static::first();
        
        if (!$branding) {
            $branding = static::createDefault();
        }
        
        return $branding;
    }

    /**
     * Create a default system branding configuration.
     */
    public static function createDefault(): self
    {
        $defaults = static::getDefaultColors();
        
        return static::create([
            'primary_color' => $defaults['primary_color'],
            'secondary_color' => $defaults['secondary_color'],
            'accent_color' => $defaults['accent_color'],
            'success_color' => $defaults['success_color'],
            'warning_color' => $defaults['warning_color'],
            'error_color' => $defaults['error_color'],
            'neutral_color' => $defaults['neutral_color'],
            'primary_font' => 'Arial',
            'heading_font' => 'Arial Bold',
            'font_scale' => 1.0,
            'default_theme' => 'light',
            'allow_theme_switching' => true,
            'letterhead_config' => [
                'company_name' => 'Fleet Management System',
                'logo_position' => 'top-left',
                'logo_width' => 150,
                'logo_height' => 50,
                'header_height' => 80,
                'include_border' => false,
                'text_color' => '#000000',
                'background_color' => '#ffffff',
            ],
            'watermark_config' => [
                'text' => 'CONFIDENTIAL',
                'opacity' => 0.12,
                'position' => 'center',
                'rotation' => 45,
                'font_size' => 48,
                'font_family' => 'Arial',
                'color' => '#cccccc',
                'repeat' => false,
            ],
            'export_font_settings' => [
                'base_font_size' => 12,
                'heading_font_size' => 16,
                'small_font_size' => 10,
                'line_height' => 1.4,
            ],
            'metadata' => [
                'created_by' => 'system',
                'version' => '1.0',
            ],
        ]);
    }

    /**
     * Update the system branding configuration.
     */
    public function updateBranding(array $data): bool
    {
        // Validate the configuration before updating
        $tempModel = new static($data);
        $errors = $tempModel->validateConfiguration();
        
        if (!empty($errors)) {
            throw new \InvalidArgumentException('Invalid branding configuration: ' . implode(', ', $errors));
        }
        
        return $this->update($data);
    }

    /**
     * Reset branding to default values.
     */
    public function resetToDefaults(): bool
    {
        $defaults = static::getDefaultColors();
        
        return $this->update([
            'primary_color' => $defaults['primary_color'],
            'secondary_color' => $defaults['secondary_color'],
            'accent_color' => $defaults['accent_color'],
            'success_color' => $defaults['success_color'],
            'warning_color' => $defaults['warning_color'],
            'error_color' => $defaults['error_color'],
            'neutral_color' => $defaults['neutral_color'],
            'primary_font' => 'Arial',
            'heading_font' => 'Arial Bold',
            'font_scale' => 1.0,
            'default_theme' => 'light',
            'allow_theme_switching' => true,
            'custom_css' => null,
            'custom_js' => null,
            'letterhead_config' => [
                'company_name' => 'Fleet Management System',
                'logo_position' => 'top-left',
                'logo_width' => 150,
                'logo_height' => 50,
                'header_height' => 80,
                'include_border' => false,
                'text_color' => '#000000',
                'background_color' => '#ffffff',
            ],
            'watermark_config' => [
                'text' => 'CONFIDENTIAL',
                'opacity' => 0.12,
                'position' => 'center',
                'rotation' => 45,
                'font_size' => 48,
                'font_family' => 'Arial',
                'color' => '#cccccc',
                'repeat' => false,
            ],
        ]);
    }

    /**
     * Check if the system has custom branding applied.
     */
    public function hasCustomBranding(): bool
    {
        $defaults = static::getDefaultColors();
        
        return $this->primary_color !== $defaults['primary_color'] ||
               $this->secondary_color !== $defaults['secondary_color'] ||
               $this->accent_color !== $defaults['accent_color'] ||
               !empty($this->primary_logo) ||
               !empty($this->custom_css) ||
               !empty($this->custom_js);
    }

    /**
     * Get CSS variables for the current branding.
     */
    public function getCssVariables(): string
    {
        $colors = $this->getColorSchemeWithDefaults();
        $fonts = $this->getFontSettingsWithDefaults();
        
        $css = ":root {\n";
        
        // Color variables
        foreach ($colors as $name => $value) {
            $css .= "  --color-{$name}: {$value};\n";
        }
        
        // Font variables
        $css .= "  --font-primary: '{$fonts['primary_font']}';\n";
        $css .= "  --font-heading: '{$fonts['heading_font']}';\n";
        $css .= "  --font-scale: {$fonts['font_scale']};\n";
        $css .= "  --font-size-base: {$fonts['base_font_size']}px;\n";
        $css .= "  --font-size-heading: {$fonts['heading_font_size']}px;\n";
        $css .= "  --font-size-small: {$fonts['small_font_size']}px;\n";
        $css .= "  --line-height: {$fonts['line_height']};\n";
        
        $css .= "}\n";
        
        // Add custom CSS if present
        if ($this->custom_css) {
            $css .= "\n" . $this->custom_css;
        }
        
        return $css;
    }

    /**
     * Get validation rules for system branding.
     */
    public static function getValidationRules(): array
    {
        return static::getBaseValidationRules();
    }

    /**
     * Validate branding configuration integrity.
     */
    public function validateIntegrity(): array
    {
        $errors = $this->validateConfiguration();
        
        // Additional system-specific validations
        if ($this->allow_theme_switching && !in_array($this->default_theme, ['light', 'dark', 'auto'])) {
            $errors[] = 'Invalid default theme when theme switching is enabled';
        }
        
        // Validate custom CSS for potential security issues
        if ($this->custom_css && $this->containsPotentiallyDangerousCSS($this->custom_css)) {
            $errors[] = 'Custom CSS contains potentially dangerous content';
        }
        
        // Validate custom JS for potential security issues
        if ($this->custom_js && $this->containsPotentiallyDangerousJS($this->custom_js)) {
            $errors[] = 'Custom JS contains potentially dangerous content';
        }
        
        return $errors;
    }

    /**
     * Check for potentially dangerous CSS content.
     */
    private function containsPotentiallyDangerousCSS(string $css): bool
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
     * Check for potentially dangerous JS content.
     */
    private function containsPotentiallyDangerousJS(string $js): bool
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
}