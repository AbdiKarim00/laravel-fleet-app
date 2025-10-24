<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Create system admin
        User::firstOrCreate(
            ['email' => 'admin@fleetmanagement.com'],
            [
                'name' => 'System Administrator',
                'personal_number' => 'ADMIN001',
                'password' => Hash::make('password'),
                'department' => 'IT',
                'role_id' => 1, // System Admin role
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        // Create transport officer
        User::firstOrCreate(
            ['email' => 'transport@fleetmanagement.com'],
            [
                'name' => 'Transport Officer',
                'personal_number' => 'P0002',
                'password' => Hash::make('password'),
                'department' => 'Transport',
                'role_id' => 2, // Transport Officer role
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        // Create operational admin
        User::firstOrCreate(
            ['email' => 'operations@fleetmanagement.com'],
            [
                'name' => 'Operations Manager',
                'personal_number' => 'P0003',
                'password' => Hash::make('password'),
                'department' => 'Operations',
                'role_id' => 3, // Operational Admin role
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        // Create insurance officer
        User::firstOrCreate(
            ['email' => 'insurance@fleetmanagement.com'],
            [
                'name' => 'Insurance Officer',
                'personal_number' => 'P0004',
                'password' => Hash::make('password'),
                'department' => 'Insurance',
                'role_id' => 4, // Insurance Officer role
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        // Create insurance adjuster
        User::firstOrCreate(
            ['email' => 'adjuster@fleetmanagement.com'],
            [
                'name' => 'Insurance Adjuster',
                'personal_number' => 'P0005',
                'password' => Hash::make('password'),
                'department' => 'Insurance',
                'role_id' => 5, // Insurance Adjuster role
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        // Create maintenance officer
        User::firstOrCreate(
            ['email' => 'maintenance@fleetmanagement.com'],
            [
                'name' => 'Maintenance Officer',
                'personal_number' => 'P0006',
                'password' => Hash::make('password'),
                'department' => 'Maintenance',
                'role_id' => 6, // Maintenance Officer role
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        // Only create additional users if we don't have many users already
        $userCount = User::count();
        if ($userCount < 10) {
            // Create regular users
            User::factory(20)->employee()->create();
            
            // Create drivers
            User::factory(15)->driver()->create();
            
            // Create some inactive users
            User::factory(5)->inactive()->create();
        }
    }
}
