<?php

namespace Database\Factories;

use App\Models\ExportSchedule;
use App\Models\ExportTemplate;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ExportScheduleFactory extends Factory
{
    protected $model = ExportSchedule::class;

    public function definition(): array
    {
        $deliveryMethod = $this->faker->randomElement([
            ExportSchedule::DELIVERY_DOWNLOAD,
            ExportSchedule::DELIVERY_EMAIL,
            ExportSchedule::DELIVERY_FTP,
            ExportSchedule::DELIVERY_S3,
        ]);

        $cronExpressions = [
            '0 0 * * *',     // Daily at midnight
            '0 9 * * *',     // Daily at 9 AM
            '0 0 * * 0',     // Weekly on Sunday
            '0 0 1 * *',     // Monthly on 1st
            '*/30 * * * *',  // Every 30 minutes
            '0 */6 * * *',   // Every 6 hours
        ];

        $lastRunAt = $this->faker->boolean(70) ? 
            $this->faker->dateTimeBetween('-7 days', 'now') : null;

        return [
            'name' => $this->faker->words(3, true) . ' Schedule',
            'template_id' => ExportTemplate::factory(),
            'cron_expression' => $this->faker->randomElement($cronExpressions),
            'is_active' => $this->faker->boolean(80),
            'delivery_method' => $deliveryMethod,
            'delivery_config' => $this->generateDeliveryConfig($deliveryMethod),
            'last_run_at' => $lastRunAt,
            'next_run_at' => $this->faker->dateTimeBetween('now', '+7 days'),
            'created_by' => User::factory(),
        ];
    }

    private function generateDeliveryConfig(string $deliveryMethod): array
    {
        return match ($deliveryMethod) {
            ExportSchedule::DELIVERY_EMAIL => [
                'recipients' => [
                    $this->faker->email(),
                    $this->faker->email(),
                ],
                'subject' => 'Scheduled Export: ' . $this->faker->words(3, true),
                'body' => $this->faker->paragraph(),
                'attach_file' => true,
            ],
            ExportSchedule::DELIVERY_FTP => [
                'host' => $this->faker->domainName(),
                'port' => 21,
                'username' => $this->faker->userName(),
                'password' => $this->faker->password(),
                'path' => '/exports/',
                'passive' => true,
            ],
            ExportSchedule::DELIVERY_S3 => [
                'bucket' => 'exports-' . $this->faker->slug(),
                'region' => $this->faker->randomElement(['us-east-1', 'us-west-2', 'eu-west-1']),
                'path' => 'scheduled-exports/',
                'access_key' => $this->faker->regexify('[A-Z0-9]{20}'),
                'secret_key' => $this->faker->regexify('[A-Za-z0-9/+]{40}'),
            ],
            default => [],
        };
    }

    public function active(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => true,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }

    public function daily(): static
    {
        return $this->state(fn (array $attributes) => [
            'cron_expression' => '0 9 * * *', // Daily at 9 AM
        ]);
    }

    public function weekly(): static
    {
        return $this->state(fn (array $attributes) => [
            'cron_expression' => '0 9 * * 1', // Weekly on Monday at 9 AM
        ]);
    }

    public function monthly(): static
    {
        return $this->state(fn (array $attributes) => [
            'cron_expression' => '0 9 1 * *', // Monthly on 1st at 9 AM
        ]);
    }

    public function emailDelivery(): static
    {
        return $this->state(fn (array $attributes) => [
            'delivery_method' => ExportSchedule::DELIVERY_EMAIL,
            'delivery_config' => $this->generateDeliveryConfig(ExportSchedule::DELIVERY_EMAIL),
        ]);
    }

    public function ftpDelivery(): static
    {
        return $this->state(fn (array $attributes) => [
            'delivery_method' => ExportSchedule::DELIVERY_FTP,
            'delivery_config' => $this->generateDeliveryConfig(ExportSchedule::DELIVERY_FTP),
        ]);
    }

    public function s3Delivery(): static
    {
        return $this->state(fn (array $attributes) => [
            'delivery_method' => ExportSchedule::DELIVERY_S3,
            'delivery_config' => $this->generateDeliveryConfig(ExportSchedule::DELIVERY_S3),
        ]);
    }

    public function dueToRun(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => true,
            'next_run_at' => now()->subMinutes($this->faker->numberBetween(1, 60)),
        ]);
    }
}