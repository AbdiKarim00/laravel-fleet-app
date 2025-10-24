import {
  TransportDashboardData,
  TransportStatusItem,
  TransportQuickAction,
  TransportDonutData,
  TransportChartData,
} from '@/types/transport';

/**
 * Adapts transport dashboard data to work with admin dashboard component patterns
 */
export class TransportDataAdapter {
  /**
   * Convert fleet overview to metric card data
   */
  static getFleetMetrics(data: TransportDashboardData): TransportDonutData[] {
    const { fleet_overview } = data;
    
    return [
      {
        value: fleet_overview.total_vehicles || 0,
        max: fleet_overview.total_vehicles || 1,
        label: 'Total Vehicles',
        color: 'var(--auth-primary)',
        backgroundColor: 'var(--sap-primary-background)',
      },
      {
        value: fleet_overview.available_vehicles || 0,
        max: fleet_overview.total_vehicles || 1,
        label: 'Available Vehicles',
        color: 'var(--sap-success)',
        backgroundColor: 'var(--sap-success-background)',
      },
      {
        value: fleet_overview.in_use_vehicles || 0,
        max: fleet_overview.total_vehicles || 1,
        label: 'In Use',
        color: 'var(--sap-warning)',
        backgroundColor: 'var(--sap-warning-background)',
      },
      {
        value: data.pending_approvals?.length || 0,
        max: 20, // Reasonable max for pending approvals
        label: 'Pending Approvals',
        color: (data.pending_approvals?.length || 0) > 5 ? 'var(--sap-error)' : 'var(--sap-success)',
        backgroundColor: (data.pending_approvals?.length || 0) > 5 ? 'var(--sap-error-background)' : 'var(--sap-success-background)',
      },
    ];
  }

  /**
   * Convert vehicle status to status items
   */
  static getVehicleStatusItems(data: TransportDashboardData): TransportStatusItem[] {
    const { vehicle_status } = data;
    
    return [
      {
        label: 'Serviceable',
        value: vehicle_status.serviceable || 0,
        color: 'var(--sap-success)',
        backgroundColor: 'var(--sap-success-background)',
        iconName: 'CheckCircle',
      },
      {
        label: 'In Maintenance',
        value: vehicle_status.maintenance || 0,
        color: 'var(--sap-warning)',
        backgroundColor: 'var(--sap-warning-background)',
        iconName: 'Wrench',
      },
      {
        label: 'Unserviceable',
        value: vehicle_status.unserviceable || 0,
        color: 'var(--sap-error)',
        backgroundColor: 'var(--sap-error-background)',
        iconName: 'AlertTriangle',
      },
    ];
  }

  /**
   * Convert driver status to status items
   */
  static getDriverStatusItems(data: TransportDashboardData): TransportStatusItem[] {
    const { driver_status } = data;
    
    return [
      {
        label: 'Available',
        value: driver_status.available || 0,
        color: 'var(--sap-success)',
        backgroundColor: 'var(--sap-success-background)',
        iconName: 'UserCheck',
      },
      {
        label: 'Assigned',
        value: driver_status.assigned || 0,
        color: 'var(--auth-primary)',
        backgroundColor: 'var(--sap-primary-background)',
        iconName: 'Users',
      },
      {
        label: 'License Issues',
        value: driver_status.license_issues || 0,
        color: 'var(--sap-error)',
        backgroundColor: 'var(--sap-error-background)',
        iconName: 'AlertTriangle',
      },
    ];
  }

  /**
   * Generate quick actions for transport dashboard
   */
  static getQuickActions(data: TransportDashboardData): TransportQuickAction[] {
    const pendingCount = data.pending_approvals?.length || 0;
    const maintenanceCount = data.vehicle_status?.maintenance || 0;
    const assignmentCount = data.active_assignments?.length || 0;
    
    return [
      {
        title: 'Manage Vehicles',
        iconName: 'Car',
        color: 'var(--auth-primary)',
        route: '/transport/vehicles',
        subtitle: `${data.fleet_overview?.total_vehicles || 0} total`,
        count: data.fleet_overview?.total_vehicles || 0,
      },
      {
        title: 'Manage Drivers',
        iconName: 'Users',
        color: 'var(--sap-success)',
        route: '/transport/drivers',
        subtitle: `${data.driver_status?.available || 0} available`,
        count: data.driver_status?.available || 0,
      },
      {
        title: 'Assignments',
        iconName: 'BarChart3',
        color: 'var(--sap-warning)',
        route: '/transport/assignments',
        subtitle: `${assignmentCount} active`,
        count: assignmentCount,
      },
      {
        title: 'Approvals',
        iconName: 'Clock',
        color: pendingCount > 0 ? 'var(--sap-error)' : 'var(--sap-success)',
        route: '/transport/approvals',
        subtitle: `${pendingCount} pending`,
        count: pendingCount,
        badgeCount: pendingCount > 0 ? pendingCount : undefined,
      },
      {
        title: 'Maintenance',
        iconName: 'Wrench',
        color: maintenanceCount > 0 ? 'var(--sap-warning)' : 'var(--sap-success)',
        route: '/transport/maintenance',
        subtitle: `${maintenanceCount} in service`,
        count: maintenanceCount,
      },
      {
        title: 'Reports',
        iconName: 'FileText',
        color: 'var(--sap-info)',
        route: '/transport/reports',
        subtitle: 'Analytics & insights',
      },
    ];
  }

  /**
   * Convert trends data to chart format
   */
  static getTrendCharts(data: TransportDashboardData): {
    vehicleUsage: TransportChartData;
    maintenanceCosts: TransportChartData;
    fuelConsumption: TransportChartData;
    requestVolume: TransportChartData;
  } {
    const { trends } = data;
    
    return {
      vehicleUsage: {
        labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
        values: trends?.vehicle_usage_trends || [],
        colors: ['var(--auth-primary)'],
      },
      maintenanceCosts: {
        labels: ['Week 1', 'Week 2', 'Week 3', 'Week 4'],
        values: trends?.maintenance_cost_trends || [],
        colors: ['var(--sap-warning)'],
      },
      fuelConsumption: {
        labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
        values: trends?.fuel_consumption_trends || [],
        colors: ['var(--sap-error)'],
      },
      requestVolume: {
        labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
        values: trends?.request_volume_trends || [],
        colors: ['var(--sap-success)', 'var(--sap-warning)', 'var(--sap-error)'],
      },
    };
  }

  /**
   * Get status colors based on values and thresholds
   */
  static getStatusColor(value: number, thresholds: { warning: number; error: number }): {
    color: string;
    backgroundColor: string;
    status: 'success' | 'warning' | 'error';
  } {
    if (value >= thresholds.error) {
      return {
        color: 'var(--sap-error)',
        backgroundColor: 'var(--sap-error-background)',
        status: 'error',
      };
    } else if (value >= thresholds.warning) {
      return {
        color: 'var(--sap-warning)',
        backgroundColor: 'var(--sap-warning-background)',
        status: 'warning',
      };
    } else {
      return {
        color: 'var(--sap-success)',
        backgroundColor: 'var(--sap-success-background)',
        status: 'success',
      };
    }
  }

  /**
   * Calculate utilization percentage
   */
  static calculateUtilization(used: number, total: number): number {
    if (total === 0) return 0;
    return Math.round((used / total) * 100);
  }

  /**
   * Format numbers for display
   */
  static formatNumber(value: number): string {
    if (value >= 1000000) {
      return `${(value / 1000000).toFixed(1)}M`;
    } else if (value >= 1000) {
      return `${(value / 1000).toFixed(1)}K`;
    }
    return value.toString();
  }

  /**
   * Get priority color for requests/approvals
   */
  static getPriorityColor(priority: 'low' | 'medium' | 'high'): string {
    switch (priority) {
      case 'high':
        return 'var(--sap-error)';
      case 'medium':
        return 'var(--sap-warning)';
      case 'low':
        return 'var(--sap-success)';
      default:
        return 'var(--auth-gray-600)';
    }
  }

  /**
   * Get status badge variant
   */
  static getStatusBadgeVariant(status: string): 'success' | 'warning' | 'error' | 'neutral' {
    switch (status.toLowerCase()) {
      case 'approved':
      case 'active':
      case 'completed':
      case 'serviceable':
      case 'available':
        return 'success';
      case 'pending':
      case 'in_use':
      case 'assigned':
      case 'maintenance':
        return 'warning';
      case 'rejected':
      case 'cancelled':
      case 'unserviceable':
      case 'license_issues':
        return 'error';
      default:
        return 'neutral';
    }
  }
}