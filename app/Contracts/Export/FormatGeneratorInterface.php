<?php

namespace App\Contracts\Export;

use App\DataTransferObjects\Export\ExportOptions;
use App\DataTransferObjects\Export\BrandingOptions;

interface FormatGeneratorInterface
{
    /**
     * Generate export file from data
     */
    public function generate(array $data, ExportOptions $options): string;

    /**
     * Check if this generator supports the given format
     */
    public function supports(string $format): bool;

    /**
     * Get metadata about this format generator
     */
    public function getMetadata(): array;

    /**
     * Apply branding options to the export
     */
    public function applyBranding(BrandingOptions $branding): void;

    /**
     * Validate data before generation
     */
    public function validateData(array $data): bool;

    /**
     * Get estimated file size for given data
     */
    public function estimateFileSize(array $data): int;

    /**
     * Get supported export options for this format
     */
    public function getSupportedOptions(): array;
}