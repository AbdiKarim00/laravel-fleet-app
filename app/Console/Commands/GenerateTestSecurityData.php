<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\SecurityEvent;
use App\Models\LoginAttempt;
use App\Models\User;

class GenerateTestSecurityData extends Command
{
    protected $signature = 'security:generate-test-data';
    protected $description = 'Generate test security data for audit page testing';

    public function handle()
    {
        $this->info('Generating test security data...');

        // Create some test security events
        $this->createTestSecurityEvents();
        
        // Create some test login attempts
        $this->createTestLoginAttempts();

        $this->info('Test security data generated successfully!');
    }

    private function createTestSecurityEvents()
    {
        $events = [
            [
                'event_type' => 'failed_login',
                'severity' => 'medium',
                'ip_address' => '192.168.1.100',
                'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
                'details' => ['attempted_email' => 'test@example.com', 'reason' => 'Invalid password'],
            ],
            [
                'event_type' => 'suspicious_activity',
                'severity' => 'high',
                'ip_address' => '10.0.0.50',
                'user_agent' => 'curl/7.68.0',
                'details' => ['activity' => 'Multiple rapid requests', 'count' => 50],
            ],
            [
                'event_type' => 'unauthorized_access',
                'severity' => 'critical',
                'ip_address' => '203.0.113.1',
                'user_agent' => 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36',
                'details' => ['attempted_resource' => '/admin/users', 'method' => 'GET'],
            ],
        ];

        foreach ($events as $eventData) {
            SecurityEvent::create($eventData);
        }

        $this->info('Created ' . count($events) . ' test security events');
    }

    private function createTestLoginAttempts()
    {
        $attempts = [
            [
                'email' => 'admin@example.com',
                'ip_address' => '192.168.1.100',
                'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
                'status' => 'success',
                'created_at' => now(),
            ],
            [
                'email' => 'test@example.com',
                'ip_address' => '192.168.1.101',
                'user_agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36',
                'status' => 'failed',
                'failure_reason' => 'Invalid password',
                'created_at' => now()->subMinutes(5),
            ],
            [
                'email' => 'user@example.com',
                'ip_address' => '10.0.0.25',
                'user_agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 14_7_1 like Mac OS X) AppleWebKit/605.1.15',
                'status' => 'failed',
                'failure_reason' => 'Account not found',
                'created_at' => now()->subMinutes(10),
            ],
        ];

        foreach ($attempts as $attemptData) {
            LoginAttempt::create($attemptData);
        }

        $this->info('Created ' . count($attempts) . ' test login attempts');
    }
}