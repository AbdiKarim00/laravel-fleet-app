/**
 * Assignment Management Types
 * 
 * TypeScript type definitions for the Assignment Management System
 * supporting all 6 components of the assignment lifecycle.
 */

// Base User interface for relationships
export interface User {
  id: number;
  name: string;
  email: string;
  role?: string;
}

// Vehicle interface for assignment relationships
export interface Vehicle {
  id: number;
  registration_number: string;
  make_model: string;
  year_of_purchase?: number;
  vehicle_type?: string;
  status?: string;
  current_mileage?: number;
  fuel_type?: string;
  seating_capacity?: number;
}

// Driver interface for assignment relationships
export interface Driver {
  id: number;
  name: string;
  personal_number: string;
  license_number?: string;
  license_class?: string;
  phone_number?: string;
  email?: string;
  status?: string;
  is_available?: boolean;
}

// Pool interface for assignment relationships
export interface Pool {
  id: number;
  name: string;
  description?: string;
  location?: string;
}

// Assignment Request interface
export interface AssignmentRequest {
  id: number;
  requestor_name: string;
  requestor_email: string;
  request_type: string;
  priority: string;
  requested_start_date: string;
  requested_end_date: string;
  purpose: string;
  destination: string;
  passenger_count?: number;
  special_requirements?: string[];
  status: string;
  created_at: string;
  updated_at: string;
}

// Assignment Tracking interface
export interface AssignmentTracking {
  id: number;
  assignment_id: number;
  current_location?: {
    latitude: number;
    longitude: number;
    address?: string;
  };
  status: string;
  location_updated_at?: string;
  distance_covered?: number;
  current_speed?: number;
  route_progress?: number;
  estimated_arrival?: string;
  created_at: string;
  updated_at: string;
}

// Assignment Allocation interface
export interface AssignmentAllocation {
  id: number;
  assignment_id: number;
  vehicle_id: number;
  driver_id: number;
  allocation_score?: number;
  allocation_method: string;
  allocation_reason?: string;
  allocated_at: string;
  allocated_by: number;
  allocation_notes?: string;
}

// Assignment Workflow State interface
export interface AssignmentWorkflowState {
  id: number;
  assignment_id: number;
  state: string;
  previous_state?: string;
  changed_at: string;
  changed_by: number;
  state_data?: Record<string, any>;
  notes?: string;
}

// Assignment Conflict interface
export interface AssignmentConflict {
  id: number;
  conflict_type: string;
  priority: string;
  status: string;
  description: string;
  affected_assignments: number[];
  resolution_suggestions?: string[];
  created_at: string;
  resolved_at?: string;
  resolved_by?: number;
}

// Main Assignment interface
export interface Assignment {
  id: number;
  request_id?: number;
  vehicle_id?: number;
  pool_id?: number;
  driver_id?: number;
  assignment_type: AssignmentType;
  status: AssignmentStatus;
  priority: AssignmentPriority;
  start_date?: string;
  end_date?: string;
  scheduled_start_time?: string;
  scheduled_end_time?: string;
  expected_end_date?: string;
  estimated_duration_hours?: number;
  purpose: string;
  pickup_location?: string;
  destination: string;
  route_details?: Record<string, any>;
  special_requirements?: string[];
  notes?: string;
  allocation_notes?: string;
  completion_notes?: string;
  end_reason?: string;
  end_notes?: string;
  initial_mileage?: number;
  final_mileage?: number;
  fuel_level_start?: number;
  fuel_level_end?: number;
  condition_notes?: string;
  closure_status?: AssignmentClosureStatus;
  verified_at?: string;
  verified_by?: number;
  requested_by?: number;
  approved_by?: number;
  approved_at?: string;
  assigned_by?: number;
  ended_by?: number;
  assigned_at?: string;
  unassigned_at?: string;
  created_at: string;
  updated_at: string;

  // Relationships
  request?: AssignmentRequest;
  vehicle?: Vehicle;
  pool?: Pool;
  driver?: Driver;
  requestedBy?: User;
  approvedBy?: User;
  assignedBy?: User;
  endedBy?: User;
  verifiedBy?: User;
  tracking?: AssignmentTracking[];
  allocations?: AssignmentAllocation[];
  workflowStates?: AssignmentWorkflowState[];
  conflicts?: AssignmentConflict[];
}

// Assignment Status Enum
export type AssignmentStatus = 
  | 'requested'
  | 'planning'
  | 'allocated'
  | 'scheduled'
  | 'active'
  | 'in_progress'
  | 'completed'
  | 'verified'
  | 'cancelled'
  | 'disputed';

export const ASSIGNMENT_STATUSES: Record<AssignmentStatus, string> = {
  requested: 'Requested',
  planning: 'Planning',
  allocated: 'Allocated',
  scheduled: 'Scheduled',
  active: 'Active',
  in_progress: 'In Progress',
  completed: 'Completed',
  verified: 'Verified',
  cancelled: 'Cancelled',
  disputed: 'Disputed',
};

// Assignment Type Enum
export type AssignmentType = 
  | 'regular'
  | 'emergency'
  | 'temporary'
  | 'recurring'
  | 'special';

export const ASSIGNMENT_TYPES: Record<AssignmentType, string> = {
  regular: 'Regular',
  emergency: 'Emergency',
  temporary: 'Temporary',
  recurring: 'Recurring',
  special: 'Special',
};

// Assignment Priority Enum
export type AssignmentPriority = 
  | 'low'
  | 'normal'
  | 'high'
  | 'urgent'
  | 'emergency';

export const ASSIGNMENT_PRIORITIES: Record<AssignmentPriority, string> = {
  low: 'Low',
  normal: 'Normal',
  high: 'High',
  urgent: 'Urgent',
  emergency: 'Emergency',
};

// Assignment Closure Status Enum
export type AssignmentClosureStatus = 
  | 'pending'
  | 'completed'
  | 'verified'
  | 'disputed';

export const ASSIGNMENT_CLOSURE_STATUSES: Record<AssignmentClosureStatus, string> = {
  pending: 'Pending',
  completed: 'Completed',
  verified: 'Verified',
  disputed: 'Disputed',
};

// Assignment Filters interface
export interface AssignmentFilters {
  search?: string;
  status?: AssignmentStatus | 'all';
  priority?: AssignmentPriority | 'all';
  assignment_type?: AssignmentType | 'all';
  driver_id?: number | string;
  vehicle_id?: number | string;
  pool_id?: number | string;
  date_range?: {
    start: string;
    end: string;
  };
  closure_status?: AssignmentClosureStatus | 'all';
  requested_by?: number;
  approved_by?: number;
  verified_by?: number;
}

// Assignment Statistics interface
export interface AssignmentStatistics {
  vehicles: {
    total: number;
    assigned: number;
    unassigned: number;
    assignment_rate: number;
  };
  drivers: {
    total: number;
    with_assignments: number;
    without_assignments: number;
    utilization_rate: number;
  };
  assignments: {
    total_active: number;
    total_completed: number;
    avg_duration_days: number;
    overdue_count: number;
  };
}

// Assignment Metrics interface for reporting
export interface AssignmentMetrics {
  total_assignments: number;
  pending_assignments: number;
  active_assignments: number;
  completed_assignments: number;
  overdue_assignments: number;
  average_completion_time: number;
  resource_utilization: number;
  conflict_count: number;
  efficiency_score: number;
  cost_savings: number;
}

// Assignment Analytics interface
export interface AssignmentAnalytics {
  assignment_trends: {
    labels: string[];
    datasets: Array<{
      label: string;
      data: number[];
      backgroundColor?: string;
      borderColor?: string;
    }>;
  };
  resource_utilization: {
    vehicle_utilization: number;
    driver_utilization: number;
    peak_hours: string[];
  };
  performance_metrics: {
    on_time_completion: number;
    customer_satisfaction: number;
    fuel_efficiency: number;
    cost_per_assignment: number;
  };
  conflict_analysis: {
    total_conflicts: number;
    resolved_conflicts: number;
    average_resolution_time: number;
    conflict_types: Record<string, number>;
  };
}

// Assignment Report Template interface
export interface AssignmentReportTemplate {
  id: number;
  name: string;
  description: string;
  template_type: 'operational' | 'executive' | 'compliance' | 'financial' | 'performance' | 'custom';
  parameters: Record<string, any>;
  schedule?: {
    frequency: 'daily' | 'weekly' | 'monthly' | 'quarterly' | 'yearly';
    day_of_week?: number;
    day_of_month?: number;
    time?: string;
  };
  recipients: string[];
  format: 'pdf' | 'excel' | 'csv' | 'json';
  is_active: boolean;
  created_at: string;
  updated_at: string;
}

// KPI Data interface for dashboard
export interface AssignmentKPIData {
  total_assignments: number;
  pending_requests: number;
  active_assignments: number;
  completed_today: number;
  overdue_assignments: number;
  resource_utilization: number;
  average_response_time: number;
  customer_satisfaction: number;
}

// Executive Summary interface
export interface AssignmentExecutiveSummary {
  period: {
    start_date: string;
    end_date: string;
  };
  overview: {
    total_assignments: number;
    completion_rate: number;
    efficiency_improvement: number;
    cost_savings: number;
  };
  key_metrics: AssignmentKPIData;
  performance_highlights: string[];
  areas_for_improvement: string[];
  recommendations: string[];
  trends: {
    assignment_volume: number;
    resource_utilization: number;
    customer_satisfaction: number;
  };
}

// Route optimization data
export interface RouteData {
  assignment_id: number;
  pickup_coordinates: {
    latitude: number;
    longitude: number;
  };
  destination_coordinates: {
    latitude: number;
    longitude: number;
  };
  waypoints?: Array<{
    latitude: number;
    longitude: number;
    stop_duration?: number;
  }>;
  estimated_distance: number;
  estimated_duration: number;
  optimized_route?: {
    path: Array<{latitude: number; longitude: number}>;
    instructions: string[];
    total_distance: number;
    total_duration: number;
  };
}

// Real-time tracking data
export interface RealTimeTrackingData {
  assignment_id: number;
  current_location: {
    latitude: number;
    longitude: number;
    accuracy?: number;
    timestamp: string;
  };
  status: string;
  progress: {
    distance_covered: number;
    remaining_distance: number;
    progress_percentage: number;
    estimated_arrival: string;
  };
  vehicle_data?: {
    speed: number;
    fuel_level: number;
    engine_status: string;
  };
}

// Conflict resolution data
export interface ConflictResolution {
  conflict_id: number;
  resolution_type: 'reassign' | 'override' | 'defer' | 'cancel';
  resolution_data: Record<string, any>;
  proposed_by: number;
  approved_by?: number;
  implemented_at?: string;
  resolution_notes?: string;
  success_rate?: number;
}

// Performance grading data
export interface PerformanceGrade {
  assignment_id: number;
  overall_grade: 'A' | 'B' | 'C' | 'D' | 'F';
  criteria_scores: {
    timeliness: number;
    efficiency: number;
    safety: number;
    customer_satisfaction: number;
    resource_utilization: number;
  };
  feedback: string;
  recommendations: string[];
  graded_by: number;
  graded_at: string;
}