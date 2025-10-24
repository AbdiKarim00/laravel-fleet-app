<?php

namespace Database\Factories;

use App\Models\SystemBranding;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\SystemBranding>
 */
class SystemBrandingFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = SystemBranding::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'primary_logo' => $this->faker->optional()->imageUrl(200, 80, 'business'),
            'secondary_logo' => $this->faker->optional()->imageUrl(150, 60, 'business'),
            'favicon' => $this->faker->optional()->imageUrl(32, 32, 'abstract'),
            'login_background' => $this->faker->optional()->imageUrl(1920, 1080, 'nature'),
            'primary_color' => $this->faker->hexColor(),
            'secondary_color' => $this->faker->hexColor(),
            'accent_color' => $this->faker->hexColor(),
            'success_color' => '#28a745',
            'warning_color' => '#ffc107',
            'error_color' => '#dc3545',
            'neutral_color' => '#6c757d',
            'primary_font' => $this->faker->randomElement(['Arial', 'Helvetica', 'Times New Roman', 'Georgia', 'Verdana']),
            'heading_font' => $this->faker->randomElement(['Arial Bold', 'Helvetica Bold', 'Times New Roman Bold', 'Georgia Bold']),
            'font_scale' => $this->faker->randomFloat(2, 0.8, 1.5),
            'default_theme' => $this->faker->randomElement(['light', 'dark', 'auto']),
            'allow_theme_switching' => $this->faker->boolean(80),
            'custom_css' => $this->faker->optional()->text(500),
            'custom_js' => $this->faker->optional()->text(300),
            'export_logo_path' => $this->faker->optional()->filePath(),
            'export_watermark_path' => $this->faker->optional()->filePath(),
            'letterhead_config' => [
                'company_name' => $this->faker->company(),
                'address' => $this->faker->address(),
                'phone' => $this->faker->phoneNumber(),
                'email' => $this->faker->companyEmail(),
                'website' => $this->faker->url(),
                'logo_position' => $this->faker->randomElement(['top-left', 'top-center', 'top-right']),
                'logo_width' => $this->faker->numberBetween(100, 200),
                'logo_height' => $this->faker->numberBetween(40, 80),
                'header_height' => $this->faker->numberBetween(60, 100),
                'include_border' => $this->faker->boolean(30),
                'border_color' => $this->faker->hexColor(),
                'text_color' => $this->faker->hexColor(),
                'background_color' => '#ffffff',
            ],
            'watermark_config' => [
                'text' => $this->faker->randomElement(['CONFIDENTIAL', 'DRAFT', 'INTERNAL USE', 'PROPRIETARY']),
                'opacity' => $this->faker->randomFloat(2, 0.05, 0.3),
                'position' => $this->faker->randomElement(['center', 'top-left', 'top-right', 'bottom-left', 'bottom-right']),
                'rotation' => $this->faker->numberBetween(-45, 45),
                'font_size' => $this->faker->numberBetween(24, 72),
                'font_family' => $this->faker->randomElement(['Arial', 'Helvetica', 'Times New Roman']),
                'color' => $this->faker->hexColor(),
                'repeat' => $this->faker->boolean(20),
                'spacing_x' => $this->faker->numberBetween(150, 300),
                'spacing_y' => $this->faker->numberBetween(150, 300),
            ],
            'export_font_settings' => [
                'base_font_size' => $this->faker->numberBetween(10, 14),
                'heading_font_size' => $this->faker->numberBetween(14, 20),
                'small_font_size' => $this->faker->numberBetween(8, 12),
                'line_height' => $this->faker->randomFloat(1, 1.2, 1.8),
            ],
            'metadata' => [
                'created_by' => $this->faker->randomElement(['system', 'admin', 'seeder']),
                'version' => $this->faker->randomElement(['1.0', '1.1', '2.0']),
                'last_modified_by' => $this->faker->name(),
                'notes' => $this->faker->optional()->sentence(),
            ],
        ];
    }

    /**
     * Create a branding configuration with default colors.
     */
    public function withDefaultColors(): static
    {
        return $this->state(function (array $attributes) {
            $defaults = SystemBranding::getDefaultColors();
            return array_merge($attributes, $defaults);
        });
    }

    /**
     * Create a minimal branding configuration.
     */
    public function minimal(): static
    {
        return $this->state(function (array $attributes) {
            return [
                'primary_color' => '#0066cc',
                'secondary_color' => '#666666',
                'accent_color' => '#0099ff',
                'success_color' => '#28a745',
                'warning_color' => '#ffc107',
                'error_color' => '#dc3545',
                'neutral_color' => '#6c757d',
                'primary_font' => 'Arial',
                'heading_font' => 'Arial Bold',
                'font_scale' => 1.0,
                'default_theme' => 'light',
                'allow_theme_switching' => true,
            ];
        });
    }

    /**
     * Create a branding configuration with custom styling.
     */
    public function withCustomStyling(): static
    {
        return $this->state(function (array $attributes) {
            return [
                'custom_css' => ':root { --custom-primary: #ff6b35; } .custom-header { background: var(--custom-primary); }',
                'custom_js' => 'console.log("Custom branding loaded");',
            ];
        });
    }
}
