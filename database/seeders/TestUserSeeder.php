<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Role;
use Illuminate\Support\Facades\Hash;

class TestUserSeeder extends Seeder
{
    public function run()
    {
        // Temporarily disable audit logging for seeding
        $originalAuditConfig = config('audit.enabled', true);
        config(['audit.enabled' => false]);
        
        try {
            // Get roles
            $systemAdminRole = Role::where('name', 'system_admin')->first();
            $employeeRole = Role::where('name', 'employee')->first();
            
            if (!$systemAdminRole || !$employeeRole) {
                echo "Required roles not found. Please run RoleSeeder first.\n";
                return;
            }

            // Check if users already exist
            if (!User::where('email', 'admin@test.com')->exists()) {
                User::withoutEvents(function () use ($systemAdminRole) {
                    User::create([
                        'name' => 'Test Admin',
                        'email' => 'admin@test.com',
                        'personal_number' => 'ADMIN001',
                        'role_id' => $systemAdminRole->id,
                        'permissions' => ['*'],
                        'is_active' => true,
                        'password' => Hash::make('password'),
                        'email_verified_at' => now(),
                    ]);
                });
            }

            if (!User::where('email', 'user@test.com')->exists()) {
                User::withoutEvents(function () use ($employeeRole) {
                    User::create([
                        'name' => 'Test User',
                        'email' => 'user@test.com',
                        'personal_number' => 'USER001',
                        'role_id' => $employeeRole->id,
                        'permissions' => ['dashboard.view'],
                        'is_active' => true,
                        'password' => Hash::make('password'),
                        'email_verified_at' => now(),
                    ]);
                });
            }

            echo "Test users created or already exist:\n";
            echo "Admin: admin@test.com / password (Role: {$systemAdminRole->name})\n";
            echo "User: user@test.com / password (Role: {$employeeRole->name})\n";
            
        } finally {
            // Restore original audit configuration
            config(['audit.enabled' => $originalAuditConfig]);
        }
    }
}