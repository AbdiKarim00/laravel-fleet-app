<?php

namespace Database\Factories;

use App\Models\FuelTransaction;
use App\Models\FuelCard;
use App\Models\Vehicle;
use App\Models\Driver;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\FuelTransaction>
 */
class FuelTransactionFactory extends Factory
{
    protected $model = FuelTransaction::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $quantity = $this->faker->randomFloat(2, 10, 80);
        $unitPrice = $this->faker->randomFloat(2, 120, 180);
        $totalAmount = $quantity * $unitPrice;

        return [
            'fuel_card_id' => FuelCard::factory(),
            'vehicle_id' => Vehicle::factory(),
            'driver_id' => Driver::factory(),
            'transaction_date' => $this->faker->dateTimeBetween('-3 months', 'now'),
            'fuel_type' => $this->faker->randomElement(['petrol', 'diesel', 'super_petrol']),
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'total_amount' => $totalAmount,
            'odometer_reading' => $this->faker->numberBetween(10000, 200000),
            'location' => $this->faker->city() . ' - ' . $this->faker->streetName(),
            'vendor' => $this->faker->randomElement(['Shell', 'Total', 'Kenol Kobil', 'Rubis', 'Hass Petroleum']),
            'receipt_number' => $this->faker->unique()->numerify('RCP-########'),
            'status' => $this->faker->randomElement(['pending', 'approved', 'rejected']),
            'notes' => $this->faker->optional()->sentence(),
        ];
    }

    /**
     * Configure the model factory for approved transactions.
     */
    public function approved(): static
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => 'approved',
                'approved_by' => User::factory(),
                'approved_at' => $this->faker->dateTimeBetween($attributes['transaction_date'] ?? '-1 month', 'now'),
            ];
        });
    }

    /**
     * Configure the model factory for pending transactions.
     */
    public function pending(): static
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => 'pending',
                'approved_by' => null,
                'approved_at' => null,
            ];
        });
    }

    /**
     * Configure the model factory for rejected transactions.
     */
    public function rejected(): static
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => 'rejected',
                'approved_by' => User::factory(),
                'approved_at' => $this->faker->dateTimeBetween($attributes['transaction_date'] ?? '-1 month', 'now'),
                'rejection_reason' => $this->faker->randomElement([
                    'Suspicious transaction amount',
                    'Invalid receipt number',
                    'Transaction outside normal hours',
                    'Duplicate transaction detected',
                    'Exceeds monthly limit'
                ]),
            ];
        });
    }

    /**
     * Configure the model factory for flagged transactions.
     */
    public function flagged(): static
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => 'flagged',
                'rejection_reason' => $this->faker->randomElement([
                    'High quantity transaction',
                    'Unusual transaction time',
                    'Rapid consecutive transactions',
                    'Duplicate transaction suspected'
                ]),
            ];
        });
    }

    /**
     * Configure the model factory for high quantity transactions.
     */
    public function highQuantity(): static
    {
        return $this->state(function (array $attributes) {
            $quantity = $this->faker->randomFloat(2, 100, 200);
            $unitPrice = $attributes['unit_price'] ?? $this->faker->randomFloat(2, 120, 180);
            
            return [
                'quantity' => $quantity,
                'total_amount' => $quantity * $unitPrice,
            ];
        });
    }

    /**
     * Configure the model factory for diesel transactions.
     */
    public function diesel(): static
    {
        return $this->state(function (array $attributes) {
            return [
                'fuel_type' => 'diesel',
            ];
        });
    }

    /**
     * Configure the model factory for petrol transactions.
     */
    public function petrol(): static
    {
        return $this->state(function (array $attributes) {
            return [
                'fuel_type' => 'petrol',
            ];
        });
    }

    /**
     * Configure the model factory for recent transactions.
     */
    public function recent(): static
    {
        return $this->state(function (array $attributes) {
            return [
                'transaction_date' => $this->faker->dateTimeBetween('-7 days', 'now'),
            ];
        });
    }

    /**
     * Configure the model factory for suspicious transactions.
     */
    public function suspicious(): static
    {
        return $this->state(function (array $attributes) {
            return [
                'quantity' => $this->faker->randomFloat(2, 150, 300), // Unusually high
                'transaction_date' => $this->faker->dateTimeBetween('-1 month', 'now')
                    ->setTime($this->faker->numberBetween(23, 5), $this->faker->numberBetween(0, 59)), // Unusual hours
                'status' => 'flagged',
                'rejection_reason' => 'Suspicious transaction pattern detected',
            ];
        });
    }

    /**
     * Configure the model factory for this month's transactions.
     */
    public function thisMonth(): static
    {
        return $this->state(function (array $attributes) {
            return [
                'transaction_date' => $this->faker->dateTimeBetween('first day of this month', 'now'),
            ];
        });
    }
}