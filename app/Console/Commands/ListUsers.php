<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use App\Models\Role;

class ListUsers extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'users:list 
                            {--role= : Filter by role name}
                            {--active : Show only active users}
                            {--inactive : Show only inactive users}
                            {--limit=50 : Limit number of results}';

    /**
     * The console command description.
     */
    protected $description = 'List users with their roles and status';

    public function handle(): int
    {
        $roleName = $this->option('role');
        $activeOnly = $this->option('active');
        $inactiveOnly = $this->option('inactive');
        $limit = (int) $this->option('limit');

        // Build query
        $query = User::with('role');

        // Apply filters
        if ($roleName) {
            $role = Role::where('name', $roleName)->first();
            if (!$role) {
                $this->error("Role '{$roleName}' not found. Available roles: " . 
                    Role::pluck('name')->implode(', '));
                return self::FAILURE;
            }
            $query->where('role_id', $role->id);
        }

        if ($activeOnly) {
            $query->where('is_active', true);
        } elseif ($inactiveOnly) {
            $query->where('is_active', false);
        }

        // Get users
        $users = $query->limit($limit)->get();

        if ($users->isEmpty()) {
            $this->warn('No users found matching the criteria.');
            return self::SUCCESS;
        }

        // Display header
        $this->line('');
        $this->line('📋 User List:');
        $this->line('');

        // Create table headers
        $headers = ['Personal #', 'Name', 'Email', 'Role', 'Department', 'Status', 'Last Login'];
        $rows = [];

        foreach ($users as $user) {
            $rows[] = [
                $user->personal_number,
                $user->name,
                $user->email,
                $user->role?->name ?? 'No role',
                $user->department ?? 'N/A',
                $user->is_active ? '✅ Active' : '❌ Inactive',
                $user->last_login_at ? $user->last_login_at->format('Y-m-d H:i') : 'Never'
            ];
        }

        $this->table($headers, $rows);

        // Display summary
        $this->line('');
        $this->line("Total users shown: {$users->count()}");
        
        if ($users->count() >= $limit) {
            $this->warn("Results limited to {$limit}. Use --limit option to show more.");
        }

        // Show role distribution
        $this->displayRoleDistribution($users);

        return self::SUCCESS;
    }

    private function displayRoleDistribution($users): void
    {
        $roleDistribution = $users->groupBy(function ($user) {
            return $user->role?->name ?? 'No role';
        })->map->count();

        if ($roleDistribution->count() > 1) {
            $this->line('');
            $this->line('📊 Role Distribution:');
            foreach ($roleDistribution as $role => $count) {
                $this->line("  {$role}: {$count}");
            }
        }
    }
}