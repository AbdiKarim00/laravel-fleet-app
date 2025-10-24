<?php

return [
    'categories' => [
        'user_management' => [
            'label' => 'User Management',
            'description' => 'Manage users, roles, and access control',
            'permissions' => [
                'users.view' => 'View Users',
                'users.create' => 'Create Users',
                'users.edit' => 'Edit Users',
                'users.delete' => 'Delete Users',
                'users.toggle_status' => 'Activate/Deactivate Users',
                'roles.view' => 'View Roles',
                'roles.create' => 'Create Roles',
                'roles.edit' => 'Edit Roles',
                'roles.delete' => 'Delete Roles',
                'permissions.manage' => 'Manage Permissions',
            ]
        ],
        'fleet_management' => [
            'label' => 'Fleet Management',
            'description' => 'Manage vehicles, drivers, and fleet operations',
            'permissions' => [
                'vehicles.view' => 'View Vehicles',
                'vehicles.create' => 'Create Vehicles',
                'vehicles.edit' => 'Edit Vehicles',
                'vehicles.delete' => 'Delete Vehicles',
                'drivers.view' => 'View Drivers',
                'drivers.create' => 'Create Drivers',
                'drivers.edit' => 'Edit Drivers',
                'drivers.delete' => 'Delete Drivers',
                'pools.manage' => 'Manage Vehicle Pools',
            ]
        ],
        'system_config' => [
            'label' => 'System Configuration',
            'description' => 'Configure system settings and preferences',
            'permissions' => [
                'system.view' => 'View System Settings',
                'system.edit' => 'Edit System Settings',
                'branding.manage' => 'Manage Branding',
                'tenants.manage' => 'Manage Tenants',
                'maintenance.manage' => 'Manage Maintenance Mode',
            ]
        ],
        'reports' => [
            'label' => 'Reports & Analytics',
            'description' => 'Access reports and analytics data',
            'permissions' => [
                'reports.view' => 'View Reports',
                'reports.export' => 'Export Reports',
                'reports.security' => 'View Security Reports',
                'reports.performance' => 'View Performance Reports',
                'reports.usage' => 'View Usage Reports',
                'analytics.view' => 'View Analytics Dashboard',
            ]
        ],
        'security' => [
            'label' => 'Security & Audit',
            'description' => 'Manage security settings and audit logs',
            'permissions' => [
                'security.view' => 'View Security Dashboard',
                'audit.view' => 'View Audit Logs',
                'audit.export' => 'Export Audit Data',
                'security.manage' => 'Manage Security Settings',
                'access.manage' => 'Manage Access Controls',
            ]
        ],
        'requests' => [
            'label' => 'Request Management',
            'description' => 'Handle user requests and approvals',
            'permissions' => [
                'requests.view' => 'View Requests',
                'requests.create' => 'Create Requests',
                'requests.approve' => 'Approve Requests',
                'requests.reject' => 'Reject Requests',
                'requests.assign' => 'Assign Requests',
            ]
        ]
    ],

    // Default role permissions
    'default_permissions' => [
        'system_admin' => [
            // Full access to everything
            'users.view', 'users.create', 'users.edit', 'users.delete', 'users.toggle_status',
            'roles.view', 'roles.create', 'roles.edit', 'roles.delete', 'permissions.manage',
            'vehicles.view', 'vehicles.create', 'vehicles.edit', 'vehicles.delete',
            'drivers.view', 'drivers.create', 'drivers.edit', 'drivers.delete', 'pools.manage',
            'system.view', 'system.edit', 'branding.manage', 'tenants.manage', 'maintenance.manage',
            'reports.view', 'reports.export', 'reports.security', 'reports.performance', 'reports.usage', 'analytics.view',
            'security.view', 'audit.view', 'audit.export', 'security.manage', 'access.manage',
            'requests.view', 'requests.create', 'requests.approve', 'requests.reject', 'requests.assign',
        ],
        'transport_officer' => [
            'users.view',
            'vehicles.view', 'vehicles.create', 'vehicles.edit', 'drivers.view', 'drivers.create', 'drivers.edit', 'pools.manage',
            'reports.view', 'reports.export', 'reports.performance', 'reports.usage',
            'requests.view', 'requests.create', 'requests.approve', 'requests.assign',
        ],
        'operational_admin' => [
            'users.view', 'users.create', 'users.edit', 'users.toggle_status',
            'vehicles.view', 'vehicles.edit', 'drivers.view', 'drivers.edit',
            'system.view', 'branding.manage',
            'reports.view', 'reports.export', 'analytics.view',
            'requests.view', 'requests.create', 'requests.approve', 'requests.assign',
        ],
        'driver' => [
            'vehicles.view', 'drivers.view',
            'requests.view', 'requests.create',
        ],
        'employee' => [
            'requests.view', 'requests.create',
        ],
    ],

    // Permission levels for display
    'levels' => [
        'full' => ['icon' => '✅', 'label' => 'Full Access', 'color' => 'success'],
        'read' => ['icon' => '📖', 'label' => 'Read Only', 'color' => 'warning'],
        'none' => ['icon' => '❌', 'label' => 'No Access', 'color' => 'error'],
    ]
];