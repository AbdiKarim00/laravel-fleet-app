<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Role;
use App\Models\User;

class RolePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $defaultPermissions = config('permissions.default_permissions');
        
        // Create or update roles with their default permissions
        foreach ($defaultPermissions as $roleName => $permissions) {
            $role = Role::firstOrCreate(
                ['name' => $roleName],
                [
                    'description' => $this->getRoleDescription($roleName),
                    'permissions' => $permissions
                ]
            );
            
            // Update permissions if role already exists
            if (!$role->wasRecentlyCreated) {
                $role->update(['permissions' => $permissions]);
            }
            
            $this->command->info("Role '{$roleName}' created/updated with " . count($permissions) . " permissions.");
        }
        
        // Update existing users to use the new role system
        $this->updateUserRoles();
    }
    
    /**
     * Get role description based on role name
     */
    private function getRoleDescription(string $roleName): string
    {
        return match($roleName) {
            'system_admin' => 'Full system administrator with complete access to all features and settings.',
            'transport_officer' => 'Manages fleet operations, vehicles, drivers, and transportation logistics.',
            'operational_admin' => 'Handles day-to-day operations, user management, and system configuration.',
            'driver' => 'Vehicle operator with access to driving-related features and basic system functions.',
            'employee' => 'Standard user with basic access to request management and personal features.',
            default => 'Custom role with specific permissions assigned by administrators.',
        };
    }
    
    /**
     * Update existing users to use the new role system
     */
    private function updateUserRoles(): void
    {
        $users = User::whereNull('role_id')->get();
        
        foreach ($users as $user) {
            // Map old role field to new role_id
            if ($user->role) {
                $role = Role::where('name', $user->role)->first();
                if ($role) {
                    $user->update(['role_id' => $role->id]);
                    $this->command->info("Updated user '{$user->name}' to use role ID {$role->id}");
                }
            }
        }
    }
}