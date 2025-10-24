<?php

namespace Database\Factories;

use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

class VehicleFactory extends Factory
{
    public function definition(): array
    {
        $amount = fake()->numberBetween(500000, 5000000);
        $depreciationRate = fake()->numberBetween(10, 25);
        $yearsOwned = fake()->numberBetween(1, 10);
        
        return [
            'registration_number' => 'KCA ' . fake()->unique()->numberBetween(100, 999) . fake()->randomLetter(),
            'engine_number' => 'ENG' . fake()->unique()->numberBetween(100000, 999999),
            'chassis_number' => 'CHA' . fake()->unique()->numberBetween(100000, 999999),
            'make_model' => fake()->randomElement(['Toyota Hilux', 'Nissan Navara', 'Ford Ranger', 'Isuzu D-Max', 'Mitsubishi L200']),
            'year_of_purchase' => fake()->numberBetween(2015, 2024),
            'financed_by' => fake()->randomElement(['Company', 'Bank Loan', 'Lease', 'Government']),
            'tag_number' => 'TAG' . fake()->numberBetween(1000, 9999),
            'pv_number' => 'PV' . fake()->numberBetween(1000, 9999),
            'original_location' => fake()->city(),
            'current_location' => fake()->city(),
            'amount' => $amount,
            'depreciation_rate' => $depreciationRate,
            'annual_depreciation' => ($amount * $depreciationRate / 100),
            'accumulated_depreciation' => ($amount * $depreciationRate / 100) * $yearsOwned,
            'net_book_value' => $amount - (($amount * $depreciationRate / 100) * $yearsOwned),
            'responsible_officer' => fake()->name(),
            'asset_condition' => fake()->randomElement(['SERVICEABLE', 'UNSERVICEABLE', 'UNKNOWN']),
            'has_log_book' => fake()->boolean(80),
            'notes' => fake()->optional()->sentence(),
        ];
    }

    public function serviceable(): static
    {
        return $this->state(['asset_condition' => 'SERVICEABLE']);
    }

    public function unserviceable(): static
    {
        return $this->state(['asset_condition' => 'UNSERVICEABLE']);
    }

    public function markedForDisposal(): static
    {
        return $this->state([
            'asset_condition' => 'MARKED FOR DISPOSAL',
            'date_of_disposal' => fake()->dateTimeBetween('-1 year', 'now'),
            'disposal_value' => fake()->numberBetween(50000, 500000),
        ]);
    }
}
