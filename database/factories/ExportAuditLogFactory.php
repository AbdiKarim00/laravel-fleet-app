<?php

namespace Database\Factories;

use App\Models\ExportAuditLog;
use App\Models\Export;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ExportAuditLogFactory extends Factory
{
    protected $model = ExportAuditLog::class;

    public function definition(): array
    {
        $action = $this->faker->randomElement([
            ExportAuditLog::ACTION_CREATED,
            ExportAuditLog::ACTION_STARTED,
            ExportAuditLog::ACTION_PROGRESS_UPDATED,
            ExportAuditLog::ACTION_COMPLETED,
            ExportAuditLog::ACTION_FAILED,
            ExportAuditLog::ACTION_CANCELLED,
            ExportAuditLog::ACTION_DOWNLOADED,
            ExportAuditLog::ACTION_DELETED,
            ExportAuditLog::ACTION_RETRIED,
        ]);

        return [
            'export_id' => Export::factory(),
            'user_id' => User::factory(),
            'action' => $action,
            'details' => $this->generateDetailsForAction($action),
            'ip_address' => $this->faker->ipv4(),
            'user_agent' => $this->faker->userAgent(),
            'created_at' => $this->faker->dateTimeBetween('-30 days', 'now'),
        ];
    }

    private function generateDetailsForAction(string $action): array
    {
        return match ($action) {
            ExportAuditLog::ACTION_CREATED => [
                'report_type' => $this->faker->randomElement(['vehicle_report', 'driver_report', 'maintenance_report']),
                'format' => $this->faker->randomElement(['excel', 'pdf', 'csv']),
                'priority' => $this->faker->numberBetween(1, 10),
            ],
            ExportAuditLog::ACTION_STARTED => [
                'queue_wait_time' => $this->faker->numberBetween(1, 300) . ' seconds',
                'worker_id' => $this->faker->uuid(),
            ],
            ExportAuditLog::ACTION_PROGRESS_UPDATED => [
                'progress_percentage' => $this->faker->numberBetween(1, 99),
                'stage' => $this->faker->randomElement(['extracting', 'processing', 'formatting', 'finalizing']),
                'records_processed' => $this->faker->numberBetween(100, 10000),
            ],
            ExportAuditLog::ACTION_COMPLETED => [
                'file_size' => $this->faker->numberBetween(1024, 10485760),
                'record_count' => $this->faker->numberBetween(1, 50000),
                'processing_time' => $this->faker->numberBetween(10, 600) . ' seconds',
                'file_path' => 'exports/' . $this->faker->uuid() . '.xlsx',
            ],
            ExportAuditLog::ACTION_FAILED => [
                'error_type' => $this->faker->randomElement(['ValidationError', 'ProcessingError', 'StorageError']),
                'error_message' => $this->faker->sentence(),
                'retry_count' => $this->faker->numberBetween(0, 3),
            ],
            ExportAuditLog::ACTION_CANCELLED => [
                'reason' => $this->faker->randomElement(['user_request', 'timeout', 'system_shutdown']),
                'progress_at_cancellation' => $this->faker->numberBetween(0, 99),
            ],
            ExportAuditLog::ACTION_DOWNLOADED => [
                'download_method' => $this->faker->randomElement(['direct', 'email', 'api']),
                'file_size' => $this->faker->numberBetween(1024, 10485760),
            ],
            ExportAuditLog::ACTION_DELETED => [
                'reason' => $this->faker->randomElement(['expired', 'user_request', 'cleanup']),
                'file_size' => $this->faker->numberBetween(1024, 10485760),
            ],
            ExportAuditLog::ACTION_RETRIED => [
                'retry_attempt' => $this->faker->numberBetween(1, 3),
                'previous_error' => $this->faker->sentence(),
                'delay' => $this->faker->numberBetween(60, 300) . ' seconds',
            ],
            default => [],
        };
    }

    public function forAction(string $action): static
    {
        return $this->state(fn (array $attributes) => [
            'action' => $action,
            'details' => $this->generateDetailsForAction($action),
        ]);
    }

    public function created(): static
    {
        return $this->forAction(ExportAuditLog::ACTION_CREATED);
    }

    public function started(): static
    {
        return $this->forAction(ExportAuditLog::ACTION_STARTED);
    }

    public function completed(): static
    {
        return $this->forAction(ExportAuditLog::ACTION_COMPLETED);
    }

    public function failed(): static
    {
        return $this->forAction(ExportAuditLog::ACTION_FAILED);
    }

    public function downloaded(): static
    {
        return $this->forAction(ExportAuditLog::ACTION_DOWNLOADED);
    }

    public function recent(): static
    {
        return $this->state(fn (array $attributes) => [
            'created_at' => $this->faker->dateTimeBetween('-7 days', 'now'),
        ]);
    }

    public function forExport(string $exportId): static
    {
        return $this->state(fn (array $attributes) => [
            'export_id' => $exportId,
        ]);
    }

    public function forUser(int $userId): static
    {
        return $this->state(fn (array $attributes) => [
            'user_id' => $userId,
        ]);
    }
}