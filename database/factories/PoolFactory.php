<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class PoolFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->randomElement(['Main Pool', 'Emergency Pool', 'Executive Pool', 'Field Pool']) . ' - ' . fake()->city(),
            'location' => fake()->city(),
            'notes' => fake()->optional()->sentence(),
        ];
    }
}
