<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Services\SecurityAuditService;
use App\Services\AuditService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;

class SecurityAuditMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Pre-request security checks
        $this->performPreRequestChecks($request);
        
        $response = $next($request);
        
        // Post-request security analysis
        $this->performPostRequestAnalysis($request, $response);
        
        return $response;
    }

    /**
     * Perform security checks before processing the request
     */
    private function performPreRequestChecks(Request $request): void
    {
        $ipAddress = $request->ip();
        $userAgent = $request->userAgent();
        
        // Check for blocked IPs
        if ($this->isIpBlocked($ipAddress)) {
            SecurityAuditService::logUnauthorizedAccess('blocked_ip_access', [
                'ip_address' => $ipAddress,
                'user_agent' => $userAgent,
                'url' => $request->fullUrl(),
            ]);
            abort(403, 'Access denied');
        }
        
        // Check for suspicious user agents
        if ($this->isSuspiciousUserAgent($userAgent)) {
            AuditService::logSecurityEvent('suspicious_user_agent', 'medium', [
                'user_agent' => $userAgent,
                'ip_address' => $ipAddress,
                'url' => $request->fullUrl(),
            ]);
        }
        
        // Rate limiting checks
        $this->checkRateLimit($request);
        
        // Check for malicious patterns in request
        $this->checkForMaliciousPatterns($request);
    }

    /**
     * Perform security analysis after processing the request
     */
    private function performPostRequestAnalysis(Request $request, Response $response): void
    {
        $statusCode = $response->getStatusCode();
        $user = Auth::user();
        
        // Log failed authentication attempts
        if ($statusCode === 401 || $statusCode === 403) {
            $this->logUnauthorizedAccess($request, $response);
        }
        
        // Detect privilege escalation attempts
        if ($user && $this->isPrivilegeEscalationAttempt($request)) {
            SecurityAuditService::logUnauthorizedAccess('privilege_escalation_attempt', [
                'user_id' => $user->id,
                'attempted_action' => $request->path(),
                'method' => $request->method(),
            ]);
        }
        
        // Monitor for data exfiltration patterns
        if ($this->isDataExfiltrationAttempt($request, $response)) {
            $this->logDataExfiltrationAttempt($request, $response);
        }
        
        // Track suspicious activity patterns
        if ($user) {
            $this->trackSuspiciousActivity($request, $user->id);
        }
    }

    /**
     * Check if IP is blocked
     */
    private function isIpBlocked(string $ipAddress): bool
    {
        // Check cache for blocked IPs
        $blockedUntil = Cache::get("blocked_ip:{$ipAddress}");
        
        if ($blockedUntil && Carbon::parse($blockedUntil)->isFuture()) {
            return true;
        }
        
        // Check database for permanent blocks (you could implement this)
        // return BlockedIp::where('ip_address', $ipAddress)->exists();
        
        return false;
    }

    /**
     * Check for suspicious user agents
     */
    private function isSuspiciousUserAgent(string $userAgent): bool
    {
        $suspiciousPatterns = [
            'bot', 'crawler', 'spider', 'scraper',
            'curl', 'wget', 'python', 'java',
            'scanner', 'exploit', 'hack'
        ];
        
        $userAgentLower = strtolower($userAgent);
        
        foreach ($suspiciousPatterns as $pattern) {
            if (str_contains($userAgentLower, $pattern)) {
                return true;
            }
        }
        
        return false;
    }

    /**
     * Check rate limits
     */
    private function checkRateLimit(Request $request): void
    {
        $ipAddress = $request->ip();
        $key = "rate_limit:{$ipAddress}";
        
        $attempts = Cache::get($key, 0);
        
        if ($attempts > 100) { // 100 requests per minute
            Cache::put("blocked_ip:{$ipAddress}", Carbon::now()->addHour(), 3600);
            
            AuditService::logSecurityEvent('rate_limit_exceeded', 'high', [
                'ip_address' => $ipAddress,
                'attempts' => $attempts,
                'blocked_until' => Carbon::now()->addHour()->toISOString(),
            ]);
            
            abort(429, 'Too many requests');
        }
        
        Cache::put($key, $attempts + 1, 60); // Increment for 1 minute
    }

    /**
     * Check for malicious patterns in request
     */
    private function checkForMaliciousPatterns(Request $request): void
    {
        $maliciousPatterns = [
            // SQL Injection patterns
            '/(\bUNION\b|\bSELECT\b|\bINSERT\b|\bDELETE\b|\bUPDATE\b|\bDROP\b)/i',
            // XSS patterns
            '/<script[^>]*>.*?<\/script>/i',
            '/javascript:/i',
            '/on\w+\s*=/i',
            // Path traversal
            '/\.\.\//i',
            '/\.\.\\/i',
            // Command injection
            '/;\s*(cat|ls|pwd|whoami|id|uname)/i',
        ];
        
        $allInput = json_encode($request->all());
        $url = $request->fullUrl();
        
        foreach ($maliciousPatterns as $pattern) {
            if (preg_match($pattern, $allInput) || preg_match($pattern, $url)) {
                AuditService::logSecurityEvent('malicious_pattern_detected', 'high', [
                    'pattern' => $pattern,
                    'input' => $this->sanitizeForLogging($allInput),
                    'url' => $url,
                    'ip_address' => $request->ip(),
                ]);
                
                // Optionally block the request
                // abort(400, 'Malicious request detected');
                break;
            }
        }
    }

    /**
     * Log unauthorized access attempts
     */
    private function logUnauthorizedAccess(Request $request, Response $response): void
    {
        SecurityAuditService::logUnauthorizedAccess($request->path(), [
            'status_code' => $response->getStatusCode(),
            'method' => $request->method(),
            'attempted_resource' => $request->path(),
            'query_params' => $request->query(),
        ]);
    }

    /**
     * Check if request is a privilege escalation attempt
     */
    private function isPrivilegeEscalationAttempt(Request $request): bool
    {
        $privilegedPaths = [
            'admin/', 'api/admin/', 'users/create', 'users/edit',
            'roles/', 'permissions/', 'settings/', 'system/'
        ];
        
        $path = $request->path();
        
        foreach ($privilegedPaths as $privilegedPath) {
            if (str_contains($path, $privilegedPath)) {
                return true;
            }
        }
        
        // Check for role/permission manipulation in request data
        $input = $request->all();
        $suspiciousFields = ['role', 'role_id', 'permissions', 'is_admin', 'admin'];
        
        foreach ($suspiciousFields as $field) {
            if (array_key_exists($field, $input)) {
                return true;
            }
        }
        
        return false;
    }

    /**
     * Check if request appears to be data exfiltration
     */
    private function isDataExfiltrationAttempt(Request $request, Response $response): bool
    {
        // Large response size
        $responseSize = strlen($response->getContent());
        if ($responseSize > 10 * 1024 * 1024) { // 10MB
            return true;
        }
        
        // Multiple export requests in short time
        $user = Auth::user();
        if ($user && str_contains($request->path(), 'export')) {
            $recentExports = Cache::get("exports:{$user->id}", 0);
            if ($recentExports > 5) { // More than 5 exports in the cache period
                return true;
            }
            Cache::put("exports:{$user->id}", $recentExports + 1, 300); // 5 minutes
        }
        
        // Bulk data access patterns
        if ($request->has('limit') && $request->input('limit') > 1000) {
            return true;
        }
        
        return false;
    }

    /**
     * Log data exfiltration attempt
     */
    private function logDataExfiltrationAttempt(Request $request, Response $response): void
    {
        $user = Auth::user();
        
        AuditService::logSecurityEvent('data_exfiltration_attempt', 'critical', [
            'user_id' => $user?->id,
            'response_size' => strlen($response->getContent()),
            'request_params' => $request->query(),
            'resource' => $request->path(),
        ]);
    }

    /**
     * Track suspicious activity patterns
     */
    private function trackSuspiciousActivity(Request $request, int $userId): void
    {
        $ipAddress = $request->ip();
        
        // Track rapid requests from same user
        $key = "user_requests:{$userId}";
        $requests = Cache::get($key, 0);
        
        if ($requests > 50) { // More than 50 requests per minute
            AuditService::logSecurityEvent('rapid_requests', 'medium', [
                'user_id' => $userId,
                'requests_per_minute' => $requests,
                'ip_address' => $ipAddress,
            ]);
        }
        
        Cache::put($key, $requests + 1, 60);
        
        // Check for suspicious activity patterns
        $patterns = SecurityAuditService::detectSuspiciousActivity($userId, $ipAddress);
        
        foreach ($patterns as $pattern) {
            AuditService::logSecurityEvent('suspicious_pattern', $pattern['severity'], [
                'pattern_type' => $pattern['type'],
                'details' => $pattern['details'],
                'user_id' => $userId,
                'ip_address' => $ipAddress,
            ]);
        }
    }

    /**
     * Sanitize input for logging (remove sensitive data)
     */
    private function sanitizeForLogging(string $input): string
    {
        // Truncate very long inputs
        if (strlen($input) > 1000) {
            $input = substr($input, 0, 1000) . '... [truncated]';
        }
        
        // Remove potential sensitive data patterns
        $input = preg_replace('/("password"|"token"|"key"):\s*"[^"]*"/', '$1: "[REDACTED]"', $input);
        
        return $input;
    }
}