<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Vehicle;
use App\Models\User;
use App\Models\Maintenance;
use App\Models\MaintenanceSchedule;
use App\Models\MaintenancePart;
use Carbon\Carbon;

class MaintenanceWorkflowSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get some vehicles and users for the maintenance records
        $vehicles = Vehicle::take(10)->get();
        $users = User::take(5)->get();
        
        if ($vehicles->isEmpty() || $users->isEmpty()) {
            $this->command->warn('No vehicles or users found. Please run VehicleSeeder and UserSeeder first.');
            return;
        }

        $this->command->info('Creating maintenance schedules...');
        $this->createMaintenanceSchedules($vehicles, $users);
        
        $this->command->info('Creating maintenance records...');
        $this->createMaintenanceRecords($vehicles, $users);
        
        $this->command->info('Creating maintenance parts...');
        $this->createMaintenanceParts();
        
        $this->command->info('Maintenance workflow seeding completed!');
    }

    /**
     * Create maintenance schedules for vehicles
     */
    private function createMaintenanceSchedules($vehicles, $users): void
    {
        $scheduleTemplates = [
            [
                'schedule_name' => 'Oil Change Service',
                'maintenance_type' => 'oil_change',
                'frequency_type' => 'both',
                'frequency_mileage' => 5000,
                'frequency_days' => 90,
                'estimated_cost' => 75.00,
                'description' => 'Regular oil and filter change service'
            ],
            [
                'schedule_name' => 'Tire Rotation',
                'maintenance_type' => 'tire_rotation',
                'frequency_type' => 'mileage',
                'frequency_mileage' => 8000,
                'estimated_cost' => 50.00,
                'description' => 'Rotate tires to ensure even wear'
            ],
            [
                'schedule_name' => 'Brake Inspection',
                'maintenance_type' => 'brake_inspection',
                'frequency_type' => 'time',
                'frequency_days' => 180,
                'estimated_cost' => 125.00,
                'description' => 'Comprehensive brake system inspection'
            ],
            [
                'schedule_name' => 'Annual Inspection',
                'maintenance_type' => 'inspection',
                'frequency_type' => 'time',
                'frequency_days' => 365,
                'estimated_cost' => 200.00,
                'description' => 'Annual vehicle safety and emissions inspection'
            ],
            [
                'schedule_name' => 'Transmission Service',
                'maintenance_type' => 'transmission_service',
                'frequency_type' => 'mileage',
                'frequency_mileage' => 30000,
                'estimated_cost' => 350.00,
                'description' => 'Transmission fluid change and inspection'
            ]
        ];

        foreach ($vehicles as $vehicle) {
            foreach ($scheduleTemplates as $template) {
                // Calculate initial due dates based on current mileage
                $currentMileage = $vehicle->current_mileage ?? rand(10000, 80000);
                $lastPerformed = now()->subDays(rand(30, 200));
                
                $schedule = new MaintenanceSchedule($template);
                $schedule->vehicle_id = $vehicle->id;
                $schedule->created_by = $users->random()->id;
                $schedule->last_performed = $lastPerformed;
                
                // Calculate next due dates
                if ($template['frequency_type'] === 'time' || $template['frequency_type'] === 'both') {
                    $schedule->next_due_date = $lastPerformed->copy()->addDays($template['frequency_days'] ?? 90);
                }
                
                if ($template['frequency_type'] === 'mileage' || $template['frequency_type'] === 'both') {
                    $schedule->next_due_mileage = $currentMileage + ($template['frequency_mileage'] ?? 5000);
                }
                
                $schedule->save();
            }
        }
    }

    /**
     * Create various maintenance records
     */
    private function createMaintenanceRecords($vehicles, $users): void
    {
        $maintenanceTypes = [
            'oil_change' => 'Oil Change',
            'tire_replacement' => 'Tire Replacement',
            'brake_service' => 'Brake Service',
            'engine_repair' => 'Engine Repair',
            'transmission_service' => 'Transmission Service',
            'electrical_repair' => 'Electrical Repair',
            'air_conditioning' => 'Air Conditioning Service',
            'suspension_repair' => 'Suspension Repair',
            'preventive' => 'Preventive Maintenance',
            'emergency' => 'Emergency Repair'
        ];

        $statuses = ['completed', 'in_progress', 'pending', 'cancelled'];
        $priorities = ['low', 'medium', 'high', 'urgent'];
        
        $serviceProviders = [
            'AutoCare Plus',
            'Quick Lube Express',
            'Professional Auto Service',
            'Fleet Maintenance Solutions',
            'Certified Auto Repair'
        ];

        foreach ($vehicles as $vehicle) {
            // Create 3-8 maintenance records per vehicle
            $recordCount = rand(3, 8);
            
            for ($i = 0; $i < $recordCount; $i++) {
                $maintenanceType = array_rand($maintenanceTypes);
                $status = $statuses[array_rand($statuses)];
                $priority = $priorities[array_rand($priorities)];
                
                $scheduledDate = now()->subDays(rand(1, 365));
                $completedDate = $status === 'completed' ? $scheduledDate->copy()->addDays(rand(0, 3)) : null;
                
                $estimatedCost = rand(50, 1500);
                $actualCost = $status === 'completed' ? $estimatedCost + rand(-100, 200) : null;
                
                $maintenance = Maintenance::create([
                    'vehicle_id' => $vehicle->id,
                    'maintenance_type' => $maintenanceType,
                    'title' => $maintenanceTypes[$maintenanceType] . ' - ' . $vehicle->registration_number,
                    'description' => $this->getMaintenanceDescription($maintenanceType),
                    'scheduled_date' => $scheduledDate,
                    'completed_date' => $completedDate,
                    'priority' => $priority,
                    'status' => $status,
                    'estimated_cost' => $estimatedCost,
                    'actual_cost' => $actualCost,
                    'estimated_duration' => rand(1, 8), // hours
                    'actual_duration' => $status === 'completed' ? rand(1, 10) : null,
                    'mileage_at_service' => rand(10000, 100000),
                    'next_service_mileage' => rand(15000, 105000),
                    'service_provider' => $serviceProviders[array_rand($serviceProviders)],
                    'location' => 'Service Bay ' . rand(1, 10),
                    'contact_person' => 'Service Manager',
                    'contact_phone' => '555-' . rand(1000, 9999),
                    'vendor_invoice_number' => 'INV-' . rand(10000, 99999),
                    'work_performed' => $this->getWorkPerformed($maintenanceType),
                    'parts_replaced' => $this->getPartsReplaced($maintenanceType),
                    'quality_rating' => $status === 'completed' ? rand(3, 5) : null,
                    'warranty_period_months' => rand(3, 24),
                    'warranty_expiry_date' => now()->addMonths(rand(3, 24)),
                    'created_by' => $users->random()->id,
                    'assigned_to' => $users->random()->id,
                    'approved_by' => $status !== 'pending' ? $users->random()->id : null,
                    'approved_at' => $status !== 'pending' ? $scheduledDate->copy()->subDays(1) : null,
                ]);
            }
        }
    }

    /**
     * Create maintenance parts
     */
    private function createMaintenanceParts(): void
    {
        $maintenances = Maintenance::all();
        $users = User::all();

        foreach ($maintenances as $maintenance) {
            // Create 1-5 parts per maintenance
            $partCount = rand(1, 5);
            
            for ($i = 0; $i < $partCount; $i++) {
                $partData = $this->getRandomPart($maintenance->maintenance_type);
                
                MaintenancePart::create([
                    'maintenance_id' => $maintenance->id,
                    'part_name' => $partData['name'],
                    'part_number' => $partData['number'],
                    'quantity' => $partData['quantity'],
                    'unit_cost' => $partData['unit_cost'],
                    'supplier' => $partData['supplier'],
                    'warranty_period' => $partData['warranty'],
                    'notes' => $partData['notes'] ?? null,
                ]);
            }
        }
    }

    /**
     * Get maintenance description based on type
     */
    private function getMaintenanceDescription($type): string
    {
        $descriptions = [
            'oil_change' => 'Regular oil and filter change service to maintain engine performance',
            'tire_replacement' => 'Replace worn tires to ensure safe driving conditions',
            'brake_service' => 'Brake pad replacement and rotor resurfacing for optimal stopping power',
            'engine_repair' => 'Engine diagnostic and repair to address performance issues',
            'transmission_service' => 'Transmission fluid change and system inspection',
            'electrical_repair' => 'Electrical system diagnosis and repair',
            'air_conditioning' => 'A/C system service and refrigerant recharge',
            'suspension_repair' => 'Suspension component replacement and alignment',
            'preventive' => 'Scheduled preventive maintenance to prevent future issues',
            'emergency' => 'Emergency repair to address immediate safety concerns'
        ];

        return $descriptions[$type] ?? 'General maintenance service';
    }

    /**
     * Get work performed description
     */
    private function getWorkPerformed($type): string
    {
        $work = [
            'oil_change' => 'Changed engine oil, replaced oil filter, checked fluid levels',
            'tire_replacement' => 'Removed old tires, mounted new tires, balanced wheels',
            'brake_service' => 'Replaced brake pads, resurfaced rotors, bled brake system',
            'engine_repair' => 'Diagnosed engine issue, replaced faulty components, tested performance',
            'transmission_service' => 'Drained transmission fluid, replaced filter, refilled with new fluid',
            'electrical_repair' => 'Diagnosed electrical fault, repaired wiring, tested all systems',
            'air_conditioning' => 'Recharged refrigerant, replaced cabin filter, tested cooling performance',
            'suspension_repair' => 'Replaced shock absorbers, performed wheel alignment',
            'preventive' => 'Performed multi-point inspection, replaced worn components',
            'emergency' => 'Addressed immediate safety issue, performed emergency repairs'
        ];

        return $work[$type] ?? 'Performed required maintenance work';
    }

    /**
     * Get parts replaced description
     */
    private function getPartsReplaced($type): string
    {
        $parts = [
            'oil_change' => 'Engine oil, oil filter',
            'tire_replacement' => 'Tires (4), valve stems',
            'brake_service' => 'Brake pads, brake rotors',
            'engine_repair' => 'Spark plugs, air filter, fuel filter',
            'transmission_service' => 'Transmission fluid, transmission filter',
            'electrical_repair' => 'Fuses, wiring harness, battery',
            'air_conditioning' => 'Cabin filter, refrigerant',
            'suspension_repair' => 'Shock absorbers, strut mounts',
            'preventive' => 'Various filters, fluids, belts',
            'emergency' => 'Emergency replacement parts'
        ];

        return $parts[$type] ?? 'Various maintenance parts';
    }

    /**
     * Get random part data based on maintenance type
     */
    private function getRandomPart($maintenanceType): array
    {
        $parts = [
            'oil_change' => [
                ['name' => 'Engine Oil', 'number' => 'OIL-5W30-5L', 'quantity' => 1, 'unit_cost' => 35.00, 'supplier' => 'AutoParts Plus', 'warranty' => '6 months'],
                ['name' => 'Oil Filter', 'number' => 'OF-12345', 'quantity' => 1, 'unit_cost' => 12.50, 'supplier' => 'FilterTech', 'warranty' => '6 months'],
            ],
            'tire_replacement' => [
                ['name' => 'All-Season Tire', 'number' => 'TIRE-225-60R16', 'quantity' => 4, 'unit_cost' => 125.00, 'supplier' => 'TireMart', 'warranty' => '24 months'],
                ['name' => 'Valve Stem', 'number' => 'VS-RUBBER', 'quantity' => 4, 'unit_cost' => 3.50, 'supplier' => 'TireMart', 'warranty' => '12 months'],
            ],
            'brake_service' => [
                ['name' => 'Brake Pads', 'number' => 'BP-CERAMIC-F', 'quantity' => 1, 'unit_cost' => 85.00, 'supplier' => 'BrakePro', 'warranty' => '18 months'],
                ['name' => 'Brake Rotor', 'number' => 'BR-VENTED-F', 'quantity' => 2, 'unit_cost' => 65.00, 'supplier' => 'BrakePro', 'warranty' => '18 months'],
            ],
        ];

        $defaultParts = [
            ['name' => 'Generic Part', 'number' => 'GP-' . rand(1000, 9999), 'quantity' => 1, 'unit_cost' => rand(10, 200), 'supplier' => 'Parts Supplier', 'warranty' => '12 months'],
        ];

        $typeParts = $parts[$maintenanceType] ?? $defaultParts;
        return $typeParts[array_rand($typeParts)];
    }
}