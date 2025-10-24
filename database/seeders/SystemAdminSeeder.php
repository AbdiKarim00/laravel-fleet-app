<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Role;
use Illuminate\Support\Facades\Hash;

class SystemAdminSeeder extends Seeder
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

        // Create system admin user
        $adminUser = User::firstOrCreate(
            ['email' => 'admin@system.local'],
            [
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
                'personal_number' => 'SYS001'
            ]
        );

        $this->command->info('System administrator created successfully:');
        $this->command->info('Email: admin@system.local');
        $this->command->info('Password: admin123');
        $this->command->info('Role: System Administrator');
        $this->command->warn('Please change the default password after first login!');
    }
}