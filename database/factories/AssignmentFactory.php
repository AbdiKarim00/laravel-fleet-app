<?php

namespace Database\Factories;

use App\Models\Assignment;
use App\Models\Driver;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Assignment>
 */
class AssignmentFactory extends Factory
{
    protected $model = Assignment::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $start = Carbon::instance($this->faker->dateTimeBetween('-14 days', 'now'));
        $expectedEnd = (clone $start)->addDays($this->faker->numberBetween(1, 10));
        return [
            'vehicle_id' => Vehicle::inRandomOrder()->value('id') ?? Vehicle::factory(),
            'driver_id' => Driver::inRandomOrder()->value('id') ?? Driver::factory(),
            'start_date' => $start,
            'expected_end_date' => $expectedEnd,
            'purpose' => $this->faker->randomElement(['Department errands', 'Field visit', 'Airport pickup', 'Emergency response']),
            'priority' => $this->faker->randomElement(['low', 'normal', 'high', 'urgent']),
            'status' => Assignment::STATUS_ACTIVE,
            'notes' => $this->faker->optional()->sentence(),
            'initial_mileage' => $this->faker->numberBetween(1000, 100000),
            'fuel_level_start' => $this->faker->numberBetween(10, 100),
            'assigned_at' => $start,
        ];
    }

    public function ended(): static
    {
        return $this->state(function (array $attributes) {
            $start = Carbon::parse($attributes['start_date'] ?? Carbon::now()->subDays(7));
            $end = (clone $start)->addDays($this->faker->numberBetween(1, 10));
            return [
                'status' => Assignment::STATUS_COMPLETED,
                'end_date' => $end,
                'end_reason' => $this->faker->randomElement(['Trip completed', 'Reassignment', 'Maintenance']),
                'end_notes' => $this->faker->optional()->sentence(),
                'final_mileage' => ($attributes['initial_mileage'] ?? 1000) + $this->faker->numberBetween(50, 800),
                'fuel_level_end' => $this->faker->numberBetween(0, 80),
                'unassigned_at' => $end,
            ];
        });
    }
}
