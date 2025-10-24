<?php

namespace App\DataTransferObjects\Export;

class ExportOptions
{
    public readonly array $sections;
    public readonly string $dateRange;
    public readonly array $filters;
    public readonly bool $includeBranding;
    public readonly bool $includeCharts;
    public readonly bool $includeMetadata;
    public readonly string $orientation;
    public readonly string $paperSize;
    public readonly array $customOptions;

    public function __construct(
        array $sections = [],
        string $dateRange = '30d',
        array $filters = [],
        bool $includeBranding = true,
        bool $includeCharts = true,
        bool $includeMetadata = true,
        string $orientation = 'portrait',
        string $paperSize = 'A4',
        array $customOptions = []
    ) {
        $this->sections = $sections;
        $this->dateRange = $dateRange;
        $this->filters = $filters;
        $this->includeBranding = $includeBranding;
        $this->includeCharts = $includeCharts;
        $this->includeMetadata = $includeMetadata;
        $this->orientation = $orientation;
        $this->paperSize = $paperSize;
        $this->customOptions = $customOptions;
    }

    /**
     * Create from array data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            sections: $data['sections'] ?? [],
            dateRange: $data['date_range'] ?? '30d',
            filters: $data['filters'] ?? [],
            includeBranding: $data['include_branding'] ?? true,
            includeCharts: $data['include_charts'] ?? true,
            includeMetadata: $data['include_metadata'] ?? true,
            orientation: $data['orientation'] ?? 'portrait',
            paperSize: $data['paper_size'] ?? 'A4',
            customOptions: $data['custom_options'] ?? []
        );
    }

    /**
     * Convert to array
     */
    public function toArray(): array
    {
        return [
            'sections' => $this->sections,
            'date_range' => $this->dateRange,
            'filters' => $this->filters,
            'include_branding' => $this->includeBranding,
            'include_charts' => $this->includeCharts,
            'include_metadata' => $this->includeMetadata,
            'orientation' => $this->orientation,
            'paper_size' => $this->paperSize,
            'custom_options' => $this->customOptions,
        ];
    }

    /**
     * Get custom option value
     */
    public function getCustomOption(string $key, mixed $default = null): mixed
    {
        return $this->customOptions[$key] ?? $default;
    }

    /**
     * Check if specific section is included
     */
    public function hasSection(string $section): bool
    {
        return empty($this->sections) || in_array($section, $this->sections);
    }

    /**
     * Get date range in days
     */
    public function getDaysFromRange(): int
    {
        return match($this->dateRange) {
            '7d' => 7,
            '30d' => 30,
            '90d' => 90,
            '1y' => 365,
            default => 30,
        };
    }

    /**
     * Check if format supports charts
     */
    public function supportsCharts(string $format): bool
    {
        return $this->includeCharts && in_array($format, ['pdf', 'excel']);
    }

    /**
     * Check if format supports branding
     */
    public function supportsBranding(string $format): bool
    {
        return $this->includeBranding && in_array($format, ['pdf', 'excel']);
    }
}