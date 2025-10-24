<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Collection;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RegexIterator;

class CodeAnalyzer
{
    private array $searchPaths = [
        'app',
        'resources',
        'routes',
        'config',
        'database'
    ];

    private array $excludePaths = [
        'vendor',
        'node_modules',
        'storage',
        'bootstrap/cache',
        '.git'
    ];

    private array $tenantPatterns = [
        '/\btenant_id\b/i',
        '/\bTenant::/i',
        '/\bTenantScope\b/i',
        '/\bTenantMiddleware\b/i',
        '/\bTenantBranding\b/i',
        '/\bwithTenant\b/i',
        '/\bforTenant\b/i',
        '/\btenant\(\)/i',
        '/\$tenant\b/i',
        '/tenant_branding/i',
        '/tenant_assets/i',
        '/tenant_features/i'
    ];

    /**
     * Find all tenant references in the codebase
     */
    public function findTenantReferences(): array
    {
        $references = [];

        foreach ($this->searchPaths as $path) {
            $fullPath = base_path($path);
            if (!is_dir($fullPath)) {
                continue;
            }

            $files = $this->getPhpFiles($fullPath);
            
            foreach ($files as $file) {
                $fileReferences = $this->scanFileForTenantReferences($file);
                if (!empty($fileReferences)) {
                    $references[$file] = $fileReferences;
                }
            }
        }

        return $references;
    }

    /**
     * Find invalid imports in the codebase
     */
    public function findInvalidImports(): array
    {
        $invalidImports = [];

        foreach ($this->searchPaths as $path) {
            $fullPath = base_path($path);
            if (!is_dir($fullPath)) {
                continue;
            }

            $files = $this->getPhpFiles($fullPath);
            
            foreach ($files as $file) {
                $imports = $this->scanFileForInvalidImports($file);
                if (!empty($imports)) {
                    $invalidImports[$file] = $imports;
                }
            }
        }

        return $invalidImports;
    }

    /**
     * Get all PHP files in a directory
     */
    private function getPhpFiles(string $directory): array
    {
        $files = [];
        
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directory)
        );
        
        $phpFiles = new RegexIterator($iterator, '/^.+\.(php|blade\.php)$/i');
        
        foreach ($phpFiles as $file) {
            $filePath = $file->getRealPath();
            
            // Skip excluded paths
            $skip = false;
            foreach ($this->excludePaths as $excludePath) {
                if (str_contains($filePath, $excludePath)) {
                    $skip = true;
                    break;
                }
            }
            
            if (!$skip) {
                $files[] = $filePath;
            }
        }

        return $files;
    }

    /**
     * Scan a file for tenant references
     */
    private function scanFileForTenantReferences(string $filePath): array
    {
        $content = file_get_contents($filePath);
        $references = [];
        $lines = explode("\n", $content);

        foreach ($lines as $lineNumber => $line) {
            foreach ($this->tenantPatterns as $pattern) {
                if (preg_match($pattern, $line, $matches)) {
                    $references[] = [
                        'line' => $lineNumber + 1,
                        'content' => trim($line),
                        'match' => $matches[0],
                        'pattern' => $pattern
                    ];
                }
            }
        }

        return $references;
    }

    /**
     * Scan a file for invalid imports
     */
    private function scanFileForInvalidImports(string $filePath): array
    {
        $content = file_get_contents($filePath);
        $invalidImports = [];
        $lines = explode("\n", $content);

        $importPatterns = [
            '/use\s+.*Tenant[^;]*;/i',
            '/use\s+.*TenantScope[^;]*;/i',
            '/use\s+.*TenantMiddleware[^;]*;/i',
            '/use\s+.*TenantBranding[^;]*;/i'
        ];

        foreach ($lines as $lineNumber => $line) {
            foreach ($importPatterns as $pattern) {
                if (preg_match($pattern, $line, $matches)) {
                    $invalidImports[] = [
                        'line' => $lineNumber + 1,
                        'content' => trim($line),
                        'import' => $matches[0]
                    ];
                }
            }
        }

        return $invalidImports;
    }

    /**
     * Analyze code complexity and suggest improvements
     */
    public function analyzeCodeComplexity(): array
    {
        $analysis = [
            'total_files' => 0,
            'total_lines' => 0,
            'php_files' => 0,
            'blade_files' => 0,
            'complexity_score' => 0,
            'suggestions' => []
        ];

        foreach ($this->searchPaths as $path) {
            $fullPath = base_path($path);
            if (!is_dir($fullPath)) {
                continue;
            }

            $files = $this->getPhpFiles($fullPath);
            $analysis['total_files'] += count($files);

            foreach ($files as $file) {
                $content = file_get_contents($file);
                $lines = count(explode("\n", $content));
                $analysis['total_lines'] += $lines;

                if (str_ends_with($file, '.php')) {
                    $analysis['php_files']++;
                } elseif (str_ends_with($file, '.blade.php')) {
                    $analysis['blade_files']++;
                }

                // Analyze complexity
                $complexity = $this->calculateFileComplexity($content);
                $analysis['complexity_score'] += $complexity;
            }
        }

        // Calculate average complexity
        if ($analysis['total_files'] > 0) {
            $analysis['average_complexity'] = round($analysis['complexity_score'] / $analysis['total_files'], 2);
        }

        // Generate suggestions
        $analysis['suggestions'] = $this->generateComplexitySuggestions($analysis);

        return $analysis;
    }

    /**
     * Calculate file complexity score
     */
    private function calculateFileComplexity(string $content): int
    {
        $complexity = 0;

        // Count control structures
        $complexity += substr_count($content, 'if (');
        $complexity += substr_count($content, 'else');
        $complexity += substr_count($content, 'elseif');
        $complexity += substr_count($content, 'for (');
        $complexity += substr_count($content, 'foreach (');
        $complexity += substr_count($content, 'while (');
        $complexity += substr_count($content, 'switch (');
        $complexity += substr_count($content, 'case ');
        $complexity += substr_count($content, 'catch (');

        return $complexity;
    }

    /**
     * Generate complexity suggestions
     */
    private function generateComplexitySuggestions(array $analysis): array
    {
        $suggestions = [];

        if ($analysis['average_complexity'] > 10) {
            $suggestions[] = 'Consider refactoring complex methods to improve maintainability';
        }

        if ($analysis['total_lines'] > 50000) {
            $suggestions[] = 'Large codebase - consider implementing automated code quality checks';
        }

        $suggestions[] = 'Tenant removal has simplified the codebase architecture';
        $suggestions[] = 'Consider implementing additional code quality metrics';

        return $suggestions;
    }

    /**
     * Generate cleanup report
     */
    public function generateCleanupReport(): array
    {
        return [
            'tenant_references' => $this->findTenantReferences(),
            'invalid_imports' => $this->findInvalidImports(),
            'complexity_analysis' => $this->analyzeCodeComplexity(),
            'cleanup_status' => $this->getCleanupStatus(),
            'timestamp' => now()
        ];
    }

    /**
     * Get cleanup status
     */
    private function getCleanupStatus(): array
    {
        $tenantRefs = $this->findTenantReferences();
        $invalidImports = $this->findInvalidImports();

        return [
            'tenant_references_found' => count($tenantRefs),
            'invalid_imports_found' => count($invalidImports),
            'cleanup_complete' => count($tenantRefs) === 0 && count($invalidImports) === 0,
            'status' => count($tenantRefs) === 0 && count($invalidImports) === 0 ? 'clean' : 'needs_attention'
        ];
    }

    /**
     * Suggest automated fixes
     */
    public function suggestAutomatedFixes(): array
    {
        $suggestions = [];
        $tenantRefs = $this->findTenantReferences();

        foreach ($tenantRefs as $file => $references) {
            foreach ($references as $ref) {
                $suggestions[] = [
                    'file' => $file,
                    'line' => $ref['line'],
                    'issue' => $ref['content'],
                    'suggestion' => $this->generateFixSuggestion($ref['match'])
                ];
            }
        }

        return $suggestions;
    }

    /**
     * Generate fix suggestion for a tenant reference
     */
    private function generateFixSuggestion(string $match): string
    {
        $suggestions = [
            'tenant_id' => 'Remove tenant_id column/reference - no longer needed',
            'Tenant::' => 'Replace with appropriate global model or remove',
            'TenantScope' => 'Remove tenant scoping - use global queries',
            'TenantMiddleware' => 'Remove tenant middleware - use standard middleware',
            'TenantBranding' => 'Replace with SystemBranding',
            'withTenant' => 'Remove tenant filtering from queries',
            'forTenant' => 'Remove tenant filtering from queries',
            'tenant()' => 'Remove tenant relationship method',
            '$tenant' => 'Remove tenant variable/parameter'
        ];

        foreach ($suggestions as $pattern => $suggestion) {
            if (str_contains(strtolower($match), strtolower($pattern))) {
                return $suggestion;
            }
        }

        return 'Review and remove tenant-related code';
    }
}