<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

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
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'phone' => fake()->phoneNumber(),
            'department' => fake()->randomElement(['IT', 'Transport', 'Operations', 'Finance', 'HR']),
            'is_active' => true,
            'personal_number' => 'P' . fake()->unique()->numberBetween(1000, 9999),
            'permissions' => [],
            'last_login_ip' => fake()->ipv4(),
            'role_id' => null, // Default to null, set by states or UserSeeder
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    public function systemAdmin(): static
    {
        return $this->afterCreating(function (\App\Models\User $user) {
            $role = \App\Models\Role::where('name', 'system_admin')->first();
            if ($role) {
                $user->role()->associate($role)->save();
            }
        });
    }

    public function transportOfficer(): static
    {
        return $this->afterCreating(function (\App\Models\User $user) {
            $role = \App\Models\Role::where('name', 'transport_officer')->first();
            if ($role) {
                $user->role()->associate($role)->save();
            }
        });
    }

    public function driver(): static
    {
        return $this->afterCreating(function (\App\Models\User $user) {
            $role = \App\Models\Role::where('name', 'driver')->first();
            if ($role) {
                $user->role()->associate($role)->save();
            }
        });
    }

    public function operationalAdmin(): static
    {
        return $this->afterCreating(function (\App\Models\User $user) {
            $role = \App\Models\Role::where('name', 'operational_admin')->first();
            if ($role) {
                $user->role()->associate($role)->save();
            }
        });
    }

    public function employee(): static
    {
        return $this->afterCreating(function (\App\Models\User $user) {
            $role = \App\Models\Role::where('name', 'employee')->first();
            if ($role) {
                $user->role()->associate($role)->save();
            }
        });
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
