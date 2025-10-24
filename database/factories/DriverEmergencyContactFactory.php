<?php

namespace Database\Factories;

use App\Models\Driver;
use App\Models\DriverEmergencyContact;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DriverEmergencyContact>
 */
class DriverEmergencyContactFactory extends Factory
{
    protected $model = DriverEmergencyContact::class;

    public function definition(): array
    {
        return [
            'driver_id' => Driver::inRandomOrder()->value('id') ?? Driver::factory(),
            'name' => $this->faker->name(),
            'relationship' => $this->faker->randomElement(['Spouse', 'Parent', 'Sibling', 'Friend']),
            'phone' => $this->faker->phoneNumber(),
            'email' => $this->faker->safeEmail(),
            'address' => $this->faker->address(),
            'is_primary' => $this->faker->boolean(60),
        ];
    }
}
