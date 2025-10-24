<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleDocument;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class VehicleDocumentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Clear existing data
        VehicleDocument::query()->delete();

        // Get all vehicles and users to associate with documents
        $vehicles = Vehicle::all();
        $users = User::all();

        if ($vehicles->isEmpty() || $users->isEmpty()) {
            $this->command->warn('No vehicles or users found. Please run VehicleSeeder and UserSeeder first.');
            return;
        }

        $this->command->info('Seeding vehicle documents...');
        $bar = $this->command->getOutput()->createProgressBar($vehicles->count() * 5);
        $bar->start();

        foreach ($vehicles as $vehicle) {
            // Create at least one of each document type for each vehicle
            
            // Insurance document (approved, not expired)
            VehicleDocument::factory()
                ->for($vehicle)
                ->type(VehicleDocument::TYPE_INSURANCE)
                ->approved()
                ->state(['expiry_date' => now()->addMonths(6)])
                ->create();
            $bar->advance();

            // Registration document (approved, not expired)
            VehicleDocument::factory()
                ->for($vehicle)
                ->type(VehicleDocument::TYPE_REGISTRATION)
                ->approved()
                ->state(['expiry_date' => now()->addYear()])
                ->create();
            $bar->advance();

            // Inspection document (pending approval)
            VehicleDocument::factory()
                ->for($vehicle)
                ->type(VehicleDocument::TYPE_INSPECTION)
                ->pending()
                ->state(['expiry_date' => now()->addMonths(3)])
                ->create();
            $bar->advance();

            // Maintenance document (approved, expiring soon)
            VehicleDocument::factory()
                ->for($vehicle)
                ->type(VehicleDocument::TYPE_MAINTENANCE)
                ->approved()
                ->expiringSoon(15) // Expires in 15 days
                ->create();
            $bar->advance();

            // Other document (expired)
            VehicleDocument::factory()
                ->for($vehicle)
                ->type(VehicleDocument::TYPE_OTHER)
                ->expired()
                ->create();
            $bar->advance();
        }

        $bar->finish();
        $this->command->newLine();
        $this->command->info('Successfully seeded vehicle documents.');

        // Update document counts on vehicles
        $this->command->info('Updating document counts on vehicles...');
        $vehicles->each->refresh();
        
        $this->command->info('Vehicle document seeding completed!');
    }
}
