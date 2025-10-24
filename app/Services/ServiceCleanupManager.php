<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class ServiceCleanupManager
{
    private array $tenantServices = [
        'TenantBrandingService',
        'BrandingIntegrationService',
    ];

    private array $tenantCommands = [
        'TestTenantDetection',
    ];

    private array $tenantProviders = [
        'TenantServiceProvider',
    ];

    private array $removedServices = [];
    private array $removedCommands = [];
    private array $removedProviders = [];

    public function analyzeServiceDependencies(): array
    {
        $dependencies = [];
        
        // Analyze service dependencies
        foreach ($this->tenantServices as $service) {
            $servicePath = app_path("Services/{$service}.php");
            if (File::exists($servicePath)) {
                $dependencies['services'][$service] = $this->findServiceUsages($service);
            }
        }
        
        // Analyze command dependencies
        foreach ($this->tenantCommands as $command) {
            $commandPath = app_path("Console/Commands/{$command}.php");
            if (File::exists($commandPath)) {
                $dependencies['commands'][$command] = $this->findCommandUsages($command);
            }
        }
        
        // Analyze provider dependencies
        foreach ($this->tenantProviders as $provider) {
            $providerPath = app_path("Providers/{$provider}.php");
            if (File::exists($providerPath)) {
                $dependencies['providers'][$provider] = $this->findProviderUsages($provider);
            }
        }
        
        return $dependencies;
    }

    public function removeServices(): array
    {
        $this->removedServices = [];
        
        foreach ($this->tenantServices as $service) {
            $servicePath = app_path("Services/{$service}.php");
            if (File::exists($servicePath)) {
                File::delete($servicePath);
                $this->removedServices[] = $service;
            }
        }
        
        return $this->removedServices;
    }

    public function removeCommands(): array
    {
        $this->removedCommands = [];
        
        foreach ($this->tenantCommands as $command) {
            $commandPath = app_path("Console/Commands/{$command}.php");
            if (File::exists($commandPath)) {
                File::delete($commandPath);
                $this->removedCommands[] = $command;
            }
        }
        
        return $this->removedCommands;
    }

    public function removeProviders(): array
    {
        $this->removedProviders = [];
        
        foreach ($this->tenantProviders as $provider) {
            $providerPath = app_path("Providers/{$provider}.php");
            if (File::exists($providerPath)) {
                File::delete($providerPath);
                $this->removedProviders[] = $provider;
            }
        }
        
        return $this->removedProviders;
    }

    public function updateServiceProviderBindings(): array
    {
        $updatedFiles = [];
        
        // Check all service providers for tenant service bindings
        $providerFiles = File::glob(app_path('Providers/*.php'));
        
        foreach ($providerFiles as $providerFile) {
            $content = File::get($providerFile);
            $originalContent = $content;
            
            // Remove bindings for tenant services
            foreach ($this->tenantServices as $service) {
                // Remove bind statements
                $content = preg_replace(
                    "/\s*\\\$this->app->bind\s*\(\s*['\"].*{$service}['\"].*\);\s*\n?/",
                    '',
                    $content
                );
                
                // Remove singleton statements
                $content = preg_replace(
                    "/\s*\\\$this->app->singleton\s*\(\s*['\"].*{$service}['\"].*\);\s*\n?/",
                    '',
                    $content
                );
                
                // Remove use statements
                $content = preg_replace(
                    "/use\s+App\\\\Services\\\\{$service};\s*\n/",
                    '',
                    $content
                );
            }
            
            if ($content !== $originalContent) {
                File::put($providerFile, $content);
                $updatedFiles[] = $providerFile;
            }
        }
        
        return $updatedFiles;
    }

    public function updateConsoleKernel(): bool
    {
        $kernelPath = app_path('Console/Kernel.php');
        
        if (!File::exists($kernelPath)) {
            return false;
        }
        
        $content = File::get($kernelPath);
        $originalContent = $content;
        
        // Remove command registrations
        foreach ($this->tenantCommands as $command) {
            // Remove from commands array
            $content = preg_replace(
                "/\s*App\\\\Console\\\\Commands\\\\{$command}::class,?\s*\n?/",
                '',
                $content
            );
            
            // Remove use statements
            $content = preg_replace(
                "/use\s+App\\\\Console\\\\Commands\\\\{$command};\s*\n/",
                '',
                $content
            );
        }
        
        if ($content !== $originalContent) {
            File::put($kernelPath, $content);
            return true;
        }
        
        return false;
    }

    public function validateServiceContainerIntegrity(): array
    {
        $issues = [];
        
        // Check for any remaining references to removed services
        $allFiles = File::allFiles(app_path());
        
        foreach ($allFiles as $file) {
            if ($file->getExtension() === 'php') {
                $content = File::get($file->getPathname());
                
                foreach (array_merge($this->tenantServices, $this->tenantCommands, $this->tenantProviders) as $service) {
                    if (Str::contains($content, $service) && 
                        !Str::contains($file->getPathname(), 'ServiceCleanupManager.php')) {
                        $issues[] = "Found reference to {$service} in {$file->getPathname()}";
                    }
                }
            }
        }
        
        return $issues;
    }

    public function generateCleanupReport(): array
    {
        return [
            'services_removed' => $this->removedServices,
            'commands_removed' => $this->removedCommands,
            'providers_removed' => $this->removedProviders,
            'total_removed' => count($this->removedServices) + count($this->removedCommands) + count($this->removedProviders),
            'validation_issues' => $this->validateServiceContainerIntegrity(),
        ];
    }

    private function findServiceUsages(string $service): array
    {
        $usages = [];
        $allFiles = File::allFiles(app_path());
        
        foreach ($allFiles as $file) {
            if ($file->getExtension() === 'php') {
                $content = File::get($file->getPathname());
                
                if (Str::contains($content, $service)) {
                    $usages[] = $file->getPathname();
                }
            }
        }
        
        return $usages;
    }

    private function findCommandUsages(string $command): array
    {
        $usages = [];
        
        // Check console kernel
        $kernelPath = app_path('Console/Kernel.php');
        if (File::exists($kernelPath)) {
            $content = File::get($kernelPath);
            if (Str::contains($content, $command)) {
                $usages[] = $kernelPath;
            }
        }
        
        return $usages;
    }

    private function findProviderUsages(string $provider): array
    {
        $usages = [];
        
        // Check bootstrap/app.php
        $appPath = base_path('bootstrap/app.php');
        if (File::exists($appPath)) {
            $content = File::get($appPath);
            if (Str::contains($content, $provider)) {
                $usages[] = $appPath;
            }
        }
        
        return $usages;
    }

    public function getTenantServices(): array
    {
        return $this->tenantServices;
    }

    public function getTenantCommands(): array
    {
        return $this->tenantCommands;
    }

    public function getTenantProviders(): array
    {
        return $this->tenantProviders;
    }
}