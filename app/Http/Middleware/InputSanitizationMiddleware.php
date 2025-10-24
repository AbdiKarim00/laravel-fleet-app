<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Services\SecurityHardeningService;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class InputSanitizationMiddleware
{
    protected SecurityHardeningService $securityService;

    public function __construct(SecurityHardeningService $securityService)
    {
        $this->securityService = $securityService;
    }

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Sanitize input data
        $this->sanitizeRequestData($request);
        
        // Validate for potential attacks
        $this->validateForAttacks($request);
        
        return $next($request);
    }

    /**
     * Sanitize request data
     */
    protected function sanitizeRequestData(Request $request): void
    {
        $input = $request->all();
        $sanitized = $this->sanitizeArray($input);
        
        // Replace request data with sanitized version
        $request->replace($sanitized);
    }

    /**
     * Recursively sanitize array data
     */
    protected function sanitizeArray(array $data): array
    {
        $sanitized = [];
        
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $sanitized[$key] = $this->sanitizeArray($value);
            } elseif (is_string($value)) {
                // Skip sanitization for certain fields that need raw content
                if ($this->shouldSkipSanitization($key)) {
                    $sanitized[$key] = $value;
                } else {
                    $sanitized[$key] = $this->securityService->sanitizeInput($value);
                }
            } else {
                $sanitized[$key] = $value;
            }
        }
        
        return $sanitized;
    }

    /**
     * Check if field should skip sanitization
     */
    protected function shouldSkipSanitization(string $key): bool
    {
        $skipFields = [
            'password',
            'password_confirmation',
            '_token',
            'content', // For rich text editors
            'description', // For formatted descriptions
        ];
        
        return in_array($key, $skipFields);
    }

    /**
     * Validate for potential attacks
     */
    protected function validateForAttacks(Request $request): void
    {
        $input = $request->all();
        $this->checkForSqlInjection($input, $request);
        $this->checkForXssAttempts($input, $request);
        $this->checkForPathTraversal($input, $request);
    }

    /**
     * Check for SQL injection attempts
     */
    protected function checkForSqlInjection(array $input, Request $request): void
    {
        $sqlPatterns = [
            '/(\bUNION\b.*\bSELECT\b)/i',
            '/(\bSELECT\b.*\bFROM\b)/i',
            '/(\bINSERT\b.*\bINTO\b)/i',
            '/(\bUPDATE\b.*\bSET\b)/i',
            '/(\bDELETE\b.*\bFROM\b)/i',
            '/(\bDROP\b.*\bTABLE\b)/i',
            '/(\bCREATE\b.*\bTABLE\b)/i',
            '/(\bALTER\b.*\bTABLE\b)/i',
            '/(\'.*OR.*\'.*=.*\')/i',
            '/(\".*OR.*\".*=.*\")/i',
            '/(\bOR\b.*\b1\b.*=.*\b1\b)/i',
            '/(\bAND\b.*\b1\b.*=.*\b1\b)/i',
        ];
        
        foreach ($input as $key => $value) {
            if (is_string($value)) {
                foreach ($sqlPatterns as $pattern) {
                    if (preg_match($pattern, $value)) {
                        $this->logSecurityThreat('sql_injection_attempt', $request, [
                            'field' => $key,
                            'value' => $value,
                            'pattern' => $pattern,
                        ]);
                        break;
                    }
                }
            }
        }
    }

    /**
     * Check for XSS attempts
     */
    protected function checkForXssAttempts(array $input, Request $request): void
    {
        $xssPatterns = [
            '/<script[^>]*>.*?<\/script>/is',
            '/<iframe[^>]*>.*?<\/iframe>/is',
            '/<object[^>]*>.*?<\/object>/is',
            '/<embed[^>]*>/i',
            '/javascript:/i',
            '/vbscript:/i',
            '/on\w+\s*=/i',
            '/<img[^>]*src[^>]*javascript:/i',
            '/<link[^>]*href[^>]*javascript:/i',
        ];
        
        foreach ($input as $key => $value) {
            if (is_string($value)) {
                foreach ($xssPatterns as $pattern) {
                    if (preg_match($pattern, $value)) {
                        $this->logSecurityThreat('xss_attempt', $request, [
                            'field' => $key,
                            'value' => $value,
                            'pattern' => $pattern,
                        ]);
                        break;
                    }
                }
            }
        }
    }

    /**
     * Check for path traversal attempts
     */
    protected function checkForPathTraversal(array $input, Request $request): void
    {
        $pathPatterns = [
            '/\.\.\//',
            '/\.\.\\\\/',
            '/%2e%2e%2f/',
            '/%2e%2e%5c/',
            '/\.\.\%2f/',
            '/\.\.\%5c/',
        ];
        
        foreach ($input as $key => $value) {
            if (is_string($value)) {
                foreach ($pathPatterns as $pattern) {
                    if (preg_match($pattern, $value)) {
                        $this->logSecurityThreat('path_traversal_attempt', $request, [
                            'field' => $key,
                            'value' => $value,
                            'pattern' => $pattern,
                        ]);
                        break;
                    }
                }
            }
        }
    }

    /**
     * Log security threat
     */
    protected function logSecurityThreat(string $type, Request $request, array $details): void
    {
        Log::critical("Security threat detected: {$type}", [
            'type' => $type,
            'ip' => $request->ip(),
            'url' => $request->fullUrl(),
            'method' => $request->method(),
            'user_agent' => $request->userAgent(),
            'user_id' => auth()->id(),
            'details' => $details,
            'timestamp' => now()->toISOString(),
        ]);
        
        // Record failed login to potentially block IP
        $this->securityService->recordFailedLogin(
            $request->ip(),
            auth()->user()->email ?? null
        );
    }
}