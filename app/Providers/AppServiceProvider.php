<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Event;
use App\Models\Vehicle;
use App\Observers\VehicleObserver;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(\App\Services\SearchService::class);
        // MessagingService and ActivityFeedService removed - focusing on core fleet management functionality
        
        // Register conversion validation services
        $this->app->singleton(\App\Services\ConversionValidator::class);
        $this->app->singleton(\App\Services\CodeAnalyzer::class);
        $this->app->singleton(\App\Services\TestSuiteRunner::class);
        $this->app->singleton(\App\Services\PostConversionMonitor::class);
        $this->app->singleton(\App\Services\DocumentationUpdater::class);
        
        // Register unified assignment services
        $this->app->singleton(\App\Services\Assignment\AssignmentValidationService::class);
        $this->app->singleton(\App\Services\Assignment\AssignmentNotificationService::class);
        $this->app->singleton(\App\Services\Assignment\AssignmentAnalyticsService::class);
        $this->app->singleton(\App\Services\Assignment\AssignmentWorkflowService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Force clean URLs without index.php
        if (config('app.env') !== 'testing') {
            \Illuminate\Support\Facades\URL::forceScheme('http');
            \Illuminate\Support\Facades\URL::forceRootUrl(config('app.url'));
        }
        
        // Register model observers
        Vehicle::observe(VehicleObserver::class);
        
        // Activity feed event listeners removed - messaging system removed
        
        // Register branding view composer for global branding variables
        $this->registerBrandingViewComposer();
    }

    /**
     * Register the branding view composer.
     */
    protected function registerBrandingViewComposer(): void
    {
        view()->composer([
            'layouts.app',
            'layouts.admin',
            'layouts.auth',
            'components.branding.*',
            'exports.*',
            'reports.*',
            'dashboard.*',
            'admin.*',
            'auth.*',
        ], \App\Http\View\Composers\BrandingViewComposer::class);
    }
}
