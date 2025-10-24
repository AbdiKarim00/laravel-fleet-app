<?php

namespace App\Http\Middleware;

use App\Models\AuditLog;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AuditLogMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Only log authenticated requests
        if (Auth::check()) {
            $this->logRequest($request, $response);
        }

        return $response;
    }

    /**
     * Log the request details
     */
    private function logRequest(Request $request, Response $response): void
    {
        // Skip logging for certain routes
        if ($this->shouldSkipLogging($request)) {
            return;
        }

        $action = $this->determineAction($request);
        $resource = $this->determineResource($request);
        $success = $response->getStatusCode() < 400;

        $details = [
            'method' => $request->method(),
            'url' => $request->fullUrl(),
            'status_code' => $response->getStatusCode(),
            'request_data' => $this->sanitizeRequestData($request),
        ];

        AuditLog::logAction(
            action: $action,
            resource: $resource,
            details: $details,
            userId: Auth::id(),
            success: $success
        );
    }

    /**
     * Determine if logging should be skipped for this request
     */
    private function shouldSkipLogging(Request $request): bool
    {
        $skipRoutes = [
            'api/health',
            'api/ping',
            '_debugbar',
            'telescope',
            'horizon',
        ];

        $path = $request->path();

        foreach ($skipRoutes as $skipRoute) {
            if (str_contains($path, $skipRoute)) {
                return true;
            }
        }

        // Skip GET requests to avoid too much noise (optional)
        if ($request->method() === 'GET' && !str_contains($path, 'export')) {
            return true;
        }

        return false;
    }

    /**
     * Determine the action based on HTTP method and route
     */
    private function determineAction(Request $request): string
    {
        $method = $request->method();
        $path = $request->path();

        return match ($method) {
            'POST' => str_contains($path, 'assign') ? AuditLog::ACTION_ASSIGN : AuditLog::ACTION_CREATE,
            'PUT', 'PATCH' => AuditLog::ACTION_UPDATE,
            'DELETE' => str_contains($path, 'unassign') ? AuditLog::ACTION_UNASSIGN : AuditLog::ACTION_DELETE,
            'GET' => str_contains($path, 'export') ? AuditLog::ACTION_EXPORT : AuditLog::ACTION_READ,
            default => 'unknown',
        };
    }

    /**
     * Determine the resource based on the route
     */
    private function determineResource(Request $request): ?string
    {
        $path = $request->path();

        if (str_contains($path, 'users')) {
            return AuditLog::RESOURCE_USER;
        }
        if (str_contains($path, 'vehicles')) {
            return AuditLog::RESOURCE_VEHICLE;
        }
        if (str_contains($path, 'drivers')) {
            return AuditLog::RESOURCE_DRIVER;
        }
        if (str_contains($path, 'projects')) {
            return AuditLog::RESOURCE_PROJECT;
        }
        if (str_contains($path, 'requests')) {
            return AuditLog::RESOURCE_REQUEST;
        }
        if (str_contains($path, 'alerts')) {
            return AuditLog::RESOURCE_ALERT;
        }
        if (str_contains($path, 'assignments')) {
            return AuditLog::RESOURCE_ASSIGNMENT;
        }

        return null;
    }

    /**
     * Sanitize request data to remove sensitive information
     */
    private function sanitizeRequestData(Request $request): array
    {
        $data = $request->all();

        // Remove sensitive fields
        $sensitiveFields = ['password', 'password_confirmation', 'token', 'api_key'];

        foreach ($sensitiveFields as $field) {
            if (isset($data[$field])) {
                $data[$field] = '[REDACTED]';
            }
        }

        return $data;
    }
}
