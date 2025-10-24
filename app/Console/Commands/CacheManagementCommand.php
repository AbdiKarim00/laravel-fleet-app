<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\CacheManagementService;

class CacheManagementCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'cache:manage 
                            {action=status : The action to perform (status, warm, clear, optimize, info, metrics)}
                            {--tags=* : Specific cache tags to target}
                            {--force : Force the operation without confirmation}';

    /**
     * The console command description.
     */
    protected $description = 'Advanced cache management with Redis support';

    private CacheManagementService $cacheService;

    public function __construct(CacheManagementService $cacheService)
    {
        parent::__construct();
        $this->cacheService = $cacheService;
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $action = $this->argument('action');

        $this->info("🚀 Cache Management Tool - Action: {$action}");
        $this->newLine();

        switch ($action) {
            case 'status':
                return $this->showCacheStatus();
            case 'warm':
                return $this->warmUpCache();
            case 'clear':
                return $this->clearCache();
            case 'optimize':
                return $this->optimizeCache();
            case 'info':
                return $this->showCacheInfo();
            case 'metrics':
                return $this->showCacheMetrics();
            default:
                $this->error("Unknown action: {$action}");
                $this->line('Available actions: status, warm, clear, optimize, info, metrics');
                return 1;
        }
    }

    /**
     * Show cache status
     */
    private function showCacheStatus(): int
    {
        $this->info('📊 Cache Status Information');
        $this->newLine();

        try {
            $status = $this->cacheService->getCacheStatus();

            if (isset($status['error'])) {
                $this->error('❌ Cache status check failed: ' . $status['error']);
                return 1;
            }

            // Display basic information
            $this->line("🔧 Default Store: {$status['default_store']}");
            $this->line("🔗 Redis Available: " . ($status['redis_available'] ? '✅ Yes' : '❌ No'));
            $this->line("📈 Status: " . ucfirst($status['status']));
            $this->newLine();

            // Display Redis information if available
            if ($status['redis_available'] && isset($status['redis_info'])) {
                $this->info('🔴 Redis Information:');
                $redisInfo = $status['redis_info'];
                $this->line("  • Version: {$redisInfo['version']}");
                $this->line("  • Memory Used: {$redisInfo['memory_used']}");
                $this->line("  • Connected Clients: {$redisInfo['connected_clients']}");
                $this->line("  • Commands Processed: " . number_format($redisInfo['total_commands_processed']));
                $this->newLine();
            }

            // Display cache metrics
            if (isset($status['cache_metrics']) && !isset($status['cache_metrics']['error'])) {
                $this->info('📊 Cache Metrics:');
                $metrics = $status['cache_metrics'];
                $this->line("  • Total Requests: " . number_format($metrics['total_requests']));
                $this->line("  • Cache Hits: " . number_format($metrics['hits']));
                $this->line("  • Cache Misses: " . number_format($metrics['misses']));
                $this->line("  • Hit Ratio: {$metrics['hit_ratio']}%");
                $this->line("  • Miss Ratio: {$metrics['miss_ratio']}%");
                $this->newLine();
            }

            // Display memory usage
            if (isset($status['memory_usage']) && !isset($status['memory_usage']['error'])) {
                $this->info('💾 Memory Usage:');
                $memory = $status['memory_usage'];
                $this->line("  • Used Memory: {$memory['used_memory_human']}");
                $this->line("  • Peak Memory: {$memory['used_memory_peak_human']}");
                if (isset($memory['memory_fragmentation_ratio'])) {
                    $this->line("  • Fragmentation Ratio: {$memory['memory_fragmentation_ratio']}");
                }
                $this->newLine();
            }

            // Display available stores
            $this->info('🏪 Available Cache Stores:');
            foreach ($status['cache_stores'] as $store) {
                $indicator = $store === $status['default_store'] ? '👉' : '  ';
                $this->line("{$indicator} {$store}");
            }

            $this->newLine();
            $this->info('✅ Cache status retrieved successfully!');
            return 0;

        } catch (\Exception $e) {
            $this->error('❌ Failed to get cache status: ' . $e->getMessage());
            return 1;
        }
    }

    /**
     * Warm up cache
     */
    private function warmUpCache(): int
    {
        $this->info('🔥 Warming up cache...');
        
        if (!$this->option('force')) {
            if (!$this->confirm('This will pre-load cache with critical data. Continue?')) {
                $this->info('Cache warming cancelled.');
                return 0;
            }
        }

        try {
            $startTime = microtime(true);
            $result = $this->cacheService->warmUpCache();

            if ($result['success']) {
                $this->info('✅ Cache warming completed successfully!');
                $this->line("⏱️ Execution time: {$result['execution_time_ms']}ms");
                $this->newLine();

                $this->info('🎯 Warmed cache areas:');
                foreach ($result['results'] as $area) {
                    $this->line("  • {$area}");
                }
            } else {
                $this->error('❌ Cache warming failed: ' . $result['error']);
                if (!empty($result['results'])) {
                    $this->line('Partial results:');
                    foreach ($result['results'] as $area) {
                        $this->line("  • {$area}");
                    }
                }
                return 1;
            }

            return 0;
        } catch (\Exception $e) {
            $this->error('❌ Cache warming failed: ' . $e->getMessage());
            return 1;
        }
    }

    /**
     * Clear cache
     */
    private function clearCache(): int
    {
        $tags = $this->option('tags');
        
        if (!empty($tags)) {
            $this->info('🧹 Clearing cache for tags: ' . implode(', ', $tags));
        } else {
            $this->info('🧹 Clearing all cache...');
        }

        if (!$this->option('force')) {
            $confirmMessage = !empty($tags) 
                ? 'This will clear cache for the specified tags. Continue?' 
                : 'This will clear ALL cache data. Continue?';
                
            if (!$this->confirm($confirmMessage)) {
                $this->info('Cache clearing cancelled.');
                return 0;
            }
        }

        try {
            if (!empty($tags)) {
                $success = $this->cacheService->invalidateByTags($tags);
                if ($success) {
                    $this->info('✅ Cache cleared for tags: ' . implode(', ', $tags));
                } else {
                    $this->error('❌ Failed to clear cache for specified tags');
                    return 1;
                }
            } else {
                $result = $this->cacheService->clearAllCache();
                if ($result['success']) {
                    $this->info('✅ All cache cleared successfully!');
                    $this->line("⏱️ Execution time: {$result['execution_time_ms']}ms");
                } else {
                    $this->error('❌ Failed to clear cache: ' . $result['error']);
                    return 1;
                }
            }

            return 0;
        } catch (\Exception $e) {
            $this->error('❌ Cache clearing failed: ' . $e->getMessage());
            return 1;
        }
    }

    /**
     * Optimize cache
     */
    private function optimizeCache(): int
    {
        $this->info('⚡ Optimizing cache performance...');

        try {
            $result = $this->cacheService->optimizeCache();

            if ($result['success']) {
                $this->info('✅ Cache optimization completed!');
                foreach ($result['results'] as $optimization) {
                    $this->line("  • {$optimization}");
                }
            } else {
                $this->error('❌ Cache optimization failed: ' . $result['error']);
                return 1;
            }

            return 0;
        } catch (\Exception $e) {
            $this->error('❌ Cache optimization failed: ' . $e->getMessage());
            return 1;
        }
    }

    /**
     * Show cache information
     */
    private function showCacheInfo(): int
    {
        $this->info('ℹ️ Cache Information');
        $this->newLine();

        try {
            $info = $this->cacheService->getCacheInfo();

            if (isset($info['error'])) {
                $this->error('❌ ' . $info['error']);
                return 1;
            }

            $this->line("🔢 Total Keys: " . number_format($info['total_keys']));
            $this->newLine();

            $this->info('💾 Memory Usage:');
            $this->line("  • Used: {$info['memory_usage']['used']}");
            $this->line("  • Peak: {$info['memory_usage']['peak']}");
            $this->newLine();

            $this->info('🔑 Sample Keys by Pattern:');
            foreach ($info['sample_keys'] as $pattern => $keys) {
                $this->line("  📁 {$pattern}:");
                if (empty($keys)) {
                    $this->line("    (no keys found)");
                } else {
                    foreach ($keys as $key) {
                        $this->line("    • {$key}");
                    }
                }
                $this->newLine();
            }

            return 0;
        } catch (\Exception $e) {
            $this->error('❌ Failed to get cache info: ' . $e->getMessage());
            return 1;
        }
    }

    /**
     * Show cache metrics
     */
    private function showCacheMetrics(): int
    {
        $this->info('📊 Cache Metrics and Recent Operations');
        $this->newLine();

        try {
            // Show overall metrics
            $metrics = $this->cacheService->getCacheMetrics();
            
            if (isset($metrics['error'])) {
                $this->warn('⚠️ Metrics not available: ' . $metrics['error']);
            } else {
                $this->info('📈 Overall Metrics:');
                $this->line("  • Total Requests: " . number_format($metrics['total_requests']));
                $this->line("  • Cache Hits: " . number_format($metrics['hits']) . " ({$metrics['hit_ratio']}%)");
                $this->line("  • Cache Misses: " . number_format($metrics['misses']) . " ({$metrics['miss_ratio']}%)");
                $this->newLine();
            }

            // Show recent operations
            $operations = $this->cacheService->getRecentOperations(20);
            
            if (!empty($operations)) {
                $this->info('🕒 Recent Cache Operations:');
                $this->table(
                    ['Time', 'Operation', 'Key', 'Tags'],
                    collect($operations)->map(function ($op) {
                        return [
                            date('H:i:s', (int)$op['timestamp']),
                            ucfirst($op['operation']),
                            substr($op['key'], 0, 40) . (strlen($op['key']) > 40 ? '...' : ''),
                            implode(', ', $op['tags']),
                        ];
                    })->toArray()
                );
            } else {
                $this->line('No recent operations recorded.');
            }

            return 0;
        } catch (\Exception $e) {
            $this->error('❌ Failed to get cache metrics: ' . $e->getMessage());
            return 1;
        }
    }
}