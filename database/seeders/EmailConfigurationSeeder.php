<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\SystemConfiguration;

class EmailConfigurationSeeder extends Seeder
{
    /**
     * Run the database seeder.
     */
    public function run(): void
    {
        $emailConfigs = [
            [
                'category' => SystemConfiguration::CATEGORY_EMAIL,
                'key' => 'mail_driver',
                'value' => config('mail.default', 'smtp'),
                'description' => 'Email driver (smtp, sendmail, mailgun, etc.)',
                'group_name' => 'SMTP Settings',
                'data_type' => SystemConfiguration::TYPE_STRING,
                'metadata' => ['required' => true],
                'sort_order' => 1,
            ],
            [
                'category' => SystemConfiguration::CATEGORY_EMAIL,
                'key' => 'mail_host',
                'value' => config('mail.mailers.smtp.host', 'localhost'),
                'description' => 'SMTP server hostname',
                'group_name' => 'SMTP Settings',
                'data_type' => SystemConfiguration::TYPE_STRING,
                'metadata' => ['required' => true],
                'sort_order' => 2,
            ],
            [
                'category' => SystemConfiguration::CATEGORY_EMAIL,
                'key' => 'mail_port',
                'value' => config('mail.mailers.smtp.port', '587'),
                'description' => 'SMTP server port',
                'group_name' => 'SMTP Settings',
                'data_type' => SystemConfiguration::TYPE_INTEGER,
                'metadata' => ['required' => true],
                'sort_order' => 3,
            ],
            [
                'category' => SystemConfiguration::CATEGORY_EMAIL,
                'key' => 'mail_username',
                'value' => config('mail.mailers.smtp.username', ''),
                'description' => 'SMTP username',
                'group_name' => 'SMTP Settings',
                'data_type' => SystemConfiguration::TYPE_STRING,
                'is_sensitive' => true,
                'metadata' => [],
                'sort_order' => 4,
            ],
            [
                'category' => SystemConfiguration::CATEGORY_EMAIL,
                'key' => 'mail_password',
                'value' => config('mail.mailers.smtp.password', ''),
                'description' => 'SMTP password',
                'group_name' => 'SMTP Settings',
                'data_type' => SystemConfiguration::TYPE_ENCRYPTED,
                'is_sensitive' => true,
                'metadata' => [],
                'sort_order' => 5,
            ],
            [
                'category' => SystemConfiguration::CATEGORY_EMAIL,
                'key' => 'mail_encryption',
                'value' => config('mail.mailers.smtp.encryption', 'tls') ?: 'none',
                'description' => 'Email encryption (tls, ssl, or none)',
                'group_name' => 'SMTP Settings',
                'data_type' => SystemConfiguration::TYPE_STRING,
                'metadata' => [],
                'sort_order' => 6,
            ],
            [
                'category' => SystemConfiguration::CATEGORY_EMAIL,
                'key' => 'mail_from_address',
                'value' => config('mail.from.address', 'noreply@example.com'),
                'description' => 'Default from email address',
                'group_name' => 'Email Settings',
                'data_type' => SystemConfiguration::TYPE_STRING,
                'metadata' => ['required' => true],
                'sort_order' => 7,
            ],
            [
                'category' => SystemConfiguration::CATEGORY_EMAIL,
                'key' => 'mail_from_name',
                'value' => config('mail.from.name', 'Fleet Management System'),
                'description' => 'Default from name',
                'group_name' => 'Email Settings',
                'data_type' => SystemConfiguration::TYPE_STRING,
                'metadata' => ['required' => true],
                'sort_order' => 8,
            ],
        ];

        foreach ($emailConfigs as $config) {
            SystemConfiguration::updateOrCreate(
                ['category' => $config['category'], 'key' => $config['key']],
                $config
            );
        }
    }
}