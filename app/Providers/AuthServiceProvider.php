<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    protected $policies = [
        \App\Models\User::class => \App\Policies\UserPolicy::class,
        \App\Models\DocumentRenewal::class => \App\Policies\DocumentRenewalPolicy::class,
        \App\Models\Vehicle::class => \App\Policies\VehiclePolicy::class,
        \App\Models\Driver::class => \App\Policies\DriverPolicy::class,
        \App\Models\Project::class => \App\Policies\ProjectPolicy::class,
        \App\Models\AccessRequest::class => \App\Policies\AccessRequestPolicy::class,
        \App\Models\FuelCard::class => \App\Policies\FuelCardPolicy::class,
        \App\Models\MaintenanceJob::class => \App\Policies\MaintenanceJobPolicy::class,
        \App\Models\ServiceProviderDocument::class => \App\Policies\ServiceProviderDocumentPolicy::class,
    ];

    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Using standard Laravel authentication
    }
}
