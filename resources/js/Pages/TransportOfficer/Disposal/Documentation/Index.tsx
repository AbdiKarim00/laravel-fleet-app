import React, { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { transportNavigationConfig } from '@/config/transportNavigation';
import { SAPCard, SAPButton, SAPInput, SAPSelect, SAPBadge } from '@/components/sap';
import { PageProps } from '@/types';
import {
  Search,
  Plus,
  FileText,
  Upload,
  Download,
  Eye,
  Edit,
  Trash2,
  Calendar,
  User,
  Shield,
  AlertTriangle,
  CheckCircle,
  Clock,
  Filter,
  Archive,
  RefreshCw
} from 'lucide-react';

interface Document {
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
  vehicle?: {
    id: number;
    registration_number: string;
    make_model: string;
  };
  disposal_request?: {
    id: number;
    disposal_method: string;
  };
  uploaded_by: {
    id: number;
    name: string;
    department: string;
  };
  status: string;
  status_label: string;
  compliance_status: string;
  compliance_status_label: string;
  expiry_date?: string;
  tags: string[];
  description?: string;
  version: number;
  is_confidential: boolean;
  created_at: string;
  updated_at: string;
}

interface DocumentStats {
  total_documents: number;
  pending_review: number;
  compliance_documents: number;
  expired_documents: number;
  storage_used: number;
  recent_uploads: number;
}

interface DocumentIndexProps extends PageProps {
  documents: {
    data: Document[];
    links: any[];
    meta: any;
  };
  filters: {
    search?: string;
    type?: string;
    category?: string;
    status?: string;
    compliance_status?: string;
    vehicle_id?: string;
    date_from?: string;
    date_to?: string;
    sort?: string;
    direction?: string;
  };
  documentTypes: Record<string, string>;
  categories: Record<string, string>;
  statuses: Record<string, string>;
  complianceStatuses: Record<string, string>;
  vehicles: Array<{ id: number; registration_number: string; make_model: string }>;
  stats: DocumentStats;
}

export default function DocumentationIndex({
  auth,
  documents,
  filters,
  documentTypes,
  categories,
  statuses,
  complianceStatuses,
  vehicles,
  stats,
}: DocumentIndexProps) {
  const [searchTerm, setSearchTerm] = useState(filters.search || '');
  const [selectedType, setSelectedType] = useState(filters.type || '');
  const [selectedCategory, setSelectedCategory] = useState(filters.category || '');
  const [selectedStatus, setSelectedStatus] = useState(filters.status || '');
  const [selectedComplianceStatus, setSelectedComplianceStatus] = useState(filters.compliance_status || '');
  const [selectedVehicle, setSelectedVehicle] = useState(filters.vehicle_id || '');

  const handleSearch = () => {
    router.get(route('transport.disposal.documentation.index'), {
      ...filters,
      search: searchTerm,
      type: selectedType,
      category: selectedCategory,
      status: selectedStatus,
      compliance_status: selectedComplianceStatus,
      vehicle_id: selectedVehicle,
    });
  };

  const handleSort = (field: string) => {
    const direction = filters.sort === field && filters.direction === 'asc' ? 'desc' : 'asc';
    router.get(route('transport.disposal.documentation.index'), {
      ...filters,
      sort: field,
      direction,
    });
  };

  const getStatusBadge = (status: string) => {
    const variants: Record<string, { variant: 'success' | 'warning' | 'error' | 'info'; icon: React.ReactNode }> = {
      active: { variant: 'success', icon: <CheckCircle size={14} /> },
      pending: { variant: 'warning', icon: <Clock size={14} /> },
      expired: { variant: 'error', icon: <AlertTriangle size={14} /> },
      archived: { variant: 'info', icon: <Archive size={14} /> },
    };
    
    const config = variants[status] || { variant: 'info', icon: <FileText size={14} /> };
    
    return (
      <SAPBadge variant={config.variant}>
        <div style={{ display: 'flex', alignItems: 'center', gap: '4px' }}>
          {config.icon}
          {statuses[status] || status}
        </div>
      </SAPBadge>
    );
  };

  const getComplianceBadge = (complianceStatus: string) => {
    const variants: Record<string, { variant: 'success' | 'warning' | 'error' | 'info'; icon: React.ReactNode }> = {
      compliant: { variant: 'success', icon: <Shield size={14} /> },
      non_compliant: { variant: 'error', icon: <AlertTriangle size={14} /> },
      under_review: { variant: 'warning', icon: <Clock size={14} /> },
      not_applicable: { variant: 'info', icon: <FileText size={14} /> },
    };
    
    const config = variants[complianceStatus] || { variant: 'info', icon: <FileText size={14} /> };
    
    return (
      <SAPBadge variant={config.variant}>
        <div style={{ display: 'flex', alignItems: 'center', gap: '4px' }}>
          {config.icon}
          {complianceStatuses[complianceStatus] || complianceStatus}
        </div>
      </SAPBadge>
    );
  };

  const formatFileSize = (bytes: number) => {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
  };

  const getFileIcon = (mimeType: string) => {
    if (mimeType.includes('pdf')) return '📄';
    if (mimeType.includes('image')) return '🖼️';
    if (mimeType.includes('word') || mimeType.includes('document')) return '📝';
    if (mimeType.includes('excel') || mimeType.includes('spreadsheet')) return '📊';
    if (mimeType.includes('powerpoint') || mimeType.includes('presentation')) return '📋';
    return '📁';
  };

  const isExpired = (expiryDate: string | undefined) => {
    if (!expiryDate) return false;
    return new Date(expiryDate) < new Date();
  };

  const isExpiringSoon = (expiryDate: string | undefined) => {
    if (!expiryDate) return false;
    const expiry = new Date(expiryDate);
    const today = new Date();
    const daysUntilExpiry = Math.ceil((expiry.getTime() - today.getTime()) / (1000 * 60 * 60 * 24));
    return daysUntilExpiry <= 30 && daysUntilExpiry > 0;
  };

  const handleDelete = (documentId: number) => {
    if (confirm('Are you sure you want to delete this document? This action cannot be undone.')) {
      router.delete(route('transport.disposal.documentation.destroy', documentId));
    }
  };

  return (
    <DashboardLayout
      title="Document Management"
      subtitle="Manage disposal-related documents and compliance certificates"
      navigationConfig={transportNavigationConfig}
      dashboardType="transport"
      basePath="/transport"
    >
      <Head title="Document Management" />

      <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
        {/* Stats Overview */}
        <div style={{ display: 'grid', gridTemplateColumns: 'repeat(3, 1fr)', gap: 'var(--sap-space-md)' }}>
          <SAPCard>
            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between' }}>
              <div>
                <div style={{ fontSize: '2rem', fontWeight: '700', color: '#111827' }}>
                  {stats.total_documents}
                </div>
                <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Total Documents</div>
              </div>
              <FileText size={32} color="#6b7280" />
            </div>
          </SAPCard>

          <SAPCard>
            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between' }}>
              <div>
                <div style={{ fontSize: '2rem', fontWeight: '700', color: '#f59e0b' }}>
                  {stats.pending_review}
                </div>
                <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Pending Review</div>
              </div>
              <Clock size={32} color="#f59e0b" />
            </div>
          </SAPCard>

          <SAPCard>
            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between' }}>
              <div>
                <div style={{ fontSize: '2rem', fontWeight: '700', color: '#10b981' }}>
                  {stats.compliance_documents}
                </div>
                <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Compliance Docs</div>
              </div>
              <Shield size={32} color="#10b981" />
            </div>
          </SAPCard>
        </div>

        {/* Secondary Stats */}
        <div style={{ display: 'grid', gridTemplateColumns: 'repeat(3, 1fr)', gap: 'var(--sap-space-md)' }}>
          <SAPCard>
            <div style={{ textAlign: 'center' }}>
              <div style={{ fontSize: '1.5rem', fontWeight: '700', color: '#ef4444' }}>
                {stats.expired_documents}
              </div>
              <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Expired Documents</div>
            </div>
          </SAPCard>

          <SAPCard>
            <div style={{ textAlign: 'center' }}>
              <div style={{ fontSize: '1.5rem', fontWeight: '700', color: '#7c3aed' }}>
                {formatFileSize(stats.storage_used)}
              </div>
              <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Storage Used</div>
            </div>
          </SAPCard>

          <SAPCard>
            <div style={{ textAlign: 'center' }}>
              <div style={{ fontSize: '1.5rem', fontWeight: '700', color: '#0284c7' }}>
                {stats.recent_uploads}
              </div>
              <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Recent Uploads</div>
            </div>
          </SAPCard>
        </div>

        {/* Main Content */}
        <SAPCard
          title="Document Library"
          subtitle="Manage disposal documentation and compliance certificates"
          actions={
            <div style={{ display: 'flex', gap: 'var(--sap-space-sm)' }}>
              <SAPButton
                variant="secondary"
                size="sm"
                icon={<RefreshCw size={16} />}
                onClick={() => router.reload()}
              >
                Refresh
              </SAPButton>
              <SAPButton
                variant="secondary"
                size="sm"
                icon={<Download size={16} />}
                onClick={() => router.get(route('transport.disposal.documentation.export'))}
              >
                Export List
              </SAPButton>
              <Link href={route('transport.disposal.documentation.compliance.index')}>
                <SAPButton
                  variant="secondary"
                  size="sm"
                  icon={<Shield size={16} />}
                >
                  Compliance Center
                </SAPButton>
              </Link>
              <Link href={route('transport.disposal.documentation.create')}>
                <SAPButton size="sm" icon={<Plus size={16} />}>
                  Upload Document
                </SAPButton>
              </Link>
            </div>
          }
        >
          {/* Filters */}
          <div style={{ 
            display: 'grid', 
            gridTemplateColumns: 'repeat(6, 1fr)', 
            gap: 'var(--sap-space-md)',
            marginBottom: 'var(--sap-space-lg)'
          }}>
            <SAPInput
              placeholder="Search documents..."
              value={searchTerm}
              onChange={(e) => setSearchTerm(e.target.value)}
              onKeyPress={(e) => e.key === 'Enter' && handleSearch()}
              icon={<Search size={16} />}
            />
            
            <SAPSelect
              value={selectedType}
              onChange={(e) => setSelectedType(e.target.value)}
              options={[
                { value: '', label: 'All Types' },
                ...Object.entries(documentTypes).map(([key, label]) => ({ value: key, label }))
              ]}
            />
            
            <SAPSelect
              value={selectedCategory}
              onChange={(e) => setSelectedCategory(e.target.value)}
              options={[
                { value: '', label: 'All Categories' },
                ...Object.entries(categories).map(([key, label]) => ({ value: key, label }))
              ]}
            />
            
            <SAPSelect
              value={selectedStatus}
              onChange={(e) => setSelectedStatus(e.target.value)}
              options={[
                { value: '', label: 'All Statuses' },
                ...Object.entries(statuses).map(([key, label]) => ({ value: key, label }))
              ]}
            />
            
            <SAPSelect
              value={selectedVehicle}
              onChange={(e) => setSelectedVehicle(e.target.value)}
              options={[
                { value: '', label: 'All Vehicles' },
                ...vehicles.map(vehicle => ({ 
                  value: vehicle.id.toString(), 
                  label: `${vehicle.registration_number} - ${vehicle.make_model}` 
                }))
              ]}
            />
            
            <SAPButton onClick={handleSearch} icon={<Search size={16} />}>
              Search
            </SAPButton>
          </div>

          {/* Table */}
          <div style={{ overflowX: 'auto' }}>
            <table style={{ width: '100%', borderCollapse: 'collapse' }}>
              <thead>
                <tr style={{ borderBottom: '1px solid #e5e7eb' }}>
                  <th style={{ padding: 'var(--sap-space-md)', textAlign: 'left', cursor: 'pointer' }}
                      onClick={() => handleSort('title')}>
                    Document
                  </th>
                  <th style={{ padding: 'var(--sap-space-md)', textAlign: 'left' }}>
                    Type & Category
                  </th>
                  <th style={{ padding: 'var(--sap-space-md)', textAlign: 'left' }}>
                    Related To
                  </th>
                  <th style={{ padding: 'var(--sap-space-md)', textAlign: 'left' }}>
                    Uploaded By
                  </th>
                  <th style={{ padding: 'var(--sap-space-md)', textAlign: 'left' }}>
                    Status
                  </th>
                  <th style={{ padding: 'var(--sap-space-md)', textAlign: 'left' }}>
                    Compliance
                  </th>
                  <th style={{ padding: 'var(--sap-space-md)', textAlign: 'left', cursor: 'pointer' }}
                      onClick={() => handleSort('created_at')}>
                    Upload Date
                  </th>
                  <th style={{ padding: 'var(--sap-space-md)', textAlign: 'center' }}>
                    Actions
                  </th>
                </tr>
              </thead>
              <tbody>
                {documents.data.map((document) => (
                  <tr 
                    key={document.id} 
                    style={{ 
                      borderBottom: '1px solid #f3f4f6',
                      backgroundColor: isExpired(document.expiry_date) ? '#fef2f2' : 
                                     isExpiringSoon(document.expiry_date) ? '#fefbf2' : 'transparent'
                    }}
                  >
                    <td style={{ padding: 'var(--sap-space-md)' }}>
                      <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
                        <span style={{ fontSize: '1.25rem' }}>{getFileIcon(document.mime_type)}</span>
                        <div>
                          <div style={{ fontWeight: '600', display: 'flex', alignItems: 'center', gap: 'var(--sap-space-xs)' }}>
                            {document.title}
                            {document.is_confidential && (
                              <Shield size={14} color="#ef4444" title="Confidential" />
                            )}
                          </div>
                          <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>
                            {document.file_name} • {formatFileSize(document.file_size)}
                          </div>
                          {document.tags.length > 0 && (
                            <div style={{ display: 'flex', gap: '4px', marginTop: '4px' }}>
                              {document.tags.slice(0, 3).map((tag, index) => (
                                <span
                                  key={index}
                                  style={{
                                    fontSize: '0.75rem',
                                    padding: '2px 6px',
                                    backgroundColor: '#f3f4f6',
                                    borderRadius: '4px',
                                    color: '#6b7280'
                                  }}
                                >
                                  {tag}
                                </span>
                              ))}
                              {document.tags.length > 3 && (
                                <span style={{ fontSize: '0.75rem', color: '#6b7280' }}>
                                  +{document.tags.length - 3} more
                                </span>
                              )}
                            </div>
                          )}
                        </div>
                      </div>
                    </td>
                    <td style={{ padding: 'var(--sap-space-md)' }}>
                      <div>
                        <div style={{ fontWeight: '600' }}>{document.document_type_label}</div>
                        <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>
                          {document.category_label}
                        </div>
                      </div>
                    </td>
                    <td style={{ padding: 'var(--sap-space-md)' }}>
                      <div>
                        {document.vehicle && (
                          <div>
                            <div style={{ fontWeight: '600' }}>{document.vehicle.registration_number}</div>
                            <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>
                              {document.vehicle.make_model}
                            </div>
                          </div>
                        )}
                        {document.disposal_request && (
                          <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>
                            Disposal #{document.disposal_request.id}
                          </div>
                        )}
                        {!document.vehicle && !document.disposal_request && (
                          <span style={{ fontSize: '0.875rem', color: '#6b7280' }}>General</span>
                        )}
                      </div>
                    </td>
                    <td style={{ padding: 'var(--sap-space-md)' }}>
                      <div>
                        <div style={{ fontWeight: '600' }}>{document.uploaded_by.name}</div>
                        <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>
                          {document.uploaded_by.department}
                        </div>
                      </div>
                    </td>
                    <td style={{ padding: 'var(--sap-space-md)' }}>
                      {getStatusBadge(document.status)}
                      {document.expiry_date && (
                        <div style={{ fontSize: '0.75rem', marginTop: '4px' }}>
                          <span style={{ color: '#6b7280' }}>Expires: </span>
                          <span style={{ 
                            color: isExpired(document.expiry_date) ? '#ef4444' : 
                                   isExpiringSoon(document.expiry_date) ? '#f59e0b' : '#6b7280'
                          }}>
                            {new Date(document.expiry_date).toLocaleDateString()}
                          </span>
                        </div>
                      )}
                    </td>
                    <td style={{ padding: 'var(--sap-space-md)' }}>
                      {getComplianceBadge(document.compliance_status)}
                    </td>
                    <td style={{ padding: 'var(--sap-space-md)' }}>
                      <div>
                        <div>{new Date(document.created_at).toLocaleDateString()}</div>
                        {document.version > 1 && (
                          <div style={{ fontSize: '0.75rem', color: '#6b7280' }}>
                            v{document.version}
                          </div>
                        )}
                      </div>
                    </td>
                    <td style={{ padding: 'var(--sap-space-md)', textAlign: 'center' }}>
                      <div style={{ display: 'flex', gap: 'var(--sap-space-xs)', justifyContent: 'center' }}>
                        <Link href={route('transport.disposal.documentation.show', document.id)}>
                          <SAPButton variant="ghost" size="sm" icon={<Eye size={14} />} />
                        </Link>
                        <SAPButton
                          variant="ghost"
                          size="sm"
                          icon={<Download size={14} />}
                          onClick={() => window.open(route('transport.disposal.documentation.download', document.id))}
                        />
                        <Link href={route('transport.disposal.documentation.edit', document.id)}>
                          <SAPButton variant="ghost" size="sm" icon={<Edit size={14} />} />
                        </Link>
                        {document.status !== 'archived' && (
                          <SAPButton
                            variant="ghost"
                            size="sm"
                            icon={<Trash2 size={14} />}
                            onClick={() => handleDelete(document.id)}
                          />
                        )}
                      </div>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>

          {/* Pagination */}
          {documents.links && (
            <div style={{
              display: 'flex',
              justifyContent: 'center',
              gap: '8px',
              marginTop: 'var(--sap-space-lg)',
            }}>
              {documents.links.map((link, index) => (
                <button
                  key={index}
                  onClick={() => link.url && router.get(link.url)}
                  disabled={!link.url}
                  style={{
                    padding: '8px 12px',
                    border: '1px solid #d1d5db',
                    borderRadius: '6px',
                    backgroundColor: link.active ? '#0284c7' : 'white',
                    color: link.active ? 'white' : '#374151',
                    cursor: link.url ? 'pointer' : 'not-allowed',
                    opacity: link.url ? 1 : 0.5,
                  }}
                  dangerouslySetInnerHTML={{ __html: link.label }}
                />
              ))}
            </div>
          )}
        </SAPCard>
      </div>
    </DashboardLayout>
  );
}