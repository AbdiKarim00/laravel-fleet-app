<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            \App\Http\Middleware\HandleInertiaRequests::class,
            \App\Http\Middleware\CheckMaintenanceMode::class,
            // STILL DISABLED - Need to be adapted to new standard Laravel auth:
            // \App\Http\Middleware\AuditLogMiddleware::class,
            // \App\Http\Middleware\SessionTimeoutMiddleware::class,
            // \App\Http\Middleware\SessionActivityMiddleware::class,
            \App\Http\Middleware\SecurityHardeningMiddleware::class,
            // \App\Http\Middleware\InputSanitizationMiddleware::class,
        ]);
        
        // Use standard Laravel CSRF middleware
        $middleware->replace(
            \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class,
            \App\Http\Middleware\VerifyCsrfToken::class
        );
        
        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
            'permission' => \App\Http\Middleware\PermissionMiddleware::class,
            'admin.access' => \App\Http\Middleware\AdminAccessControlMiddleware::class,
            'admin.security' => \App\Http\Middleware\AdminSecurityMiddleware::class,
            'security.hardening' => \App\Http\Middleware\SecurityHardeningMiddleware::class,
            'security.sanitization' => \App\Http\Middleware\InputSanitizationMiddleware::class,
            'audit' => \App\Http\Middleware\AuditMiddleware::class,
            'security.audit' => \App\Http\Middleware\SecurityAuditMiddleware::class,
        ]);
    })
    ->withProviders([
        \App\Providers\RepositoryServiceProvider::class,
        \App\Providers\AuthServiceProvider::class,
        \App\Providers\SystemAdminServiceProvider::class,
        \App\Providers\SlowQueryServiceProvider::class,
    ])
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
