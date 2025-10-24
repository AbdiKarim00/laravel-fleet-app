// Disposal Management Type Definitions

export interface Vehicle {
  id: number;
  registration_number: string;
  make_model: string;
  year: number;
  current_mileage: number;
  asset_condition: string;
  purchase_date: string;
  purchase_price: number;
  book_value: number;
  last_service_date?: string;
}

export interface User {
  id: number;
  name: string;
  email: string;
  department?: string;
  role?: string;
}

// Evaluation Types
export interface DisposalEvaluation {
  id: number;
  vehicle: Vehicle;
  evaluator: User & {
    type: 'internal' | 'external' | 'automated';
  };
  evaluation_date: string;
  evaluation_type: string;
  evaluation_type_label: string;
  recommendation: 'continue' | 'repair' | 'dispose';
  recommendation_label: string;
  condition_score: number;
  estimated_repair_cost?: number;
  notes?: string;
  status: 'pending' | 'approved' | 'rejected' | 'completed';
  status_label: string;
  inspection_photos: InspectionPhoto[];
  created_at: string;
  updated_at: string;
  approved_by?: User;
  approved_at?: string;
}

export interface InspectionPhoto {
  id: number;
  file_path: string;
  file_name: string;
  file_size: number;
}

export interface EvaluationStats {
  total: number;
  pending: number;
  dispose_recommended: number;
  overdue: number;
}

// Approval Types
export interface ApprovalItem {
  id: number;
  type: 'evaluation' | 'disposal' | 'valuation';
  type_label: string;
  item_id: number;
  item_data: {
    id: number;
    recommendation?: string;
    condition_score?: number;
    estimated_value?: number;
    disposal_method?: string;
    reason?: string;
    notes?: string;
  };
  vehicle: Vehicle;
  submitted_by: User;
  current_approver: User;
  approval_level: number;
  total_levels: number;
  status: 'pending' | 'approved' | 'rejected' | 'escalated';
  status_label: string;
  priority: 'low' | 'normal' | 'high' | 'urgent';
  priority_label: string;
  submitted_at: string;
  due_date?: string;
  approved_at?: string;
  rejected_at?: string;
  rejection_reason?: string;
  days_pending: number;
  approval_history: ApprovalHistory[];
  next_approvers: Array<User & { level: number }>;
}

export interface ApprovalHistory {
  id: number;
  approver: User;
  action: 'approved' | 'rejected' | 'commented' | 'escalated';
  action_label: string;
  comments?: string;
  created_at: string;
  level: number;
}

export interface ApprovalStats {
  total_pending: number;
  my_pending: number;
  overdue: number;
  approved_today: number;
  avg_approval_time: number;
}

// Valuation Types
export interface AssetValuation {
  id: number;
  vehicle: Vehicle;
  valuator: User & {
    type: 'internal' | 'external' | 'automated';
  };
  valuation_date: string;
  valuation_type: string;
  valuation_type_label: string;
  market_value: number;
  trade_in_value: number;
  auction_value: number;
  insurance_value: number;
  depreciation_rate: number;
  condition_adjustment: number;
  final_valuation: number;
  confidence_level: number;
  status: 'pending' | 'completed' | 'expired' | 'draft';
  status_label: string;
  valid_until: string;
  notes?: string;
  market_data_sources: string[];
  created_at: string;
  updated_at: string;
  approved_by?: User;
  approved_at?: string;
}

export interface MarketData {
  similar_vehicles: Array<{
    make_model: string;
    year: number;
    mileage: number;
    price: number;
    source: string;
    date: string;
    variance_percentage?: number;
  }>;
  market_trends: {
    depreciation_rate: number;
    demand_level: 'low' | 'medium' | 'high';
    price_trend: string;
  };
  suggested_values: {
    market_value: number;
    trade_in_value: number;
    auction_value: number;
    insurance_value: number;
  };
}

export interface MarketComparison {
  similar_vehicles: Array<{
    make_model: string;
    year: number;
    mileage: number;
    price: number;
    source: string;
    date: string;
    variance_percentage: number;
  }>;
  market_position: {
    percentile: number;
    above_market: boolean;
    variance_amount: number;
  };
}

export interface ValuationStats {
  total_valuations: number;
  pending_valuations: number;
  completed_today: number;
  avg_market_value: number;
  total_portfolio_value: number;
  depreciation_trend: number;
}

export interface ValuationHistory {
  id: number;
  valuation_date: string;
  final_valuation: number;
  valuator_name: string;
  status: string;
}

// Documentation Types
export interface Document {
  id: number;
  title: string;
  document_type: string;
  document_type_label: string;
  category: string;
  category_label: string;
  file_name: string;
  file_path: string;
  file_size: number;
  mime_type: string;
  vehicle?: Vehicle;
  disposal_request?: {
    id: number;
    disposal_method: string;
  };
  uploaded_by: User;
  status: 'active' | 'pending' | 'expired' | 'archived';
  status_label: string;
  compliance_status: 'compliant' | 'non_compliant' | 'under_review' | 'not_applicable';
  compliance_status_label: string;
  expiry_date?: string;
  tags: string[];
  description?: string;
  version: number;
  is_confidential: boolean;
  created_at: string;
  updated_at: string;
}

export interface DocumentStats {
  total_documents: number;
  pending_review: number;
  compliance_documents: number;
  expired_documents: number;
  storage_used: number;
  recent_uploads: number;
}

// Compliance Types
export interface ComplianceRequirement {
  id: number;
  name: string;
  description: string;
  category: string;
  category_label: string;
  regulatory_body: string;
  frequency: string;
  frequency_label: string;
  is_mandatory: boolean;
  status: 'compliant' | 'non_compliant' | 'overdue' | 'pending';
  status_label: string;
  next_due_date?: string;
  last_completed_date?: string;
  completion_rate: number;
  associated_documents: number;
  vehicles_affected: number;
}

export interface ComplianceCertificate {
  id: number;
  certificate_type: string;
  certificate_type_label: string;
  certificate_number: string;
  issued_by: string;
  issued_date: string;
  expiry_date: string;
  status: 'valid' | 'expired' | 'expiring' | 'pending';
  status_label: string;
  vehicle?: Vehicle;
  disposal_request?: {
    id: number;
    disposal_method: string;
  };
  file_path?: string;
}

export interface ComplianceStats {
  total_requirements: number;
  compliant_requirements: number;
  overdue_requirements: number;
  expiring_certificates: number;
  compliance_rate: number;
  certificates_issued: number;
}

// Audit Types
export interface AuditEntry {
  id: number;
  event_type: string;
  event_type_label: string;
  action: string;
  action_label: string;
  entity_type: string;
  entity_id: number;
  entity_name: string;
  user: User;
  ip_address: string;
  user_agent: string;
  changes?: {
    old_values: Record<string, any>;
    new_values: Record<string, any>;
  };
  metadata?: Record<string, any>;
  severity: 'low' | 'medium' | 'high' | 'critical';
  severity_label: string;
  created_at: string;
  vehicle?: Vehicle;
  disposal_request?: {
    id: number;
    disposal_method: string;
  };
  document?: {
    id: number;
    title: string;
    document_type: string;
  };
}

export interface AuditStats {
  total_entries: number;
  entries_today: number;
  critical_events: number;
  unique_users: number;
  most_active_user: string;
  most_common_action: string;
}

// Common Types
export interface PaginatedResponse<T> {
  data: T[];
  links: Array<{
    url?: string;
    label: string;
    active: boolean;
  }>;
  meta: {
    current_page: number;
    from: number;
    last_page: number;
    per_page: number;
    to: number;
    total: number;
  };
}

export interface FilterOptions {
  search?: string;
  status?: string;
  type?: string;
  category?: string;
  vehicle_id?: string;
  user_id?: string;
  date_from?: string;
  date_to?: string;
  sort?: string;
  direction?: 'asc' | 'desc';
}

// Form Data Types
export interface EvaluationFormData {
  vehicle_id: string;
  evaluation_type: string;
  evaluation_date: string;
  recommendation: string;
  condition_score: string;
  estimated_repair_cost: string;
  notes: string;
  inspection_photos: File[];
}

export interface ValuationFormData {
  vehicle_id: string;
  valuation_type: string;
  valuation_date: string;
  market_value: string;
  trade_in_value: string;
  auction_value: string;
  insurance_value: string;
  condition_adjustment: string;
  depreciation_rate: string;
  confidence_level: string;
  valid_until: string;
  notes: string;
  use_market_data: boolean;
}

export interface DocumentFormData {
  title: string;
  document_type: string;
  category: string;
  description: string;
  vehicle_id: string;
  disposal_request_id: string;
  expiry_date: string;
  is_confidential: boolean;
  tags: string;
  files: File[];
}

export interface ApprovalFormData {
  action: 'approve' | 'reject';
  comments: string;
}

// Component Props Types
export interface BasePageProps {
  auth: {
    user: User;
  };
}

export interface EvaluationIndexProps extends BasePageProps {
  evaluations: PaginatedResponse<DisposalEvaluation>;
  filters: FilterOptions;
  evaluationTypes: Record<string, string>;
  recommendations: Record<string, string>;
  statuses: Record<string, string>;
  stats: EvaluationStats;
}

export interface ApprovalIndexProps extends BasePageProps {
  approvals: PaginatedResponse<ApprovalItem>;
  filters: FilterOptions;
  types: Record<string, string>;
  statuses: Record<string, string>;
  priorities: Record<string, string>;
  approvers: Array<User & { role: string }>;
  stats: ApprovalStats;
  canApprove: boolean;
}

export interface ValuationIndexProps extends BasePageProps {
  valuations: PaginatedResponse<AssetValuation>;
  filters: FilterOptions;
  valuationTypes: Record<string, string>;
  statuses: Record<string, string>;
  valuators: Array<User & { type: string }>;
  stats: ValuationStats;
}

export interface DocumentationIndexProps extends BasePageProps {
  documents: PaginatedResponse<Document>;
  filters: FilterOptions;
  documentTypes: Record<string, string>;
  categories: Record<string, string>;
  statuses: Record<string, string>;
  complianceStatuses: Record<string, string>;
  vehicles: Vehicle[];
  stats: DocumentStats;
}

// Utility Types
export type DisposalStatus = 'pending' | 'approved' | 'rejected' | 'completed' | 'expired' | 'archived';
export type Priority = 'low' | 'normal' | 'high' | 'urgent';
export type Recommendation = 'continue' | 'repair' | 'dispose';
export type ValuatorType = 'internal' | 'external' | 'automated';
export type ComplianceStatus = 'compliant' | 'non_compliant' | 'under_review' | 'not_applicable';
export type AuditSeverity = 'low' | 'medium' | 'high' | 'critical';