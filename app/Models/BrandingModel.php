<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

abstract class BrandingModel extends Model
{
    protected $casts = [
        'letterhead_config' => 'array',
        'watermark_config' => 'array',
        'export_font_settings' => 'array',
        'metadata' => 'array',
        'font_scale' => 'decimal:2',
        'allow_theme_switching' => 'boolean',
    ];

    /**
     * Get the letterhead configuration with defaults.
     */
    public function getLetterheadConfigWithDefaults(): array
    {
        $defaults = [
            'company_name' => '',
            'address' => '',
            'phone' => '',
            'email' => '',
            'website' => '',
            'logo_position' => 'top-left',
            'logo_width' => 150,
            'logo_height' => 50,
            'header_height' => 80,
            'include_border' => false,
            'border_color' => '#000000',
            'text_color' => '#000000',
            'background_color' => '#ffffff',
        ];

        return array_merge($defaults, $this->letterhead_config ?? []);
    }

    /**
     * Get the watermark configuration with defaults.
     */
    public function getWatermarkConfigWithDefaults(): array
    {
        $defaults = [
            'text' => '',
            'opacity' => 0.12,
            'position' => 'center',
            'rotation' => 45,
            'font_size' => 48,
            'font_family' => 'Arial',
            'color' => '#cccccc',
            'repeat' => false,
            'spacing_x' => 200,
            'spacing_y' => 200,
        ];

        return array_merge($defaults, $this->watermark_config ?? []);
    }

    /**
     * Get the color scheme with defaults.
     */
    public function getColorSchemeWithDefaults(): array
    {
        return [
            'primary' => $this->primary_color ?? '#0066cc',
            'secondary' => $this->secondary_color ?? '#666666',
            'accent' => $this->accent_color ?? '#0099ff',
            'success' => $this->success_color ?? '#28a745',
            'warning' => $this->warning_color ?? '#ffc107',
            'error' => $this->error_color ?? '#dc3545',
            'neutral' => $this->neutral_color ?? '#6c757d',
            'background' => '#ffffff',
            'text' => '#000000',
            'border' => '#cccccc',
            'header' => '#f8f9fa',
            'footer' => '#f8f9fa',
        ];
    }

    /**
     * Get the font settings with defaults.
     */
    public function getFontSettingsWithDefaults(): array
    {
        $exportFonts = $this->export_font_settings ?? [];
        
        return array_merge([
            'primary_font' => $this->primary_font ?? 'Arial',
            'heading_font' => $this->heading_font ?? 'Arial Bold',
            'monospace_font' => 'Courier New',
            'base_font_size' => 12,
            'heading_font_size' => 16,
            'small_font_size' => 10,
            'line_height' => 1.4,
            'font_scale' => $this->font_scale ?? 1.0,
        ], $exportFonts);
    }

    /**
     * Check if the branding has a logo.
     */
    public function hasLogo(): bool
    {
        return !empty($this->export_logo_path) && file_exists(storage_path('app/' . $this->export_logo_path));
    }

    /**
     * Check if the branding has a watermark.
     */
    public function hasWatermark(): bool
    {
        return !empty($this->export_watermark_path) && file_exists(storage_path('app/' . $this->export_watermark_path));
    }

    /**
     * Get the full logo path.
     */
    public function getLogoFullPathAttribute(): ?string
    {
        return $this->export_logo_path ? storage_path('app/' . $this->export_logo_path) : null;
    }

    /**
     * Get the full watermark path.
     */
    public function getWatermarkFullPathAttribute(): ?string
    {
        return $this->export_watermark_path ? storage_path('app/' . $this->export_watermark_path) : null;
    }

    /**
     * Get the logo URL for web display.
     */
    public function getLogoUrlAttribute(): ?string
    {
        return $this->export_logo_path ? asset('storage/' . $this->export_logo_path) : null;
    }

    /**
     * Get the watermark URL for web display.
     */
    public function getWatermarkUrlAttribute(): ?string
    {
        return $this->export_watermark_path ? asset('storage/' . $this->export_watermark_path) : null;
    }

    /**
     * Validate the branding configuration.
     */
    public function validateConfiguration(): array
    {
        $errors = [];

        // Validate logo file
        if ($this->export_logo_path && !file_exists(storage_path('app/' . $this->export_logo_path))) {
            $errors[] = 'Export logo file does not exist';
        }

        // Validate watermark file
        if ($this->export_watermark_path && !file_exists(storage_path('app/' . $this->export_watermark_path))) {
            $errors[] = 'Export watermark file does not exist';
        }

        // Validate letterhead configuration
        $letterhead = $this->letterhead_config ?? [];
        if (isset($letterhead['logo_width']) && (!is_numeric($letterhead['logo_width']) || $letterhead['logo_width'] <= 0)) {
            $errors[] = 'Logo width must be a positive number';
        }
        if (isset($letterhead['logo_height']) && (!is_numeric($letterhead['logo_height']) || $letterhead['logo_height'] <= 0)) {
            $errors[] = 'Logo height must be a positive number';
        }

        // Validate watermark configuration
        $watermark = $this->watermark_config ?? [];
        if (isset($watermark['opacity']) && (!is_numeric($watermark['opacity']) || $watermark['opacity'] < 0 || $watermark['opacity'] > 1)) {
            $errors[] = 'Watermark opacity must be between 0 and 1';
        }
        if (isset($watermark['rotation']) && (!is_numeric($watermark['rotation']) || $watermark['rotation'] < -360 || $watermark['rotation'] > 360)) {
            $errors[] = 'Watermark rotation must be between -360 and 360 degrees';
        }

        // Validate color values
        $colorFields = ['primary_color', 'secondary_color', 'accent_color', 'success_color', 'warning_color', 'error_color', 'neutral_color'];
        foreach ($colorFields as $field) {
            if ($this->$field && !preg_match('/^#[0-9A-Fa-f]{6}$/', $this->$field)) {
                $errors[] = "Invalid color format for {$field}: {$this->$field}";
            }
        }

        // Validate font settings
        $fonts = $this->export_font_settings ?? [];
        if (isset($fonts['base_font_size']) && (!is_numeric($fonts['base_font_size']) || $fonts['base_font_size'] < 8 || $fonts['base_font_size'] > 72)) {
            $errors[] = 'Base font size must be between 8 and 72';
        }

        // Validate font scale
        if ($this->font_scale && (!is_numeric($this->font_scale) || $this->font_scale < 0.5 || $this->font_scale > 2.0)) {
            $errors[] = 'Font scale must be between 0.5 and 2.0';
        }

        return $errors;
    }

    /**
     * Get default colors for the system.
     */
    public static function getDefaultColors(): array
    {
        return [
            'primary_color' => '#0066cc',
            'secondary_color' => '#666666',
            'accent_color' => '#0099ff',
            'success_color' => '#28a745',
            'warning_color' => '#ffc107',
            'error_color' => '#dc3545',
            'neutral_color' => '#6c757d',
        ];
    }

    /**
     * Get base validation rules for branding configurations.
     */
    public static function getBaseValidationRules(): array
    {
        return [
            'primary_logo' => 'nullable|string|max:500',
            'secondary_logo' => 'nullable|string|max:500',
            'favicon' => 'nullable|string|max:500',
            'login_background' => 'nullable|string|max:500',
            'export_logo_path' => 'nullable|string|max:500',
            'export_watermark_path' => 'nullable|string|max:500',
            'letterhead_config' => 'nullable|array',
            'watermark_config' => 'nullable|array',
            'export_font_settings' => 'nullable|array',
            'metadata' => 'nullable|array',
            'primary_color' => 'nullable|string|regex:/^#[0-9A-Fa-f]{6}$/',
            'secondary_color' => 'nullable|string|regex:/^#[0-9A-Fa-f]{6}$/',
            'accent_color' => 'nullable|string|regex:/^#[0-9A-Fa-f]{6}$/',
            'success_color' => 'nullable|string|regex:/^#[0-9A-Fa-f]{6}$/',
            'warning_color' => 'nullable|string|regex:/^#[0-9A-Fa-f]{6}$/',
            'error_color' => 'nullable|string|regex:/^#[0-9A-Fa-f]{6}$/',
            'neutral_color' => 'nullable|string|regex:/^#[0-9A-Fa-f]{6}$/',
            'primary_font' => 'nullable|string|max:100',
            'heading_font' => 'nullable|string|max:100',
            'font_scale' => 'nullable|numeric|between:0.5,2.0',
            'default_theme' => 'nullable|in:light,dark,auto',
            'allow_theme_switching' => 'boolean',
            'custom_css' => 'nullable|string',
            'custom_js' => 'nullable|string',
        ];
    }
}