// Shared types for Access Request modals and components

export interface AccessRequest {
  id: number;
  name: string;
  email: string;
  phone?: string;
  personal_number?: string;
  job_group?: string;
  position?: string;
  department?: string;
  requested_role: string;
  reason: string;
  status: 'pending' | 'approved' | 'rejected';
  created_at: string;
  updated_at?: string;
  processed_at?: string;
  processed_by?: number;
  admin_notes?: string;
  rejection_reason?: string;
  
  // Additional fields from enhanced model
  user_id?: number;
  requested_by?: number;
  request_type?: string;
  priority?: 'low' | 'medium' | 'high' | 'urgent';
  current_role?: string;
  current_permissions?: string[];
  requested_permissions?: string[];
  requested_resources?: string[];
  title?: string;
  business_justification?: string;
  technical_requirements?: string;
  access_scope?: string[];
  requested_start_date?: string;
  requested_end_date?: string;
  is_temporary?: boolean;
}

export interface ApprovalData {
  adminNotes?: string;
}

export interface RejectionData {
  rejectionReason: string;
  adminNotes?: string;
}

export interface ModalErrorState {
  hasError: boolean;
  message: string;
  field?: string;
  type: 'validation' | 'network' | 'server' | 'permission';
}

export interface FormErrors {
  [key: string]: string | undefined;
  general?: string;
  network?: string;
  validation?: string;
}

// API Response types
export interface ApiError {
  message: string;
  errors?: Record<string, string[]>;
  status?: number;
  response?: {
    status: number;
    data: {
      message: string;
      errors?: Record<string, string[]>;
    };
  };
}

export interface ApiResponse<T = any> {
  data: T;
  message?: string;
  success: boolean;
}