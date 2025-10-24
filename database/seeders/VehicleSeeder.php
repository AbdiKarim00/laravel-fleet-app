<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Vehicle;
use Carbon\Carbon;

class VehicleSeeder extends Seeder
{
    public function run()
    {
        $vehicles = [
            // Executive Vehicles
            [
                'registration_number' => 'KCA 001A',
                'make_model' => 'Toyota Land Cruiser V8',
                'type' => 'suv',
                'engine_number' => 'LC200-001',
                'chassis_number' => 'JTMHY05J7E4001001',
                'year_of_purchase' => 2023,
                'current_location' => 'Nairobi HQ',
                'status' => Vehicle::STATUS_ACTIVE,
                'asset_condition' => Vehicle::CONDITION_SERVICEABLE,
                'amount' => 8500000,
                'fuel_type' => 'petrol',
                'current_mileage' => 15000,
                'service_interval_km' => 10000,
                'next_maintenance_due' => Carbon::now()->addDays(30),
                'insurance_expiry_date' => Carbon::now()->addMonths(8),
                'insurance_provider' => 'Jubilee Insurance',
                'responsible_officer' => 'Transport Manager',
                'notes' => 'Executive vehicle for senior management',
            ],
            [
                'registration_number' => 'KCA 002B',
                'make_model' => 'Mercedes-Benz E-Class',
                'type' => 'sedan',
                'engine_number' => 'MB-E350-002',
                'chassis_number' => 'WDDHF8JB1EA002002',
                'year_of_purchase' => 2022,
                'current_location' => 'Nairobi HQ',
                'status' => Vehicle::STATUS_ACTIVE,
                'asset_condition' => Vehicle::CONDITION_SERVICEABLE,
                'amount' => 7200000,
                'fuel_type' => 'petrol',
                'current_mileage' => 28000,
                'service_interval_km' => 15000,
                'next_maintenance_due' => Carbon::now()->addDays(45),
                'insurance_expiry_date' => Carbon::now()->addMonths(6),
                'insurance_provider' => 'APA Insurance',
                'responsible_officer' => 'Transport Manager',
                'notes' => 'Executive sedan for official functions',
            ],

            // Field Work Vehicles
            [
                'registration_number' => 'KBZ 101C',
                'make_model' => 'Toyota Hilux Double Cab',
                'type' => 'pickup',
                'engine_number' => 'HIL-2KD-101',
                'chassis_number' => 'AHTFR22G005101101',
                'year_of_purchase' => 2021,
                'current_location' => 'Nakuru Office',
                'status' => Vehicle::STATUS_ACTIVE,
                'asset_condition' => Vehicle::CONDITION_SERVICEABLE,
                'amount' => 4500000,
                'fuel_type' => 'diesel',
                'current_mileage' => 85000,
                'service_interval_km' => 10000,
                'next_maintenance_due' => Carbon::now()->addDays(15),
                'insurance_expiry_date' => Carbon::now()->addMonths(4),
                'insurance_provider' => 'Britam Insurance',
                'responsible_officer' => 'Field Operations Manager',
                'notes' => 'Field inspection vehicle for agricultural projects',
            ],
            [
                'registration_number' => 'KBZ 102D',
                'make_model' => 'Isuzu D-Max',
                'type' => 'pickup',
                'engine_number' => 'DMAX-4JK1-102',
                'chassis_number' => 'MPATFS85HM0102102',
                'year_of_purchase' => 2020,
                'current_location' => 'Mombasa Office',
                'status' => Vehicle::STATUS_ACTIVE,
                'asset_condition' => Vehicle::CONDITION_SERVICEABLE,
                'amount' => 3800000,
                'fuel_type' => 'diesel',
                'current_mileage' => 120000,
                'service_interval_km' => 10000,
                'next_maintenance_due' => Carbon::now()->addDays(60),
                'insurance_expiry_date' => Carbon::now()->addMonths(10),
                'insurance_provider' => 'UAP Insurance',
                'responsible_officer' => 'Coastal Region Manager',
                'notes' => 'Coastal region field operations vehicle',
            ],

            // Standard Office Vehicles
            [
                'registration_number' => 'KAA 201E',
                'make_model' => 'Toyota Corolla',
                'type' => 'sedan',
                'engine_number' => 'COR-1NZ-201',
                'chassis_number' => 'JTDBR32E305201201',
                'year_of_purchase' => 2019,
                'current_location' => 'Nairobi HQ',
                'status' => Vehicle::STATUS_ACTIVE,
                'asset_condition' => Vehicle::CONDITION_SERVICEABLE,
                'amount' => 2800000,
                'fuel_type' => 'petrol',
                'current_mileage' => 95000,
                'service_interval_km' => 10000,
                'next_maintenance_due' => Carbon::now()->addDays(20),
                'insurance_expiry_date' => Carbon::now()->addMonths(7),
                'insurance_provider' => 'Jubilee Insurance',
                'responsible_officer' => 'Admin Manager',
                'notes' => 'General office use vehicle',
            ],
            [
                'registration_number' => 'KAA 202F',
                'make_model' => 'Nissan Sentra',
                'type' => 'sedan',
                'engine_number' => 'SEN-HR16-202',
                'chassis_number' => '3N1AB7AP8KY202202',
                'year_of_purchase' => 2018,
                'current_location' => 'Kisumu Office',
                'status' => Vehicle::STATUS_ACTIVE,
                'asset_condition' => Vehicle::CONDITION_SERVICEABLE,
                'amount' => 2400000,
                'fuel_type' => 'petrol',
                'current_mileage' => 110000,
                'service_interval_km' => 10000,
                'next_maintenance_due' => Carbon::now()->addDays(10),
                'insurance_expiry_date' => Carbon::now()->addMonths(3),
                'insurance_provider' => 'APA Insurance',
                'responsible_officer' => 'Western Region Manager',
                'notes' => 'Regional office vehicle for Kisumu operations',
            ],

            // Utility Vehicles
            [
                'registration_number' => 'KBX 301G',
                'make_model' => 'Toyota Hiace Van',
                'type' => 'van',
                'engine_number' => 'HAC-2TR-301',
                'chassis_number' => 'JTFHX05P0E5301301',
                'year_of_purchase' => 2017,
                'current_location' => 'Nairobi HQ',
                'status' => Vehicle::STATUS_ACTIVE,
                'asset_condition' => Vehicle::CONDITION_SERVICEABLE,
                'amount' => 3200000,
                'fuel_type' => 'petrol',
                'current_mileage' => 180000,
                'service_interval_km' => 10000,
                'next_maintenance_due' => Carbon::now()->addDays(5),
                'insurance_expiry_date' => Carbon::now()->addMonths(9),
                'insurance_provider' => 'Britam Insurance',
                'responsible_officer' => 'Logistics Manager',
                'notes' => 'Staff transport and equipment delivery',
            ],
            [
                'registration_number' => 'KBX 302H',
                'make_model' => 'Mitsubishi Canter Truck',
                'type' => 'truck',
                'engine_number' => 'CAN-4M50-302',
                'chassis_number' => 'MK618KS3M0H302302',
                'year_of_purchase' => 2016,
                'current_location' => 'Eldoret Depot',
                'status' => Vehicle::STATUS_ACTIVE,
                'asset_condition' => Vehicle::CONDITION_SERVICEABLE,
                'amount' => 4800000,
                'fuel_type' => 'diesel',
                'current_mileage' => 250000,
                'service_interval_km' => 15000,
                'next_maintenance_due' => Carbon::now()->addDays(25),
                'insurance_expiry_date' => Carbon::now()->addMonths(5),
                'insurance_provider' => 'UAP Insurance',
                'responsible_officer' => 'Rift Valley Operations Manager',
                'notes' => 'Heavy equipment and supplies transport',
            ],

            // Vehicles needing maintenance
            [
                'registration_number' => 'KAA 401I',
                'make_model' => 'Toyota Prado',
                'type' => 'suv',
                'engine_number' => 'PRD-1GR-401',
                'chassis_number' => 'JTEBX3FJ8EK401401',
                'year_of_purchase' => 2015,
                'current_location' => 'Nairobi HQ',
                'status' => Vehicle::STATUS_MAINTENANCE,
                'asset_condition' => Vehicle::CONDITION_UNSERVICEABLE,
                'amount' => 5500000,
                'fuel_type' => 'petrol',
                'current_mileage' => 200000,
                'service_interval_km' => 10000,
                'next_maintenance_due' => Carbon::now()->subDays(10),
                'insurance_expiry_date' => Carbon::now()->addMonths(2),
                'insurance_provider' => 'Jubilee Insurance',
                'responsible_officer' => 'Transport Manager',
                'notes' => 'Currently undergoing major service - transmission repair',
            ],
            [
                'registration_number' => 'KBZ 501J',
                'make_model' => 'Ford Ranger',
                'type' => 'pickup',
                'engine_number' => 'RAN-TDCI-501',
                'chassis_number' => 'AFBXXWPD8G6501501',
                'year_of_purchase' => 2014,
                'current_location' => 'Meru Workshop',
                'status' => Vehicle::STATUS_MAINTENANCE,
                'asset_condition' => Vehicle::CONDITION_UNSERVICEABLE,
                'amount' => 3500000,
                'fuel_type' => 'diesel',
                'current_mileage' => 280000,
                'service_interval_km' => 10000,
                'next_maintenance_due' => Carbon::now()->subDays(30),
                'insurance_expiry_date' => Carbon::now()->addMonths(1),
                'insurance_provider' => 'APA Insurance',
                'responsible_officer' => 'Eastern Region Manager',
                'notes' => 'Engine overhaul in progress - estimated completion 2 weeks',
            ],
        ];

        $created = 0;
        foreach ($vehicles as $vehicleData) {
            // Check if vehicle already exists by registration number
            $existingVehicle = Vehicle::where('registration_number', $vehicleData['registration_number'])->first();

            if (!$existingVehicle) {
                Vehicle::create($vehicleData);
                $created++;
            } else {
                // Update existing vehicle data
                $existingVehicle->update($vehicleData);
                $this->command->info("Updated existing vehicle: {$vehicleData['registration_number']}");
            }
        }

        $this->command->info('Created ' . $created . ' new vehicles');
    }
}
