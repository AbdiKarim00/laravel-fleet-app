<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Services\VehicleBookingService;
use App\Services\BookingValidator;
use App\Services\ActivityLoggingService;
use App\Services\ApprovalWorkflowService;

class VehicleBookingServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        // Register BookingValidator
        $this->app->bind(BookingValidator::class, function ($app) {
            return new BookingValidator();
        });

        // Register ActivityLoggingService
        $this->app->bind(ActivityLoggingService::class, function ($app) {
            return new ActivityLoggingService();
        });

        // Register ApprovalWorkflowService if it exists
        if (class_exists(ApprovalWorkflowService::class)) {
            $this->app->bind(ApprovalWorkflowService::class, function ($app) {
                return new ApprovalWorkflowService();
            });
        }

        // Register VehicleBookingService with its dependencies
        $this->app->bind(VehicleBookingService::class, function ($app) {
            return new VehicleBookingService(
                $app->make(BookingValidator::class),
                $app->make(ActivityLoggingService::class)
            );
        });
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        //
    }
}