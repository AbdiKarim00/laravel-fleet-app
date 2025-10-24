export interface VehicleMetrics {
  total: number;
  serviceable: number;
  unserviceable: number;
  maintenance: number;
  marked_for_disposal: number;
  unknown: number;
}

export interface AssignmentMetrics {
  assigned: number;
  unassigned: number;
}

export interface VehicleFilters {
  search?: string;
  condition?: string;
  project_id?: string;
  assignment_status?: string;
  disposal_status?: string;
}

export interface VehicleMetricsResponse {
  success: boolean;
  data: {
    vehicle_metrics: VehicleMetrics;
    assignment_metrics: AssignmentMetrics;
    combined_stats: VehicleMetrics & AssignmentMetrics;
  };
  meta: {
    filters_applied: VehicleFilters;
    is_consistent: boolean;
    last_updated: string;
    calculation_time_ms: number;
  };
}

export interface TransportDashboardMetrics {
  fleet_overview: {
    total_vehicles: number;
    available_vehicles: number;
    in_use_vehicles: number;
    maintenance_vehicles: number;
  };
  vehicle_status: VehicleMetrics;
  driver_status: {
    available: number;
    assigned: number;
    license_issues: number;
  };
  active_assignments: any[];
  pending_approvals: any[];
  recent_requests: any[];
  utilization_trend?: number[];
  maintenance_trend?: number[];
  assignment_trend?: number[];
}