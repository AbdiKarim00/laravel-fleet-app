<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class SystemPagesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $pages = [
            // Admin-only pages
            [
                'title' => 'User Management',
                'subtitle' => 'Manage users and roles',
                'url' => '/admin/users',
                'category' => 'settings',
                'description' => 'Create, edit, and manage user accounts, roles, and permissions',
                'keywords' => ['users', 'roles', 'permissions', 'admin', 'accounts', 'management'],
                'required_roles' => ['system_admin'],
                'icon' => 'users',
                'sort_order' => 10
            ],
            [
                'title' => 'Security Dashboard',
                'subtitle' => 'Access control and security monitoring',
                'url' => '/admin/security/dashboard',
                'category' => 'settings',
                'description' => 'Monitor security events, access logs, and system security status',
                'keywords' => ['security', 'access', 'control', 'monitoring', 'logs', 'events'],
                'required_roles' => ['system_admin'],
                'icon' => 'shield',
                'sort_order' => 20
            ],
            [
                'title' => 'System Configuration',
                'subtitle' => 'Application settings and preferences',
                'url' => '/admin/config/application',
                'category' => 'settings',
                'description' => 'Configure system-wide settings, preferences, and application behavior',
                'keywords' => ['system', 'configuration', 'application', 'settings', 'preferences'],
                'required_roles' => ['system_admin'],
                'icon' => 'settings',
                'sort_order' => 30
            ],
            [
                'title' => 'Branding Configuration',
                'subtitle' => 'Customize logos and themes',
                'url' => '/admin/config/branding',
                'category' => 'settings',
                'description' => 'Customize system branding, logos, colors, and visual themes',
                'keywords' => ['branding', 'logos', 'themes', 'customization', 'colors', 'visual'],
                'required_roles' => ['system_admin'],
                'icon' => 'palette',
                'sort_order' => 40
            ],
            [
                'title' => 'Email Configuration',
                'subtitle' => 'Email server and notification settings',
                'url' => '/admin/config/email',
                'category' => 'settings',
                'description' => 'Configure email servers, SMTP settings, and notification preferences',
                'keywords' => ['email', 'smtp', 'notifications', 'mail', 'server', 'configuration'],
                'required_roles' => ['system_admin'],
                'icon' => 'mail',
                'sort_order' => 50
            ],
            [
                'title' => 'System Reports',
                'subtitle' => 'Generate and view system reports',
                'url' => '/admin/reports',
                'category' => 'settings',
                'description' => 'Access system reports, analytics, and administrative insights',
                'keywords' => ['reports', 'analytics', 'system', 'insights', 'data', 'statistics'],
                'required_roles' => ['system_admin'],
                'icon' => 'file-text',
                'sort_order' => 60
            ],

            // Pages available to multiple roles
            [
                'title' => 'Vehicle Management',
                'subtitle' => 'Fleet vehicles and assignments',
                'url' => '/vehicles',
                'category' => 'settings',
                'description' => 'Manage fleet vehicles, assignments, maintenance, and vehicle information',
                'keywords' => ['vehicles', 'fleet', 'management', 'assignments', 'maintenance', 'cars'],
                'required_roles' => ['system_admin', 'transport_officer', 'operational_admin'],
                'icon' => 'car',
                'sort_order' => 70
            ],
            [
                'title' => 'Driver Management',
                'subtitle' => 'Driver profiles and licenses',
                'url' => '/drivers',
                'category' => 'settings',
                'description' => 'Manage driver profiles, licenses, certifications, and assignments',
                'keywords' => ['drivers', 'licenses', 'profiles', 'management', 'certifications'],
                'required_roles' => ['system_admin', 'transport_officer', 'operational_admin'],
                'icon' => 'user',
                'sort_order' => 80
            ],
            [
                'title' => 'Fleet Utilization',
                'subtitle' => 'Vehicle usage analytics and optimization',
                'url' => '/fleet-utilization',
                'category' => 'analytics',
                'description' => 'Analyze fleet utilization, optimize vehicle usage, and track performance metrics',
                'keywords' => ['fleet', 'utilization', 'analytics', 'optimization', 'usage', 'metrics'],
                'required_roles' => ['system_admin', 'transport_officer', 'operational_admin'],
                'icon' => 'bar-chart',
                'sort_order' => 90
            ],
            [
                'title' => 'Analytics Dashboard',
                'subtitle' => 'Fleet performance and insights',
                'url' => '/analytics',
                'category' => 'analytics',
                'description' => 'View comprehensive analytics, performance metrics, and business insights',
                'keywords' => ['analytics', 'dashboard', 'performance', 'insights', 'metrics', 'data'],
                'required_roles' => ['system_admin', 'transport_officer', 'operational_admin'],
                'icon' => 'trending-up',
                'sort_order' => 100
            ]
        ];

        foreach ($pages as $page) {
            \App\Models\SystemPage::updateOrCreate(
                ['url' => $page['url']],
                $page
            );
        }
    }
}
