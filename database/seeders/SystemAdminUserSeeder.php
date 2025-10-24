<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Role;
use Illuminate\Support\Facades\Hash;

class SystemAdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get the system_admin role
        $systemAdminRole = Role::where('name', 'system_admin')->first();
        
        if (!$systemAdminRole) {
            $this->command->error('System admin role not found. Please run RoleSeeder first.');
            return;
        }

        // Check if admin@system.local already exists
        $existingAdmin = User::where('email', 'admin@system.local')->first();
        if ($existingAdmin) {
            // Update existing user to system admin
            $existingAdmin->update([
                'role_id' => $systemAdminRole->id,
                'is_active' => true,
            ]);
            $adminUser = $existingAdmin;
            $this->command->info('Updated existing admin@system.local to system admin role');
        } else {
            // Create new system admin user
            $adminUser = User::create([
                'name' => 'System Administrator',
                'email' => 'admin@system.local',
                'password' => Hash::make('admin123'),
                'role_id' => $systemAdminRole->id,
                'permissions' => json_encode([
                    'system.manage',
                    'users.manage',
                    'roles.manage',
                    'settings.manage',
                    'reports.manage',
                    'exports.manage',
                    'security.manage'
                ]),
                'is_active' => true,
                'email_verified_at' => now(),
                'department' => 'IT Administration',
                'phone' => '+1-555-0100',
                'personal_number' => 'ADMIN001'
            ]);
        }

        // Check if admin@test.com already exists
        $existingTestAdmin = User::where('email', 'admin@test.com')->first();
        if ($existingTestAdmin) {
            // Update existing user to system admin
            $existingTestAdmin->update([
                'role_id' => $systemAdminRole->id,
                'is_active' => true,
            ]);
            $testAdmin = $existingTestAdmin;
            $this->command->info('Updated existing admin@test.com to system admin role');
        } else {
            // Create new test admin user
            $testAdmin = User::create([
                'name' => 'Test System Admin',
                'email' => 'admin@test.com',
                'password' => Hash::make('password'),
                'role_id' => $systemAdminRole->id,
                'permissions' => json_encode([
                    'system.manage',
                    'users.manage',
                    'roles.manage',
                    'settings.manage',
                    'reports.manage',
                    'exports.manage',
                    'security.manage'
                ]),
                'is_active' => true,
                'email_verified_at' => now(),
                'department' => 'IT Administration',
                'phone' => '+1-555-0101',
                'personal_number' => 'ADMIN002'
            ]);
        }

        $this->command->info('System administrators created successfully:');
        $this->command->info('Login using Personal Number and Password:');
        $this->command->info('1. Personal Number: ADMIN001 | Password: admin123');
        $this->command->info('2. Personal Number: ADMIN002 | Password: password');
        $this->command->info('Role: System Administrator');
        $this->command->warn('Note: Login uses Personal Number (not email) as username');
        $this->command->warn('Please change the default passwords after first login!');
    }
}