<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Services\AuditService;
use App\Services\ActivityTrackingService;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class AuditMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $startTime = microtime(true);
        
        // Process the request
        $response = $next($request);
        
        // Calculate duration
        $duration = (microtime(true) - $startTime) * 1000; // Convert to milliseconds
        
        // Only log for authenticated users
        if (Auth::check()) {
            $this->logRequest($request, $response, $duration);
        }
        
        return $response;
    }

    /**
     * Log the request details
     */
    private function logRequest(Request $request, Response $response, float $duration): void
    {
        $user = Auth::user();
        $method = $request->method();
        $url = $request->fullUrl();
        $statusCode = $response->getStatusCode();
        
        // Skip logging for certain routes to avoid noise
        if ($this->shouldSkipLogging($request)) {
            return;
        }
        
        // Determine activity type based on request
        $activityType = $this->determineActivityType($request, $response);
        
        // Log the activity
        $metadata = [
            'method' => $method,
            'status_code' => $statusCode,
            'duration_ms' => round($duration, 2),
            'response_size' => $this->getResponseSize($response),
            'query_params' => $request->query(),
            'route_name' => $request->route()?->getName(),
        ];
        
        // Add request payload for certain methods (but sanitize sensitive data)
        if (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'])) {
            $metadata['payload'] = $this->sanitizePayload($request->all());
        }
        
        AuditService::logActivity(
            $activityType,
            $this->generateDescription($request, $response),
            $this->getResourceType($request),
            $this->getResourceId($request),
            $metadata
        );
        
        // Log specific actions based on the request
        $this->logSpecificActions($request, $response);
    }

    /**
     * Determine if we should skip logging for this request
     */
    private function shouldSkipLogging(Request $request): bool
    {
        $skipPatterns = [
            '/api/health',
            '/api/ping',
            '/livewire/',
            '/_debugbar/',
            '/telescope/',
            '/horizon/',
            '/favicon.ico',
            '/robots.txt',
        ];
        
        $path = $request->path();
        
        foreach ($skipPatterns as $pattern) {
            if (str_contains($path, trim($pattern, '/'))) {
                return true;
            }
        }
        
        // Skip AJAX polling requests
        if ($request->ajax() && $request->method() === 'GET') {
            return true;
        }
        
        return false;
    }

    /**
     * Determine activity type based on request
     */
    private function determineActivityType(Request $request, Response $response): string
    {
        $method = $request->method();
        $path = $request->path();
        $statusCode = $response->getStatusCode();
        
        // Check for specific patterns
        if (str_contains($path, 'export')) {
            return 'export';
        }
        
        if (str_contains($path, 'download')) {
            return 'file_download';
        }
        
        if (str_contains($path, 'search')) {
            return 'search';
        }
        
        if (str_contains($path, 'api/')) {
            return 'api_call';
        }
        
        // Determine by HTTP method
        switch ($method) {
            case 'GET':
                return $statusCode === 200 ? 'page_view' : 'view_attempt';
            case 'POST':
                return 'create';
            case 'PUT':
            case 'PATCH':
                return 'update';
            case 'DELETE':
                return 'delete';
            default:
                return 'request';
        }
    }

    /**
     * Generate description for the activity
     */
    private function generateDescription(Request $request, Response $response): string
    {
        $method = $request->method();
        $path = $request->path();
        $statusCode = $response->getStatusCode();
        
        $action = match($method) {
            'GET' => 'Viewed',
            'POST' => 'Created',
            'PUT', 'PATCH' => 'Updated',
            'DELETE' => 'Deleted',
            default => 'Accessed'
        };
        
        $resource = $this->getResourceName($request);
        
        if ($statusCode >= 400) {
            return "Failed to {$action} {$resource} (HTTP {$statusCode})";
        }
        
        return "{$action} {$resource}";
    }

    /**
     * Get resource type from request
     */
    private function getResourceType(Request $request): ?string
    {
        $path = $request->path();
        $segments = explode('/', $path);
        
        // Look for resource patterns
        if (count($segments) >= 2) {
            $resourceSegment = $segments[1];
            
            // Common resource types
            $resourceTypes = [
                'users', 'vehicles', 'drivers', 'requests', 'assignments',
                'reports', 'pools', 'departments', 'roles', 'settings'
            ];
            
            if (in_array($resourceSegment, $resourceTypes)) {
                return rtrim($resourceSegment, 's'); // Singular form
            }
        }
        
        return null;
    }

    /**
     * Get resource ID from request
     */
    private function getResourceId(Request $request): ?int
    {
        $path = $request->path();
        $segments = explode('/', $path);
        
        // Look for numeric ID in path segments
        foreach ($segments as $segment) {
            if (is_numeric($segment)) {
                return (int) $segment;
            }
        }
        
        // Check route parameters
        $route = $request->route();
        if ($route) {
            foreach (['id', 'user', 'vehicle', 'driver', 'request'] as $param) {
                $value = $route->parameter($param);
                if (is_numeric($value)) {
                    return (int) $value;
                }
            }
        }
        
        return null;
    }

    /**
     * Get resource name for description
     */
    private function getResourceName(Request $request): string
    {
        $resourceType = $this->getResourceType($request);
        $resourceId = $this->getResourceId($request);
        
        if ($resourceType && $resourceId) {
            return "{$resourceType} #{$resourceId}";
        }
        
        if ($resourceType) {
            return $resourceType;
        }
        
        // Fallback to path
        $path = $request->path();
        return str_replace('/', ' > ', $path);
    }

    /**
     * Get response size
     */
    private function getResponseSize(Response $response): int
    {
        $content = $response->getContent();
        return $content ? strlen($content) : 0;
    }

    /**
     * Sanitize payload to remove sensitive data
     */
    private function sanitizePayload(array $payload): array
    {
        $sensitiveFields = [
            'password', 'password_confirmation', 'current_password',
            'token', 'api_key', 'secret', 'private_key',
            'credit_card', 'ssn', 'social_security'
        ];
        
        foreach ($sensitiveFields as $field) {
            if (isset($payload[$field])) {
                $payload[$field] = '[REDACTED]';
            }
        }
        
        return $payload;
    }

    /**
     * Log specific actions based on request patterns
     */
    private function logSpecificActions(Request $request, Response $response): void
    {
        $path = $request->path();
        $method = $request->method();
        
        // Track page views for GET requests
        if ($method === 'GET' && $response->getStatusCode() === 200) {
            if (!str_contains($path, 'api/')) {
                ActivityTrackingService::trackPageView($path, [
                    'referrer' => $request->header('referer'),
                    'user_agent' => $request->userAgent(),
                ]);
            }
        }
        
        // Track API usage
        if (str_contains($path, 'api/')) {
            ActivityTrackingService::trackApiUsage(
                $path,
                $method,
                [
                    'status_code' => $response->getStatusCode(),
                    'response_size' => $this->getResponseSize($response),
                ]
            );
        }
        
        // Track exports
        if (str_contains($path, 'export') && $method === 'POST') {
            $exportType = $request->input('type', 'unknown');
            $format = $request->input('format', 'unknown');
            
            ActivityTrackingService::trackExportAction($exportType, [
                'format' => $format,
                'sections' => $request->input('sections', []),
                'date_range' => $request->input('date_range'),
            ]);
        }
        
        // Track searches
        if (str_contains($path, 'search') || $request->has('search')) {
            $query = $request->input('search') ?? $request->input('q', '');
            if ($query) {
                ActivityTrackingService::trackSearch($query, 'web', [
                    'filters' => $request->except(['search', 'q', 'page']),
                ]);
            }
        }
    }
}