<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\AccessRequest>
 */
class AccessRequestFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->phoneNumber(),
            'personal_number' => fake()->unique()->numerify('########'),
            'job_group' => fake()->randomElement(['A', 'B', 'C', 'D']),
            'position' => fake()->jobTitle(),
            'department' => fake()->randomElement(['IT', 'HR', 'Finance', 'Operations', 'Transport']),
            'requested_role' => fake()->randomElement(['user', 'transport_officer', 'system_admin']),
            'reason' => fake()->paragraph(),
            'status' => \App\Enums\AccessRequestStatus::PENDING,
            'comments' => fake()->optional()->sentence(),
            'request_type' => fake()->randomElement(['role_change', 'permission_grant', 'temporary_access', 'system_access', 'resource_access']),
            'priority' => fake()->randomElement(['low', 'medium', 'high', 'urgent']),
            'is_temporary' => fake()->boolean(30),
        ];
    }
}
