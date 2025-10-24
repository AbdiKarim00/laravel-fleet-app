<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\SystemConfiguration;

class MaintenanceConfigurationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $configurations = [
            [
                'category' => SystemConfiguration::CATEGORY_MAINTENANCE,
                'key' => 'maintenance_mode',
                'value' => '0',
                'description' => 'Enable/disable maintenance mode to restrict system access',
                'group_name' => 'Maintenance Mode',
                'data_type' => SystemConfiguration::TYPE_BOOLEAN,
                'sort_order' => 1,
                'requires_restart' => false,
                'is_sensitive' => false,
                'is_readonly' => false,
                'metadata' => [
                    'default' => '0',
                    'required' => true,
                    'help_text' => 'When enabled, only administrators can access the system'
                ],
            ],
            [
                'category' => SystemConfiguration::CATEGORY_MAINTENANCE,
                'key' => 'maintenance_message',
                'value' => 'System is currently under maintenance. Please try again later.',
                'description' => 'Message displayed to users during maintenance mode',
                'group_name' => 'Maintenance Mode',
                'data_type' => SystemConfiguration::TYPE_STRING,
                'sort_order' => 2,
                'requires_restart' => false,
                'is_sensitive' => false,
                'is_readonly' => false,
                'metadata' => [
                    'default' => 'System is currently under maintenance. Please try again later.',
                    'max_length' => 500,
                    'help_text' => 'Custom message shown to users when maintenance mode is active'
                ],
            ],
            [
                'category' => SystemConfiguration::CATEGORY_MAINTENANCE,
                'key' => 'maintenance_allowed_ips',
                'value' => '',
                'description' => 'IP addresses allowed during maintenance (comma-separated)',
                'group_name' => 'Maintenance Mode',
                'data_type' => SystemConfiguration::TYPE_STRING,
                'sort_order' => 3,
                'requires_restart' => false,
                'is_sensitive' => false,
                'is_readonly' => false,
                'metadata' => [
                    'default' => '',
                    'help_text' => 'IP addresses that can bypass maintenance mode (e.g., 192.168.1.1, 10.0.0.1)'
                ],
            ],
            [
                'category' => SystemConfiguration::CATEGORY_MAINTENANCE,
                'key' => 'auto_maintenance_enabled',
                'value' => '0',
                'description' => 'Enable automatic maintenance windows based on schedule',
                'group_name' => 'Scheduling',
                'data_type' => SystemConfiguration::TYPE_BOOLEAN,
                'sort_order' => 10,
                'requires_restart' => false,
                'is_sensitive' => false,
                'is_readonly' => false,
                'metadata' => [
                    'default' => '0',
                    'help_text' => 'Automatically enable maintenance mode during scheduled windows'
                ],
            ],
            [
                'category' => SystemConfiguration::CATEGORY_MAINTENANCE,
                'key' => 'maintenance_window_start',
                'value' => '02:00',
                'description' => 'Default maintenance window start time (24-hour format)',
                'group_name' => 'Scheduling',
                'data_type' => SystemConfiguration::TYPE_STRING,
                'sort_order' => 11,
                'requires_restart' => false,
                'is_sensitive' => false,
                'is_readonly' => false,
                'metadata' => [
                    'default' => '02:00',
                    'pattern' => '^([0-1]?[0-9]|2[0-3]):[0-5][0-9]$',
                    'help_text' => 'Time when automatic maintenance windows typically start'
                ],
            ],
            [
                'category' => SystemConfiguration::CATEGORY_MAINTENANCE,
                'key' => 'maintenance_window_duration',
                'value' => '120',
                'description' => 'Default maintenance window duration in minutes',
                'group_name' => 'Scheduling',
                'data_type' => SystemConfiguration::TYPE_INTEGER,
                'sort_order' => 12,
                'requires_restart' => false,
                'is_sensitive' => false,
                'is_readonly' => false,
                'metadata' => [
                    'default' => '120',
                    'min' => 30,
                    'max' => 480,
                    'help_text' => 'How long maintenance windows should last by default'
                ],
            ],
            [
                'category' => SystemConfiguration::CATEGORY_MAINTENANCE,
                'key' => 'maintenance_notification_hours',
                'value' => '24',
                'description' => 'Hours before maintenance to notify users',
                'group_name' => 'Notifications',
                'data_type' => SystemConfiguration::TYPE_INTEGER,
                'sort_order' => 20,
                'requires_restart' => false,
                'is_sensitive' => false,
                'is_readonly' => false,
                'metadata' => [
                    'default' => '24',
                    'min' => 1,
                    'max' => 168,
                    'help_text' => 'How many hours in advance to notify users about scheduled maintenance'
                ],
            ],
            [
                'category' => SystemConfiguration::CATEGORY_MAINTENANCE,
                'key' => 'maintenance_email_notifications',
                'value' => '1',
                'description' => 'Send email notifications for maintenance events',
                'group_name' => 'Notifications',
                'data_type' => SystemConfiguration::TYPE_BOOLEAN,
                'sort_order' => 21,
                'requires_restart' => false,
                'is_sensitive' => false,
                'is_readonly' => false,
                'metadata' => [
                    'default' => '1',
                    'help_text' => 'Send email notifications to users about maintenance windows'
                ],
            ],
            [
                'category' => SystemConfiguration::CATEGORY_MAINTENANCE,
                'key' => 'maintenance_backup_before',
                'value' => '1',
                'description' => 'Create system backup before maintenance',
                'group_name' => 'Safety',
                'data_type' => SystemConfiguration::TYPE_BOOLEAN,
                'sort_order' => 30,
                'requires_restart' => false,
                'is_sensitive' => false,
                'is_readonly' => false,
                'metadata' => [
                    'default' => '1',
                    'help_text' => 'Automatically create a backup before entering maintenance mode'
                ],
            ],
            [
                'category' => SystemConfiguration::CATEGORY_MAINTENANCE,
                'key' => 'maintenance_health_check',
                'value' => '1',
                'description' => 'Perform health check after maintenance',
                'group_name' => 'Safety',
                'data_type' => SystemConfiguration::TYPE_BOOLEAN,
                'sort_order' => 31,
                'requires_restart' => false,
                'is_sensitive' => false,
                'is_readonly' => false,
                'metadata' => [
                    'default' => '1',
                    'help_text' => 'Run system health checks after maintenance is completed'
                ],
            ],
            [
                'category' => SystemConfiguration::CATEGORY_MAINTENANCE,
                'key' => 'maintenance_rollback_enabled',
                'value' => '1',
                'description' => 'Enable automatic rollback on maintenance failure',
                'group_name' => 'Safety',
                'data_type' => SystemConfiguration::TYPE_BOOLEAN,
                'sort_order' => 32,
                'requires_restart' => false,
                'is_sensitive' => false,
                'is_readonly' => false,
                'metadata' => [
                    'default' => '1',
                    'help_text' => 'Automatically rollback changes if maintenance fails health checks'
                ],
            ],
            [
                'category' => SystemConfiguration::CATEGORY_MAINTENANCE,
                'key' => 'maintenance_log_level',
                'value' => 'info',
                'description' => 'Logging level for maintenance activities',
                'group_name' => 'Logging',
                'data_type' => SystemConfiguration::TYPE_STRING,
                'sort_order' => 40,
                'requires_restart' => false,
                'is_sensitive' => false,
                'is_readonly' => false,
                'metadata' => [
                    'default' => 'info',
                    'options' => ['debug', 'info', 'warning', 'error'],
                    'help_text' => 'Level of detail for maintenance activity logs'
                ],
            ],
            [
                'category' => SystemConfiguration::CATEGORY_MAINTENANCE,
                'key' => 'maintenance_log_retention_days',
                'value' => '90',
                'description' => 'Days to retain maintenance logs',
                'group_name' => 'Logging',
                'data_type' => SystemConfiguration::TYPE_INTEGER,
                'sort_order' => 41,
                'requires_restart' => false,
                'is_sensitive' => false,
                'is_readonly' => false,
                'metadata' => [
                    'default' => '90',
                    'min' => 7,
                    'max' => 365,
                    'help_text' => 'How long to keep maintenance activity logs'
                ],
            ],
            [
                'category' => SystemConfiguration::CATEGORY_MAINTENANCE,
                'key' => 'maintenance_max_concurrent_users',
                'value' => '5',
                'description' => 'Maximum concurrent admin users during maintenance',
                'group_name' => 'Access Control',
                'data_type' => SystemConfiguration::TYPE_INTEGER,
                'sort_order' => 50,
                'requires_restart' => false,
                'is_sensitive' => false,
                'is_readonly' => false,
                'metadata' => [
                    'default' => '5',
                    'min' => 1,
                    'max' => 20,
                    'help_text' => 'How many administrators can access the system during maintenance'
                ],
            ],
            [
                'category' => SystemConfiguration::CATEGORY_MAINTENANCE,
                'key' => 'maintenance_session_timeout',
                'value' => '30',
                'description' => 'Session timeout during maintenance (minutes)',
                'group_name' => 'Access Control',
                'data_type' => SystemConfiguration::TYPE_INTEGER,
                'sort_order' => 51,
                'requires_restart' => false,
                'is_sensitive' => false,
                'is_readonly' => false,
                'metadata' => [
                    'default' => '30',
                    'min' => 5,
                    'max' => 120,
                    'help_text' => 'How long admin sessions last during maintenance mode'
                ],
            ],
        ];

        foreach ($configurations as $config) {
            SystemConfiguration::updateOrCreate(
                [
                    'category' => $config['category'],
                    'key' => $config['key']
                ],
                $config
            );
        }
    }
}