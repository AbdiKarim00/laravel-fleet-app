<?php

namespace Tests\Unit\Services;

use App\Services\ServiceCleanupManager;
use Tests\TestCase;
use Illuminate\Support\Facades\File;

class ServiceCleanupManagerTest extends TestCase
{
    private ServiceCleanupManager $manager;

    protected function setUp(): void
    {
        parent::setUp();
        $this->manager = new ServiceCleanupManager();
    }

    public function test_can_analyze_service_dependencies()
    {
        $dependencies = $this->manager->analyzeServiceDependencies();
        
        $this->assertIsArray($dependencies);
    }

    public function test_can_get_tenant_services()
    {
        $services = $this->manager->getTenantServices();
        
        $this->assertIsArray($services);
        $this->assertContains('TenantBrandingService', $services);
        $this->assertContains('BrandingIntegrationService', $services);
    }

    public function test_can_get_tenant_commands()
    {
        $commands = $this->manager->getTenantCommands();
        
        $this->assertIsArray($commands);
        $this->assertContains('TestTenantDetection', $commands);
    }

    public function test_can_get_tenant_providers()
    {
        $providers = $this->manager->getTenantProviders();
        
        $this->assertIsArray($providers);
        $this->assertContains('TenantServiceProvider', $providers);
    }

    public function test_can_remove_services()
    {
        $removedServices = $this->manager->removeServices();
        
        $this->assertIsArray($removedServices);
        
        // Verify services are actually removed
        foreach ($this->manager->getTenantServices() as $service) {
            $servicePath = app_path("Services/{$service}.php");
            $this->assertFalse(File::exists($servicePath), "Service {$service} should be removed");
        }
    }

    public function test_can_remove_commands()
    {
        $removedCommands = $this->manager->removeCommands();
        
        $this->assertIsArray($removedCommands);
        
        // Verify commands are actually removed
        foreach ($this->manager->getTenantCommands() as $command) {
            $commandPath = app_path("Console/Commands/{$command}.php");
            $this->assertFalse(File::exists($commandPath), "Command {$command} should be removed");
        }
    }

    public function test_can_remove_providers()
    {
        $removedProviders = $this->manager->removeProviders();
        
        $this->assertIsArray($removedProviders);
        
        // Verify providers are actually removed
        foreach ($this->manager->getTenantProviders() as $provider) {
            $providerPath = app_path("Providers/{$provider}.php");
            $this->assertFalse(File::exists($providerPath), "Provider {$provider} should be removed");
        }
    }

    public function test_can_update_service_provider_bindings()
    {
        $updatedFiles = $this->manager->updateServiceProviderBindings();
        
        $this->assertIsArray($updatedFiles);
    }

    public function test_can_update_console_kernel()
    {
        $kernelUpdated = $this->manager->updateConsoleKernel();
        
        $this->assertIsBool($kernelUpdated);
    }

    public function test_can_validate_service_container_integrity()
    {
        $issues = $this->manager->validateServiceContainerIntegrity();
        
        $this->assertIsArray($issues);
    }

    public function test_can_generate_cleanup_report()
    {
        $report = $this->manager->generateCleanupReport();
        
        $this->assertIsArray($report);
        $this->assertArrayHasKey('services_removed', $report);
        $this->assertArrayHasKey('commands_removed', $report);
        $this->assertArrayHasKey('providers_removed', $report);
        $this->assertArrayHasKey('total_removed', $report);
        $this->assertArrayHasKey('validation_issues', $report);
    }

    public function test_tenant_services_do_not_exist()
    {
        foreach ($this->manager->getTenantServices() as $service) {
            $servicePath = app_path("Services/{$service}.php");
            $this->assertFalse(
                File::exists($servicePath),
                "Tenant service {$service} should not exist after cleanup"
            );
        }
    }

    public function test_tenant_commands_do_not_exist()
    {
        foreach ($this->manager->getTenantCommands() as $command) {
            $commandPath = app_path("Console/Commands/{$command}.php");
            $this->assertFalse(
                File::exists($commandPath),
                "Tenant command {$command} should not exist after cleanup"
            );
        }
    }

    public function test_tenant_providers_do_not_exist()
    {
        foreach ($this->manager->getTenantProviders() as $provider) {
            $providerPath = app_path("Providers/{$provider}.php");
            $this->assertFalse(
                File::exists($providerPath),
                "Tenant provider {$provider} should not exist after cleanup"
            );
        }
    }
}