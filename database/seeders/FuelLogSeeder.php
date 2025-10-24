<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Vehicle;
use App\Models\Driver;
use App\Models\FuelLog;
use Carbon\Carbon;

class FuelLogSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get some vehicles and drivers for the fuel logs
        $vehicles = Vehicle::take(10)->get();
        $drivers = Driver::take(5)->get();
        
        if ($vehicles->isEmpty()) {
            $this->command->warn('No vehicles found. Please run VehicleSeeder first.');
            return;
        }

        $this->command->info('Creating fuel log records...');

        $fuelStations = [
            'Shell Westlands',
            'Total Kiambu Road',
            'Kenol Thika Road',
            'Kobil CBD',
            'Rubis Parklands',
            'Hass Petroleum Ngong Road',
            'Gulf Energy Karen',
            'Galana Oil Eastleigh'
        ];

        foreach ($vehicles as $vehicle) {
            // Create 5-15 fuel log entries per vehicle over the past 6 months
            $entryCount = rand(5, 15);
            
            for ($i = 0; $i < $entryCount; $i++) {
                // Random date within the last 6 months
                $date = Carbon::now()->subDays(rand(1, 180));
                
                // Determine fuel type based on vehicle (simplified logic)
                $fuelType = $this->determineFuelType($vehicle);
                
                // Generate realistic fuel amounts and costs
                $amount = $this->generateFuelAmount($fuelType);
                $pricePerLiter = $this->getFuelPrice($fuelType, $date);
                $cost = $amount * $pricePerLiter;
                
                // Generate odometer reading (increasing over time)
                $baseOdometer = $vehicle->current_mileage ?? rand(50000, 150000);
                $odometerReading = $baseOdometer - rand(100, 5000); // Past reading
                
                FuelLog::create([
                    'vehicle_id' => $vehicle->id,
                    'driver_id' => $drivers->isNotEmpty() ? $drivers->random()->id : null,
                    'date' => $date,
                    'amount' => $amount,
                    'cost' => $cost,
                    'odometer_reading' => $odometerReading,
                    'fuel_type' => $fuelType,
                    'station' => $fuelStations[array_rand($fuelStations)],
                    'notes' => $this->generateNotes(),
                ]);
            }
        }

        $this->command->info('Fuel log seeding completed!');
    }

    /**
     * Determine fuel type based on vehicle characteristics
     */
    private function determineFuelType(Vehicle $vehicle): string
    {
        // Simple logic based on make/model
        $makeModel = strtolower($vehicle->make_model ?? '');
        
        if (str_contains($makeModel, 'toyota prius') || str_contains($makeModel, 'hybrid')) {
            return 'hybrid';
        }
        
        if (str_contains($makeModel, 'tesla') || str_contains($makeModel, 'electric')) {
            return 'electric';
        }
        
        if (str_contains($makeModel, 'truck') || str_contains($makeModel, 'lorry') || str_contains($makeModel, 'bus')) {
            return 'diesel';
        }
        
        // Default to petrol for most vehicles
        return rand(1, 10) > 7 ? 'diesel' : 'petrol';
    }

    /**
     * Generate realistic fuel amounts based on fuel type
     */
    private function generateFuelAmount(string $fuelType): float
    {
        switch ($fuelType) {
            case 'electric':
                return 0; // Electric vehicles don't use liquid fuel
            case 'hybrid':
                return rand(20, 45); // Hybrids use less fuel
            case 'diesel':
                return rand(40, 80); // Larger vehicles, bigger tanks
            case 'petrol':
            default:
                return rand(25, 60); // Standard petrol vehicles
        }
    }

    /**
     * Get fuel price per liter based on type and date
     */
    private function getFuelPrice(string $fuelType, Carbon $date): float
    {
        // Base prices in KES (Kenyan Shillings)
        $basePrices = [
            'petrol' => 180.0,
            'diesel' => 165.0,
            'hybrid' => 180.0,
            'electric' => 0.0, // Electric charging would be different
        ];
        
        $basePrice = $basePrices[$fuelType] ?? 180.0;
        
        // Add some price variation based on date (older = slightly cheaper)
        $daysAgo = $date->diffInDays(Carbon::now());
        $priceVariation = ($daysAgo / 180) * 20; // Up to 20 KES variation over 6 months
        
        // Add random daily variation
        $dailyVariation = rand(-10, 15);
        
        return max($basePrice - $priceVariation + $dailyVariation, 100); // Minimum 100 KES
    }

    /**
     * Generate random notes for fuel logs
     */
    private function generateNotes(): ?string
    {
        $notes = [
            null, // No notes most of the time
            null,
            null,
            'Full tank',
            'Emergency refuel',
            'Long distance trip',
            'Regular weekly fill-up',
            'Fuel card used',
            'Cash payment',
            'Receipt attached',
            'Low fuel warning',
            'Highway refuel',
        ];

        return $notes[array_rand($notes)];
    }
}