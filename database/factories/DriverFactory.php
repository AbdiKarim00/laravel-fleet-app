<?php

namespace Database\Factories;

use App\Models\Driver;
use Illuminate\Database\Eloquent\Factories\Factory;

class DriverFactory extends Factory
{
    public function definition(): array
    {
        return [
            'personal_number' => 'D' . fake()->unique()->numberBetween(1000, 9999),
            'name' => fake()->name(),
            'license_number' => 'DL' . fake()->unique()->numberBetween(100000, 999999),
            'license_expiry' => fake()->dateTimeBetween('now', '+2 years'),
            'license_class' => fake()->randomElement(['A', 'B', 'C', 'D', 'E']),
            'department' => fake()->randomElement(['Transport', 'Operations', 'Logistics']),
            'rank' => fake()->randomElement(['Senior Driver', 'Driver', 'Junior Driver']),
            'phone' => fake()->phoneNumber(),
            'email' => fake()->optional()->safeEmail(),
            'address' => fake()->address(),
            'emergency_contact_name' => fake()->name(),
            'emergency_contact_phone' => fake()->phoneNumber(),
            'has_defensive_driving' => fake()->boolean(60),
            'has_first_aid' => fake()->boolean(40),
            'tax_pin' => 'A' . fake()->numberBetween(100000000, 999999999) . fake()->randomLetter(),
            'id_number' => fake()->numberBetween(10000000, 99999999),
            'gender' => fake()->randomElement(['Male', 'Female']),
            'age' => fake()->numberBetween(25, 60),
            'birth_date' => fake()->dateTimeBetween('-60 years', '-25 years'),
            'designation' => fake()->jobTitle(),
            'job_group' => fake()->randomElement(['J', 'K', 'L', 'M', 'N']),
            'special_need' => fake()->boolean(10),
            'date_hired' => fake()->dateTimeBetween('-10 years', '-1 year'),
            'employment_type' => fake()->randomElement(['permanent', 'contract', 'temporary']),
            'work_county' => fake()->randomElement(['Nairobi', 'Mombasa', 'Kisumu', 'Nakuru', 'Eldoret']),
        ];
    }

    public function withExpiredLicense(): static
    {
        return $this->state(['license_expiry' => fake()->dateTimeBetween('-1 year', '-1 day')]);
    }

    public function withExpiringSoonLicense(): static
    {
        return $this->state(['license_expiry' => fake()->dateTimeBetween('now', '+30 days')]);
    }
}
