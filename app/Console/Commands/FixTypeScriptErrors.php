<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class FixTypeScriptErrors extends Command
{
    protected $signature = 'fix:typescript-errors {phase=all}';
    protected $description = 'Fix TypeScript errors systematically by phase';

    public function handle()
    {
        $phase = $this->argument('phase');
        
        $this->info('🔧 Starting TypeScript Error Fixes...');
        
        switch ($phase) {
            case '1':
            case 'vitest':
                $this->fixVitestImports();
                break;
            case '2':
            case 'jsx':
                $this->fixJSXSyntaxIssues();
                break;
            case '3':
            case 'imports':
                $this->fixImportIssues();
                break;
            case 'all':
            default:
                $this->fixVitestImports();
                $this->fixJSXSyntaxIssues();
                $this->fixImportIssues();
                break;
        }
        
        $this->info('✅ TypeScript error fixes completed!');
        return Command::SUCCESS;
    }

    private function fixVitestImports()
    {
        $this->info('🔧 Phase 1: Fixing Vitest Import Issues...');
        
        $testUtilFiles = [
            'resources/js/test/utils/accessibility-test-utils.ts',
            'resources/js/test/utils/responsive-test-utils.ts',
        ];
        
        foreach ($testUtilFiles as $file) {
            if (File::exists($file)) {
                $content = File::get($file);
                
                // Add vitest import if not present
                if (!str_contains($content, "import { vi }") && str_contains($content, 'vi.fn()')) {
                    $content = "import { vi } from 'vitest';\n" . $content;
                    File::put($file, $content);
                    $this->line("✓ Fixed vitest imports in: " . basename($file));
                }
            }
        }
    }

    private function fixJSXSyntaxIssues()
    {
        $this->info('🔧 Phase 2: Fixing JSX Syntax Issues...');
        
        // Find all TSX files with potential JSX issues
        $tsxFiles = File::allFiles('resources/js');
        $fixedCount = 0;
        
        foreach ($tsxFiles as $file) {
            if ($file->getExtension() === 'tsx') {
                $content = File::get($file->getPathname());
                $originalContent = $content;
                
                // Fix common JSX issues
                $content = preg_replace('/(<\d+%)/', '&lt;$1', $content);
                $content = preg_replace('/(\s)(<)(\d+%)/', '$1&lt;$3', $content);
                
                if ($content !== $originalContent) {
                    File::put($file->getPathname(), $content);
                    $fixedCount++;
                    $this->line("✓ Fixed JSX syntax in: " . $file->getRelativePathname());
                }
            }
        }
        
        $this->info("Fixed JSX syntax issues in {$fixedCount} files");
    }

    private function fixImportIssues()
    {
        $this->info('🔧 Phase 3: Fixing Import/Export Issues...');
        
        // Fix common import issues
        $files = [
            'resources/js/utils/phoneValidation.ts',
            'resources/js/utils/navigationUtils.test.ts',
        ];
        
        foreach ($files as $file) {
            if (File::exists($file)) {
                $content = File::get($file);
                $originalContent = $content;
                
                // Fix phone validation type issue
                if (str_contains($file, 'phoneValidation.ts')) {
                    $content = str_replace(
                        'if (prefixes.includes(prefix)) {',
                        'if ((prefixes as string[]).includes(prefix)) {',
                        $content
                    );
                }
                
                // Fix navigation utils test issue
                if (str_contains($file, 'navigationUtils.test.ts')) {
                    $content = str_replace(
                        '} as NavigationItem,',
                        '  label: "Test Item"\n        } as NavigationItem,',
                        $content
                    );
                }
                
                if ($content !== $originalContent) {
                    File::put($file, $content);
                    $this->line("✓ Fixed imports in: " . basename($file));
                }
            }
        }
    }
}