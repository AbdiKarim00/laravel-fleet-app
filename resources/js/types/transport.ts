// Transport-specific data interfaces that align with admin dashboard patterns

export interface TransportFleetOverview {
  total_vehicles: number;
  available_vehicles: number;
  in_use_vehicles: number;
  maintenance_vehicles: number;
  unserviceable_vehicles: number;
}

export interface TransportVehicleStatus {
  serviceable: number;
  maintenance: number;
  unserviceable: number;
  out_of_service: number;
}

export interface TransportDriverStatus {
  available: number;
  assigned: number;
  license_issues: number;
  on_leave: number;
  training: number;
}

export interface TransportAssignment {
  id: number;
  title: string;
  vehicle_id: number;
  vehicle_name?: string;
  driver_id: number;
  driver_name?: string;
  status: 'active' | 'completed' | 'cancelled' | 'pending';
  start_date: string;
  end_date?: string;
  priority: 'low' | 'medium' | 'high';
  type: 'regular' | 'emergency' | 'maintenance' | 'special';
}

export interface TransportApproval {
  id: number;
  title: string;
  user_name: string;
  user_id: number;
  status: 'pending' | 'approved' | 'rejected';
  created_at: string;
  priority: 'low' | 'medium' | 'high';
  type: 'vehicle_request' | 'driver_assignment' | 'maintenance' | 'fuel_card';
  description?: string;
  requested_date?: string;
  department?: string;
}

export interface TransportRequest {
  id: number;
  title: string;
  user_name: string;
  user_id: number;
  status: 'pending' | 'approved' | 'rejected' | 'cancelled';
  created_at: string;
  updated_at?: string;
  priority: 'low' | 'medium' | 'high';
  type: 'vehicle_request' | 'driver_assignment' | 'maintenance' | 'fuel_card';
  description?: string;
  requested_date?: string;
  department?: string;
  vehicle_id?: number;
  driver_id?: number;
}

export interface TransportMetrics {
  fleet_utilization: number;
  maintenance_costs: number;
  fuel_consumption: number;
  driver_efficiency: number;
  request_processing_time: number;
  approval_rate: number;
}

export interface TransportTrends {
  vehicle_usage_trends: number[];
  maintenance_cost_trends: number[];
  fuel_consumption_trends: number[];
  request_volume_trends: number[];
  driver_performance_trends: number[];
}

export interface TransportAlerts {
  maintenance_due: number;
  license_expiring: number;
  fuel_card_issues: number;
  overdue_returns: number;
  high_priority_requests: number;
}

export interface TransportDashboardData {
  fleet_overview: TransportFleetOverview;
  vehicle_status: TransportVehicleStatus;
  driver_status: TransportDriverStatus;
  active_assignments: TransportAssignment[];
  pending_approvals: TransportApproval[];
  recent_requests: TransportRequest[];
  metrics: TransportMetrics;
  trends: TransportTrends;
  alerts: TransportAlerts;
  last_updated?: string;
}

// Chart data interfaces
export interface TransportChartData {
  labels: string[];
  values: number[];
  colors?: string[];
}

export interface TransportDonutData {
  value: number;
  max: number;
  label: string;
  color: string;
  backgroundColor?: string;
}

// Status interfaces for components
export interface TransportStatusItem {
  label: string;
  value: number;
  color: string;
  backgroundColor: string;
  iconName?: string;
  percentage?: number;
  trend?: {
    value: string | number;
    direction: 'up' | 'down' | 'neutral';
  };
}

// Quick action interfaces
export interface TransportQuickAction {
  title: string;
  iconName: string;
  color: string;
  route: string;
  subtitle?: string;
  badgeCount?: number;
  disabled?: boolean;
  count?: number;
}

// Error and loading states
export interface TransportDashboardError {
  message: string;
  code?: string;
  details?: string;
  timestamp?: string;
}

export interface TransportDashboardState {
  data: TransportDashboardData | null;
  loading: boolean;
  error: TransportDashboardError | null;
  lastRefresh: string | null;
  autoRefresh: boolean;
}