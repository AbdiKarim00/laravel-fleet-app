<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DashboardTestDataSeeder extends Seeder
{
    /**
     * Run the database seeds for dashboard testing
     */
    public function run(): void
    {
        // Add some security events for testing
        if (DB::table('security_events')->count() === 0) {
            DB::table('security_events')->insert([
                [
                    'event_type' => 'failed_login',
                    'severity' => 'medium',
                    'description' => 'Failed login attempt from IP 192.168.1.100',
                    'ip_address' => '192.168.1.100',
                    'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
                    'metadata' => json_encode(['attempts' => 3]),
                    'created_at' => now()->subHours(2),
                    'updated_at' => now()->subHours(2),
                ],
                [
                    'event_type' => 'suspicious_activity',
                    'severity' => 'high',
                    'description' => 'Multiple failed login attempts detected',
                    'ip_address' => '192.168.1.101',
                    'user_agent' => 'curl/7.68.0',
                    'metadata' => json_encode(['attempts' => 10, 'timeframe' => '5 minutes']),
                    'created_at' => now()->subHours(1),
                    'updated_at' => now()->subHours(1),
                ],
                [
                    'event_type' => 'successful_login',
                    'severity' => 'low',
                    'description' => 'User logged in successfully',
                    'ip_address' => '192.168.1.50',
                    'user_agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7)',
                    'metadata' => json_encode(['user_id' => 1]),
                    'created_at' => now()->subMinutes(30),
                    'updated_at' => now()->subMinutes(30),
                ],
            ]);
        }

        // Add some system configurations for testing
        if (DB::table('system_configurations')->count() === 0) {
            DB::table('system_configurations')->insert([
                [
                    'key' => 'system.maintenance_mode',
                    'value' => 'false',
                    'description' => 'Enable/disable system maintenance mode',
                    'is_public' => false,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'key' => 'system.max_concurrent_users',
                    'value' => '100',
                    'description' => 'Maximum number of concurrent users allowed',
                    'is_public' => false,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'key' => 'system.backup_frequency',
                    'value' => 'daily',
                    'description' => 'Frequency of automated backups',
                    'is_public' => false,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ]);
        }

        // Update user last_login_at for more realistic data
        DB::table('users')->where('id', 1)->update([
            'last_login_at' => now()->subMinutes(15),
        ]);

        if (DB::table('users')->where('id', 2)->exists()) {
            DB::table('users')->where('id', 2)->update([
                'last_login_at' => now()->subHours(2),
            ]);
        }

        $this->command->info('Dashboard test data seeded successfully!');
    }
}