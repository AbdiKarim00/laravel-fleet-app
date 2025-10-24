<?php

namespace App\DataTransferObjects\Export;

class BrandingOptions
{
    public readonly bool $includeLetterhead;
    public readonly bool $includeWatermark;
    public readonly string $logoPosition;
    public readonly float $watermarkOpacity;
    public readonly string $headerText;
    public readonly string $footerText;
    public readonly array $colors;
    public readonly array $fonts;
    public readonly array $customStyling;

    public function __construct(
        bool $includeLetterhead = true,
        bool $includeWatermark = true,
        string $logoPosition = 'top-left',
        float $watermarkOpacity = 0.12,
        string $headerText = '',
        string $footerText = '',
        array $colors = [],
        array $fonts = [],
        array $customStyling = []
    ) {
        $this->includeLetterhead = $includeLetterhead;
        $this->includeWatermark = $includeWatermark;
        $this->logoPosition = $logoPosition;
        $this->watermarkOpacity = max(0.05, min(0.5, $watermarkOpacity)); // 5-50% opacity
        $this->headerText = $headerText;
        $this->footerText = $footerText;
        $this->colors = array_merge($this->getDefaultColors(), $colors);
        $this->fonts = array_merge($this->getDefaultFonts(), $fonts);
        $this->customStyling = $customStyling;
    }

    /**
     * Create from array data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            includeLetterhead: $data['include_letterhead'] ?? true,
            includeWatermark: $data['include_watermark'] ?? true,
            logoPosition: $data['logo_position'] ?? 'top-left',
            watermarkOpacity: $data['watermark_opacity'] ?? 0.12,
            headerText: $data['header_text'] ?? '',
            footerText: $data['footer_text'] ?? '',
            colors: $data['colors'] ?? [],
            fonts: $data['fonts'] ?? [],
            customStyling: $data['custom_styling'] ?? []
        );
    }

    /**
     * Convert to array
     */
    public function toArray(): array
    {
        return [
            'include_letterhead' => $this->includeLetterhead,
            'include_watermark' => $this->includeWatermark,
            'logo_position' => $this->logoPosition,
            'watermark_opacity' => $this->watermarkOpacity,
            'header_text' => $this->headerText,
            'footer_text' => $this->footerText,
            'colors' => $this->colors,
            'fonts' => $this->fonts,
            'custom_styling' => $this->customStyling,
        ];
    }

    /**
     * Get default color scheme
     */
    private function getDefaultColors(): array
    {
        return [
            'primary' => '#000000',
            'secondary' => '#666666',
            'accent' => '#0066cc',
            'background' => '#ffffff',
            'text' => '#333333',
        ];
    }

    /**
     * Get default font configuration
     */
    private function getDefaultFonts(): array
    {
        return [
            'primary' => 'Arial',
            'heading' => 'Arial Bold',
            'monospace' => 'Courier New',
            'size' => [
                'heading' => 16,
                'subheading' => 14,
                'body' => 11,
                'caption' => 9,
            ],
        ];
    }

    /**
     * Get color value
     */
    public function getColor(string $key): string
    {
        return $this->colors[$key] ?? $this->getDefaultColors()[$key] ?? '#000000';
    }

    /**
     * Get font configuration
     */
    public function getFont(string $key): mixed
    {
        return $this->fonts[$key] ?? $this->getDefaultFonts()[$key] ?? null;
    }

    /**
     * Get custom styling value
     */
    public function getCustomStyling(string $key, mixed $default = null): mixed
    {
        return $this->customStyling[$key] ?? $default;
    }

    /**
     * Check if branding is minimal (no letterhead or watermark)
     */
    public function isMinimal(): bool
    {
        return !$this->includeLetterhead && !$this->includeWatermark;
    }

    /**
     * Get watermark opacity as percentage
     */
    public function getWatermarkOpacityPercent(): int
    {
        return (int) round($this->watermarkOpacity * 100);
    }
}