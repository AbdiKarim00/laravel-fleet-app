<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class TestUsersSeeder extends Seeder
{
    public function run()
    {
        $testUsers = [
            [
                'name' => 'Transport Manager',
                'email' => 'transport.manager@ministry.go.ke',
                'password' => Hash::make('password123'),
                'department' => 'Transport Department',
                'personal_number' => 'TM001',
                'phone' => '+254722000001',
                'is_active' => true,
            ],
            [
                'name' => 'Transport Officer',
                'email' => 'transport.officer@ministry.go.ke',
                'password' => Hash::make('password123'),
                'department' => 'Transport Department',
                'personal_number' => 'TO001',
                'phone' => '+254722000002',
                'is_active' => true,
            ],
            [
                'name' => 'Department Head - Agriculture',
                'email' => 'agri.head@ministry.go.ke',
                'password' => Hash::make('password123'),
                'department' => 'Agriculture Department',
                'personal_number' => 'AH001',
                'phone' => '+254722000003',
                'is_active' => true,
            ],
            [
                'name' => 'Finance Officer',
                'email' => 'finance.officer@ministry.go.ke',
                'password' => Hash::make('password123'),
                'department' => 'Finance Department',
                'personal_number' => 'FO001',
                'phone' => '+254722000004',
                'is_active' => true,
            ],
            [
                'name' => 'Regional Coordinator - Western',
                'email' => 'western.coordinator@ministry.go.ke',
                'password' => Hash::make('password123'),
                'department' => 'Western Region',
                'personal_number' => 'RC001',
                'phone' => '+254722000005',
                'is_active' => true,
            ],
        ];

        foreach ($testUsers as $userData) {
            User::firstOrCreate(
                ['email' => $userData['email']],
                $userData
            );
        }

        $this->command->info('Created ' . count($testUsers) . ' test users');
    }
}