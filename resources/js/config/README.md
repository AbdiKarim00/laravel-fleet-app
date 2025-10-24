# Transport Navigation Configuration

This directory contains the navigation configuration system for the transport officer dashboard, designed to match the admin dashboard patterns while providing transport-specific functionality.

## Overview

The transport navigation system follows the same architectural patterns as the admin dashboard to ensure consistency across the application. It provides:

- **Role-based access control** - Navigation items are filtered based on user roles
- **Hierarchical navigation** - Support for nested menu items with expandable sections
- **Consistent styling** - Uses the same SAP component library and CSS classes as admin dashboard
- **Type safety** - Full TypeScript support with proper interfaces

## Files

### `transportNavigation.ts`

The main configuration file that defines the transport navigation structure.

**Key exports:**
- `transportNavigationConfig` - The complete navigation configuration
- `filterNavigationByRole()` - Utility to filter navigation by user role
- `getTransportNavigationForRole()` - Get filtered navigation for specific role
- `TRANSPORT_ROLES` - Constants for transport role definitions

### `../utils/navigationUtils.ts`

Utility functions for navigation state management and interaction.

**Key exports:**
- `isNavigationItemActive()` - Check if navigation item is currently active
- `getActiveNavigationPath()` - Get breadcrumb path for current location
- `generateNavigationBreadcrumbs()` - Generate breadcrumb items
- `hasNavigationAccess()` - Check role-based access to navigation items
- `validateNavigationConfig()` - Validate navigation configuration structure

## Usage

### Basic Usage with DashboardLayout

```tsx
import { DashboardLayout } from '@/layouts/DashboardLayout';
import { transportNavigationConfig } from '@/config/transportNavigation';

function TransportDashboard() {
  return (
    <DashboardLayout
      title="Transport Dashboard"
      navigationConfig={transportNavigationConfig}
      dashboardType="transport"
      basePath="/transport"
    >
      {/* Your transport dashboard content */}
    </DashboardLayout>
  );
}
```

### Role-based Navigation

```tsx
import { getTransportNavigationForRole } from '@/config/transportNavigation';

function TransportDashboardWithRole({ userRole }: { userRole: string }) {
  const navigationConfig = getTransportNavigationForRole(userRole);
  
  return (
    <DashboardLayout
      title="Transport Dashboard"
      navigationConfig={navigationConfig}
      dashboardType="transport"
      basePath="/transport"
    >
      {/* Content */}
    </DashboardLayout>
  );
}
```

### Navigation Utilities

```tsx
import { 
  isNavigationItemActive, 
  generateNavigationBreadcrumbs 
} from '@/utils/navigationUtils';
import { transportNavigationConfig } from '@/config/transportNavigation';

function MyComponent() {
  const currentPath = window.location.pathname;
  
  // Check if a specific item is active
  const isDashboardActive = isNavigationItemActive(
    transportNavigationConfig.items[0], 
    currentPath
  );
  
  // Generate breadcrumbs
  const breadcrumbs = generateNavigationBreadcrumbs(
    transportNavigationConfig.items,
    currentPath
  );
  
  return (
    <div>
      {/* Use navigation state */}
    </div>
  );
}
```

## Navigation Structure

The transport navigation follows this hierarchical structure:

```
Transport Dashboard
├── Fleet Management
│   ├── All Vehicles
│   ├── Add Vehicle
│   ├── Vehicle Status
│   └── Maintenance
├── Driver Management
│   ├── All Drivers
│   ├── Add Driver
│   ├── Driver Status
│   └── Certifications
├── Assignments
│   ├── Active Assignments
│   ├── Create Assignment
│   └── Assignment History
├── Access Requests
│   ├── Pending Approvals
│   ├── All Requests
│   └── Request History
├── Fuel Management
│   ├── Fuel Cards
│   ├── Transactions
│   └── Fuel Reports
├── Reports & Analytics
│   ├── Fleet Reports
│   ├── Driver Reports
│   └── Utilization Reports
└── Transport Settings
    ├── Fleet Configuration
    ├── Driver Policies
    └── Notification Settings
```

## Role Definitions

The system supports three main roles with hierarchical access:

- **`transport_officer`** - Primary transport operations role
- **`operational_admin`** - Administrative oversight with full transport access
- **`system_admin`** - System-wide administrative access

### Role Hierarchy

```
system_admin (highest access)
├── operational_admin
└── transport_officer (base transport access)
```

## Consistency with Admin Dashboard

The transport navigation maintains consistency with the admin dashboard through:

### 1. Component Structure
- Uses the same `NavigationConfig` interface
- Follows identical navigation item patterns
- Maintains consistent icon usage with `sap-nav-item-icon` class

### 2. URL Patterns
- All transport URLs start with `/transport`
- Follows RESTful conventions (e.g., `/transport/vehicles/create`)
- Maintains consistent path structure

### 3. Role-based Access
- Uses the same role filtering logic as admin dashboard
- Supports hierarchical role inheritance
- Provides consistent access control patterns

### 4. Styling and Interaction
- Uses identical CSS classes and styling patterns
- Maintains same hover states and active indicators
- Follows consistent responsive behavior

## Adding New Navigation Items

To add new navigation items:

1. **Add to the configuration:**
```tsx
{
  label: 'New Section',
  href: '/transport/new-section',
  icon: React.createElement(NewIcon, { className: 'sap-nav-item-icon' }),
  roles: ['transport_officer', 'operational_admin', 'system_admin'],
  children: [
    {
      label: 'Sub Item',
      href: '/transport/new-section/sub',
      icon: React.createElement(SubIcon, { className: 'sap-nav-item-icon' }),
      roles: ['transport_officer', 'operational_admin', 'system_admin'],
    },
  ],
}
```

2. **Follow the patterns:**
- Use consistent role definitions
- Include proper icons with `sap-nav-item-icon` class
- Follow URL structure conventions
- Add appropriate roles for access control

3. **Test the changes:**
- Run the navigation tests to ensure structure is valid
- Test role-based filtering works correctly
- Verify navigation state management functions properly

## Testing

The navigation system includes comprehensive tests:

```bash
# Run navigation configuration tests
npm test -- --run resources/js/config/transportNavigation.test.ts

# Run navigation utilities tests
npm test -- --run resources/js/utils/navigationUtils.test.ts

# Run both test suites
npm test -- --run resources/js/config/transportNavigation.test.ts resources/js/utils/navigationUtils.test.ts
```

## Best Practices

1. **Maintain Consistency**: Always follow the same patterns as the admin dashboard
2. **Role-based Design**: Consider role hierarchy when adding new items
3. **URL Structure**: Keep URLs consistent and RESTful
4. **Icon Usage**: Use appropriate icons with consistent className
5. **Testing**: Add tests for new navigation items and utilities
6. **Documentation**: Update this README when making significant changes

## Troubleshooting

### Common Issues

1. **Navigation item not showing**: Check role-based access and user permissions
2. **Active state not working**: Verify URL patterns and path matching logic
3. **Icons not displaying**: Ensure proper icon import and className usage
4. **Breadcrumbs incorrect**: Check navigation hierarchy and path structure

### Debugging Tools

Use the navigation utilities for debugging:

```tsx
import { getNavigationStats, validateNavigationConfig } from '@/utils/navigationUtils';

// Get navigation statistics
const stats = getNavigationStats(transportNavigationConfig.items, userRole);
console.log('Navigation stats:', stats);

// Validate configuration
const validation = validateNavigationConfig(transportNavigationConfig.items);
if (!validation.isValid) {
  console.error('Navigation validation errors:', validation.errors);
}
```