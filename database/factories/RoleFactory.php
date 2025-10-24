<?php

namespace Database\Factories;

use App\Models\Role;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Role>
 */
class RoleFactory extends Factory
{
    protected $model = Role::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => $this->faker->unique()->word() . '_' . $this->faker->randomNumber(4),
            'description' => $this->faker->sentence(),
            'permissions' => [],
        ];
    }

    /**
     * Create an admin role.
     */
    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'name' => 'admin_' . $this->faker->randomNumber(4),
            'description' => 'Administrator role with full permissions',
            'permissions' => ['*'],
        ]);
    }

    /**
     * Create a user role.
     */
    public function user(): static
    {
        return $this->state(fn (array $attributes) => [
            'name' => 'user_' . $this->faker->randomNumber(4),
            'description' => 'Standard user role',
            'permissions' => ['read'],
        ]);
    }
}