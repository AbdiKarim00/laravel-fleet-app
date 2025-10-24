import React, { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { transportNavigationConfig } from '@/config/transportNavigation';
import { SAPCard, SAPButton, SAPInput, SAPSelect, SAPBadge } from '@/components/sap';
import { PageProps } from '@/types';
import {
  Shield,
  AlertTriangle,
  CheckCircle,
  Clock,
  FileText,
  Download,
  Plus,
  Eye,
  RefreshCw,
  Calendar,
  TrendingUp,
  BarChart3,
  Award,
  Search
} from 'lucide-react';

interface ComplianceRequirement {
  id: number;
  name: string;
  description: string;
  category: string;
  category_label: string;
  regulatory_body: string;
  frequency: string;
  frequency_label: string;
  is_mandatory: boolean;
  status: string;
  status_label: string;
  next_due_date?: string;
  last_completed_date?: string;
  completion_rate: number;
  associated_documents: number;
  vehicles_affected: number;
}

interface ComplianceCertificate {
  id: number;
  certificate_type: string;
  certificate_type_label: string;
  certificate_number: string;
  issued_by: string;
  issued_date: string;
  expiry_date: string;
  status: string;
  status_label: string;
  vehicle?: {
    id: number;
    registration_number: string;
    make_model: string;
  };
  disposal_request?: {
    id: number;
    disposal_method: string;
  };
  file_path?: string;
}

interface ComplianceStats {
  total_requirements: number;
  compliant_requirements: number;
  overdue_requirements: number;
  expiring_certificates: number;
  compliance_rate: number;
  certificates_issued: number;
}

interface ComplianceIndexProps extends PageProps {
  requirements: ComplianceRequirement[];
  certificates: {
    data: ComplianceCertificate[];
    links: any[];
    meta: any;
  };
  filters: {
    search?: string;
    category?: string;
    status?: string;
    certificate_type?: string;
    sort?: string;
    direction?: string;
  };
  categories: Record<string, string>;
  certificateTypes: Record<string, string>;
  statuses: Record<string, string>;
  stats: ComplianceStats;
}

export default function ComplianceCenter({
  auth,
  requirements,
  certificates,
  filters,
  categories,
  certificateTypes,
  statuses,
  stats,
}: ComplianceIndexProps) {
  const [activeTab, setActiveTab] = useState<'requirements' | 'certificates'>('requirements');
  const [searchTerm, setSearchTerm] = useState(filters.search || '');
  const [selectedCategory, setSelectedCategory] = useState(filters.category || '');
  const [selectedStatus, setSelectedStatus] = useState(filters.status || '');

  const handleSearch = () => {
    const routeName = activeTab === 'requirements' 
      ? 'transport.disposal.documentation.compliance.requirements'
      : 'transport.disposal.documentation.compliance.certificates';
      
    router.get(route(routeName), {
      ...filters,
      search: searchTerm,
      category: selectedCategory,
      status: selectedStatus,
    });
  };

  const getStatusBadge = (status: string, type: 'requirement' | 'certificate' = 'requirement') => {
    const requirementVariants: Record<string, { variant: 'success' | 'warning' | 'error' | 'info'; icon: React.ReactNode }> = {
      compliant: { variant: 'success', icon: <CheckCircle size={14} /> },
      non_compliant: { variant: 'error', icon: <AlertTriangle size={14} /> },
      overdue: { variant: 'error', icon: <Clock size={14} /> },
      pending: { variant: 'warning', icon: <Clock size={14} /> },
    };

    const certificateVariants: Record<string, { variant: 'success' | 'warning' | 'error' | 'info'; icon: React.ReactNode }> = {
      valid: { variant: 'success', icon: <Shield size={14} /> },
      expired: { variant: 'error', icon: <AlertTriangle size={14} /> },
      expiring: { variant: 'warning', icon: <Clock size={14} /> },
      pending: { variant: 'warning', icon: <Clock size={14} /> },
    };
    
    const variants = type === 'requirement' ? requirementVariants : certificateVariants;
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

  const isExpiringSoon = (expiryDate: string) => {
    const expiry = new Date(expiryDate);
    const today = new Date();
    const daysUntilExpiry = Math.ceil((expiry.getTime() - today.getTime()) / (1000 * 60 * 60 * 24));
    return daysUntilExpiry <= 30 && daysUntilExpiry > 0;
  };

  const isExpired = (expiryDate: string) => {
    return new Date(expiryDate) < new Date();
  };

  const generateCertificate = (requirementId: number) => {
    router.post(route('transport.disposal.documentation.compliance.generate-certificate', requirementId));
  };

  return (
    <DashboardLayout
      title="Compliance Center"
      subtitle="Manage regulatory compliance and certificates"
      navigationConfig={transportNavigationConfig}
      dashboardType="transport"
      basePath="/transport"
    >
      <Head title="Compliance Center" />

      <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
        {/* Stats Overview */}
        <div style={{ display: 'grid', gridTemplateColumns: 'repeat(3, 1fr)', gap: 'var(--sap-space-md)' }}>
          <SAPCard>
            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between' }}>
              <div>
                <div style={{ fontSize: '2rem', fontWeight: '700', color: '#10b981' }}>
                  {stats.compliance_rate}%
                </div>
                <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Compliance Rate</div>
              </div>
              <TrendingUp size={32} color="#10b981" />
            </div>
          </SAPCard>

          <SAPCard>
            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between' }}>
              <div>
                <div style={{ fontSize: '2rem', fontWeight: '700', color: '#ef4444' }}>
                  {stats.overdue_requirements}
                </div>
                <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Overdue Requirements</div>
              </div>
              <AlertTriangle size={32} color="#ef4444" />
            </div>
          </SAPCard>

          <SAPCard>
            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between' }}>
              <div>
                <div style={{ fontSize: '2rem', fontWeight: '700', color: '#f59e0b' }}>
                  {stats.expiring_certificates}
                </div>
                <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Expiring Certificates</div>
              </div>
              <Clock size={32} color="#f59e0b" />
            </div>
          </SAPCard>
        </div>

        {/* Secondary Stats */}
        <div style={{ display: 'grid', gridTemplateColumns: 'repeat(3, 1fr)', gap: 'var(--sap-space-md)' }}>
          <SAPCard>
            <div style={{ textAlign: 'center' }}>
              <div style={{ fontSize: '1.5rem', fontWeight: '700', color: '#7c3aed' }}>
                {stats.total_requirements}
              </div>
              <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Total Requirements</div>
            </div>
          </SAPCard>

          <SAPCard>
            <div style={{ textAlign: 'center' }}>
              <div style={{ fontSize: '1.5rem', fontWeight: '700', color: '#0284c7' }}>
                {stats.certificates_issued}
              </div>
              <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Certificates Issued</div>
            </div>
          </SAPCard>

          <SAPCard>
            <div style={{ textAlign: 'center' }}>
              <div style={{ fontSize: '1.5rem', fontWeight: '700', color: '#059669' }}>
                {stats.compliant_requirements}
              </div>
              <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Compliant Requirements</div>
            </div>
          </SAPCard>
        </div>

        {/* Main Content */}
        <SAPCard
          title="Compliance Management"
          subtitle="Monitor regulatory requirements and manage certificates"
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
                onClick={() => router.get(route('transport.disposal.documentation.compliance.export'))}
              >
                Export Report
              </SAPButton>
              <SAPButton
                variant="secondary"
                size="sm"
                icon={<BarChart3 size={16} />}
                onClick={() => router.get(route('transport.disposal.documentation.compliance.analytics'))}
              >
                Analytics
              </SAPButton>
            </div>
          }
        >
          {/* Tabs */}
          <div style={{ 
            display: 'flex', 
            borderBottom: '1px solid #e5e7eb',
            marginBottom: 'var(--sap-space-lg)'
          }}>
            <button
              onClick={() => setActiveTab('requirements')}
              style={{
                padding: 'var(--sap-space-md)',
                border: 'none',
                background: 'none',
                borderBottom: activeTab === 'requirements' ? '2px solid #0284c7' : '2px solid transparent',
                color: activeTab === 'requirements' ? '#0284c7' : '#6b7280',
                fontWeight: activeTab === 'requirements' ? '600' : '400',
                cursor: 'pointer'
              }}
            >
              Compliance Requirements ({requirements.length})
            </button>
            <button
              onClick={() => setActiveTab('certificates')}
              style={{
                padding: 'var(--sap-space-md)',
                border: 'none',
                background: 'none',
                borderBottom: activeTab === 'certificates' ? '2px solid #0284c7' : '2px solid transparent',
                color: activeTab === 'certificates' ? '#0284c7' : '#6b7280',
                fontWeight: activeTab === 'certificates' ? '600' : '400',
                cursor: 'pointer'
              }}
            >
              Certificates ({certificates.meta.total})
            </button>
          </div>

          {/* Filters */}
          <div style={{ 
            display: 'grid', 
            gridTemplateColumns: 'repeat(4, 1fr)', 
            gap: 'var(--sap-space-md)',
            marginBottom: 'var(--sap-space-lg)'
          }}>
            <SAPInput
              placeholder={`Search ${activeTab}...`}
              value={searchTerm}
              onChange={(e) => setSearchTerm(e.target.value)}
              onKeyPress={(e) => e.key === 'Enter' && handleSearch()}
              icon={<Search size={16} />}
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
            
            <SAPButton onClick={handleSearch} icon={<Search size={16} />}>
              Search
            </SAPButton>
          </div>

          {/* Requirements Tab */}
          {activeTab === 'requirements' && (
            <div style={{ overflowX: 'auto' }}>
              <table style={{ width: '100%', borderCollapse: 'collapse' }}>
                <thead>
                  <tr style={{ borderBottom: '1px solid #e5e7eb' }}>
                    <th style={{ padding: 'var(--sap-space-md)', textAlign: 'left' }}>Requirement</th>
                    <th style={{ padding: 'var(--sap-space-md)', textAlign: 'left' }}>Category</th>
                    <th style={{ padding: 'var(--sap-space-md)', textAlign: 'left' }}>Regulatory Body</th>
                    <th style={{ padding: 'var(--sap-space-md)', textAlign: 'left' }}>Frequency</th>
                    <th style={{ padding: 'var(--sap-space-md)', textAlign: 'center' }}>Completion Rate</th>
                    <th style={{ padding: 'var(--sap-space-md)', textAlign: 'left' }}>Status</th>
                    <th style={{ padding: 'var(--sap-space-md)', textAlign: 'left' }}>Next Due</th>
                    <th style={{ padding: 'var(--sap-space-md)', textAlign: 'center' }}>Actions</th>
                  </tr>
                </thead>
                <tbody>
                  {requirements.map((requirement) => (
                    <tr key={requirement.id} style={{ borderBottom: '1px solid #f3f4f6' }}>
                      <td style={{ padding: 'var(--sap-space-md)' }}>
                        <div>
                          <div style={{ fontWeight: '600', display: 'flex', alignItems: 'center', gap: 'var(--sap-space-xs)' }}>
                            {requirement.name}
                            {requirement.is_mandatory && (
                              <span style={{ 
                                fontSize: '0.75rem', 
                                padding: '2px 6px', 
                                backgroundColor: '#fef2f2', 
                                color: '#dc2626',
                                borderRadius: '4px',
                                fontWeight: '600'
                              }}>
                                MANDATORY
                              </span>
                            )}
                          </div>
                          <div style={{ fontSize: '0.875rem', color: '#6b7280', marginTop: '4px' }}>
                            {requirement.description}
                          </div>
                          <div style={{ fontSize: '0.75rem', color: '#6b7280', marginTop: '4px' }}>
                            {requirement.associated_documents} documents • {requirement.vehicles_affected} vehicles
                          </div>
                        </div>
                      </td>
                      <td style={{ padding: 'var(--sap-space-md)' }}>
                        {requirement.category_label}
                      </td>
                      <td style={{ padding: 'var(--sap-space-md)' }}>
                        {requirement.regulatory_body}
                      </td>
                      <td style={{ padding: 'var(--sap-space-md)' }}>
                        {requirement.frequency_label}
                      </td>
                      <td style={{ padding: 'var(--sap-space-md)', textAlign: 'center' }}>
                        <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'center', gap: 'var(--sap-space-xs)' }}>
                          <span style={{ fontWeight: '600' }}>{requirement.completion_rate}%</span>
                          <div style={{
                            width: '40px',
                            height: '6px',
                            backgroundColor: '#e5e7eb',
                            borderRadius: '3px',
                            overflow: 'hidden'
                          }}>
                            <div style={{
                              width: `${requirement.completion_rate}%`,
                              height: '100%',
                              backgroundColor: requirement.completion_rate >= 80 ? '#10b981' : 
                                             requirement.completion_rate >= 60 ? '#f59e0b' : '#ef4444'
                            }} />
                          </div>
                        </div>
                      </td>
                      <td style={{ padding: 'var(--sap-space-md)' }}>
                        {getStatusBadge(requirement.status, 'requirement')}
                      </td>
                      <td style={{ padding: 'var(--sap-space-md)' }}>
                        {requirement.next_due_date ? (
                          <div style={{ 
                            color: new Date(requirement.next_due_date) < new Date() ? '#ef4444' : '#111827'
                          }}>
                            {new Date(requirement.next_due_date).toLocaleDateString()}
                          </div>
                        ) : (
                          <span style={{ color: '#6b7280' }}>N/A</span>
                        )}
                      </td>
                      <td style={{ padding: 'var(--sap-space-md)', textAlign: 'center' }}>
                        <div style={{ display: 'flex', gap: 'var(--sap-space-xs)', justifyContent: 'center' }}>
                          <SAPButton
                            variant="ghost"
                            size="sm"
                            icon={<Eye size={14} />}
                            onClick={() => router.get(route('transport.disposal.documentation.compliance.requirement', requirement.id))}
                          />
                          <SAPButton
                            variant="ghost"
                            size="sm"
                            icon={<Award size={14} />}
                            onClick={() => generateCertificate(requirement.id)}
                            title="Generate Certificate"
                          />
                        </div>
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}

          {/* Certificates Tab */}
          {activeTab === 'certificates' && (
            <div style={{ overflowX: 'auto' }}>
              <table style={{ width: '100%', borderCollapse: 'collapse' }}>
                <thead>
                  <tr style={{ borderBottom: '1px solid #e5e7eb' }}>
                    <th style={{ padding: 'var(--sap-space-md)', textAlign: 'left' }}>Certificate</th>
                    <th style={{ padding: 'var(--sap-space-md)', textAlign: 'left' }}>Type</th>
                    <th style={{ padding: 'var(--sap-space-md)', textAlign: 'left' }}>Issued By</th>
                    <th style={{ padding: 'var(--sap-space-md)', textAlign: 'left' }}>Related To</th>
                    <th style={{ padding: 'var(--sap-space-md)', textAlign: 'left' }}>Issue Date</th>
                    <th style={{ padding: 'var(--sap-space-md)', textAlign: 'left' }}>Expiry Date</th>
                    <th style={{ padding: 'var(--sap-space-md)', textAlign: 'left' }}>Status</th>
                    <th style={{ padding: 'var(--sap-space-md)', textAlign: 'center' }}>Actions</th>
                  </tr>
                </thead>
                <tbody>
                  {certificates.data.map((certificate) => (
                    <tr 
                      key={certificate.id} 
                      style={{ 
                        borderBottom: '1px solid #f3f4f6',
                        backgroundColor: isExpired(certificate.expiry_date) ? '#fef2f2' : 
                                       isExpiringSoon(certificate.expiry_date) ? '#fefbf2' : 'transparent'
                      }}
                    >
                      <td style={{ padding: 'var(--sap-space-md)' }}>
                        <div>
                          <div style={{ fontWeight: '600' }}>{certificate.certificate_number}</div>
                          <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>
                            {certificate.certificate_type_label}
                          </div>
                        </div>
                      </td>
                      <td style={{ padding: 'var(--sap-space-md)' }}>
                        {certificate.certificate_type_label}
                      </td>
                      <td style={{ padding: 'var(--sap-space-md)' }}>
                        {certificate.issued_by}
                      </td>
                      <td style={{ padding: 'var(--sap-space-md)' }}>
                        {certificate.vehicle ? (
                          <div>
                            <div style={{ fontWeight: '600' }}>{certificate.vehicle.registration_number}</div>
                            <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>
                              {certificate.vehicle.make_model}
                            </div>
                          </div>
                        ) : certificate.disposal_request ? (
                          <div>
                            <div style={{ fontWeight: '600' }}>Disposal #{certificate.disposal_request.id}</div>
                            <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>
                              {certificate.disposal_request.disposal_method}
                            </div>
                          </div>
                        ) : (
                          <span style={{ color: '#6b7280' }}>General</span>
                        )}
                      </td>
                      <td style={{ padding: 'var(--sap-space-md)' }}>
                        {new Date(certificate.issued_date).toLocaleDateString()}
                      </td>
                      <td style={{ padding: 'var(--sap-space-md)' }}>
                        <div style={{ 
                          color: isExpired(certificate.expiry_date) ? '#ef4444' : 
                                 isExpiringSoon(certificate.expiry_date) ? '#f59e0b' : '#111827'
                        }}>
                          {new Date(certificate.expiry_date).toLocaleDateString()}
                          {isExpired(certificate.expiry_date) && (
                            <div style={{ fontSize: '0.75rem', color: '#ef4444', fontWeight: '600' }}>
                              EXPIRED
                            </div>
                          )}
                          {isExpiringSoon(certificate.expiry_date) && !isExpired(certificate.expiry_date) && (
                            <div style={{ fontSize: '0.75rem', color: '#f59e0b', fontWeight: '600' }}>
                              EXPIRING SOON
                            </div>
                          )}
                        </div>
                      </td>
                      <td style={{ padding: 'var(--sap-space-md)' }}>
                        {getStatusBadge(certificate.status, 'certificate')}
                      </td>
                      <td style={{ padding: 'var(--sap-space-md)', textAlign: 'center' }}>
                        <div style={{ display: 'flex', gap: 'var(--sap-space-xs)', justifyContent: 'center' }}>
                          <SAPButton
                            variant="ghost"
                            size="sm"
                            icon={<Eye size={14} />}
                            onClick={() => router.get(route('transport.disposal.documentation.compliance.certificate', certificate.id))}
                          />
                          {certificate.file_path && (
                            <SAPButton
                              variant="ghost"
                              size="sm"
                              icon={<Download size={14} />}
                              onClick={() => window.open(route('transport.disposal.documentation.compliance.download-certificate', certificate.id))}
                            />
                          )}
                        </div>
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>

              {/* Pagination for Certificates */}
              {certificates.links && (
                <div style={{
                  display: 'flex',
                  justifyContent: 'center',
                  gap: '8px',
                  marginTop: 'var(--sap-space-lg)',
                }}>
                  {certificates.links.map((link, index) => (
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
            </div>
          )}
        </SAPCard>
      </div>
    </DashboardLayout>
  );
}