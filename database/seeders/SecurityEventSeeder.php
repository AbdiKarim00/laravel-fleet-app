<?php

namespace Database\Seeders;

use App\Models\SecurityEvent;
use App\Models\User;
use Illuminate\Database\Seeder;

class SecurityEventSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create some test users if they don't exist
        $users = User::take(5)->get();
        if ($users->count() < 5) {
            $users = User::factory(5)->create();
        }

        // Create various types of security events
        
        // Failed login attempts
        SecurityEvent::factory()
            ->failedLogin()
            ->count(15)
            ->create();

        // Suspicious activities
        SecurityEvent::factory()
            ->suspiciousActivity()
            ->count(8)
            ->create();

        // Critical security events
        SecurityEvent::factory()
            ->critical()
            ->count(3)
            ->create();

        // Some resolved events
        SecurityEvent::factory()
            ->resolved()
            ->count(10)
            ->create();

        // Some unresolved events
        SecurityEvent::factory()
            ->unresolved()
            ->count(12)
            ->create();

        // Create events with specific patterns for testing
        
        // Multiple failed logins from same IP
        $suspiciousIp = '192.168.1.100';
        for ($i = 0; $i < 6; $i++) {
            SecurityEvent::factory()->create([
                'event_type' => SecurityEvent::EVENT_FAILED_LOGIN,
                'severity' => SecurityEvent::SEVERITY_MEDIUM,
                'user_id' => $users->random()->id,
                'ip_address' => $suspiciousIp,
                'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
                'details' => [
                    'attempted_email' => 'admin@example.com',
                    'timestamp' => now()->subMinutes(rand(1, 60))->toISOString(),
                    'login_attempts' => $i + 1,
                ],
                'resolved' => false,
                'created_at' => now()->subMinutes(rand(1, 60)),
            ]);
        }

        // Privilege escalation attempt
        SecurityEvent::factory()->create([
            'event_type' => SecurityEvent::EVENT_PRIVILEGE_ESCALATION,
            'severity' => SecurityEvent::SEVERITY_CRITICAL,
            'user_id' => $users->random()->id,
            'ip_address' => '10.0.0.50',
            'user_agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36',
            'details' => [
                'attempted_role' => 'admin',
                'current_role' => 'user',
                'timestamp' => now()->subHours(2)->toISOString(),
                'method' => 'role_assignment_manipulation',
            ],
            'resolved' => false,
            'created_at' => now()->subHours(2),
        ]);

        // Data breach attempt
        SecurityEvent::factory()->create([
            'event_type' => SecurityEvent::EVENT_DATA_BREACH,
            'severity' => SecurityEvent::SEVERITY_CRITICAL,
            'user_id' => null,
            'ip_address' => '203.0.113.45',
            'user_agent' => 'curl/7.68.0',
            'details' => [
                'attempted_endpoint' => '/api/users/export',
                'data_type' => 'user_personal_data',
                'timestamp' => now()->subHours(1)->toISOString(),
                'blocked' => true,
            ],
            'resolved' => true,
            'resolved_at' => now()->subMinutes(30),
            'resolved_by' => $users->first()->id,
            'resolution_notes' => 'IP blocked, security team notified, no data was compromised.',
            'created_at' => now()->subHours(1),
        ]);

        // Configuration changes
        SecurityEvent::factory()->create([
            'event_type' => SecurityEvent::EVENT_CONFIGURATION_CHANGE,
            'severity' => SecurityEvent::SEVERITY_MEDIUM,
            'user_id' => $users->first()->id,
            'ip_address' => '192.168.1.10',
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
            'details' => [
                'configuration_type' => 'security_settings',
                'changes' => [
                    'session_timeout' => ['old' => 3600, 'new' => 7200],
                    'max_login_attempts' => ['old' => 5, 'new' => 3],
                ],
                'timestamp' => now()->subHours(3)->toISOString(),
            ],
            'resolved' => true,
            'resolved_at' => now()->subHours(2),
            'resolved_by' => $users->first()->id,
            'resolution_notes' => 'Configuration changes reviewed and approved.',
            'created_at' => now()->subHours(3),
        ]);

        // Account lockout events
        for ($i = 0; $i < 3; $i++) {
            SecurityEvent::factory()->create([
                'event_type' => SecurityEvent::EVENT_ACCOUNT_LOCKOUT,
                'severity' => SecurityEvent::SEVERITY_HIGH,
                'user_id' => $users->random()->id,
                'ip_address' => '192.168.1.' . (100 + $i),
                'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
                'details' => [
                    'lockout_reason' => 'multiple_failed_attempts',
                    'failed_attempts' => 5,
                    'lockout_duration' => 1800, // 30 minutes
                    'timestamp' => now()->subHours(rand(1, 12))->toISOString(),
                ],
                'resolved' => rand(0, 1) === 1,
                'created_at' => now()->subHours(rand(1, 12)),
            ]);
        }

        $this->command->info('Created security events for testing and monitoring.');
    }
}