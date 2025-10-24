# Design Document

## Overview

This design document outlines the adaptation of the existing admin dashboard architecture (`DashboardLayout.tsx`) to create a unified transport officer dashboard experience. The approach focuses on reusing the proven admin dashboard structure while contextualizing content, navigation, and functionality for transport operations.

The design leverages the existing SAP design system, component library, and layout patterns to ensure consistency across the application while providing transport-specific functionality through configuration and content adaptation rather than component recreation.

## Architecture

### Component Reuse Strategy

The design follows a composition-over-inheritance approach where the existing `DashboardLayout.tsx` serves as the foundation, with transport-specific configuration and content adaptation:

```
DashboardLayout (Base)
├── Header (Reused)
│   ├── Logo/Branding (Reused)
│   ├── Search (Reused)
│   └── User Navigation (Reused)
├── Sidebar Navigation (Reused Structure)
│   ├── Navigation Items (Transport-Configured)
│   └── Navigation Patterns (Reused)
├── Main Content Area (Reused)
│   ├── Page Header (Reused)
│   ├── Breadcrumbs (Reused)
│   └── Content Body (Transport-Specific)
└── Mobile Responsive (Reused)
```

### Layout Adaptation Approach

Instead of creating a separate `TransportOfficerLayout.tsx`, the design proposes enhancing `DashboardLayout.tsx` to support role-based configuration:

1. **Navigation Configuration**: Pass transport-specific navigation items as props
2. **Content Adaptation**: Use the same layout structure with transport-focused content
3. **Branding Consistency**: Maintain the same theming and branding system
4. **Component Reuse**: Leverage existing SAP components for all UI elements

## Components and Interfaces

### Enhanced DashboardLayout Interface

```typescript
interface DashboardLayoutProps {
  title: string;
  subtitle?: string;
  breadcrumbs?: BreadcrumbItem[];
  actions?: ReactNode;
  children: ReactNode;
  renderHeaderActions?: () => ReactNode;
  user?: User;
  // New props for transport adaptation
  navigationConfig?: NavigationConfig;
  dashboardType?: 'admin' | 'transport' | 'operational';
  basePath?: string;
}

interface NavigationConfig {
  items: NavigationItem[];
  sectionTitle: string;
  homeRoute: string;
  logoConfig?: {
    icon: ReactNode;
    title: string;
    href: string;
  };
}
```

### Transport Navigation Configuration

The transport navigation will be configured as follows:

```typescript
const transportNavigationConfig: NavigationConfig = {
  sectionTitle: "Transport Navigation",
  homeRoute: "/transport",
  logoConfig: {
    icon: <Truck size={32} />,
    title: "Transport Operations",
    href: "/transport"
  },
  items: [
    {
      label: 'Dashboard',
      href: '/transport',
      icon: <BarChart3 className='sap-nav-item-icon' />,
      roles: ['transport_officer'],
    },
    {
      label: 'Fleet Management',
      href: '/transport/vehicles',
      icon: <Car className='sap-nav-item-icon' />,
      roles: ['transport_officer'],
      children: [
        {
          label: 'All Vehicles',
          href: '/transport/vehicles',
          icon: <Car className='sap-nav-item-icon' />,
        },
        {
          label: 'Add Vehicle',
          href: '/transport/vehicles/create',
          icon: <Car className='sap-nav-item-icon' />,
        },
        {
          label: 'Maintenance',
          href: '/transport/vehicles/maintenance',
          icon: <Wrench className='sap-nav-item-icon' />,
        },
      ],
    },
    // ... additional transport navigation items
  ]
};
```

### Dashboard Content Components

The design reuses existing admin dashboard components with transport-specific data:

#### Metric Cards
- **Component**: Reuse existing metric card structure from admin dashboard
- **Adaptation**: Transport-specific metrics (Total Vehicles, Available Vehicles, Active Assignments, Pending Approvals)
- **Styling**: Same card design, spacing, and interaction patterns
- **Icons**: Transport-specific icons (Car, Truck, Users, CheckCircle)

#### Status Overview Cards
- **Component**: Reuse admin dashboard card layout
- **Content**: Vehicle Status and Driver Status information
- **Interaction**: Same hover effects and click behaviors
- **Layout**: Same grid system and responsive behavior

#### Data Tables and Lists
- **Component**: Reuse admin dashboard table components
- **Content**: Recent Requests, Assignment Lists, Vehicle Lists
- **Functionality**: Same sorting, filtering, and pagination patterns
- **Actions**: Same action button styles and modal patterns

## Data Models

### Transport Dashboard Data Structure

```typescript
interface TransportDashboardData {
  fleet_overview: {
    total_vehicles: number;
    available_vehicles: number;
    in_use_vehicles: number;
    maintenance_vehicles: number;
  };
  vehicle_status: {
    serviceable: number;
    maintenance: number;
    unserviceable: number;
  };
  driver_status: {
    available: number;
    assigned: number;
    license_issues: number;
  };
  active_assignments: Assignment[];
  pending_approvals: Approval[];
  recent_requests: Request[];
}

interface Assignment {
  id: number;
  title: string;
  vehicle_id: number;
  driver_id: number;
  status: 'active' | 'completed' | 'cancelled';
  start_date: string;
  end_date?: string;
}

interface Approval {
  id: number;
  title: string;
  user_name: string;
  status: 'pending' | 'approved' | 'rejected';
  created_at: string;
  priority: 'low' | 'medium' | 'high';
}
```

### Configuration Data Model

```typescript
interface DashboardConfig {
  type: 'admin' | 'transport' | 'operational';
  navigation: NavigationConfig;
  branding: {
    logo: string;
    title: string;
    primaryColor: string;
  };
  features: {
    search: boolean;
    notifications: boolean;
    userProfile: boolean;
    mobileSupport: boolean;
  };
}
```

## Error Handling

### Consistent Error Patterns

The design maintains the same error handling patterns as the admin dashboard:

1. **Loading States**: Same skeleton loading components and patterns
2. **Error Boundaries**: Reuse existing error boundary components
3. **Network Errors**: Same error message styling and retry mechanisms
4. **Validation Errors**: Same form validation and error display patterns

### Transport-Specific Error Scenarios

```typescript
interface TransportErrorStates {
  dataLoadingError: {
    component: 'AdminErrorCard', // Reuse admin error component
    message: 'Unable to load transport data',
    actions: ['retry', 'refresh']
  };
  navigationError: {
    component: 'AdminErrorBoundary', // Reuse admin error boundary
    fallback: 'TransportDashboardFallback'
  };
  searchError: {
    component: 'AdminSearchError', // Reuse admin search error
    context: 'transport'
  };
}
```

## Testing Strategy

### Component Reuse Testing

1. **Layout Consistency Tests**
   - Verify transport dashboard uses same layout structure as admin
   - Test responsive behavior matches admin dashboard
   - Validate CSS variables and theming consistency

2. **Navigation Testing**
   - Test transport navigation items render correctly
   - Verify role-based access control works with transport roles
   - Test navigation state management and active states

3. **Component Integration Tests**
   - Test admin components work correctly with transport data
   - Verify event handlers and interactions function properly
   - Test error states and loading states with transport context

### Visual Regression Testing

```typescript
describe('Transport Dashboard Visual Consistency', () => {
  test('should match admin dashboard layout structure', () => {
    // Compare layout structure between admin and transport dashboards
  });
  
  test('should maintain consistent spacing and typography', () => {
    // Verify CSS variables and design tokens are applied consistently
  });
  
  test('should preserve responsive behavior', () => {
    // Test mobile and desktop layouts match admin patterns
  });
});
```

### Accessibility Testing

1. **Keyboard Navigation**: Ensure transport dashboard maintains same keyboard navigation as admin
2. **Screen Reader Support**: Verify ARIA labels and roles are consistent
3. **Color Contrast**: Test transport-specific colors meet accessibility standards
4. **Focus Management**: Ensure focus patterns match admin dashboard behavior

## Performance Considerations

### Code Reuse Benefits

1. **Bundle Size**: Reusing admin components reduces overall bundle size
2. **Caching**: Shared components benefit from browser caching
3. **Maintenance**: Single source of truth for layout and styling reduces maintenance overhead

### Optimization Strategy

```typescript
// Lazy load transport-specific content while reusing layout
const TransportDashboard = lazy(() => import('./TransportDashboard'));

// Reuse admin layout with transport configuration
const TransportDashboardPage = () => (
  <DashboardLayout
    navigationConfig={transportNavigationConfig}
    dashboardType="transport"
    basePath="/transport"
  >
    <Suspense fallback={<AdminLoadingSpinner />}>
      <TransportDashboard />
    </Suspense>
  </DashboardLayout>
);
```

### Data Loading Strategy

1. **Shared Data Services**: Reuse admin dashboard data loading patterns
2. **Caching Strategy**: Use same caching mechanisms as admin dashboard
3. **Error Handling**: Leverage existing admin error handling infrastructure
4. **Real-time Updates**: Apply same WebSocket/polling patterns for live data

## Implementation Phases

### Phase 1: Layout Adaptation
- Enhance `DashboardLayout.tsx` to support configuration-based navigation
- Create transport navigation configuration
- Test layout consistency with admin dashboard

### Phase 2: Content Integration
- Adapt existing admin dashboard components for transport data
- Implement transport-specific metric cards using admin card structure
- Create transport dashboard content using admin layout patterns

### Phase 3: Feature Parity
- Ensure all admin dashboard features work with transport context
- Implement transport-specific search functionality
- Add transport-specific quick actions and shortcuts

### Phase 4: Testing and Optimization
- Comprehensive testing of component reuse
- Performance optimization and bundle analysis
- Accessibility audit and compliance verification

This design ensures maximum reuse of the proven admin dashboard architecture while providing transport officers with a tailored, efficient, and consistent user experience.