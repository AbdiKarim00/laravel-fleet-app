export interface DocumentRenewal {
  id: number;
  renewable_type: string;
  renewable_id: number;
  document_type: 'license' | 'insurance';
  previous_expiry: string;
  new_expiry: string;
  document_url: string | null;
  status: 'pending' | 'approved' | 'rejected';
  notes: string | null;
  submitted_by: {
    id: number;
    name: string;
    email: string;
  };
  approved_by: {
    id: number;
    name: string;
    email: string;
  } | null;
  created_at: string;
  updated_at: string;
  renewable: {
    id: number;
    name: string;
    type: string;
  };
}

export interface DocumentRenewalFilters {
  search?: string;
  status?: 'pending' | 'approved' | 'rejected';
  document_type?: 'license' | 'insurance';
  renewable_type?: 'driver' | 'vehicle';
}

export interface DocumentRenewalFormData {
  renewable_type: 'driver' | 'vehicle';
  renewable_id: number;
  document_type: 'license' | 'insurance';
  new_expiry: string;
  document?: File;
  notes?: string;
  [key: string]: any;
}

export interface PaginatedDocumentRenewals {
  data: DocumentRenewal[];
  current_page: number;
  last_page: number;
  per_page: number;
  total: number;
  from: number;
  to: number;
}
