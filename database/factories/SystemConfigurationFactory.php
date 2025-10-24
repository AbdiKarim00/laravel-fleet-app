<?php

namespace Database\Factories;

use App\Models\SystemConfiguration;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\SystemConfiguration>
 */
class SystemConfigurationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $categories = array_keys(SystemConfiguration::CATEGORIES);
        $types = array_keys(SystemConfiguration::TYPES);
        
        return [
            'category' => $this->faker->randomElement($categories),
            'key' => $this->faker->unique()->slug(2),
            'value' => $this->faker->randomElement([
                $this->faker->word,
                $this->faker->numberBetween(1, 100),
                $this->faker->boolean,
                [$this->faker->word, $this->faker->word],
            ]),
            'type' => $this->faker->randomElement($types),
            'description' => $this->faker->sentence,
            'is_sensitive' => $this->faker->boolean(20), // 20% chance of being sensitive
            'requires_restart' => $this->faker->boolean(10), // 10% chance of requiring restart
            'updated_by' => User::factory(),
        ];
    }

    /**
     * Indicate that the configuration is sensitive.
     */
    public function sensitive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_sensitive' => true,
            'value' => 'sensitive_value_' . $this->faker->uuid,
        ]);
    }

    /**
     * Indicate that the configuration requires restart.
     */
    public function requiresRestart(): static
    {
        return $this->state(fn (array $attributes) => [
            'requires_restart' => true,
        ]);
    }

    /**
     * Create a general category configuration.
     */
    public function general(): static
    {
        return $this->state(fn (array $attributes) => [
            'category' => SystemConfiguration::CATEGORY_GENERAL,
        ]);
    }

    /**
     * Create a security category configuration.
     */
    public function security(): static
    {
        return $this->state(fn (array $attributes) => [
            'category' => SystemConfiguration::CATEGORY_SECURITY,
            'is_sensitive' => true,
        ]);
    }

    /**
     * Create an integration category configuration.
     */
    public function integration(): static
    {
        return $this->state(fn (array $attributes) => [
            'category' => SystemConfiguration::CATEGORY_INTEGRATIONS,
            'is_sensitive' => true,
        ]);
    }
}