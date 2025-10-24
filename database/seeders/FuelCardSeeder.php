<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\FuelCard;
use App\Models\FuelTransaction;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\Driver;

class FuelCardSeeder extends Seeder
{
    public function run(): void
    {
        // Ensure we have a transport officer user to own records
        $creator = User::where('personal_number', 'TRP001')->first()
            ?? User::first();

        // Create vehicle-linked fuel cards with transactions
        FuelCard::factory()
            ->count(8)
            ->active()
            ->forVehicle()
            ->create(['created_by' => $creator?->id]);

        // Create driver-linked fuel cards with transactions
        FuelCard::factory()
            ->count(5)
            ->active()
            ->forDriver()
            ->create(['created_by' => $creator?->id]);

        // Some inactive and expired cards
        FuelCard::factory()->count(3)->inactive()->create(['created_by' => $creator?->id]);
        FuelCard::factory()->count(2)->expired()->create(['created_by' => $creator?->id]);

        // Attach transactions to a subset of cards
        $cards = FuelCard::inRandomOrder()->limit(10)->get();
        foreach ($cards as $card) {
            FuelTransaction::factory()
                ->count(rand(5, 12))
                ->create([
                    'fuel_card_id' => $card->id,
                    // Best-effort linking: if card is assigned to a vehicle/driver, propagate
                    'vehicle_id' => $card->assigned_to_type === 'vehicle' ? $card->assigned_to_id : Vehicle::inRandomOrder()->value('id'),
                    'driver_id' => $card->assigned_to_type === 'driver' ? $card->assigned_to_id : Driver::inRandomOrder()->value('id'),
                ]);
        }
    }
}
