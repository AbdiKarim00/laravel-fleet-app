export interface User {
  id: number;
  name: string;
  email: string;
  personal_number?: string;
  phone?: string;
  department?: string;
  role: string;
  role_display_name?: string;
  permissions?: {
    id: number;
    name: string;
    description: string;
    created_at: string;
    updated_at: string;
  }[] | string[];
  is_active?: boolean;
  avatar?: string;
  avatar_url?: string;
  location?: string;
  bio?: string;
  preferences?: any;
  last_login_at?: string;
  last_login_ip?: string;
  created_at?: string;
  updated_at?: string;
}

export interface Vehicle {
  id: number;
  registration_number: string;
  engine_number?: string;
  chassis_number?: string;
  make_model?: string;
  year_of_purchase?: number;
  financed_by?: string;
  current_location?: string;
  asset_condition: 'SERVICEABLE' | 'UNSERVICEABLE' | 'MARKED_FOR_DISPOSAL' | 'UNKNOWN';
  has_log_book: boolean;
  notes?: string;
  pool_id?: number;
  driver_id?: number;
  project_id?: number;
  // Additional financial and administrative fields
  tag_number?: string;
  pv_number?: string;
  original_location?: string;
  replacement_date?: string;
  amount?: number;
  depreciation_rate?: number;
  annual_depreciation?: number;
  responsible_officer?: string;
  // Maintenance and compliance fields
  next_maintenance_due?: string;
  last_maintenance_date?: string;
  next_inspection_due?: string;
  last_inspection_date?: string;
  insurance_expiry_date?: string;
  created_at: string;
  updated_at: string;
}

export interface Driver {
  id: number;
  personal_number: string;
  name: string;
  license_number?: string;
  license_expiry?: string;
  license_class?: string;
  department?: string;
  employment_type?: string;
  phone?: string;
  email?: string;
  emergency_contact_name?: string;
  emergency_contact_phone?: string;
  has_defensive_driving?: boolean;
  has_first_aid?: boolean;
  notes?: string;
  active_license_renewal?: {
    status: 'pending' | 'approved' | 'rejected';
  } | null;
  // Extended fields for frontend
  user?: User;
  emergencyContacts?: Array<{
    id: number;
    name: string;
    phone: string;
    relationship: string;
    email?: string | null;
    address?: string | null;
    is_primary?: boolean;
  }>;
  documents?: Array<{
    id: number;
    document_type: string;
    original_filename?: string;
    file_path?: string;
    file_size?: number;
    mime_type?: string;
    description?: string | null;
    created_at: string;
    uploaded_by?: User;
  }>;
  assignments?: Array<{
    id: number;
    vehicle: { registration_number: string; make_model: string };
    start_date: string;
    end_date: string;
    status: string;
  }>;
  activeAssignments?: Array<{
    id: number;
    vehicle: { registration_number: string; make_model: string };
    start_date: string;
    end_date: string;
    status: string;
  }>;
  // Performance and compliance fields
  safety_score?: number;
  performance_rating?: number;
  fuel_efficiency_rating?: number;
  on_time_performance?: number;
  incident_count_ytd?: number;
  overall_rating?: number;
  ntsa_compliance_status?: string;
  last_training_date?: string;
  next_training_due?: string;
  medical_certificate_expiry?: string;
  defensive_driving_expiry?: string;
  first_aid_expiry?: string;
  vehicle_inspection_certified?: boolean;
  emergency_response_trained?: boolean;
  last_performance_review?: string;
  compliance_notes?: string;
  disciplinary_actions?: Array<any>;
  commendations?: Array<any>;
  // Additional fields
  address?: string;
  birth_date?: string;
  date_hired?: string;
  is_active?: boolean;
  created_at?: string;
  updated_at?: string;
}

export interface Assignment {
  id: number;
  assignment_number: string;
  vehicle_id: number;
  driver_id: number;
  start_date: string;
  end_date: string;
  status: string;
  priority: string;
  purpose: string;
  notes: string | null;
  created_at: string;
  updated_at: string;
    is_overdue?: boolean;
    duration_days?: number;
    workload_score?: number;
}

export interface Pool {
  id: number;
  name: string;
  location?: string;
  notes?: string;
  created_at: string;
  updated_at: string;
}

export interface Request {
  id: string;
  user_id?: number;
  title: string;
  description?: string;
  type: string;
  status: string;
  priority: string;
  payload?: Record<string, unknown>;
  due_date?: string;
  assigned_to?: number;
  admin_notes?: string;
  created_at: string;
  updated_at: string;
}

// Global declarations
declare global {
  interface Window {
    axios: any;
    route: (name: string, params?: any) => string;
    Ziggy: import('ziggy').ZiggyConfig;
  }

  function route(name: string, params?: any): string;
}

export interface Tenant {
  id: number;
  name: string;
  domain: string;
  subdomain?: string;
  branding?: {
    primary_logo_url?: string;
    secondary_logo_url?: string;
    favicon_url?: string;
    login_background_url?: string;
    colors: {
      primary: string;
      secondary: string;
      accent: string;
      success: string;
      warning: string;
      error: string;
      neutral: string;
    };
    typography: {
      primary_font: string;
      heading_font: string;
      font_scale: number;
    };
    theme: {
      default_theme: string;
      allow_theme_switching: boolean;
    };
    css_variables: Record<string, string>;
  };
}

export interface PageProps<T = Record<string, unknown>> {
  auth: {
    user: User | null;
  };
  tenant?: Tenant;
  flash: {
    success?: string;
    error?: string;
  };
  csrf_token: string;
  csrfToken: string;
  url: string;
  [key: string]: any;
}

export interface PagePropsWithData<T = Record<string, unknown>> extends PageProps {
  data: T;
}

export interface PaginatedData<T> {
  data: T[];
  current_page: number;
  last_page: number;
  per_page: number;
  total: number;
  from: number;
  to: number;
}

export interface VehicleDisposal {
  id: number;
  vehicle_id: number;
  vehicle: Vehicle;
  disposal_date: string;
  disposal_type: string;
  disposal_value?: number;
  notes?: string;
  created_by?: number;
  creator?: User;
  created_at: string;
  updated_at: string;
  status: string;
}