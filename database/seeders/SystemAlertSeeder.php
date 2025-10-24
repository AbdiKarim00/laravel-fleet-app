<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\SystemAlert;

class SystemAlertSeeder extends Seeder
{
    public function run(): void
    {
        $alerts = [
            [
                'type' => 'cpu_high',
                'severity' => 'warning',
                'title' => 'High CPU Usage',
                'message' => 'CPU usage has exceeded 80% for the last 5 minutes',
                'conditions' => json_encode(['metric' => 'cpu_usage', 'threshold' => 80.0, 'operator' => '>']),
                'active' => true,
                'auto_generated' => true,
                'triggered_at' => now()
            ],
            [
                'type' => 'disk_full',
                'severity' => 'error',
                'title' => 'Low Disk Space',
                'message' => 'Available disk space is below 10%',
                'conditions' => json_encode(['metric' => 'disk_space', 'threshold' => 10.0, 'operator' => '<']),
                'active' => true,
                'auto_generated' => true,
                'triggered_at' => now()
            ],
            [
                'type' => 'memory_high',
                'severity' => 'warning',
                'title' => 'High Memory Usage',
                'message' => 'Memory usage has exceeded 85%',
                'conditions' => json_encode(['metric' => 'memory_usage', 'threshold' => 85.0, 'operator' => '>']),
                'active' => true,
                'auto_generated' => true,
                'triggered_at' => now()
            ],
            [
                'type' => 'maintenance',
                'severity' => 'info',
                'title' => 'Scheduled Maintenance',
                'message' => 'System maintenance scheduled for tonight at 2:00 AM',
                'conditions' => null,
                'active' => false,
                'auto_generated' => false
            ]
        ];

        foreach ($alerts as $alert) {
            SystemAlert::create($alert);
        }
    }
}