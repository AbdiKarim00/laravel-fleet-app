<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use App\Models\Role;

class ValidateUserRoles extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'users:validate-roles {--fix : Automatically fix issues found}';

    /**
     * The console command description.
     */
    protected $description = 'Validate that all users have proper role_id assignments and fix issues if requested';

    public function handle(): int
    {
        $this->info('🔍 Validating user role assignments...');
        $this->line('');

        $fix = $this->option('fix');
        $issues = [];

        // Check for users without role_id
        $usersWithoutRole = User::whereNull('role_id')->get();
        if ($usersWithoutRole->count() > 0) {
            $issues[] = "Users without role_id: {$usersWithoutRole->count()}";
            $this->warn("❌ Found {$usersWithoutRole->count()} users without role_id");
            
            if ($fix) {
                $this->fixUsersWithoutRole($usersWithoutRole);
            } else {
                foreach ($usersWithoutRole->take(5) as $user) {
                    $this->line("  - {$user->personal_number}: {$user->name} ({$user->email})");
                }
                if ($usersWithoutRole->count() > 5) {
                    $this->line("  ... and " . ($usersWithoutRole->count() - 5) . " more");
                }
            }
        }

        // Check for users with invalid role_id
        $usersWithInvalidRole = User::whereNotNull('role_id')
            ->whereNotExists(function ($query) {
                $query->select('id')
                    ->from('roles')
                    ->whereColumn('roles.id', 'users.role_id');
            })->get();

        if ($usersWithInvalidRole->count() > 0) {
            $issues[] = "Users with invalid role_id: {$usersWithInvalidRole->count()}";
            $this->warn("❌ Found {$usersWithInvalidRole->count()} users with invalid role_id");
            
            if ($fix) {
                $this->fixUsersWithInvalidRole($usersWithInvalidRole);
            } else {
                foreach ($usersWithInvalidRole->take(5) as $user) {
                    $this->line("  - {$user->personal_number}: {$user->name} (role_id: {$user->role_id})");
                }
                if ($usersWithInvalidRole->count() > 5) {
                    $this->line("  ... and " . ($usersWithInvalidRole->count() - 5) . " more");
                }
            }
        }

        // Check for orphaned roles (roles not assigned to any user)
        $orphanedRoles = Role::whereNotExists(function ($query) {
            $query->select('id')
                ->from('users')
                ->whereColumn('users.role_id', 'roles.id');
        })->get();

        if ($orphanedRoles->count() > 0) {
            $this->info("ℹ️  Found {$orphanedRoles->count()} roles not assigned to any users:");
            foreach ($orphanedRoles as $role) {
                $this->line("  - {$role->name}: {$role->description}");
            }
        }

        // Display role distribution
        $this->displayRoleDistribution();

        // Summary
        $this->line('');
        if (empty($issues)) {
            $this->info('✅ All user role assignments are valid!');
        } else {
            $this->error('❌ Issues found:');
            foreach ($issues as $issue) {
                $this->line("  - {$issue}");
            }
            
            if (!$fix) {
                $this->line('');
                $this->info('💡 Run with --fix option to automatically resolve these issues.');
            }
        }

        return empty($issues) ? self::SUCCESS : self::FAILURE;
    }

    private function fixUsersWithoutRole($users): void
    {
        $employeeRole = Role::where('name', 'employee')->first();
        
        if (!$employeeRole) {
            $this->error('Cannot fix: Employee role not found. Please run role seeder first.');
            return;
        }

        $this->info("🔧 Fixing users without role_id...");
        
        foreach ($users as $user) {
            $user->update(['role_id' => $employeeRole->id]);
            $this->line("  ✅ Fixed {$user->personal_number}: {$user->name} -> employee role");
        }
        
        $this->info("✅ Fixed {$users->count()} users without role_id");
    }

    private function fixUsersWithInvalidRole($users): void
    {
        $employeeRole = Role::where('name', 'employee')->first();
        
        if (!$employeeRole) {
            $this->error('Cannot fix: Employee role not found. Please run role seeder first.');
            return;
        }

        $this->info("🔧 Fixing users with invalid role_id...");
        
        foreach ($users as $user) {
            $oldRoleId = $user->role_id;
            $user->update(['role_id' => $employeeRole->id]);
            $this->line("  ✅ Fixed {$user->personal_number}: {$user->name} (was role_id: {$oldRoleId}) -> employee role");
        }
        
        $this->info("✅ Fixed {$users->count()} users with invalid role_id");
    }

    private function displayRoleDistribution(): void
    {
        $this->line('');
        $this->info('📊 Current Role Distribution:');
        
        $distribution = User::join('roles', 'users.role_id', '=', 'roles.id')
            ->selectRaw('roles.name, roles.description, COUNT(*) as user_count')
            ->groupBy('roles.id', 'roles.name', 'roles.description')
            ->orderBy('user_count', 'desc')
            ->get();

        if ($distribution->isEmpty()) {
            $this->warn('No users with valid roles found.');
            return;
        }

        foreach ($distribution as $role) {
            $this->line("  {$role->name}: {$role->user_count} users ({$role->description})");
        }

        $totalUsers = User::count();
        $usersWithRoles = $distribution->sum('user_count');
        $usersWithoutRoles = $totalUsers - $usersWithRoles;

        $this->line('');
        $this->line("Total users: {$totalUsers}");
        $this->line("Users with valid roles: {$usersWithRoles}");
        
        if ($usersWithoutRoles > 0) {
            $this->warn("Users without valid roles: {$usersWithoutRoles}");
        }
    }
}