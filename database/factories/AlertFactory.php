<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class AlertFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(),
            'description' => fake()->paragraph(),
            'priority' => fake()->randomElement(['low', 'medium', 'high', 'critical']),
            'status' => fake()->randomElement(['active', 'acknowledged', 'resolved', 'dismissed']),
            'due_date' => fake()->optional()->dateTimeBetween('now', '+30 days'),
            'assigned_to' => fake()->optional()->name(),
            'type' => fake()->randomElement(['license_expiry', 'maintenance_due', 'inspection_due', 'insurance_expiry', 'general']),
            'read' => fake()->boolean(30),
            'read_at' => fake()->optional()->dateTimeBetween('-30 days', 'now'),
        ];
    }
}
