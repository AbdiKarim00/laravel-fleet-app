<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SimpleSystemConfigSeeder extends Seeder
{
    public function run(): void
    {
        $configs = [
            [
                'category' => 'application',
                'key' => 'app_name',
                'value' => json_encode('Government Fleet Management System'),
                'type' => 'string',
                'description' => 'The official name of the application',
                'is_sensitive' => false,
                'requires_restart' => false,
                'updated_by' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'category' => 'application',
                'key' => 'organization_name',
                'value' => json_encode('Department of Transportation'),
                'type' => 'string',
                'description' => 'Name of the government organization',
                'is_sensitive' => false,
                'requires_restart' => false,
                'updated_by' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'category' => 'system',
                'key' => 'maintenance_mode',
                'value' => json_encode(false),
                'type' => 'boolean',
                'description' => 'Enable maintenance mode',
                'is_sensitive' => false,
                'requires_restart' => true,
                'updated_by' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ];

        foreach ($configs as $config) {
            DB::table('system_configurations')->insertOrIgnore($config);
        }

        $this->command->info('Simple system configurations created!');
    }
}