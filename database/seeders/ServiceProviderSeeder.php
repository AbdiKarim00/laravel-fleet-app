<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\ServiceProvider;
use App\Models\ServiceProviderWorkOrder;
use App\Models\User;
use App\Models\Vehicle;

class ServiceProviderSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $users = User::take(3)->get();
        $vehicles = Vehicle::take(10)->get();
        
        if ($users->isEmpty()) {
            $this->command->warn('No users found. Please run UserSeeder first.');
            return;
        }

        if ($vehicles->isEmpty()) {
            $this->command->warn('No vehicles found. Please run VehicleSeeder first.');
            return;
        }

        $this->command->info('Creating service providers...');

        $providers = [
            [
                'name' => 'City Auto Garage',
                'contact_person' => 'John Kamau',
                'phone' => '+254 700 123 456',
                'email' => 'info@cityauto.co.ke',
                'address' => 'Plot 123, Industrial Area Road, Industrial Area, Nairobi',
                'location' => 'Industrial Area, Nairobi',
                'services_offered' => ['oil_change', 'brake_service', 'tire_replacement', 'general_maintenance'],
                'notes' => 'Reliable garage with 15 years experience. Specializes in Japanese vehicles.',
            ],
            [
                'name' => 'Quick Fix Motors',
                'contact_person' => 'Mary Wanjiku',
                'phone' => '+254 722 987 654',
                'email' => 'quickfix@gmail.com',
                'address' => 'Mombasa Road, Near Total Petrol Station, Nairobi',
                'location' => 'Mombasa Road, Nairobi',
                'services_offered' => ['engine_repair', 'transmission_service', 'electrical_repair', 'emergency_repair'],
                'notes' => '24/7 emergency service available. Expert in engine diagnostics.',
            ],
            [
                'name' => 'Professional Auto Service',
                'contact_person' => 'Peter Ochieng',
                'phone' => '+254 733 456 789',
                'email' => 'pro.auto@yahoo.com',
                'address' => 'Thika Road, Kasarani, Nairobi',
                'location' => 'Kasarani, Nairobi',
                'services_offered' => ['air_conditioning', 'suspension_repair', 'body_work', 'general_maintenance'],
                'notes' => 'Certified technicians. Warranty on all parts and labor.',
            ],
            [
                'name' => 'Eastlands Motors',
                'contact_person' => 'Samuel Mutua',
                'phone' => '+254 711 234 567',
                'email' => null,
                'address' => 'Jogoo Road, Eastlands, Nairobi',
                'location' => 'Eastlands, Nairobi',
                'services_offered' => ['oil_change', 'tire_replacement', 'brake_service'],
                'notes' => 'Budget-friendly services. Good for routine maintenance.',
            ],
            [
                'name' => 'German Auto Specialists',
                'contact_person' => 'David Kiprop',
                'phone' => '+254 720 345 678',
                'email' => 'german.auto@outlook.com',
                'address' => 'Ngong Road, Karen, Nairobi',
                'location' => 'Karen, Nairobi',
                'services_offered' => ['engine_repair', 'transmission_service', 'electrical_repair', 'air_conditioning'],
                'notes' => 'Specializes in German vehicles (BMW, Mercedes, Audi). Premium service.',
            ],
        ];

        foreach ($providers as $providerData) {
            $provider = ServiceProvider::create([
                ...$providerData,
                'created_by' => $users->random()->id,
            ]);

            // Create some work orders for each provider
            $this->createWorkOrdersForProvider($provider, $users, $vehicles);
        }

        $this->command->info('Service providers created successfully!');
    }

    /**
     * Create sample work orders for a provider
     */
    private function createWorkOrdersForProvider(ServiceProvider $provider, $users, $vehicles): void
    {
        $workOrderCount = rand(3, 8);
        $statuses = ['assigned', 'in_progress', 'completed', 'cancelled'];
        $qualityRatings = [1, 2, 3, 4, 5]; // 1=poor, 5=excellent

        for ($i = 0; $i < $workOrderCount; $i++) {
            $status = $statuses[array_rand($statuses)];
            $assignedDate = now()->subDays(rand(1, 90));
            $expectedDate = $assignedDate->copy()->addDays(rand(1, 7));
            
            $workOrderData = [
                'service_provider_id' => $provider->id,
                'vehicle_id' => $vehicles->random()->id,
                'work_description' => $this->getRandomWorkDescription($provider->services_offered),
                'assigned_date' => $assignedDate->toDateString(),
                'expected_completion_date' => $expectedDate->toDateString(),
                'status' => $status,
                'estimated_cost' => rand(2000, 15000),
                'assigned_by' => $users->random()->id,
            ];

            // Add completion data for completed orders
            if ($status === 'completed') {
                $actualDate = $expectedDate->copy()->addDays(rand(-2, 3));
                $workOrderData['actual_completion_date'] = $actualDate->toDateString();
                $workOrderData['actual_cost'] = $workOrderData['estimated_cost'] + rand(-1000, 2000);
                $workOrderData['quality_rating'] = $qualityRatings[array_rand($qualityRatings)];
                $workOrderData['completion_notes'] = 'Work completed successfully.';
                $workOrderData['completed_by'] = $users->random()->id;
                $workOrderData['completed_at'] = $actualDate;
            }

            ServiceProviderWorkOrder::create($workOrderData);
        }

        // Update provider calculated fields
        $provider->updateCalculatedFields();
    }

    /**
     * Get random work description based on services offered
     */
    private function getRandomWorkDescription(array $services): string
    {
        $descriptions = [
            'oil_change' => 'Engine oil and filter change service',
            'brake_service' => 'Brake pad replacement and system check',
            'tire_replacement' => 'Replace worn tires and wheel balancing',
            'engine_repair' => 'Engine diagnostic and repair work',
            'transmission_service' => 'Transmission fluid change and inspection',
            'electrical_repair' => 'Electrical system diagnosis and repair',
            'air_conditioning' => 'A/C system service and gas refill',
            'suspension_repair' => 'Shock absorber replacement and alignment',
            'body_work' => 'Body repair and painting work',
            'general_maintenance' => 'General vehicle inspection and maintenance',
            'emergency_repair' => 'Emergency breakdown repair service',
        ];

        $availableServices = array_intersect(array_keys($descriptions), $services);
        $selectedService = $availableServices[array_rand($availableServices)];
        
        return $descriptions[$selectedService];
    }
}