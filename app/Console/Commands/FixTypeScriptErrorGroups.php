<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class FixTypeScriptErrorGroups extends Command
{
    protected $signature = 'fix:typescript-groups {group=all}';
    protected $description = 'Fix TypeScript errors by systematic groups';

    public function handle()
    {
        $group = $this->argument('group');
        
        $this->info('🔧 Starting Systematic TypeScript Error Group Fixes...');
        
        switch ($group) {
            case '1':
            case 'components':
                $this->fixComponentPropIssues();
                break;
            case '2':
            case 'models':
                $this->fixModelTypeDefinitions();
                break;
            case '3':
            case 'enums':
                $this->fixEnumComparisons();
                break;
            case '4':
            case 'casing':
                $this->fixFileCasingIssues();
                break;
            case '5':
            case 'filters':
                $this->fixFilterInterfaces();
                break;
            case '6':
            case 'jsx':
                $this->fixJSXIssues();
                break;
            case 'all':
            default:
                $this->fixComponentPropIssues();
                $this->fixModelTypeDefinitions();
                $this->fixEnumComparisons();
                $this->fixFileCasingIssues();
                $this->fixFilterInterfaces();
                $this->fixJSXIssues();
                break;
        }
        
        $this->info('✅ TypeScript error group fixes completed!');
        return Command::SUCCESS;
    }

    private function fixComponentPropIssues()
    {
        $this->info('🔧 Group 1: Fixing Component Prop Issues...');
        
        // Fix SAPAlert onClose prop
        $this->fixSAPAlertProps();
        
        // Fix SAPModal actions prop
        $this->fixSAPModalProps();
        
        // Fix SAPMetricTile color prop
        $this->fixSAPMetricTileProps();
        
        // Fix size variant mismatches
        $this->fixSizeVariantMismatches();
    }

    private function fixSAPAlertProps()
    {
        $alertFile = 'resources/js/components/sap/SAPAlert.tsx';
        if (File::exists($alertFile)) {
            $content = File::get($alertFile);
            
            // Add onClose prop to SAPAlertProps interface
            if (str_contains($content, 'interface SAPAlertProps') && !str_contains($content, 'onClose?:')) {
                $content = str_replace(
                    'onDismiss?: () => void;',
                    'onDismiss?: () => void;' . "\n" . '  onClose?: () => void;',
                    $content
                );
                File::put($alertFile, $content);
                $this->line("✓ Fixed SAPAlert onClose prop");
            }
        }
    }

    private function fixSAPModalProps()
    {
        $modalFile = 'resources/js/components/sap/SAPModal.tsx';
        if (File::exists($modalFile)) {
            $content = File::get($modalFile);
            
            // Add actions prop to SAPModalProps interface
            if (str_contains($content, 'interface SAPModalProps') && !str_contains($content, 'actions?:')) {
                $content = str_replace(
                    'children: React.ReactNode;',
                    'children: React.ReactNode;' . "\n" . '  actions?: React.ReactNode;',
                    $content
                );
                File::put($modalFile, $content);
                $this->line("✓ Fixed SAPModal actions prop");
            }
        }
    }

    private function fixSAPMetricTileProps()
    {
        $tileFile = 'resources/js/components/sap/SAPMetricTile.tsx';
        if (File::exists($tileFile)) {
            $content = File::get($tileFile);
            
            // Add color prop to SAPMetricTileProps interface
            if (str_contains($content, 'interface SAPMetricTileProps') && !str_contains($content, 'color?:')) {
                $content = str_replace(
                    'subtitle?: string;',
                    'subtitle?: string;' . "\n" . '  color?: string;',
                    $content
                );
                File::put($tileFile, $content);
                $this->line("✓ Fixed SAPMetricTile color prop");
            }
        }
    }

    private function fixSizeVariantMismatches()
    {
        // Fix size enum mismatches in components
        $files = [
            'resources/js/components/AccessRequestStatusIndicator.tsx',
        ];
        
        foreach ($files as $file) {
            if (File::exists($file)) {
                $content = File::get($file);
                $originalContent = $content;
                
                // Replace size="lg" with size="md" where lg is not supported
                $content = preg_replace('/size="lg"/', 'size="md"', $content);
                
                if ($content !== $originalContent) {
                    File::put($file, $content);
                    $this->line("✓ Fixed size variants in: " . basename($file));
                }
            }
        }
    }

    private function fixModelTypeDefinitions()
    {
        $this->info('🔧 Group 2: Fixing Model Type Definitions...');
        
        // Fix Assignment interface
        $typesFile = 'resources/js/types/index.ts';
        if (File::exists($typesFile)) {
            $content = File::get($typesFile);
            
            // Add missing Assignment properties
            if (str_contains($content, 'interface Assignment') && !str_contains($content, 'is_overdue?:')) {
                $assignmentInterface = '/interface Assignment \{[^}]+\}/s';
                $content = preg_replace_callback($assignmentInterface, function($matches) {
                    $interface = $matches[0];
                    
                    // Add missing properties before the closing brace
                    $additions = [
                        '  is_overdue?: boolean;',
                        '  duration_days?: number;',
                        '  workload_score?: number;',
                    ];
                    
                    $interface = str_replace('}', '  ' . implode("\n  ", $additions) . "\n}", $interface);
                    return $interface;
                }, $content);
                
                File::put($typesFile, $content);
                $this->line("✓ Fixed Assignment interface properties");
            }
        }
    }

    private function fixEnumComparisons()
    {
        $this->info('🔧 Group 3: Fixing Enum Comparisons...');
        
        // Fix assignment status comparisons
        $assignmentFiles = File::glob('resources/js/components/assignments/*.tsx');
        
        foreach ($assignmentFiles as $file) {
            $content = File::get($file);
            $originalContent = $content;
            
            // Replace string literal comparisons with proper enum comparisons
            $content = str_replace(
                'assignment.status === "assigned"',
                'assignment.status === AssignmentStatus.ASSIGNED',
                $content
            );
            
            // Add import for AssignmentStatus if not present
            if ($content !== $originalContent && !str_contains($content, 'AssignmentStatus')) {
                $content = str_replace(
                    "import React from 'react';",
                    "import React from 'react';\nimport { AssignmentStatus } from '@/types';",
                    $content
                );
            }
            
            if ($content !== $originalContent) {
                File::put($file, $content);
                $this->line("✓ Fixed enum comparisons in: " . basename($file));
            }
        }
    }

    private function fixFileCasingIssues()
    {
        $this->info('🔧 Group 4: Fixing File Casing Issues...');
        
        // Fix import casing issues
        $alertPanelFile = 'resources/js/Components/Alerts/AlertPanel.tsx';
        if (File::exists($alertPanelFile)) {
            $content = File::get($alertPanelFile);
            
            // Fix import paths to match actual file casing
            $content = str_replace(
                "import AlertCard from './AlertCard';",
                "import AlertCard from '../components/Alerts/AlertCard';",
                $content
            );
            $content = str_replace(
                "import AlertBadge from './AlertBadge';",
                "import AlertBadge from '../components/Alerts/AlertBadge';",
                $content
            );
            
            File::put($alertPanelFile, $content);
            $this->line("✓ Fixed file casing in AlertPanel");
        }
    }

    private function fixFilterInterfaces()
    {
        $this->info('🔧 Group 5: Fixing Filter Interfaces...');
        
        // Fix AssignmentFilters interface
        $typesFile = 'resources/js/types/index.ts';
        if (File::exists($typesFile)) {
            $content = File::get($typesFile);
            
            // Add missing filter properties
            if (str_contains($content, 'interface AssignmentFilters') && !str_contains($content, 'driver_search?:')) {
                $filterInterface = '/interface AssignmentFilters \{[^}]+\}/s';
                $content = preg_replace_callback($filterInterface, function($matches) {
                    $interface = $matches[0];
                    
                    // Add missing filter properties
                    $additions = [
                        '  driver_search?: string;',
                        '  vehicle_search?: string;',
                        '  date_from?: string;',
                        '  date_to?: string;',
                    ];
                    
                    $interface = str_replace('}', '  ' . implode("\n  ", $additions) . "\n}", $interface);
                    return $interface;
                }, $content);
                
                File::put($typesFile, $content);
                $this->line("✓ Fixed AssignmentFilters interface");
            }
        }
    }

    private function fixJSXIssues()
    {
        $this->info('🔧 Group 6: Fixing JSX Issues...');
        
        // Fix jsx attribute issues
        $files = File::allFiles('resources/js');
        $fixedCount = 0;
        
        foreach ($files as $file) {
            if ($file->getExtension() === 'tsx') {
                $content = File::get($file->getPathname());
                $originalContent = $content;
                
                // Remove invalid jsx attribute from style tags
                $content = str_replace('jsx: true', '', $content);
                $content = str_replace('jsx={true}', '', $content);
                
                if ($content !== $originalContent) {
                    File::put($file->getPathname(), $content);
                    $fixedCount++;
                }
            }
        }
        
        if ($fixedCount > 0) {
            $this->line("✓ Fixed JSX issues in {$fixedCount} files");
        }
    }
}