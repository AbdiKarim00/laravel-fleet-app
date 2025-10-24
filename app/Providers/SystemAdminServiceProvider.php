<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Services\SystemConfigurationService;
use App\Services\SecurityMonitoringService;
use App\Services\SystemHealthService;

class SystemAdminServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        // Register system admin services as singletons
        $this->app->singleton(SystemConfigurationService::class);
        $this->app->singleton(SecurityMonitoringService::class);
        $this->app->singleton(SystemHealthService::class);
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Boot any system admin specific configurations
        $this->bootSystemConfiguration();
        $this->bootSecurityMonitoring();
    }

    /**
     * Boot system configuration
     */
    private function bootSystemConfiguration(): void
    {
        // Load system configurations into Laravel config at runtime
        if ($this->app->runningInConsole() === false) {
            try {
                $configService = $this->app->make(SystemConfigurationService::class);
                $configService->loadSystemConfigurations();
            } catch (\Exception $e) {
                // Silently fail during initial setup or migrations
                \Log::warning('Could not load system configurations: ' . $e->getMessage());
            }
        }
    }

    /**
     * Boot security monitoring
     */
    private function bootSecurityMonitoring(): void
    {
        // Security monitoring service is ready to use
        // Event listeners can be registered here if needed in the future
        if ($this->app->runningInConsole() === false) {
            try {
                // Initialize security monitoring service
                $this->app->make(SecurityMonitoringService::class);
            } catch (\Exception $e) {
                // Silently fail during initial setup
                \Log::warning('Could not initialize security monitoring: ' . $e->getMessage());
            }
        }
    }
}