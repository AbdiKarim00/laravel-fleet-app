<?php

namespace Database\Seeders;

use App\Models\SystemConfiguration;
use App\Models\User;
use Illuminate\Database\Seeder;

class SystemConfigurationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $systemAdmin = User::whereHas('role', function($q) { 
            $q->where('name', 'system_admin'); 
        })->first();
        $createdBy = $systemAdmin?->id ?? 1;

        $configurations = [
            // General Application Settings
            [
                'category' => SystemConfiguration::CATEGORY_APPLICATION,
                'key' => 'app_name',
                'value' => 'Government Fleet Management System',
                'type' => SystemConfiguration::TYPE_STRING,
                'description' => 'The official name of the application displayed throughout the system',
                '// group_name' => 'General',
                '// sort_order' => 1,
                '// metadata' => [
                    'required' => true,
                    'validation' => ['min_length' => 3, 'max_length' => 100],
                    'default' => 'Government Fleet Management System'
                ],
                '// created_by' => $createdBy,
            ],
            [
                'category' => SystemConfiguration::CATEGORY_APPLICATION,
                'key' => 'organization_name',
                'value' => 'Department of Transportation',
                'type' => SystemConfiguration::TYPE_STRING,
                'description' => 'Name of the government organization using this system',
                '// group_name' => 'General',
                '// sort_order' => 2,
                '// metadata' => [
                    'required' => true,
                    'validation' => ['min_length' => 3, 'max_length' => 200],
                    'default' => 'Government Department'
                ],
                '// created_by' => $createdBy,
            ],
            [
                'category' => SystemConfiguration::CATEGORY_APPLICATION,
                'key' => 'department_code',
                'value' => 'DOT-2024',
                'type' => SystemConfiguration::TYPE_STRING,
                'description' => 'Official department code for government reporting',
                '// group_name' => 'General',
                '// sort_order' => 3,
                '// metadata' => [
                    'required' => true,
                    'validation' => ['pattern' => '/^[A-Z]{2,5}-\d{4}$/'],
                    'default' => 'DEPT-2024'
                ],
                '// created_by' => $createdBy,
            ],
            [
                'category' => SystemConfiguration::CATEGORY_APPLICATION,
                'key' => 'contact_email',
                'value' => 'admin@transportation.gov',
                'type' => SystemConfiguration::TYPE_STRING,
                'description' => 'Primary contact email for system administration',
                '// group_name' => 'General',
                '// sort_order' => 4,
                '// metadata' => [
                    'required' => true,
                    'validation' => ['pattern' => '/^[^\s@]+@[^\s@]+\.[^\s@]+$/'],
                    'default' => 'admin@government.gov'
                ],
                '// created_by' => $createdBy,
            ],
            [
                'category' => SystemConfiguration::CATEGORY_APPLICATION,
                'key' => 'admin_contact_email',
                'value' => 'admin@transportation.gov',
                'type' => SystemConfiguration::TYPE_STRING,
                'description' => 'Administrator contact email for support requests',
                '// group_name' => 'General',
                '// sort_order' => 4,
                '// metadata' => [
                    'required' => true,
                    'validation' => ['pattern' => '/^[^\s@]+@[^\s@]+\.[^\s@]+$/'],
                    'default' => 'admin@transportation.gov'
                ],
                '// created_by' => $createdBy,
            ],
            [
                'category' => SystemConfiguration::CATEGORY_APPLICATION,
                'key' => 'support_phone',
                'value' => '+254-XXX-XXXX',
                'type' => SystemConfiguration::TYPE_STRING,
                'description' => 'Support phone number for system users',
                '// group_name' => 'General',
                '// sort_order' => 5,
                '// metadata' => [
                    'required' => false,
                    'default' => '+254-XXX-XXXX'
                ],
                '// created_by' => $createdBy,
            ],
            [
                'category' => SystemConfiguration::CATEGORY_APPLICATION,
                'key' => 'support_hours',
                'value' => 'Monday - Friday, 8:00 AM - 5:00 PM EAT',
                'type' => SystemConfiguration::TYPE_STRING,
                'description' => 'Support office hours for system users',
                '// group_name' => 'General',
                '// sort_order' => 6,
                '// metadata' => [
                    'required' => false,
                    'validation' => ['min_length' => 10, 'max_length' => 20],
                    'default' => '+1-800-000-0000'
                ],
                '// created_by' => $createdBy,
            ],

            // System Behavior Settings
            [
                'category' => SystemConfiguration::CATEGORY_APPLICATION,
                'key' => 'maintenance_mode',
                'value' => '0',
                'type' => SystemConfiguration::TYPE_BOOLEAN,
                'description' => 'Enable maintenance mode to restrict system access',
                '// group_name' => 'System Behavior',
                '// sort_order' => 10,
                'requires_restart' => true,
                '// metadata' => [
                    'required' => true,
                    'default' => false
                ],
                '// created_by' => $createdBy,
            ],
            [
                'category' => SystemConfiguration::CATEGORY_APPLICATION,
                'key' => 'max_concurrent_users',
                'value' => '500',
                'type' => SystemConfiguration::TYPE_INTEGER,
                'description' => 'Maximum number of concurrent users allowed',
                '// group_name' => 'System Behavior',
                '// sort_order' => 11,
                '// metadata' => [
                    'required' => true,
                    'validation' => ['min_value' => 10, 'max_value' => 10000],
                    'default' => 500
                ],
                '// created_by' => $createdBy,
            ],
            [
                'category' => SystemConfiguration::CATEGORY_APPLICATION,
                'key' => 'session_timeout_minutes',
                'value' => '30',
                'type' => SystemConfiguration::TYPE_INTEGER,
                'description' => 'User session timeout in minutes for security compliance',
                '// group_name' => 'System Behavior',
                '// sort_order' => 12,
                '// metadata' => [
                    'required' => true,
                    'validation' => ['min_value' => 5, 'max_value' => 480],
                    'default' => 30
                ],
                '// created_by' => $createdBy,
            ],
            [
                'category' => SystemConfiguration::CATEGORY_APPLICATION,
                'key' => 'auto_logout_enabled',
                'value' => '1',
                'type' => SystemConfiguration::TYPE_BOOLEAN,
                'description' => 'Automatically log out users after session timeout',
                '// group_name' => 'System Behavior',
                '// sort_order' => 13,
                '// metadata' => [
                    'required' => true,
                    'default' => true
                ],
                '// created_by' => $createdBy,
            ],

            // Data Management Settings
            [
                'category' => SystemConfiguration::CATEGORY_APPLICATION,
                'key' => 'data_retention_days',
                'value' => '2555', // 7 years for government compliance
                'type' => SystemConfiguration::TYPE_INTEGER,
                'description' => 'Number of days to retain system data for compliance (7 years = 2555 days)',
                '// group_name' => 'Data Management',
                '// sort_order' => 20,
                '// metadata' => [
                    'required' => true,
                    'validation' => ['min_value' => 365, 'max_value' => 3650],
                    'default' => 2555
                ],
                '// created_by' => $createdBy,
            ],
            [
                'category' => SystemConfiguration::CATEGORY_APPLICATION,
                'key' => 'backup_frequency_hours',
                'value' => '24',
                'type' => SystemConfiguration::TYPE_INTEGER,
                'description' => 'Frequency of automated backups in hours',
                '// group_name' => 'Data Management',
                '// sort_order' => 21,
                '// metadata' => [
                    'required' => true,
                    'validation' => ['min_value' => 1, 'max_value' => 168],
                    'default' => 24
                ],
                '// created_by' => $createdBy,
            ],
            [
                'category' => SystemConfiguration::CATEGORY_APPLICATION,
                'key' => 'audit_log_enabled',
                'value' => '1',
                'type' => SystemConfiguration::TYPE_BOOLEAN,
                'description' => 'Enable comprehensive audit logging for compliance',
                '// group_name' => 'Data Management',
                '// sort_order' => 22,
                '// metadata' => [
                    'required' => true,
                    'default' => true
                ],
                '// created_by' => $createdBy,
            ],
            [
                'category' => SystemConfiguration::CATEGORY_APPLICATION,
                'key' => 'export_format_default',
                'value' => 'xlsx',
                'type' => SystemConfiguration::TYPE_STRING,
                'description' => 'Default format for data exports (xlsx, csv, pdf)',
                '// group_name' => 'Data Management',
                '// sort_order' => 23,
                '// metadata' => [
                    'required' => true,
                    'validation' => ['pattern' => '/^(xlsx|csv|pdf)$/'],
                    'default' => 'xlsx'
                ],
                '// created_by' => $createdBy,
            ],

            // Integration Settings
            [
                'category' => SystemConfiguration::CATEGORY_APPLICATION,
                'key' => 'api_rate_limit_per_minute',
                'value' => '1000',
                'type' => SystemConfiguration::TYPE_INTEGER,
                'description' => 'API rate limit per minute for external integrations',
                '// group_name' => 'Integration',
                '// sort_order' => 30,
                '// metadata' => [
                    'required' => true,
                    'validation' => ['min_value' => 10, 'max_value' => 10000],
                    'default' => 1000
                ],
                '// created_by' => $createdBy,
            ],
            [
                'category' => SystemConfiguration::CATEGORY_APPLICATION,
                'key' => 'external_api_timeout_seconds',
                'value' => '30',
                'type' => SystemConfiguration::TYPE_INTEGER,
                'description' => 'Timeout for external API calls in seconds',
                '// group_name' => 'Integration',
                '// sort_order' => 31,
                '// metadata' => [
                    'required' => true,
                    'validation' => ['min_value' => 5, 'max_value' => 300],
                    'default' => 30
                ],
                '// created_by' => $createdBy,
            ],

            // Notification Settings
            [
                'category' => SystemConfiguration::CATEGORY_APPLICATION,
                'key' => 'email_notifications_enabled',
                'value' => '1',
                'type' => SystemConfiguration::TYPE_BOOLEAN,
                'description' => 'Enable email notifications for system events',
                '// group_name' => 'Notifications',
                '// sort_order' => 40,
                '// metadata' => [
                    'required' => true,
                    'default' => true
                ],
                '// created_by' => $createdBy,
            ],
            [
                'category' => SystemConfiguration::CATEGORY_APPLICATION,
                'key' => 'notification_sender_email',
                'value' => 'noreply@transportation.gov',
                'type' => SystemConfiguration::TYPE_STRING,
                'description' => 'Email address used as sender for system notifications',
                '// group_name' => 'Notifications',
                '// sort_order' => 41,
                '// metadata' => [
                    'required' => true,
                    'validation' => ['pattern' => '/^[^\s@]+@[^\s@]+\.[^\s@]+$/'],
                    'default' => 'noreply@government.gov'
                ],
                '// created_by' => $createdBy,
            ],
            [
                'category' => SystemConfiguration::CATEGORY_APPLICATION,
                'key' => 'critical_alert_recipients',
                'value' => 'admin@transportation.gov,security@transportation.gov',
                'type' => SystemConfiguration::TYPE_STRING,
                'description' => 'Comma-separated list of emails for critical system alerts',
                '// group_name' => 'Notifications',
                '// sort_order' => 42,
                '// metadata' => [
                    'required' => true,
                    'validation' => ['min_length' => 5],
                    'default' => 'admin@government.gov'
                ],
                '// created_by' => $createdBy,
            ],

            // Compliance Settings
            [
                'category' => SystemConfiguration::CATEGORY_APPLICATION,
                'key' => 'compliance_framework',
                'value' => 'FISMA',
                'type' => SystemConfiguration::TYPE_STRING,
                'description' => 'Primary compliance framework (FISMA, SOX, HIPAA, etc.)',
                '// group_name' => 'Compliance',
                '// sort_order' => 50,
                '// metadata' => [
                    'required' => true,
                    'validation' => ['pattern' => '/^(FISMA|SOX|HIPAA|PCI-DSS|NIST)$/'],
                    'default' => 'FISMA'
                ],
                '// created_by' => $createdBy,
            ],
            [
                'category' => SystemConfiguration::CATEGORY_APPLICATION,
                'key' => 'security_classification',
                'value' => 'MODERATE',
                'type' => SystemConfiguration::TYPE_STRING,
                'description' => 'FIPS 199 security categorization (LOW, MODERATE, HIGH)',
                '// group_name' => 'Compliance',
                '// sort_order' => 51,
                '// metadata' => [
                    'required' => true,
                    'validation' => ['pattern' => '/^(LOW|MODERATE|HIGH)$/'],
                    'default' => 'MODERATE'
                ],
                '// created_by' => $createdBy,
            ],
            [
                'category' => SystemConfiguration::CATEGORY_APPLICATION,
                'key' => 'ato_expiration_date',
                'value' => '2027-12-31',
                'type' => SystemConfiguration::TYPE_STRING,
                'description' => 'Authority to Operate (ATO) expiration date',
                '// group_name' => 'Compliance',
                '// sort_order' => 52,
                '// metadata' => [
                    'required' => true,
                    'validation' => ['pattern' => '/^\d{4}-\d{2}-\d{2}$/'],
                    'default' => '2027-12-31'
                ],
                '// created_by' => $createdBy,
            ],
        ];

        foreach ($configurations as $config) {
            SystemConfiguration::create($config);
        }

        $this->command->info('System configuration settings created successfully!');
    }
}