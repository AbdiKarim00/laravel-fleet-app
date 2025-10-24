<?php

namespace Database\Factories;

use App\Models\FuelCard;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\Driver;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\FuelCard>
 */
class FuelCardFactory extends Factory
{
    protected $model = FuelCard::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'card_number' => $this->faker->unique()->numerify('FC-####-####-####'),
            'card_type' => $this->faker->randomElement(['vehicle', 'driver', 'pool']),
            'status' => $this->faker->randomElement(['active', 'inactive', 'suspended']),
            'monthly_limit' => $this->faker->randomFloat(2, 5000, 50000),
            'current_balance' => $this->faker->randomFloat(2, 0, 1000),
            'issue_date' => $this->faker->dateTimeBetween('-2 years', 'now'),
            'expiry_date' => $this->faker->dateTimeBetween('now', '+2 years'),
            'pin_number' => $this->faker->numerify('####'),
            'provider' => $this->faker->randomElement(['Shell', 'Total', 'Kenol Kobil', 'Rubis']),
            'notes' => $this->faker->optional()->sentence(),
            'created_by' => User::factory(),
        ];
    }

    /**
     * Configure the model factory for vehicle assignment.
     */
    public function forVehicle(): static
    {
        return $this->state(function (array $attributes) {
            $vehicle = Vehicle::factory()->create();
            return [
                'card_type' => 'vehicle',
                'assigned_to_type' => 'vehicle',
                'assigned_to_id' => $vehicle->id,
            ];
        });
    }

    /**
     * Configure the model factory for driver assignment.
     */
    public function forDriver(): static
    {
        return $this->state(function (array $attributes) {
            $driver = Driver::factory()->create();
            return [
                'card_type' => 'driver',
                'assigned_to_type' => 'driver',
                'assigned_to_id' => $driver->id,
            ];
        });
    }

    /**
     * Configure the model factory for active status.
     */
    public function active(): static
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => 'active',
                'expiry_date' => $this->faker->dateTimeBetween('now', '+2 years'),
            ];
        });
    }

    /**
     * Configure the model factory for inactive status.
     */
    public function inactive(): static
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => 'inactive',
                'deactivated_at' => $this->faker->dateTimeBetween('-1 month', 'now'),
                'deactivation_reason' => $this->faker->sentence(),
            ];
        });
    }

    /**
     * Configure the model factory for expired cards.
     */
    public function expired(): static
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => 'expired',
                'expiry_date' => $this->faker->dateTimeBetween('-1 year', '-1 day'),
            ];
        });
    }

    /**
     * Configure the model factory for high limit cards.
     */
    public function highLimit(): static
    {
        return $this->state(function (array $attributes) {
            return [
                'monthly_limit' => $this->faker->randomFloat(2, 50000, 100000),
            ];
        });
    }

    /**
     * Configure the model factory for near limit usage.
     */
    public function nearLimit(): static
    {
        return $this->state(function (array $attributes) {
            $limit = $this->faker->randomFloat(2, 10000, 30000);
            return [
                'monthly_limit' => $limit,
                'current_balance' => $limit * 0.9, // 90% of limit used
            ];
        });
    }
}