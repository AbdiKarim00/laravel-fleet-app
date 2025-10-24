<?php

namespace App\Jobs;

use App\Services\CacheManagementService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class CacheWarmupJob implements ShouldQueue
{
    use Queueable;

    public int $timeout = 300; // 5 minutes timeout
    public int $tries = 3;

    /**
     * Create a new job instance.
     */
    public function __construct(
        private array $areas = [],
        private bool $force = false
    ) {}

    /**
     * Execute the job.
     */
    public function handle(CacheManagementService $cacheService): void
    {
        Log::info('Cache warmup job started', [
            'areas' => $this->areas,
            'force' => $this->force,
        ]);

        try {
            $startTime = microtime(true);

            if (empty($this->areas)) {
                // Warm up all areas
                $result = $cacheService->warmUpCache();
            } else {
                // Warm up specific areas
                $result = $this->warmUpSpecificAreas($cacheService, $this->areas);
            }

            $executionTime = round((microtime(true) - $startTime) * 1000, 2);

            if ($result['success']) {
                Log::info('Cache warmup job completed successfully', [
                    'execution_time_ms' => $executionTime,
                    'areas_warmed' => $result['results'],
                ]);
            } else {
                Log::error('Cache warmup job failed', [
                    'error' => $result['error'],
                    'execution_time_ms' => $executionTime,
                ]);
                
                $this->fail(new \Exception($result['error']));
            }
        } catch (\Exception $e) {
            Log::error('Cache warmup job exception', [
                'exception' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            throw $e;
        }
    }

    /**
     * Warm up specific cache areas
     */
    private function warmUpSpecificAreas(CacheManagementService $cacheService, array $areas): array
    {
        $results = [];
        $errors = [];

        foreach ($areas as $area) {
            try {
                switch ($area) {
                    case 'dashboard':
                        $this->warmUpDashboard($cacheService);
                        $results[] = 'Dashboard cache warmed';
                        break;

                    case 'analytics':
                        $this->warmUpAnalytics($cacheService);
                        $results[] = 'Analytics cache warmed';
                        break;

                    case 'vehicles':
                        $this->warmUpVehicles($cacheService);
                        $results[] = 'Vehicles cache warmed';
                        break;

                    case 'budgets':
                        $this->warmUpBudgets($cacheService);
                        $results[] = 'Budgets cache warmed';
                        break;

                    case 'drivers':
                        $this->warmUpDrivers($cacheService);
                        $results[] = 'Drivers cache warmed';
                        break;

                    default:
                        $errors[] = "Unknown cache area: {$area}";
                }
            } catch (\Exception $e) {
                $errors[] = "Failed to warm {$area}: " . $e->getMessage();
                Log::error("Cache warmup failed for area: {$area}", [
                    'exception' => $e->getMessage(),
                ]);
            }
        }

        return [
            'success' => empty($errors),
            'results' => $results,
            'errors' => $errors,
        ];
    }

    /**
     * Warm up dashboard cache
     */
    private function warmUpDashboard(CacheManagementService $cacheService): void
    {
        // This would call specific dashboard warming methods
        // For now, we'll use the general warmup method
        $cacheService->warmUpCache();
    }

    /**
     * Warm up analytics cache
     */
    private function warmUpAnalytics(CacheManagementService $cacheService): void
    {
        // Warm up analytics-specific cache
        $cacheService->warmUpCache();
    }

    /**
     * Warm up vehicles cache
     */
    private function warmUpVehicles(CacheManagementService $cacheService): void
    {
        // Warm up vehicle-specific cache
        $cacheService->warmUpCache();
    }

    /**
     * Warm up budgets cache
     */
    private function warmUpBudgets(CacheManagementService $cacheService): void
    {
        // Warm up budget-specific cache
        $cacheService->warmUpCache();
    }

    /**
     * Warm up drivers cache
     */
    private function warmUpDrivers(CacheManagementService $cacheService): void
    {
        // Warm up driver-specific cache
        $cacheService->warmUpCache();
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('Cache warmup job failed permanently', [
            'exception' => $exception->getMessage(),
            'trace' => $exception->getTraceAsString(),
            'areas' => $this->areas,
        ]);
    }

    /**
     * Get the tags that should be assigned to the job.
     */
    public function tags(): array
    {
        return ['cache', 'warmup', 'maintenance'];
    }
}