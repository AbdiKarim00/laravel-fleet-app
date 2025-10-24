<?php

namespace Database\Factories;

use App\Models\ExportTemplate;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ExportTemplateFactory extends Factory
{
    protected $model = ExportTemplate::class;

    public function definition(): array
    {
        $reportType = $this->faker->randomElement([
            'vehicle_report',
            'driver_report',
            'maintenance_report',
            'utilization_report',
            'financial_report',
        ]);

        return [
            'name' => $this->faker->words(3, true) . ' Template',
            'description' => $this->faker->sentence(),
            'report_type' => $reportType,
            'configuration' => [
                'sections' => $this->faker->randomElements([
                    'summary',
                    'details',
                    'charts',
                    'totals',
                    'breakdown',
                ], $this->faker->numberBetween(2, 5)),
                'filters' => [
                    'date_range' => [
                        'enabled' => true,
                        'default_period' => $this->faker->randomElement(['last_30_days', 'last_quarter', 'last_year']),
                    ],
                    'status_filter' => [
                        'enabled' => true,
                        'default_value' => 'all',
                    ],
                    'department_filter' => [
                        'enabled' => $this->faker->boolean(),
                        'default_value' => null,
                    ],
                ],
                'formatting' => [
                    'font_size' => $this->faker->numberBetween(10, 14),
                    'font_family' => $this->faker->randomElement(['Arial', 'Helvetica', 'Times New Roman']),
                    'include_headers' => true,
                    'include_totals' => $this->faker->boolean(),
                    'include_charts' => $this->faker->boolean(),
                    'color_scheme' => $this->faker->randomElement(['default', 'blue', 'green', 'corporate']),
                ],
                'layout' => [
                    'orientation' => $this->faker->randomElement(['portrait', 'landscape']),
                    'page_size' => $this->faker->randomElement(['A4', 'A3', 'Letter']),
                    'margins' => [
                        'top' => 20,
                        'bottom' => 20,
                        'left' => 20,
                        'right' => 20,
                    ],
                ],
                'columns' => $this->generateColumns($reportType),
            ],
            'branding_options' => [
                'include_letterhead' => $this->faker->boolean(80),
                'include_watermark' => $this->faker->boolean(60),
                'logo_position' => $this->faker->randomElement(['top-left', 'top-center', 'top-right']),
                'watermark_opacity' => $this->faker->randomFloat(2, 0.05, 0.20),
                'header_text' => $this->faker->boolean(70) ? $this->faker->company() : '',
                'footer_text' => $this->faker->boolean(50) ? 'Generated on ' . date('Y-m-d') : '',
                'colors' => [
                    'primary' => $this->faker->hexColor(),
                    'secondary' => $this->faker->hexColor(),
                    'accent' => $this->faker->hexColor(),
                ],
            ],
            'version' => $this->faker->randomElement(['1.0', '1.1', '2.0', '2.1']),
            'is_public' => $this->faker->boolean(30),
            'created_by' => User::factory(),
        ];
    }

    private function generateColumns(string $reportType): array
    {
        $columnSets = [
            'vehicle_report' => [
                ['name' => 'Vehicle ID', 'field' => 'id', 'width' => 100],
                ['name' => 'Make/Model', 'field' => 'make_model', 'width' => 150],
                ['name' => 'License Plate', 'field' => 'license_plate', 'width' => 120],
                ['name' => 'Status', 'field' => 'status', 'width' => 100],
                ['name' => 'Mileage', 'field' => 'mileage', 'width' => 100],
            ],
            'driver_report' => [
                ['name' => 'Driver ID', 'field' => 'id', 'width' => 100],
                ['name' => 'Name', 'field' => 'name', 'width' => 150],
                ['name' => 'License Number', 'field' => 'license_number', 'width' => 120],
                ['name' => 'Status', 'field' => 'status', 'width' => 100],
                ['name' => 'Department', 'field' => 'department', 'width' => 120],
            ],
            'maintenance_report' => [
                ['name' => 'Vehicle', 'field' => 'vehicle', 'width' => 150],
                ['name' => 'Service Type', 'field' => 'service_type', 'width' => 120],
                ['name' => 'Date', 'field' => 'date', 'width' => 100],
                ['name' => 'Cost', 'field' => 'cost', 'width' => 100],
                ['name' => 'Status', 'field' => 'status', 'width' => 100],
            ],
            'utilization_report' => [
                ['name' => 'Asset', 'field' => 'asset', 'width' => 150],
                ['name' => 'Utilization %', 'field' => 'utilization_percent', 'width' => 120],
                ['name' => 'Hours Used', 'field' => 'hours_used', 'width' => 100],
                ['name' => 'Total Hours', 'field' => 'total_hours', 'width' => 100],
                ['name' => 'Efficiency', 'field' => 'efficiency', 'width' => 100],
            ],
            'financial_report' => [
                ['name' => 'Category', 'field' => 'category', 'width' => 150],
                ['name' => 'Budget', 'field' => 'budget', 'width' => 120],
                ['name' => 'Actual', 'field' => 'actual', 'width' => 120],
                ['name' => 'Variance', 'field' => 'variance', 'width' => 100],
                ['name' => 'Variance %', 'field' => 'variance_percent', 'width' => 100],
            ],
        ];

        return $columnSets[$reportType] ?? $columnSets['vehicle_report'];
    }

    public function public(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_public' => true,
        ]);
    }

    public function private(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_public' => false,
        ]);
    }

    public function forReportType(string $reportType): static
    {
        return $this->state(fn (array $attributes) => [
            'report_type' => $reportType,
            'configuration' => array_merge(
                $attributes['configuration'] ?? [],
                ['columns' => $this->generateColumns($reportType)]
            ),
        ]);
    }

    public function withBranding(): static
    {
        return $this->state(fn (array $attributes) => [
            'branding_options' => [
                'include_letterhead' => true,
                'include_watermark' => true,
                'logo_position' => 'top-left',
                'watermark_opacity' => 0.12,
                'header_text' => $this->faker->company(),
                'footer_text' => 'Confidential Report',
                'colors' => [
                    'primary' => '#000000',
                    'secondary' => '#666666',
                    'accent' => '#0066cc',
                ],
            ],
        ]);
    }
}