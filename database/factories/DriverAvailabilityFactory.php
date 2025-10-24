<?php

namespace Database\Factories;

use App\Models\Driver;
use App\Models\DriverAvailability;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DriverAvailability>
 */
class DriverAvailabilityFactory extends Factory
{
    protected $model = DriverAvailability::class;

    public function definition(): array
    {
        $status = $this->faker->randomElement(['available', 'assigned', 'on_leave', 'sick_leave', 'training']);
        $start = Carbon::instance($this->faker->dateTimeBetween('-20 days', '-1 day'));
        $end = $this->faker->boolean(50) ? Carbon::instance($this->faker->dateTimeBetween('now', '+20 days')) : null;

        return [
            'driver_id' => Driver::inRandomOrder()->value('id') ?? Driver::factory(),
            'status' => $status,
            'start_date' => $start,
            'end_date' => $end,
            'reason' => match ($status) {
                'on_leave' => 'Annual leave',
                'sick_leave' => 'Medical leave',
                'training' => 'Certification training',
                default => null,
            },
            'notes' => $this->faker->optional()->sentence(),
            'updated_by' => null,
        ];
    }
}
