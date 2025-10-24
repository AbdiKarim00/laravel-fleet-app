<?php

namespace App\Services;

use App\Contracts\Export\BrandingServiceInterface;
use App\DataTransferObjects\Export\BrandingOptions;
use App\DataTransferObjects\Export\LetterheadConfig;
use App\DataTransferObjects\Export\WatermarkConfig;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

abstract class AbstractBrandingService implements BrandingServiceInterface
{
    protected const CACHE_TTL = 3600; // 1 hour
    protected const CACHE_PREFIX = 'branding';

    /**
     * Get available branding templates.
     */
    public function getAvailableTemplates(): array
    {
        return [
            'default' => [
                'name' => 'Default Template',
                'description' => 'Standard corporate template with header and footer',
                'preview' => 'templates/default-preview.png',
            ],
            'minimal' => [
                'name' => 'Minimal Template',
                'description' => 'Clean template with minimal branding elements',
                'preview' => 'templates/minimal-preview.png',
            ],
            'corporate' => [
                'name' => 'Corporate Template',
                'description' => 'Professional template with full branding integration',
                'preview' => 'templates/corporate-preview.png',
            ],
        ];
    }

    /**
     * Process and optimize branding assets.
     */
    public function processAssets(string $tenantId, array $assets): array
    {
        $processedAssets = [];

        foreach ($assets as $type => $assetPath) {
            try {
                $processedPath = $this->optimizeAsset($assetPath, $type);
                $processedAssets[$type] = $processedPath;
                
                Log::info("Processed branding asset", [
                    'type' => $type,
                    'original' => $assetPath,
                    'processed' => $processedPath,
                ]);
            } catch (\Exception $e) {
                Log::error("Failed to process branding asset", [
                    'type' => $type,
                    'asset' => $assetPath,
                    'error' => $e->getMessage(),
                ]);
                
                // Keep original asset if processing fails
                $processedAssets[$type] = $assetPath;
            }
        }

        return $processedAssets;
    }

    /**
     * Validate branding configuration.
     */
    public function validateBranding(array $config): bool
    {
        $requiredFields = ['colors', 'fonts'];
        
        foreach ($requiredFields as $field) {
            if (!isset($config[$field])) {
                Log::warning("Missing required branding field: {$field}");
                return false;
            }
        }

        // Validate colors
        if (isset($config['colors'])) {
            foreach ($config['colors'] as $colorName => $colorValue) {
                if (!$this->isValidColor($colorValue)) {
                    Log::warning("Invalid color value", [
                        'color_name' => $colorName,
                        'color_value' => $colorValue,
                    ]);
                    return false;
                }
            }
        }

        // Validate asset paths
        $assetFields = ['logo_path', 'watermark_path', 'background_path'];
        foreach ($assetFields as $field) {
            if (isset($config[$field]) && !empty($config[$field])) {
                if (!Storage::exists($config[$field])) {
                    Log::warning("Branding asset file not found", [
                        'field' => $field,
                        'path' => $config[$field],
                    ]);
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * Apply branding to a document file.
     */
    public function applyToDocument(string $filePath, BrandingOptions $options): void
    {
        if (!file_exists($filePath)) {
            throw new \InvalidArgumentException("Document file not found: {$filePath}");
        }

        $fileExtension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        
        switch ($fileExtension) {
            case 'pdf':
                $this->applyBrandingToPdf($filePath, $options);
                break;
            case 'docx':
                $this->applyBrandingToDocx($filePath, $options);
                break;
            case 'xlsx':
                $this->applyBrandingToXlsx($filePath, $options);
                break;
            default:
                Log::warning("Unsupported file type for branding", [
                    'file' => $filePath,
                    'extension' => $fileExtension,
                ]);
        }
    }

    /**
     * Generate CSS for branding.
     */
    protected function generateBrandingCSS(array $colors, array $fonts): string
    {
        $css = ":root {\n";
        
        // Color variables
        foreach ($colors as $name => $value) {
            $css .= "  --color-{$name}: {$value};\n";
        }
        
        // Font variables
        $css .= "  --font-primary: '{$fonts['primary']}';\n";
        $css .= "  --font-heading: '{$fonts['heading']}';\n";
        
        if (isset($fonts['size'])) {
            foreach ($fonts['size'] as $sizeName => $sizeValue) {
                $css .= "  --font-size-{$sizeName}: {$sizeValue}px;\n";
            }
        }
        
        $css .= "}\n";
        
        return $css;
    }

    /**
     * Get cache key for branding data.
     */
    protected function getCacheKey(string $tenantId, string $type = 'config'): string
    {
        return static::CACHE_PREFIX . ":{$tenantId}:{$type}";
    }

    /**
     * Optimize asset file.
     */
    protected function optimizeAsset(string $assetPath, string $type): string
    {
        if (!Storage::exists($assetPath)) {
            throw new \InvalidArgumentException("Asset file not found: {$assetPath}");
        }

        $fileInfo = pathinfo($assetPath);
        $extension = strtolower($fileInfo['extension']);
        
        // Only optimize images
        if (!in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
            return $assetPath;
        }

        $optimizedPath = $fileInfo['dirname'] . '/optimized_' . $fileInfo['basename'];
        
        // Simple optimization - in a real implementation, you might use image processing libraries
        if (!Storage::exists($optimizedPath)) {
            Storage::copy($assetPath, $optimizedPath);
        }
        
        return $optimizedPath;
    }

    /**
     * Validate color value.
     */
    protected function isValidColor(string $color): bool
    {
        // Check hex color format
        if (preg_match('/^#[0-9A-Fa-f]{6}$/', $color)) {
            return true;
        }
        
        // Check RGB format
        if (preg_match('/^rgb\(\s*\d+\s*,\s*\d+\s*,\s*\d+\s*\)$/', $color)) {
            return true;
        }
        
        // Check RGBA format
        if (preg_match('/^rgba\(\s*\d+\s*,\s*\d+\s*,\s*\d+\s*,\s*[01]?\.?\d*\s*\)$/', $color)) {
            return true;
        }
        
        return false;
    }

    /**
     * Apply branding to PDF file.
     */
    protected function applyBrandingToPdf(string $filePath, BrandingOptions $options): void
    {
        // Template method - to be implemented by concrete classes
        Log::info("Applying branding to PDF", ['file' => $filePath]);
    }

    /**
     * Apply branding to DOCX file.
     */
    protected function applyBrandingToDocx(string $filePath, BrandingOptions $options): void
    {
        // Template method - to be implemented by concrete classes
        Log::info("Applying branding to DOCX", ['file' => $filePath]);
    }

    /**
     * Apply branding to XLSX file.
     */
    protected function applyBrandingToXlsx(string $filePath, BrandingOptions $options): void
    {
        // Template method - to be implemented by concrete classes
        Log::info("Applying branding to XLSX", ['file' => $filePath]);
    }

    /**
     * Abstract methods to be implemented by concrete classes.
     */
    abstract public function getLetterhead(string $tenantId): ?LetterheadConfig;
    abstract public function getWatermark(string $tenantId): ?WatermarkConfig;
    abstract public function getBrandingOptions(string $tenantId): BrandingOptions;
    abstract public function cacheBranding(string $tenantId): void;
    abstract public function clearCache(string $tenantId): void;
}