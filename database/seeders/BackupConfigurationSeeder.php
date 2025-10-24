<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\SystemConfiguration;

class BackupConfigurationSeeder extends Seeder
{
    /**
     * Run the database seeder.
     */
    public function run(): void
    {
        $backupConfigs = [
            [
                'category' => SystemConfiguration::CATEGORY_BACKUP,
                'key' => 'backup_enabled',
                'value' => 'true',
                'description' => 'Enable/disable automatic backups',
                'group_name' => 'General Settings',
                'data_type' => SystemConfiguration::TYPE_BOOLEAN,
                'metadata' => [],
                'sort_order' => 1,
            ],
            [
                'category' => SystemConfiguration::CATEGORY_BACKUP,
                'key' => 'backup_frequency',
                'value' => 'daily',
                'description' => 'Backup frequency (daily, weekly, monthly)',
                'group_name' => 'Schedule Settings',
                'data_type' => SystemConfiguration::TYPE_STRING,
                'metadata' => [],
                'sort_order' => 2,
            ],
            [
                'category' => SystemConfiguration::CATEGORY_BACKUP,
                'key' => 'backup_time',
                'value' => '02:00',
                'description' => 'Time to run backups (24-hour format)',
                'group_name' => 'Schedule Settings',
                'data_type' => SystemConfiguration::TYPE_STRING,
                'metadata' => [],
                'sort_order' => 3,
            ],
            [
                'category' => SystemConfiguration::CATEGORY_BACKUP,
                'key' => 'backup_retention_days',
                'value' => '30',
                'description' => 'Number of days to keep backups',
                'group_name' => 'Retention Settings',
                'data_type' => SystemConfiguration::TYPE_INTEGER,
                'metadata' => [],
                'sort_order' => 4,
            ],
            [
                'category' => SystemConfiguration::CATEGORY_BACKUP,
                'key' => 'backup_storage_path',
                'value' => storage_path('app/backups'),
                'description' => 'Local storage path for backups',
                'group_name' => 'Storage Settings',
                'data_type' => SystemConfiguration::TYPE_STRING,
                'metadata' => [],
                'sort_order' => 5,
            ],
            [
                'category' => SystemConfiguration::CATEGORY_BACKUP,
                'key' => 'backup_compression',
                'value' => 'true',
                'description' => 'Enable backup compression',
                'group_name' => 'Storage Settings',
                'data_type' => SystemConfiguration::TYPE_BOOLEAN,
                'metadata' => [],
                'sort_order' => 6,
            ],
            [
                'category' => SystemConfiguration::CATEGORY_BACKUP,
                'key' => 'backup_include_files',
                'value' => 'true',
                'description' => 'Include application files in backup',
                'group_name' => 'Content Settings',
                'data_type' => SystemConfiguration::TYPE_BOOLEAN,
                'metadata' => [],
                'sort_order' => 7,
            ],
            [
                'category' => SystemConfiguration::CATEGORY_BACKUP,
                'key' => 'backup_include_database',
                'value' => 'true',
                'description' => 'Include database in backup',
                'group_name' => 'Content Settings',
                'data_type' => SystemConfiguration::TYPE_BOOLEAN,
                'metadata' => [],
                'sort_order' => 8,
            ],
        ];

        foreach ($backupConfigs as $config) {
            SystemConfiguration::updateOrCreate(
                ['category' => $config['category'], 'key' => $config['key']],
                $config
            );
        }
    }
}