# Transport Dashboard Components

This directory contains transport-specific components that are adapted from the admin dashboard components to work with transport data while maintaining the same visual design language and interaction patterns.

## Overview

The transport components follow the same design principles as the admin dashboard but are specifically tailored for transport operations data. They reuse the SAP design system and maintain consistency with the existing admin interface.

## Components

### TransportMetricCard

A metric display card adapted from the admin dashboard metric tiles, designed for transport KPIs.

```tsx
import { TransportMetricCard } from '@/components/transport';
import { Car } from 'lucide-react';

<TransportMetricCard
  title="Total Vehicles"
  value={25}
  icon={<Car size={32} />}
  color="var(--auth-primary)"
  backgroundColor="var(--sap-primary-background)"
  onClick={() => router.visit('/transport/vehicles')}
  trend={{
    value: '+5%',
    direction: 'up',
    color: 'var(--sap-success)'
  }}
/>
```

**Props:**
- `title` (string): The metric title
- `value` (string | number): The metric value to display
- `icon` (ReactNode): Icon to display
- `color` (string, optional): Primary color for the card
- `backgroundColor` (string, optional): Background color
- `onClick` (function, optional): Click handler
- `subtitle` (string, optional): Additional subtitle text
- `badge` (ReactNode, optional): Badge element to display
- `trend` (object, optional): Trend information with value, direction, and color

### TransportStatusCard

A status overview card that displays multiple status items in a structured format.

```tsx
import { TransportStatusCard } from '@/components/transport';
import { CheckCircle, AlertTriangle } from 'lucide-react';

const statusItems = [
  {
    label: 'Serviceable',
    value: 15,
    color: 'var(--sap-success)',
    backgroundColor: 'var(--sap-success-background)',
    icon: <CheckCircle size={16} />,
  },
  {
    label: 'Maintenance',
    value: 3,
    color: 'var(--sap-warning)',
    backgroundColor: 'var(--sap-warning-background)',
    icon: <AlertTriangle size={16} />,
  },
];

<TransportStatusCard
  title="Vehicle Status"
  subtitle="Current fleet condition overview"
  items={statusItems}
  showPercentages={true}
  layout="vertical"
  onClick={() => router.visit('/transport/vehicles')}
/>
```

**Props:**
- `title` (string): Card title
- `subtitle` (string, optional): Card subtitle
- `items` (StatusItem[]): Array of status items to display
- `onClick` (function, optional): Click handler for the entire card
- `showPercentages` (boolean, optional): Whether to show percentage calculations
- `layout` ('vertical' | 'horizontal', optional): Layout direction for items
- `actions` (ReactNode, optional): Action buttons for the card header

### TransportQuickActionCard

A quick action card for common transport operations.

```tsx
import { TransportQuickActionCard } from '@/components/transport';
import { Car } from 'lucide-react';

<TransportQuickActionCard
  title="Manage Vehicles"
  icon={<Car size={24} />}
  color="var(--auth-primary)"
  onClick={() => router.visit('/transport/vehicles')}
  subtitle="25 total vehicles"
  badge={<span>New</span>}
  disabled={false}
/>
```

**Props:**
- `title` (string): Action title
- `icon` (ReactNode): Action icon
- `color` (string): Theme color for the action
- `onClick` (function): Click handler
- `subtitle` (string, optional): Additional description
- `badge` (ReactNode, optional): Badge element
- `disabled` (boolean, optional): Whether the action is disabled

### TransportRequestCard

A card for displaying transport requests with admin dashboard list patterns.

```tsx
import { TransportRequestCard } from '@/components/transport';

const requests = [
  {
    id: 1,
    title: 'Vehicle Request #001',
    user_name: 'John Doe',
    status: 'pending',
    created_at: '2024-01-15',
    priority: 'high',
  },
];

<TransportRequestCard
  title="Recent Requests"
  subtitle="Latest vehicle requests requiring attention"
  requests={requests}
  onViewAll={() => router.visit('/transport/approvals')}
  onViewRequest={(request) => router.visit(`/transport/approvals/${request.id}`)}
  maxItems={5}
/>
```

**Props:**
- `title` (string): Card title
- `subtitle` (string, optional): Card subtitle
- `requests` (TransportRequest[]): Array of request objects
- `onViewAll` (function, optional): Handler for "View All" action
- `onViewRequest` (function, optional): Handler for individual request clicks
- `maxItems` (number, optional): Maximum number of items to display
- `showEmpty` (boolean, optional): Whether to show empty state
- `emptyMessage` (string, optional): Custom empty state message

## Chart Components

### TransportDonutChart

Enhanced donut chart component for transport metrics.

```tsx
import { TransportDonutChart } from '@/components/transport/TransportCharts';

<TransportDonutChart
  value={15}
  max={25}
  label="Available Vehicles"
  color="var(--sap-success)"
  backgroundColor="var(--sap-success-background)"
  onClick={() => router.visit('/transport/vehicles?status=available')}
  showPercentage={true}
/>
```

### TransportLineChart

Line chart component for trend visualization.

```tsx
import { TransportLineChart } from '@/components/transport/TransportCharts';

<TransportLineChart
  data={[10, 15, 12, 18, 20, 16, 22]}
  label="Vehicle Usage (7 Days)"
  color="var(--auth-primary)"
  showGrid={true}
  animate={true}
/>
```

### TransportBarChart

Bar chart component for categorical data.

```tsx
import { TransportBarChart } from '@/components/transport/TransportCharts';

<TransportBarChart
  data={[5, 3, 2]}
  labels={['Serviceable', 'Maintenance', 'Unserviceable']}
  colors={['var(--sap-success)', 'var(--sap-warning)', 'var(--sap-error)']}
  label="Vehicle Status Distribution"
  showValues={true}
/>
```

## Data Adapter Utility

The `TransportDataAdapter` utility class helps convert transport data to work with admin dashboard component patterns.

```tsx
import { TransportDataAdapter } from '@/utils/transportDataAdapter';

// Convert fleet data to metric format
const fleetMetrics = TransportDataAdapter.getFleetMetrics(dashboardData);

// Convert status data to status items
const vehicleStatusItems = TransportDataAdapter.getVehicleStatusItems(dashboardData);

// Generate quick actions
const quickActions = TransportDataAdapter.getQuickActions(dashboardData);

// Get trend chart data
const trendCharts = TransportDataAdapter.getTrendCharts(dashboardData);
```

## Type Definitions

All transport-specific types are defined in `@/types/transport.ts`:

- `TransportDashboardData`: Main dashboard data interface
- `TransportFleetOverview`: Fleet metrics interface
- `TransportVehicleStatus`: Vehicle status breakdown
- `TransportDriverStatus`: Driver availability status
- `TransportAssignment`: Assignment data structure
- `TransportRequest`: Request data structure
- `TransportStatusItem`: Status item for cards
- `TransportQuickAction`: Quick action definition

## Design Principles

1. **Consistency**: All components follow the same design patterns as admin dashboard components
2. **Reusability**: Components are designed to work with different transport data types
3. **Accessibility**: Full keyboard navigation and screen reader support
4. **Responsiveness**: Components adapt to different screen sizes
5. **Theming**: Support for tenant branding and custom color schemes

## Usage Examples

See `resources/js/examples/TransportDashboardAdaptedExample.tsx` for a complete example of how to use these components together to create a transport dashboard that maintains admin dashboard consistency.

## Testing

All components include comprehensive unit tests in the `__tests__` directory. Run tests with:

```bash
npm run test:transport-components
```

## Integration with Admin Dashboard

These components are designed to be used alongside the enhanced `DashboardLayout` component with transport-specific configuration:

```tsx
import DashboardLayout from '@/layouts/DashboardLayout';
import { transportNavigationConfig } from '@/config/transportNavigation';

<DashboardLayout
  navigationConfig={transportNavigationConfig}
  dashboardType="transport"
  basePath="/transport"
>
  {/* Transport dashboard content using adapted components */}
</DashboardLayout>
```

This ensures that the transport dashboard maintains the same layout structure, navigation patterns, and visual consistency as the admin dashboard while providing transport-specific functionality.