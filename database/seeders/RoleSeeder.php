<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Role; // Import the Role model

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $roles = [
            ['name' => 'system_admin', 'description' => 'Full system access and configuration management'],
            ['name' => 'transport_officer', 'description' => 'Fleet management and transportation oversight'],
            ['name' => 'operational_admin', 'description' => 'Daily operations and administrative tasks'],
            ['name' => 'insurance_officer', 'description' => 'Insurance claims management and coordination'],
            ['name' => 'insurance_adjuster', 'description' => 'Insurance claim inspection and assessment'],
            ['name' => 'maintenance_officer', 'description' => 'Vehicle maintenance and repair management'],
            ['name' => 'driver', 'description' => 'Vehicle operation and trip management'],
            ['name' => 'employee', 'description' => 'Basic system access for employees'],
        ];

        foreach ($roles as $roleData) {
            Role::firstOrCreate(['name' => $roleData['name']], $roleData);
        }
    }
}
