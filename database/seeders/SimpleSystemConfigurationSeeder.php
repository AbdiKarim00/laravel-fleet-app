<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class SimpleSystemConfigurationSeeder extends Seeder
{
    public function run(): void
    {
        $now = Carbon::now();
        
        // Simple configurations that work with basic table structure
        $configurations = [
            [
                'category' => 'application',
                'key' => 'app_name',
                'value' => json_encode('Government Fleet Management System'),
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'category' => 'application',
                'key' => 'app_version',
                'value' => json_encode('1.0.0'),
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'category' => 'system',
                'key' => 'maintenance_mode',
                'value' => json_encode(false),
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'category' => 'system',
                'key' => 'session_timeout',
                'value' => json_encode(30),
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'category' => 'security',
                'key' => 'max_login_attempts',
                'value' => json_encode(5),
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ];

        foreach ($configurations as $config) {
            DB::table('system_configurations')->updateOrInsert(
                ['category' => $config['category'], 'key' => $config['key']],
                $config
            );
        }

        $this->command->info('Simple system configuration settings created successfully!');
    }
}