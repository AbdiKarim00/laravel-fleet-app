<?php

namespace App\Contracts\Export;

use App\DataTransferObjects\Export\BrandingOptions;
use App\DataTransferObjects\Export\LetterheadConfig;
use App\DataTransferObjects\Export\WatermarkConfig;

interface BrandingServiceInterface
{
    /**
     * Get letterhead configuration for the system
     */
    public function getLetterhead(string $tenantId): ?LetterheadConfig;

    /**
     * Get watermark configuration for the system
     */
    public function getWatermark(string $tenantId): ?WatermarkConfig;

    /**
     * Apply branding to a document file
     */
    public function applyToDocument(string $filePath, BrandingOptions $options): void;

    /**
     * Get branding options for the system
     */
    public function getBrandingOptions(string $tenantId): BrandingOptions;

    /**
     * Validate branding configuration
     */
    public function validateBranding(array $config): bool;

    /**
     * Get available branding templates
     */
    public function getAvailableTemplates(): array;

    /**
     * Process and optimize branding assets
     */
    public function processAssets(string $tenantId, array $assets): array;

    /**
     * Cache branding configuration
     */
    public function cacheBranding(string $tenantId): void;

    /**
     * Clear branding cache
     */
    public function clearCache(string $tenantId): void;
}