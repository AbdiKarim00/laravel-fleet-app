<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class ModelDependencyAnalyzer
{
    private array $tenantModels = [
        'Tenant',
        'TenantBranding',
        'TenantAsset',
        'TenantFeature',
        'TenantNotificationTemplate'
    ];

    private array $dependencies = [];
    private array $scannedFiles = [];

    public function analyzeDependencies(): array
    {
        $this->dependencies = [];
        $this->scannedFiles = [];

        // Scan all PHP files in the app directory
        $this->scanDirectory(app_path());
        
        // Scan test files
        $this->scanDirectory(base_path('tests'));
        
        // Scan database files
        $this->scanDirectory(database_path());

        return $this->dependencies;
    }

    private function scanDirectory(string $directory): void
    {
        if (!File::exists($directory)) {
            return;
        }

        $files = File::allFiles($directory);

        foreach ($files as $file) {
            if ($file->getExtension() === 'php') {
                $this->scanFile($file->getPathname());
            }
        }
    }

    private function scanFile(string $filePath): void
    {
        if (in_array($filePath, $this->scannedFiles)) {
            return;
        }

        $this->scannedFiles[] = $filePath;
        $content = File::get($filePath);

        foreach ($this->tenantModels as $model) {
            $this->findModelReferences($filePath, $content, $model);
        }
    }

    private function findModelReferences(string $filePath, string $content, string $model): void
    {
        $patterns = [
            // Class imports
            "/use\s+App\\\\Models\\\\{$model}[;\s]/",
            // Direct class references
            "/\\\\{$model}::/",
            "/{$model}::/",
            // Method calls and instantiation
            "/new\s+{$model}\s*\(/",
            // Relationship methods
            "/->.*{$model}\s*\(/",
            // Factory references
            "/{$model}Factory/",
            // String references (like in config or routes)
            "/['\"].*{$model}.*['\"]/",
        ];

        foreach ($patterns as $pattern) {
            if (preg_match_all($pattern, $content, $matches, PREG_OFFSET_CAPTURE)) {
                foreach ($matches[0] as $match) {
                    $lineNumber = substr_count(substr($content, 0, $match[1]), "\n") + 1;
                    
                    $this->dependencies[] = [
                        'model' => $model,
                        'file' => $filePath,
                        'line' => $lineNumber,
                        'match' => trim($match[0]),
                        'type' => $this->determineReferenceType($match[0])
                    ];
                }
            }
        }
    }

    private function determineReferenceType(string $match): string
    {
        if (Str::contains($match, 'use ')) {
            return 'import';
        }
        if (Str::contains($match, 'new ')) {
            return 'instantiation';
        }
        if (Str::contains($match, '::')) {
            return 'static_call';
        }
        if (Str::contains($match, 'Factory')) {
            return 'factory';
        }
        if (Str::contains($match, ['\'', '"'])) {
            return 'string_reference';
        }
        
        return 'method_call';
    }

    public function generateReport(): string
    {
        $dependencies = $this->analyzeDependencies();
        
        if (empty($dependencies)) {
            return "No tenant model dependencies found.\n";
        }

        $report = "Tenant Model Dependencies Analysis\n";
        $report .= "==================================\n\n";

        $groupedByModel = collect($dependencies)->groupBy('model');

        foreach ($groupedByModel as $model => $modelDependencies) {
            $report .= "Model: {$model}\n";
            $report .= str_repeat('-', strlen($model) + 7) . "\n";
            
            foreach ($modelDependencies as $dependency) {
                $relativePath = str_replace(base_path() . '/', '', $dependency['file']);
                $report .= "  {$relativePath}:{$dependency['line']} ({$dependency['type']}) - {$dependency['match']}\n";
            }
            $report .= "\n";
        }

        return $report;
    }

    public function getTenantModels(): array
    {
        return $this->tenantModels;
    }

    public function hasDependencies(): bool
    {
        return !empty($this->analyzeDependencies());
    }
}