<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class ScopeRemovalService
{
    private array $scopesToRemove = [
        'TenantScope'
    ];

    private array $modelsUpdated = [];
    private array $scopeUsages = [];

    public function analyzeScopeUsage(): array
    {
        $this->scopeUsages = [];
        
        // Scan all model files for scope usage
        $this->scanDirectory(app_path('Models'));
        
        return $this->scopeUsages;
    }

    public function removeScopeFromModels(): array
    {
        $this->modelsUpdated = [];
        
        $usages = $this->analyzeScopeUsage();
        
        foreach ($usages as $usage) {
            $this->removeScopeFromModel($usage['file'], $usage['scope']);
        }
        
        return $this->modelsUpdated;
    }

    public function validateScopeRemoval(): array
    {
        $issues = [];
        
        // Check if TenantScope class still exists
        if (File::exists(app_path('Models/Scopes/TenantScope.php'))) {
            $issues[] = 'TenantScope class file still exists';
        }
        
        // Check for any remaining scope usage
        $remainingUsages = $this->analyzeScopeUsage();
        if (!empty($remainingUsages)) {
            $issues[] = 'Found ' . count($remainingUsages) . ' remaining scope usages';
        }
        
        // Check for any broken model references
        $brokenReferences = $this->findBrokenScopeReferences();
        if (!empty($brokenReferences)) {
            $issues = array_merge($issues, $brokenReferences);
        }
        
        return $issues;
    }

    public function generatePerformanceReport(): array
    {
        // This would typically run performance tests comparing before/after
        // For now, we'll return a basic structure
        return [
            'queries_analyzed' => 0,
            'tenant_filters_removed' => 0,
            'performance_improvement' => 'Not measured',
            'recommendations' => [
                'Run database query performance tests',
                'Monitor application memory usage',
                'Check for any remaining tenant-related joins'
            ]
        ];
    }

    private function scanDirectory(string $directory): void
    {
        if (!File::exists($directory)) {
            return;
        }

        $files = File::allFiles($directory);

        foreach ($files as $file) {
            if ($file->getExtension() === 'php') {
                $this->scanFileForScopeUsage($file->getPathname());
            }
        }
    }

    private function scanFileForScopeUsage(string $filePath): void
    {
        $content = File::get($filePath);

        foreach ($this->scopesToRemove as $scope) {
            // Look for various patterns of scope usage
            $patterns = [
                // Global scope registration
                "/protected\s+static\s+function\s+booted\s*\(\s*\)\s*\{[^}]*{$scope}[^}]*\}/s",
                // Use statements
                "/use\s+App\\\\Models\\\\Scopes\\\\{$scope};/",
                // Direct scope application
                "/static::\s*addGlobalScope\s*\(\s*new\s+{$scope}/",
                // Scope class references
                "/{$scope}::/",
                // Method calls
                "/->.*{$scope}/",
            ];

            foreach ($patterns as $pattern) {
                if (preg_match($pattern, $content)) {
                    $this->scopeUsages[] = [
                        'file' => $filePath,
                        'scope' => $scope,
                        'pattern' => $pattern
                    ];
                    break; // Only record once per file
                }
            }
        }
    }

    private function removeScopeFromModel(string $filePath, string $scope): void
    {
        $content = File::get($filePath);
        $originalContent = $content;

        // Remove use statement
        $content = preg_replace("/use\s+App\\\\Models\\\\Scopes\\\\{$scope};\s*\n/", '', $content);

        // Remove global scope registration in booted method
        $content = preg_replace_callback(
            "/protected\s+static\s+function\s+booted\s*\(\s*\)\s*\{([^}]*)\}/s",
            function ($matches) use ($scope) {
                $methodBody = $matches[1];
                // Remove lines that add the tenant scope
                $methodBody = preg_replace("/\s*static::\s*addGlobalScope\s*\(\s*new\s+{$scope}[^;]*;\s*\n?/", '', $methodBody);
                
                // If method body is now empty or only whitespace, remove the entire method
                if (trim($methodBody) === '') {
                    return '';
                }
                
                return "protected static function booted()\n    {{$methodBody}}";
            },
            $content
        );

        // Remove any direct scope references
        $content = preg_replace("/{$scope}::[^;]*;/", '', $content);

        // Clean up any empty lines
        $content = preg_replace("/\n\s*\n\s*\n/", "\n\n", $content);

        if ($content !== $originalContent) {
            File::put($filePath, $content);
            $this->modelsUpdated[] = $filePath;
        }
    }

    private function findBrokenScopeReferences(): array
    {
        $issues = [];
        
        // Scan for any remaining references to removed scopes
        $allFiles = File::allFiles(app_path());
        
        foreach ($allFiles as $file) {
            if ($file->getExtension() === 'php') {
                $content = File::get($file->getPathname());
                
                foreach ($this->scopesToRemove as $scope) {
                    if (Str::contains($content, $scope) && !Str::contains($file->getPathname(), 'ScopeRemovalService.php')) {
                        $issues[] = "Found reference to {$scope} in {$file->getPathname()}";
                    }
                }
            }
        }
        
        return $issues;
    }

    public function getScopesToRemove(): array
    {
        return $this->scopesToRemove;
    }

    public function getModelsUpdated(): array
    {
        return $this->modelsUpdated;
    }
}