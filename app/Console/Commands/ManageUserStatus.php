<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;

class ManageUserStatus extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'users:status 
                            {action : Action to perform (activate, deactivate, status)}
                            {identifier : User identifier (personal_number or email)}';

    /**
     * The console command description.
     */
    protected $description = 'Manage user status (activate/deactivate) or check current status';

    public function handle(): int
    {
        $action = $this->argument('action');
        $identifier = $this->argument('identifier');

        // Validate action
        if (!in_array($action, ['activate', 'deactivate', 'status'])) {
            $this->error('Invalid action. Use: activate, deactivate, or status');
            return self::FAILURE;
        }

        // Find user
        $user = User::where('personal_number', $identifier)
            ->orWhere('email', $identifier)
            ->first();

        if (!$user) {
            $this->error("User not found with identifier: {$identifier}");
            return self::FAILURE;
        }

        // Load role relationship
        $user->load('role');

        // Display current user info
        $this->displayUserInfo($user);

        switch ($action) {
            case 'activate':
                return $this->activateUser($user);
            case 'deactivate':
                return $this->deactivateUser($user);
            case 'status':
                return self::SUCCESS; // Already displayed above
            default:
                return self::FAILURE;
        }
    }

    private function displayUserInfo(User $user): void
    {
        $this->line('');
        $this->line("👤 User Information:");
        $this->line("Name: {$user->name}");
        $this->line("Email: {$user->email}");
        $this->line("Personal Number: {$user->personal_number}");
        $this->line("Role: " . ($user->role?->name ?? 'No role assigned'));
        $this->line("Department: " . ($user->department ?? 'Not specified'));
        $this->line("Status: " . ($user->is_active ? '✅ Active' : '❌ Inactive'));
        $this->line("Last Login: " . ($user->last_login_at ? $user->last_login_at->format('Y-m-d H:i:s') : 'Never'));
        $this->line('');
    }

    private function activateUser(User $user): int
    {
        if ($user->is_active) {
            $this->warn('User is already active.');
            return self::SUCCESS;
        }

        $user->update(['is_active' => true]);
        $this->info('✅ User activated successfully!');
        
        return self::SUCCESS;
    }

    private function deactivateUser(User $user): int
    {
        if (!$user->is_active) {
            $this->warn('User is already inactive.');
            return self::SUCCESS;
        }

        // Confirm deactivation for system admins
        if ($user->hasRole('system_admin')) {
            $confirm = $this->confirm('⚠️  This is a system administrator. Are you sure you want to deactivate this user?');
            if (!$confirm) {
                $this->info('Operation cancelled.');
                return self::SUCCESS;
            }
        }

        $user->update(['is_active' => false]);
        $this->info('✅ User deactivated successfully!');
        
        return self::SUCCESS;
    }
}