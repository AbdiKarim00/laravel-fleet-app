<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Services\SlowQueryMonitorService;

class SlowQueryServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->app->singleton(SlowQueryMonitorService::class, function ($app) {
            $threshold = config('database.slow_query_threshold', 1.0);
            return new SlowQueryMonitorService($threshold);
        });
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Only enable slow query monitoring in production or when explicitly enabled
        if (config('app.env') === 'production' || config('database.enable_slow_query_monitoring', false)) {
            $slowQueryService = $this->app->make(SlowQueryMonitorService::class);
            $slowQueryService->startMonitoring();
        }
    }
}
