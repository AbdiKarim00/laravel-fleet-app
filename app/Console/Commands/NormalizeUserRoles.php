<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use App\Models\Role;

class NormalizeUserRoles extends Command
{
    /**
     * The name and signature of the console command.
     *
     * --assign-to="PN001,PN002"  Comma-separated personal_numbers or emails to assign to transport_officer (or a role specified by --role)
     * --role=transport_officer   Role to assign to the specified accounts (defaults to transport_officer)
     */
    protected $signature = 'users:normalize-roles {--assign-to=} {--role=transport_officer}';

    /**
     * The console command description.
     */
    protected $description = 'Normalize user role_id values and optionally assign a role to specific accounts using relationship system';

    public function handle(): int
    {
        $this->info('Starting user role normalization...');

        // 1) Ensure all users have valid role_id assignments
        $this->normalizeUserRoles();

        // 2) Optionally assign a specific role to a set of accounts
        $assignList = $this->option('assign-to');
        $targetRoleName = $this->option('role') ?: 'transport_officer';

        if ($assignList) {
            $this->assignRoleToUsers($assignList, $targetRoleName);
        }

        $this->info('Done.');
        return self::SUCCESS;
    }

    /**
     * Normalize users without valid role_id to have employee role
     */
    private function normalizeUserRoles(): void
    {
        // Get the employee role (default role)
        $employeeRole = Role::where('name', 'employee')->first();
        
        if (!$employeeRole) {
            $this->error('Employee role not found in roles table. Please run role seeder first.');
            return;
        }

        // Find users without valid role_id
        $usersWithoutRole = User::whereNull('role_id')
            ->orWhereNotExists(function ($query) {
                $query->select('id')
                    ->from('roles')
                    ->whereColumn('roles.id', 'users.role_id');
            })
            ->count();

        if ($usersWithoutRole > 0) {
            $normalized = User::whereNull('role_id')
                ->orWhereNotExists(function ($query) {
                    $query->select('id')
                        ->from('roles')
                        ->whereColumn('roles.id', 'users.role_id');
                })
                ->update(['role_id' => $employeeRole->id]);

            $this->line("Normalized {$normalized} user(s) to have 'employee' role_id ({$employeeRole->id}).");
        } else {
            $this->line("All users already have valid role_id assignments.");
        }
    }

    /**
     * Assign a specific role to users by identifiers
     */
    private function assignRoleToUsers(string $assignList, string $targetRoleName): void
    {
        // Validate the target role exists
        $targetRole = Role::where('name', $targetRoleName)->first();
        
        if (!$targetRole) {
            $this->error("Role '{$targetRoleName}' not found in roles table. Available roles: " . 
                Role::pluck('name')->implode(', '));
            return;
        }

        $identifiers = collect(explode(',', $assignList))
            ->map(fn ($x) => trim($x))
            ->filter();

        if ($identifiers->isEmpty()) {
            $this->warn('No valid identifiers provided in --assign-to option. Skipping targeted assignment.');
            return;
        }

        // Try to match by personal_number first, fall back to email
        $users = User::whereIn('personal_number', $identifiers)
            ->orWhereIn('email', $identifiers)
            ->get();

        if ($users->isEmpty()) {
            $this->warn("No users found matching identifiers: " . $identifiers->implode(', '));
            return;
        }

        $updated = 0;
        foreach ($users as $user) {
            $oldRoleName = $user->role?->name ?? 'none';
            $user->update(['role_id' => $targetRole->id]);
            $updated++;
            
            $this->line("Updated user {$user->personal_number} ({$user->email}) from '{$oldRoleName}' to '{$targetRoleName}'");
        }

        $this->line("Assigned role '{$targetRoleName}' to {$updated} account(s) matching: " . $identifiers->implode(', '));
    }
}
