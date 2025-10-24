<?php

namespace Database\Factories;

use App\Models\MaintenanceSchedule;
use App\Models\Vehicle;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class MaintenanceScheduleFactory extends Factory
{
    protected $model = MaintenanceSchedule::class;

    public function definition(): array
    {
        return [
            'vehicle_id' => Vehicle::factory(),
            'schedule_name' => $this->faker->words(3, true),
            'maintenance_type' => $this->faker->randomElement(array_keys(MaintenanceSchedule::MAINTENANCE_TYPES)),
            'frequency_type' => $this->faker->randomElement(['mileage', 'time', 'both']),
            'frequency_value' => $this->faker->numberBetween(1, 12),
            'frequency_mileage' => $this->faker->numberBetween(5000, 20000),
            'frequency_days' => $this->faker->numberBetween(30, 365),
            'last_performed' => $this->faker->dateTimeBetween('-1 year', 'now'),
            'next_due_date' => $this->faker->dateTimeBetween('now', '+6 months'),
            'next_due_mileage' => $this->faker->numberBetween(60000, 100000),
            'is_active' => true,
            'description' => $this->faker->sentence(),
            'estimated_cost' => $this->faker->numberBetween(1000, 10000),
            'created_by' => User::factory(),
        ];
    }

    public function dueSoon(): static
    {
        return $this->state(fn (array $attributes) => [
            'next_due_date' => now()->addDays(rand(1, 7)),
        ]);
    }

    public function overdue(): static
    {
        return $this->state(fn (array $attributes) => [
            'next_due_date' => now()->subDays(rand(1, 30)),
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}