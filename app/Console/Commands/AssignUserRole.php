<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use App\Models\Role;

class AssignUserRole extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'users:assign-role 
                            {identifier : User identifier (personal_number or email)}
                            {role : Role name to assign}
                            {--force : Skip confirmation prompts}';

    /**
     * The console command description.
     */
    protected $description = 'Assign a role to an existing user using the relationship system';

    public function handle(): int
    {
        $identifier = $this->argument('identifier');
        $roleName = $this->argument('role');
        $force = $this->option('force');

        // Find user
        $user = User::where('personal_number', $identifier)
            ->orWhere('email', $identifier)
            ->first();

        if (!$user) {
            $this->error("User not found with identifier: {$identifier}");
            return self::FAILURE;
        }

        // Load current role
        $user->load('role');

        // Find target role
        $targetRole = Role::where('name', $roleName)->first();
        if (!$targetRole) {
            $this->error("Role '{$roleName}' not found. Available roles: " . 
                Role::pluck('name')->implode(', '));
            return self::FAILURE;
        }

        // Display current user info
        $this->line('');
        $this->line("👤 User: {$user->name} ({$user->personal_number})");
        $this->line("Email: {$user->email}");
        $this->line("Current Role: " . ($user->role?->name ?? 'No role assigned'));
        $this->line("Target Role: {$targetRole->name} ({$targetRole->description})");
        $this->line('');

        // Check if already has this role
        if ($user->role_id === $targetRole->id) {
            $this->warn("User already has the '{$roleName}' role.");
            return self::SUCCESS;
        }

        // Confirm for sensitive role changes
        if (!$force && $this->requiresConfirmation($user, $targetRole)) {
            $confirm = $this->confirm("Are you sure you want to assign '{$roleName}' role to this user?");
            if (!$confirm) {
                $this->info('Operation cancelled.');
                return self::SUCCESS;
            }
        }

        // Assign role
        $oldRoleName = $user->role?->name ?? 'none';
        $user->update(['role_id' => $targetRole->id]);

        $this->info("✅ Role assignment successful!");
        $this->line("User {$user->personal_number} role changed from '{$oldRoleName}' to '{$roleName}'");

        return self::SUCCESS;
    }

    private function requiresConfirmation(User $user, Role $targetRole): bool
    {
        // Require confirmation for system admin assignments
        if ($targetRole->name === 'system_admin') {
            return true;
        }

        // Require confirmation when removing system admin role
        if ($user->hasRole('system_admin')) {
            return true;
        }

        return false;
    }
}