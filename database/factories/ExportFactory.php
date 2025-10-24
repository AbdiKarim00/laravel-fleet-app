<?php

namespace Database\Factories;

use App\Models\Export;
use App\Models\User;
use App\Models\ExportTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

class ExportFactory extends Factory
{
    protected $model = Export::class;

    public function definition(): array
    {
        $status = $this->faker->randomElement([
            Export::STATUS_PENDING,
            Export::STATUS_PROCESSING,
            Export::STATUS_COMPLETED,
            Export::STATUS_FAILED,
            Export::STATUS_CANCELLED,
        ]);

        $requestedAt = $this->faker->dateTimeBetween('-30 days', 'now');
        $startedAt = $status !== Export::STATUS_PENDING ? 
            $this->faker->dateTimeBetween($requestedAt, 'now') : null;
        $completedAt = in_array($status, [Export::STATUS_COMPLETED, Export::STATUS_FAILED, Export::STATUS_CANCELLED]) ?
            $this->faker->dateTimeBetween($startedAt ?? $requestedAt, 'now') : null;

        return [
            'user_id' => User::factory(),
            'report_type' => $this->faker->randomElement([
                'vehicle_report',
                'driver_report',
                'maintenance_report',
                'utilization_report',
                'financial_report',
            ]),
            'format' => $this->faker->randomElement([
                Export::FORMAT_EXCEL,
                Export::FORMAT_PDF,
                Export::FORMAT_CSV,
                Export::FORMAT_JSON,
            ]),
            'status' => $status,
            'progress_percentage' => $status === Export::STATUS_PROCESSING ? 
                $this->faker->numberBetween(1, 99) : 
                ($status === Export::STATUS_COMPLETED ? 100 : 0),
            'progress_message' => $status === Export::STATUS_PROCESSING ? 
                $this->faker->randomElement([
                    'Extracting data...',
                    'Processing records...',
                    'Generating file...',
                    'Applying formatting...',
                ]) : null,
            'file_path' => $status === Export::STATUS_COMPLETED ? 
                'exports/' . $this->faker->uuid() . '.xlsx' : null,
            'download_url' => $status === Export::STATUS_COMPLETED ? 
                $this->faker->url() : null,
            'file_size' => $status === Export::STATUS_COMPLETED ? 
                $this->faker->numberBetween(1024, 10485760) : null, // 1KB to 10MB
            'record_count' => $status === Export::STATUS_COMPLETED ? 
                $this->faker->numberBetween(1, 50000) : null,
            'options' => [
                'sections' => $this->faker->randomElements([
                    'summary',
                    'details',
                    'charts',
                    'totals',
                ], $this->faker->numberBetween(1, 4)),
                'filters' => [
                    'date_range' => [
                        'start' => $this->faker->date(),
                        'end' => $this->faker->date(),
                    ],
                    'status' => $this->faker->randomElement(['active', 'inactive', 'all']),
                ],
                'formatting' => [
                    'include_headers' => $this->faker->boolean(),
                    'include_totals' => $this->faker->boolean(),
                ],
            ],
            'template_id' => $this->faker->boolean(30) ? ExportTemplate::factory() : null,
            'error_message' => $status === Export::STATUS_FAILED ? 
                $this->faker->sentence() : null,
            'retry_count' => $status === Export::STATUS_FAILED ? 
                $this->faker->numberBetween(0, 3) : 0,
            'priority' => $this->faker->randomElement([
                Export::PRIORITY_LOW,
                Export::PRIORITY_NORMAL,
                Export::PRIORITY_HIGH,
                Export::PRIORITY_URGENT,
            ]),
            'requested_at' => $requestedAt,
            'started_at' => $startedAt,
            'completed_at' => $completedAt,
            'expires_at' => $status === Export::STATUS_COMPLETED ? 
                $this->faker->dateTimeBetween($completedAt, '+7 days') : null,
        ];
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Export::STATUS_PENDING,
            'progress_percentage' => 0,
            'progress_message' => null,
            'file_path' => null,
            'download_url' => null,
            'file_size' => null,
            'record_count' => null,
            'error_message' => null,
            'started_at' => null,
            'completed_at' => null,
            'expires_at' => null,
        ]);
    }

    public function processing(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Export::STATUS_PROCESSING,
            'progress_percentage' => $this->faker->numberBetween(1, 99),
            'progress_message' => 'Processing data...',
            'started_at' => now()->subMinutes($this->faker->numberBetween(1, 60)),
        ]);
    }

    public function completed(): static
    {
        $completedAt = now()->subMinutes($this->faker->numberBetween(1, 1440));
        
        return $this->state(fn (array $attributes) => [
            'status' => Export::STATUS_COMPLETED,
            'progress_percentage' => 100,
            'progress_message' => 'Export completed successfully',
            'file_path' => 'exports/' . $this->faker->uuid() . '.xlsx',
            'download_url' => $this->faker->url(),
            'file_size' => $this->faker->numberBetween(1024, 10485760),
            'record_count' => $this->faker->numberBetween(1, 50000),
            'started_at' => $completedAt->copy()->subMinutes($this->faker->numberBetween(1, 30)),
            'completed_at' => $completedAt,
            'expires_at' => $completedAt->copy()->addHours(24),
        ]);
    }

    public function failed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Export::STATUS_FAILED,
            'progress_percentage' => $this->faker->numberBetween(0, 99),
            'error_message' => $this->faker->sentence(),
            'retry_count' => $this->faker->numberBetween(1, 3),
            'started_at' => now()->subMinutes($this->faker->numberBetween(1, 60)),
            'completed_at' => now()->subMinutes($this->faker->numberBetween(1, 30)),
        ]);
    }

    public function highPriority(): static
    {
        return $this->state(fn (array $attributes) => [
            'priority' => Export::PRIORITY_HIGH,
        ]);
    }

    public function withTemplate(): static
    {
        return $this->state(fn (array $attributes) => [
            'template_id' => ExportTemplate::factory(),
        ]);
    }
}