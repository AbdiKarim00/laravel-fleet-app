<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response as BaseResponse;

class CacheOptimizationMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, string $cacheProfile = 'default'): BaseResponse
    {
        // Skip caching for non-GET requests
        if (!$request->isMethod('GET')) {
            return $next($request);
        }

        // Skip caching for authenticated admin routes that need real-time data
        if ($this->shouldSkipCaching($request)) {
            return $next($request);
        }

        $cacheKey = $this->generateCacheKey($request);
        $cacheTtl = $this->getCacheTtl($cacheProfile);

        // Try to get cached response
        $cachedResponse = Cache::get($cacheKey);
        if ($cachedResponse && $this->isCacheValid($cachedResponse)) {
            return $this->createResponseFromCache($cachedResponse);
        }

        // Process request and cache response
        $response = $next($request);

        // Only cache successful responses
        if ($response->getStatusCode() === 200) {
            $this->cacheResponse($cacheKey, $response, $cacheTtl);
        }

        // Add cache headers
        $this->addCacheHeaders($response, $cacheProfile);

        return $response;
    }

    /**
     * Determine if caching should be skipped
     */
    private function shouldSkipCaching(Request $request): bool
    {
        // Skip caching for routes that need real-time data
        $skipRoutes = [
            'dashboard.data',
            'notifications.unread',
            'alerts.active',
            'assignments.active',
        ];

        $routeName = $request->route()?->getName();
        if (in_array($routeName, $skipRoutes)) {
            return true;
        }

        // Skip caching if user has specific query parameters
        $skipParams = ['refresh', 'no-cache', 'force-refresh'];
        foreach ($skipParams as $param) {
            if ($request->has($param)) {
                return true;
            }
        }

        // Skip caching for AJAX requests that expect real-time data
        if ($request->ajax() && $request->has('real-time')) {
            return true;
        }

        return false;
    }

    /**
     * Generate cache key for request
     */
    private function generateCacheKey(Request $request): string
    {
        $key = 'http_cache:' . md5(
            $request->getUri() . 
            serialize($request->query()) . 
            ($request->user()?->id ?? 'guest')
        );

        return $key;
    }

    /**
     * Get cache TTL based on profile
     */
    private function getCacheTtl(string $profile): int
    {
        $profiles = [
            'static' => 3600,      // 1 hour for static content
            'default' => 900,      // 15 minutes for regular content
            'dynamic' => 300,      // 5 minutes for dynamic content
            'real-time' => 60,     // 1 minute for real-time content
        ];

        return $profiles[$profile] ?? $profiles['default'];
    }

    /**
     * Check if cached response is still valid
     */
    private function isCacheValid(array $cachedResponse): bool
    {
        if (!isset($cachedResponse['expires_at'])) {
            return false;
        }

        return now()->timestamp < $cachedResponse['expires_at'];
    }

    /**
     * Create response from cached data
     */
    private function createResponseFromCache(array $cachedResponse): Response
    {
        $response = new Response(
            $cachedResponse['content'],
            $cachedResponse['status'],
            $cachedResponse['headers']
        );

        // Add cache hit header
        $response->headers->set('X-Cache-Status', 'HIT');
        $response->headers->set('X-Cache-Age', now()->timestamp - $cachedResponse['cached_at']);

        return $response;
    }

    /**
     * Cache the response
     */
    private function cacheResponse(string $cacheKey, Response $response, int $ttl): void
    {
        $cachedData = [
            'content' => $response->getContent(),
            'status' => $response->getStatusCode(),
            'headers' => $response->headers->all(),
            'cached_at' => now()->timestamp,
            'expires_at' => now()->addSeconds($ttl)->timestamp,
        ];

        Cache::put($cacheKey, $cachedData, $ttl);
    }

    /**
     * Add appropriate cache headers to response
     */
    private function addCacheHeaders(Response $response, string $cacheProfile): void
    {
        $ttl = $this->getCacheTtl($cacheProfile);
        
        // Add cache control headers
        $response->headers->set('Cache-Control', "public, max-age={$ttl}");
        $response->headers->set('Expires', now()->addSeconds($ttl)->toRfc7231String());
        $response->headers->set('X-Cache-Status', 'MISS');
        $response->headers->set('X-Cache-Profile', $cacheProfile);

        // Add ETag for better caching
        $etag = md5($response->getContent());
        $response->headers->set('ETag', $etag);

        // Add Last-Modified header
        $response->headers->set('Last-Modified', now()->toRfc7231String());

        // Add Vary header for different user contexts
        $response->headers->set('Vary', 'Accept, Authorization, X-Requested-With');
    }
}