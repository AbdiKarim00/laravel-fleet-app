<?php

namespace App\Listeners;

use App\Services\CacheManagementService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;

class CacheInvalidationListener implements ShouldQueue
{
    use InteractsWithQueue;

    public function __construct(
        private CacheManagementService $cacheService
    ) {}

    /**
     * Handle the event.
     */
    public function handle(object $event): void
    {
        try {
            $eventName = $this->getEventName($event);
            $eventData = $this->extractEventData($event);

            Log::info("Cache invalidation triggered by event: {$eventName}", $eventData);

            $this->cacheService->invalidateOnEvent($eventName, $eventData);
        } catch (\Exception $e) {
            Log::error('Cache invalidation listener failed: ' . $e->getMessage(), [
                'event' => get_class($event),
                'exception' => $e->getTraceAsString(),
            ]);
        }
    }

    /**
     * Get standardized event name
     */
    private function getEventName(object $event): string
    {
        $className = get_class($event);
        
        // Map Laravel model events to our cache event names
        $eventMappings = [
            'Illuminate\Database\Events\ModelCreated' => $this->getModelEventName($event, 'created'),
            'Illuminate\Database\Events\ModelUpdated' => $this->getModelEventName($event, 'updated'),
            'Illuminate\Database\Events\ModelDeleted' => $this->getModelEventName($event, 'deleted'),
            'Illuminate\Database\Events\ModelSaved' => $this->getModelEventName($event, 'saved'),
        ];

        return $eventMappings[$className] ?? $className;
    }

    /**
     * Get model-specific event name
     */
    private function getModelEventName(object $event, string $action): string
    {
        if (!isset($event->model)) {
            return "unknown.{$action}";
        }

        $modelClass = get_class($event->model);
        $modelName = strtolower(class_basename($modelClass));

        return "{$modelName}.{$action}";
    }

    /**
     * Extract relevant data from event
     */
    private function extractEventData(object $event): array
    {
        $data = [];

        if (isset($event->model)) {
            $data['model_id'] = $event->model->id ?? null;
            $data['model_class'] = get_class($event->model);
            
            // Extract specific attributes based on model type
            $modelName = strtolower(class_basename($event->model));
            
            switch ($modelName) {
                case 'vehicle':
                    $data['asset_condition'] = $event->model->asset_condition ?? null;
                    $data['pool_id'] = $event->model->pool_id ?? null;
                    break;
                    
                case 'assignment':
                    $data['status'] = $event->model->status ?? null;
                    $data['vehicle_id'] = $event->model->vehicle_id ?? null;
                    $data['driver_id'] = $event->model->driver_id ?? null;
                    break;
                    
                case 'budget':
                    $data['fiscal_year'] = $event->model->fiscal_year ?? null;
                    $data['status'] = $event->model->status ?? null;
                    break;
                    
                case 'budgettransaction':
                    $data['budget_id'] = $event->model->budget_id ?? null;
                    $data['category'] = $event->model->category ?? null;
                    break;
                    
                case 'driver':
                    $data['employment_type'] = $event->model->employment_type ?? null;
                    $data['license_expiry'] = $event->model->license_expiry ?? null;
                    break;
                    
                case 'request':
                    $data['status'] = $event->model->status ?? null;
                    $data['priority'] = $event->model->priority ?? null;
                    break;
            }
        }

        return $data;
    }

    /**
     * Determine if the listener should handle the event
     */
    public function shouldQueue(object $event): bool
    {
        // Queue cache invalidation for better performance
        return true;
    }

    /**
     * Handle a job failure.
     */
    public function failed(object $event, \Throwable $exception): void
    {
        Log::error('Cache invalidation job failed', [
            'event' => get_class($event),
            'exception' => $exception->getMessage(),
            'trace' => $exception->getTraceAsString(),
        ]);
    }
}