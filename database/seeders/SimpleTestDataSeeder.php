<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SimpleTestDataSeeder extends Seeder
{
    public function run(): void
    {
        // Insert test data directly using DB queries to avoid model events
        
        // Create test pools
        DB::table('pools')->insertOrIgnore([
            [
                'id' => 1,
                'name' => 'Main Fleet',
                'location' => 'Nairobi HQ',
                'notes' => 'Primary vehicle pool for government operations',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 2,
                'name' => 'Emergency Fleet',
                'location' => 'Emergency Center',
                'notes' => 'Emergency response vehicles',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        // Create test vehicles
        DB::table('vehicles')->insertOrIgnore([
            [
                'registration_number' => 'KAA 001A',
                'make_model' => 'Toyota Hilux',
                'asset_condition' => 'SERVICEABLE',
                'pool_id' => 1,
                'year_of_purchase' => 2020,
                'engine_number' => 'ENG001',
                'chassis_number' => 'CHS001',
                'amount' => 3500000,
                'current_location' => 'Nairobi HQ',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'registration_number' => 'KAA 002B',
                'make_model' => 'Nissan Patrol',
                'asset_condition' => 'SERVICEABLE',
                'pool_id' => 1,
                'year_of_purchase' => 2019,
                'engine_number' => 'ENG002',
                'chassis_number' => 'CHS002',
                'amount' => 4200000,
                'current_location' => 'Nairobi HQ',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'registration_number' => 'KAA 003C',
                'make_model' => 'Toyota Land Cruiser',
                'asset_condition' => 'UNSERVICEABLE',
                'pool_id' => 2,
                'year_of_purchase' => 2018,
                'engine_number' => 'ENG003',
                'chassis_number' => 'CHS003',
                'amount' => 5000000,
                'current_location' => 'Maintenance Bay',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        // Create test drivers
        DB::table('drivers')->insertOrIgnore([
            [
                'personal_number' => 'DRV001',
                'name' => 'John Kamau',
                'email' => 'john.kamau@transport.go.ke',
                'phone' => '+254700000001',
                'license_number' => 'DL001',
                'license_class' => 'C',
                'license_expiry' => now()->addMonths(6),
                'employment_type' => 'permanent',
                'department' => 'Transport',
                'has_defensive_driving' => true,
                'has_first_aid' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'personal_number' => 'DRV002',
                'name' => 'Mary Wanjiku',
                'email' => 'mary.wanjiku@transport.go.ke',
                'phone' => '+254700000002',
                'license_number' => 'DL002',
                'license_class' => 'B',
                'license_expiry' => now()->addMonths(3),
                'employment_type' => 'contract',
                'department' => 'Transport',
                'has_defensive_driving' => true,
                'has_first_aid' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        // Get the test user ID
        $testUser = DB::table('users')->where('personal_number', 'ADMIN001')->first();
        
        if ($testUser) {
            // Create test requests
            DB::table('requests')->insertOrIgnore([
                [
                    'id' => Str::uuid(),
                    'user_id' => $testUser->id,
                    'title' => 'Vehicle Request for Field Visit',
                    'description' => 'Need vehicle for field inspection in Mombasa',
                    'type' => 'vehicle_request',
                    'status' => 'pending',
                    'priority' => 'medium',
                    'payload' => json_encode([
                        'start_date' => now()->addDays(1)->format('Y-m-d'),
                        'end_date' => now()->addDays(3)->format('Y-m-d'),
                        'destination' => 'Mombasa',
                        'purpose' => 'Field inspection',
                        'vehicle_type' => 'suv',
                        'passenger_count' => 3,
                    ]),
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'id' => Str::uuid(),
                    'user_id' => $testUser->id,
                    'title' => 'Emergency Transport Request',
                    'description' => 'Urgent transport needed for emergency response',
                    'type' => 'vehicle_request',
                    'status' => 'approved',
                    'priority' => 'urgent',
                    'payload' => json_encode([
                        'start_date' => now()->format('Y-m-d'),
                        'end_date' => now()->format('Y-m-d'),
                        'destination' => 'Kisumu',
                        'purpose' => 'Emergency response',
                        'vehicle_type' => 'any',
                        'passenger_count' => 2,
                    ]),
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ]);
        }

        $this->command->info('Simple test data seeded successfully!');
    }
}