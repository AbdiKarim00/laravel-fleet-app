<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class RequestFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(),
            'description' => fake()->paragraph(),
            'type' => fake()->randomElement(['general', 'vehicle_request', 'maintenance', 'fuel', 'driver_request']),
            'status' => fake()->randomElement(['pending', 'approved', 'rejected', 'in_progress', 'completed']),
            'priority' => fake()->randomElement(['low', 'medium', 'high', 'urgent']),
            'payload' => fake()->optional()->randomElements(['key1' => 'value1', 'key2' => 'value2']),
            'due_date' => fake()->optional()->dateTimeBetween('now', '+30 days'),
            'admin_notes' => fake()->optional()->sentence(),
        ];
    }
}
