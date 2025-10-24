<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\LoginAttempt;
use App\Models\AccessChange;
use App\Models\UserActivity;
use App\Models\SystemEvent;
use App\Models\SecurityEvent;
use App\Models\AuditLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ComprehensiveAuditSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('Seeding comprehensive audit data...');
        
        // Clear existing data first
        $this->clearExistingData();
        
        // Seed in order of dependencies
        $this->seedLoginAttempts();
        $this->seedAccessChanges();
        $this->seedUserActivities();
        $this->seedSystemEvents();
        $this->seedSecurityEvents();
        $this->seedAuditLogs();
        
        $this->command->info('Comprehensive audit data seeded successfully!');
    }

    /**
     * Clear existing audit data
     */
    private function clearExistingData(): void
    {
        $this->command->info('Clearing existing audit data...');
        
        // Use delete instead of truncate to avoid foreign key issues
        LoginAttempt::query()->delete();
        AccessChange::query()->delete();
        UserActivity::query()->delete();
        SystemEvent::query()->delete();
        SecurityEvent::query()->delete();
        AuditLog::query()->delete();
    }

    /**
     * Seed login attempts with realistic patterns
     */
    private function seedLoginAttempts(): void
    {
        $this->command->info('Seeding login attempts...');
        
        // Successful logins during business hours (80% of total)
        LoginAttempt::factory(800)
            ->successful()
            ->businessHours()
            ->create();
        
        // Failed login attempts (15% of total)
        LoginAttempt::factory(150)
            ->failed()
            ->create();
        
        // Suspicious failed attempts from same IPs
        LoginAttempt::factory(30)
            ->suspicious()
            ->create();
        
        // Blocked attempts (5% of total)
        LoginAttempt::factory(50)
            ->blocked()
            ->create();
        
        // After-hours login attempts (some legitimate, some suspicious)
        LoginAttempt::factory(20)
            ->successful()
            ->afterHours()
            ->create();
        
        LoginAttempt::factory(10)
            ->failed()
            ->afterHours()
            ->create();
        
        $this->command->info('Login attempts seeded: ' . LoginAttempt::count());
    }

    /**
     * Seed access changes
     */
    private function seedAccessChanges(): void
    {
        $this->command->info('Seeding access changes...');
        
        $users = User::all();
        $admins = User::whereHas('role', function($query) {
            $query->where('name', 'like', '%admin%')
                  ->orWhere('name', 'like', '%manager%');
        })->get();
        
        if ($users->isEmpty()) {
            $this->command->warn('No users found. Skipping access changes.');
            return;
        }
        
        if ($admins->isEmpty()) {
            $admins = $users->take(3); // Use first 3 users as admins if no admin roles found
        }
        
        $changes = [];
        $now = Carbon::now();
        
        // Role changes
        for ($i = 0; $i < 50; $i++) {
            $user = $users->random();
            $admin = $admins->random();
            
            $changes[] = [
                'user_id' => $user->id,
                'changed_by' => $admin->id,
                'change_type' => 'role_change',
                'field_name' => 'role_id',
                'old_value' => json_encode(['role' => 'user']),
                'new_value' => json_encode(['role' => fake()->randomElement(['transport_officer', 'fleet_manager'])]),
                'reason' => fake()->randomElement([
                    'Promotion to new position',
                    'Department transfer',
                    'Temporary assignment',
                    'Role adjustment based on responsibilities'
                ]),
                'ip_address' => fake()->ipv4,
                'user_agent' => fake()->userAgent,
                'metadata' => json_encode([
                    'approval_required' => fake()->boolean(70),
                    'effective_date' => fake()->dateTimeBetween('now', '+30 days')->format('Y-m-d'),
                ]),
                'created_at' => fake()->dateTimeBetween('-30 days', 'now'),
                'updated_at' => $now,
            ];
        }
        
        // Permission changes
        for ($i = 0; $i < 30; $i++) {
            $user = $users->random();
            $admin = $admins->random();
            
            $changes[] = [
                'user_id' => $user->id,
                'changed_by' => $admin->id,
                'change_type' => 'permission_change',
                'field_name' => 'permissions',
                'old_value' => json_encode(['view_reports', 'manage_vehicles']),
                'new_value' => json_encode(['view_reports', 'manage_vehicles', 'export_data']),
                'reason' => fake()->randomElement([
                    'Additional responsibilities assigned',
                    'Project requirements',
                    'Temporary access for audit',
                    'System migration needs'
                ]),
                'ip_address' => fake()->ipv4,
                'user_agent' => fake()->userAgent,
                'metadata' => json_encode([
                    'permission_type' => 'additional',
                    'expires_at' => fake()->boolean(30) ? fake()->dateTimeBetween('+1 day', '+90 days')->format('Y-m-d') : null,
                ]),
                'created_at' => fake()->dateTimeBetween('-30 days', 'now'),
                'updated_at' => $now,
            ];
        }
        
        // Status changes
        for ($i = 0; $i < 20; $i++) {
            $user = $users->random();
            $admin = $admins->random();
            
            $changes[] = [
                'user_id' => $user->id,
                'changed_by' => $admin->id,
                'change_type' => 'status_change',
                'field_name' => 'status',
                'old_value' => json_encode(['status' => 'active']),
                'new_value' => json_encode(['status' => fake()->randomElement(['inactive', 'suspended', 'active'])]),
                'reason' => fake()->randomElement([
                    'Employee termination',
                    'Temporary suspension',
                    'Account reactivation',
                    'Security policy violation'
                ]),
                'ip_address' => fake()->ipv4,
                'user_agent' => fake()->userAgent,
                'metadata' => json_encode([
                    'hr_ticket' => 'HR-' . fake()->numberBetween(1000, 9999),
                    'manager_approval' => fake()->boolean(90),
                ]),
                'created_at' => fake()->dateTimeBetween('-30 days', 'now'),
                'updated_at' => $now,
            ];
        }
        
        // Insert in smaller batches
        $chunks = array_chunk($changes, 50);
        foreach ($chunks as $chunk) {
            AccessChange::insert($chunk);
        }
        $this->command->info('Access changes seeded: ' . AccessChange::count());
    }

    /**
     * Seed user activities
     */
    private function seedUserActivities(): void
    {
        $this->command->info('Seeding user activities...');
        
        $users = User::all();
        if ($users->isEmpty()) {
            $this->command->warn('No users found. Skipping user activities.');
            return;
        }
        
        $activities = [];
        $now = Carbon::now();
        
        // Page views
        for ($i = 0; $i < 500; $i++) {
            $user = $users->random();
            $pages = [
                '/dashboard', '/vehicles', '/drivers', '/requests', '/reports',
                '/admin/users', '/admin/settings', '/profile', '/notifications'
            ];
            
            $activities[] = [
                'user_id' => $user->id,
                'activity_type' => 'page_view',
                'resource_type' => null,
                'resource_id' => null,
                'action' => 'page_view',
                'description' => 'Viewed page: ' . fake()->randomElement($pages),
                'url' => fake()->randomElement($pages),
                'method' => 'GET',
                'metadata' => json_encode([
                    'load_time' => fake()->numberBetween(200, 2000),
                    'referrer' => fake()->boolean(70) ? fake()->randomElement($pages) : null,
                    'device_type' => fake()->randomElement(['desktop', 'mobile', 'tablet']),
                ]),
                'ip_address' => fake()->ipv4,
                'user_agent' => fake()->userAgent,
                'duration_ms' => fake()->numberBetween(1000, 300000),
                'created_at' => fake()->dateTimeBetween('-30 days', 'now'),
            ];
        }
        
        // File downloads
        for ($i = 0; $i < 100; $i++) {
            $user = $users->random();
            $files = [
                'vehicle_report.pdf', 'driver_list.xlsx', 'maintenance_schedule.csv',
                'fuel_consumption.pdf', 'assignment_summary.xlsx'
            ];
            
            $activities[] = [
                'user_id' => $user->id,
                'activity_type' => 'file_download',
                'resource_type' => 'file',
                'resource_id' => null,
                'action' => 'download',
                'description' => 'Downloaded file: ' . fake()->randomElement($files),
                'url' => '/downloads/' . fake()->randomElement($files),
                'method' => 'GET',
                'metadata' => json_encode([
                    'filename' => fake()->randomElement($files),
                    'file_size' => fake()->numberBetween(1024, 10485760),
                    'file_type' => fake()->randomElement(['pdf', 'xlsx', 'csv']),
                ]),
                'ip_address' => fake()->ipv4,
                'user_agent' => fake()->userAgent,
                'duration_ms' => fake()->numberBetween(500, 5000),
                'created_at' => fake()->dateTimeBetween('-30 days', 'now'),
            ];
        }
        
        // Exports
        for ($i = 0; $i < 80; $i++) {
            $user = $users->random();
            $exportTypes = ['vehicles', 'drivers', 'requests', 'reports', 'users'];
            
            $activities[] = [
                'user_id' => $user->id,
                'activity_type' => 'export',
                'resource_type' => 'export',
                'resource_id' => null,
                'action' => 'export',
                'description' => 'Exported data: ' . fake()->randomElement($exportTypes),
                'url' => '/export',
                'method' => 'POST',
                'metadata' => json_encode([
                    'export_type' => fake()->randomElement($exportTypes),
                    'format' => fake()->randomElement(['excel', 'pdf', 'csv']),
                    'record_count' => fake()->numberBetween(10, 1000),
                    'sections' => fake()->randomElements(['summary', 'details', 'analytics'], fake()->numberBetween(1, 3)),
                ]),
                'ip_address' => fake()->ipv4,
                'user_agent' => fake()->userAgent,
                'duration_ms' => fake()->numberBetween(2000, 30000),
                'created_at' => fake()->dateTimeBetween('-30 days', 'now'),
            ];
        }
        
        // Search activities
        for ($i = 0; $i < 200; $i++) {
            $user = $users->random();
            $searchTerms = [
                'vehicle maintenance', 'driver license', 'fuel consumption',
                'assignment history', 'performance report', 'budget analysis'
            ];
            
            $activities[] = [
                'user_id' => $user->id,
                'activity_type' => 'search',
                'resource_type' => 'search',
                'resource_id' => null,
                'action' => 'search',
                'description' => 'Searched for: ' . fake()->randomElement($searchTerms),
                'url' => '/search',
                'method' => 'GET',
                'metadata' => json_encode([
                    'search_query' => fake()->randomElement($searchTerms),
                    'results_count' => fake()->numberBetween(0, 50),
                    'search_type' => fake()->randomElement(['global', 'vehicles', 'drivers']),
                ]),
                'ip_address' => fake()->ipv4,
                'user_agent' => fake()->userAgent,
                'duration_ms' => fake()->numberBetween(500, 3000),
                'created_at' => fake()->dateTimeBetween('-30 days', 'now'),
            ];
        }
        
        // Insert in smaller batches
        $chunks = array_chunk($activities, 50);
        foreach ($chunks as $chunk) {
            UserActivity::insert($chunk);
        }
        $this->command->info('User activities seeded: ' . UserActivity::count());
    }

    /**
     * Seed system events
     */
    private function seedSystemEvents(): void
    {
        $this->command->info('Seeding system events...');
        
        $events = [];
        $now = Carbon::now();
        
        // System events
        for ($i = 0; $i < 100; $i++) {
            $eventTypes = [
                'system_startup', 'system_shutdown', 'backup_completed', 'backup_failed',
                'maintenance_started', 'maintenance_completed', 'database_update',
                'configuration_changed', 'performance_alert', 'disk_space_warning'
            ];
            
            $eventType = fake()->randomElement($eventTypes);
            $severity = $this->getEventSeverity($eventType);
            
            $events[] = [
                'event_type' => $eventType,
                'category' => fake()->randomElement(['system', 'maintenance', 'performance', 'backup']),
                'severity' => $severity,
                'title' => ucfirst(str_replace('_', ' ', $eventType)),
                'description' => $this->getEventDescription($eventType),
                'metadata' => json_encode($this->getEventMetadata($eventType)),
                'affected_users_count' => $severity === 'critical' ? fake()->numberBetween(10, 100) : 0,
                'source' => 'system',
                'resolved' => fake()->boolean(80),
                'resolved_at' => fake()->boolean(80) ? fake()->dateTimeBetween('-30 days', 'now') : null,
                'resolved_by' => fake()->boolean(80) ? User::inRandomOrder()->first()?->id : null,
                'resolution_notes' => fake()->boolean(80) ? fake()->sentence : null,
                'created_at' => fake()->dateTimeBetween('-30 days', 'now'),
                'updated_at' => $now,
            ];
        }
        
        // Insert in smaller batches
        $chunks = array_chunk($events, 50);
        foreach ($chunks as $chunk) {
            SystemEvent::insert($chunk);
        }
        $this->command->info('System events seeded: ' . SystemEvent::count());
    }

    /**
     * Seed security events
     */
    private function seedSecurityEvents(): void
    {
        $this->command->info('Seeding security events...');
        
        $users = User::all();
        $events = [];
        $now = Carbon::now();
        
        for ($i = 0; $i < 50; $i++) {
            $eventTypes = [
                'suspicious_login', 'brute_force_attack', 'unauthorized_access',
                'privilege_escalation', 'data_exfiltration', 'malicious_request',
                'account_lockout', 'password_breach', 'session_hijack'
            ];
            
            $eventType = fake()->randomElement($eventTypes);
            $user = fake()->boolean(70) ? $users->random() : null;
            
            $events[] = [
                'event_type' => $eventType,
                'severity' => fake()->randomElement(['low', 'medium', 'high', 'critical']),
                'user_id' => $user?->id,
                'ip_address' => fake()->ipv4,
                'user_agent' => fake()->userAgent,
                'details' => json_encode($this->getSecurityEventDetails($eventType)),
                'resolved' => fake()->boolean(60),
                'resolved_at' => fake()->boolean(60) ? fake()->dateTimeBetween('-30 days', 'now') : null,
                'resolved_by' => fake()->boolean(60) ? $users->random()->id : null,
                'created_at' => fake()->dateTimeBetween('-30 days', 'now'),
                'updated_at' => $now,
            ];
        }
        
        // Insert in smaller batches
        $chunks = array_chunk($events, 50);
        foreach ($chunks as $chunk) {
            SecurityEvent::insert($chunk);
        }
        $this->command->info('Security events seeded: ' . SecurityEvent::count());
    }

    /**
     * Seed audit logs
     */
    private function seedAuditLogs(): void
    {
        $this->command->info('Seeding audit logs...');
        
        $users = User::all();
        if ($users->isEmpty()) {
            $this->command->warn('No users found. Skipping audit logs.');
            return;
        }
        
        $logs = [];
        $now = Carbon::now();
        
        for ($i = 0; $i < 300; $i++) {
            $user = $users->random();
            $actions = ['create', 'update', 'delete', 'view', 'export', 'import'];
            $models = ['User', 'Vehicle', 'Driver', 'Request', 'Assignment'];
            
            $action = fake()->randomElement($actions);
            $model = fake()->randomElement($models);
            
            $logs[] = [
                'user_id' => $user->id,
                'action' => $action,
                'resource' => strtolower($model),
                'details' => json_encode([
                    'model_type' => $model,
                    'model_id' => fake()->numberBetween(1, 100),
                    'old_values' => $action === 'update' ? ['name' => 'Old Value'] : null,
                    'new_values' => in_array($action, ['create', 'update']) ? ['name' => 'New Value'] : null,
                    'url' => fake()->url,
                    'user_agent' => fake()->userAgent,
                    'timestamp' => Carbon::parse(fake()->dateTimeBetween('-30 days', 'now'))->toISOString(),
                ]),
                'ip_address' => fake()->ipv4,
                'user_agent' => fake()->userAgent,
                'success' => fake()->boolean(90), // 90% success rate
                'created_at' => fake()->dateTimeBetween('-30 days', 'now'),
            ];
        }
        
        // Insert in smaller batches to avoid issues
        $chunks = array_chunk($logs, 50);
        foreach ($chunks as $chunk) {
            AuditLog::insert($chunk);
        }
        $this->command->info('Audit logs seeded: ' . AuditLog::count());
    }

    /**
     * Get event severity based on type
     */
    private function getEventSeverity(string $eventType): string
    {
        $criticalEvents = ['system_shutdown', 'backup_failed', 'database_corruption'];
        $errorEvents = ['maintenance_failed', 'configuration_error', 'service_unavailable'];
        $warningEvents = ['disk_space_warning', 'performance_degraded', 'high_memory_usage'];
        
        if (in_array($eventType, $criticalEvents)) {
            return 'critical';
        } elseif (in_array($eventType, $errorEvents)) {
            return 'error';
        } elseif (in_array($eventType, $warningEvents)) {
            return 'warning';
        }
        
        return 'info';
    }

    /**
     * Get event description
     */
    private function getEventDescription(string $eventType): string
    {
        return match($eventType) {
            'system_startup' => 'System started successfully',
            'system_shutdown' => 'System shutdown initiated',
            'backup_completed' => 'Database backup completed successfully',
            'backup_failed' => 'Database backup failed with errors',
            'maintenance_started' => 'Scheduled maintenance window started',
            'maintenance_completed' => 'Scheduled maintenance completed',
            'database_update' => 'Database schema updated',
            'configuration_changed' => 'System configuration modified',
            'performance_alert' => 'System performance degradation detected',
            'disk_space_warning' => 'Low disk space warning',
            default => "System event: {$eventType}"
        };
    }

    /**
     * Get event metadata
     */
    private function getEventMetadata(string $eventType): array
    {
        return match($eventType) {
            'backup_completed' => [
                'backup_size' => fake()->numberBetween(100, 1000) . 'MB',
                'duration' => fake()->numberBetween(5, 60) . ' minutes',
                'location' => '/backups/' . fake()->date() . '.sql',
            ],
            'performance_alert' => [
                'cpu_usage' => fake()->numberBetween(80, 100) . '%',
                'memory_usage' => fake()->numberBetween(85, 95) . '%',
                'response_time' => fake()->numberBetween(2000, 5000) . 'ms',
            ],
            'disk_space_warning' => [
                'available_space' => fake()->numberBetween(1, 10) . 'GB',
                'total_space' => '100GB',
                'usage_percentage' => fake()->numberBetween(90, 99) . '%',
            ],
            default => [
                'component' => fake()->randomElement(['web_server', 'database', 'cache', 'queue']),
                'duration' => fake()->numberBetween(1, 30) . ' minutes',
            ]
        };
    }

    /**
     * Get security event details
     */
    private function getSecurityEventDetails(string $eventType): array
    {
        return match($eventType) {
            'suspicious_login' => [
                'description' => 'Multiple failed login attempts detected',
                'attempt_count' => fake()->numberBetween(5, 20),
                'time_window' => '10 minutes',
            ],
            'brute_force_attack' => [
                'description' => 'Brute force attack detected',
                'attempts_per_minute' => fake()->numberBetween(10, 50),
                'target_accounts' => fake()->numberBetween(1, 5),
            ],
            'unauthorized_access' => [
                'description' => 'Unauthorized access attempt',
                'resource' => fake()->randomElement(['/admin', '/api/users', '/reports']),
                'method' => fake()->randomElement(['GET', 'POST', 'PUT', 'DELETE']),
            ],
            default => [
                'description' => "Security event: {$eventType}",
                'risk_level' => fake()->randomElement(['low', 'medium', 'high']),
            ]
        };
    }
}