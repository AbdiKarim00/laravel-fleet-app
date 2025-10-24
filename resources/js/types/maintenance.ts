export type MaintenanceStatus = 'scheduled' | 'in_progress' | 'completed' | 'cancelled';
export type MaintenancePriority = 'low' | 'medium' | 'high';

export interface MaintenanceJob {
  id: number;
  vehicle_id: number;
  title: string;
  description?: string | null;
  status: MaintenanceStatus;
  priority: MaintenancePriority;
  scheduled_date?: string | null;
  due_date?: string | null;
  completed_at?: string | null;
  work_order_url?: string | null;
  cost?: number | null;
  vendor?: string | null;
  created_at?: string;
  updated_at?: string;
  vehicle?: { id: number; registration_number: string; make_model?: string | null };
  created_by?: { id: number; name: string } | null;
  completed_by?: { id: number; name: string } | null;
}

export interface MaintenanceFilters {
  search?: string;
  status?: MaintenanceStatus;
  priority?: MaintenancePriority;
  vehicle_id?: number;
  per_page?: number;
  page?: number;
}

export interface MaintenanceFormData {
  vehicle_id: string; // keep as string for selects
  title: string;
  description?: string;
  priority: MaintenancePriority;
  scheduled_date?: string;
  due_date?: string;
  vendor?: string;
  cost?: string; // string for form input, cast server-side
  work_order?: File | null;
  [key: string]: any;
}

export interface PaginatedMaintenanceJobs {
  data: MaintenanceJob[];
  current_page: number;
  last_page: number;
  per_page: number;
  total: number;
}
