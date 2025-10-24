<?php

namespace Database\Factories;

use App\Models\Maintenance;
use App\Models\Vehicle;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class MaintenanceFactory extends Factory
{
    protected $model = Maintenance::class;

    public function definition(): array
    {
        $maintenanceType = $this->faker->randomElement(array_keys(Maintenance::MAINTENANCE_TYPES));
        
        return [
            'vehicle_id' => Vehicle::factory(),
            'maintenance_type' => $maintenanceType,
            'title' => Maintenance::MAINTENANCE_TYPES[$maintenanceType] . ' - ' . $this->faker->regexify('[A-Z]{3} [0-9]{3}[A-Z]'),
            'description' => $this->faker->paragraph(),
            'scheduled_date' => $this->faker->dateTimeBetween('now', '+1 month'),
            'completed_date' => null,
            'priority' => $this->faker->randomElement(array_keys(Maintenance::PRIORITIES)),
            'status' => $this->faker->randomElement(['pending', 'scheduled', 'in_progress']),
            'estimated_cost' => $this->faker->numberBetween(1000, 20000),
            'actual_cost' => null,
            'estimated_duration' => $this->faker->numberBetween(1, 8),
            'actual_duration' => null,
            'mileage_at_service' => $this->faker->numberBetween(30000, 100000),
            'service_provider' => $this->faker->company(),
            'location' => $this->faker->city(),
            'contact_person' => $this->faker->name(),
            'contact_phone' => $this->faker->phoneNumber(),
            'work_performed' => null,
            'parts_replaced' => null,
            'quality_rating' => null,
            'warranty_period_months' => $this->faker->numberBetween(3, 24),
            'created_by' => User::factory(),
            'assigned_to' => null,
            'approved_by' => null,
        ];
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'completed',
            'completed_date' => $this->faker->dateTimeBetween('-1 month', 'now'),
            'actual_cost' => $this->faker->numberBetween(1000, 25000),
            'actual_duration' => $this->faker->numberBetween(1, 10),
            'work_performed' => $this->faker->paragraph(),
            'quality_rating' => $this->faker->numberBetween(3, 5),
        ]);
    }

    public function inProgress(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'in_progress',
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'cancelled',
        ]);
    }

    public function highPriority(): static
    {
        return $this->state(fn (array $attributes) => [
            'priority' => $this->faker->randomElement(['high', 'urgent', 'critical']),
        ]);
    }

    public function withServiceProvider(): static
    {
        return $this->state(fn (array $attributes) => [
            'service_provider' => $this->faker->company() . ' Garage',
            'contact_person' => $this->faker->name(),
            'contact_phone' => $this->faker->phoneNumber(),
            'location' => $this->faker->city(),
        ]);
    }
}