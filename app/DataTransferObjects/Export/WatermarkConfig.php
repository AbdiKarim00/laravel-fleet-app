<?php

namespace App\DataTransferObjects\Export;

class WatermarkConfig
{
    public readonly string $text;
    public readonly ?string $logoPath;
    public readonly float $opacity;
    public readonly string $position;
    public readonly int $rotation;
    public readonly array $styling;

    public function __construct(
        string $text = '',
        ?string $logoPath = null,
        float $opacity = 0.12,
        string $position = 'center',
        int $rotation = 0,
        array $styling = []
    ) {
        $this->text = $text;
        $this->logoPath = $logoPath;
        $this->opacity = max(0.05, min(0.5, $opacity)); // 5-50% opacity
        $this->position = $position;
        $this->rotation = $rotation;
        $this->styling = array_merge($this->getDefaultStyling(), $styling);
    }

    /**
     * Create from array data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            text: $data['text'] ?? '',
            logoPath: $data['logo_path'] ?? null,
            opacity: $data['opacity'] ?? 0.12,
            position: $data['position'] ?? 'center',
            rotation: $data['rotation'] ?? 0,
            styling: $data['styling'] ?? []
        );
    }

    /**
     * Convert to array
     */
    public function toArray(): array
    {
        return [
            'text' => $this->text,
            'logo_path' => $this->logoPath,
            'opacity' => $this->opacity,
            'position' => $this->position,
            'rotation' => $this->rotation,
            'styling' => $this->styling,
        ];
    }

    /**
     * Get default styling configuration
     */
    private function getDefaultStyling(): array
    {
        return [
            'font_size' => 48,
            'font_family' => 'Arial',
            'font_weight' => 'bold',
            'color' => '#cccccc',
            'logo_width' => 300,
            'logo_height' => 300,
        ];
    }

    /**
     * Get styling value
     */
    public function getStyling(string $key, mixed $default = null): mixed
    {
        return $this->styling[$key] ?? $default;
    }

    /**
     * Check if watermark uses logo
     */
    public function hasLogo(): bool
    {
        return !empty($this->logoPath) && file_exists($this->logoPath);
    }

    /**
     * Check if watermark uses text
     */
    public function hasText(): bool
    {
        return !empty($this->text);
    }

    /**
     * Get watermark type
     */
    public function getType(): string
    {
        if ($this->hasLogo() && $this->hasText()) {
            return 'combined';
        }
        
        if ($this->hasLogo()) {
            return 'logo';
        }
        
        if ($this->hasText()) {
            return 'text';
        }
        
        return 'none';
    }

    /**
     * Get opacity as percentage
     */
    public function getOpacityPercent(): int
    {
        return (int) round($this->opacity * 100);
    }

    /**
     * Get position coordinates for different positions
     */
    public function getPositionCoordinates(int $pageWidth, int $pageHeight): array
    {
        return match($this->position) {
            'top-left' => ['x' => 50, 'y' => 50],
            'top-center' => ['x' => $pageWidth / 2, 'y' => 50],
            'top-right' => ['x' => $pageWidth - 50, 'y' => 50],
            'center-left' => ['x' => 50, 'y' => $pageHeight / 2],
            'center' => ['x' => $pageWidth / 2, 'y' => $pageHeight / 2],
            'center-right' => ['x' => $pageWidth - 50, 'y' => $pageHeight / 2],
            'bottom-left' => ['x' => 50, 'y' => $pageHeight - 50],
            'bottom-center' => ['x' => $pageWidth / 2, 'y' => $pageHeight - 50],
            'bottom-right' => ['x' => $pageWidth - 50, 'y' => $pageHeight - 50],
            default => ['x' => $pageWidth / 2, 'y' => $pageHeight / 2],
        };
    }

    /**
     * Check if watermark should be subtle (low opacity)
     */
    public function isSubtle(): bool
    {
        return $this->opacity <= 0.15;
    }
}