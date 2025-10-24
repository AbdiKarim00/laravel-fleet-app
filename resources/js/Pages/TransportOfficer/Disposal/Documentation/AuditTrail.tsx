import React, { useState } from 'react';
import { Head, router } from '@inertiajs/react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { transportNavigationConfig } from '@/config/transportNavigation';
import { SAPCard, SAPButton, SAPInput, SAPSelect, SAPBadge } from '@/components/sap';
import { PageProps } from '@/types';
import {
  Search,
  Filter,
  Download,
  Eye,
  Calendar,
  User,
  FileText,
  Edit,
  Trash2,
  Upload,
  Shield,
  AlertTriangle,
  CheckCircle,
  Clock,
  Activity,
  RefreshCw,
  BarChart3
} from 'lucide-react';

interface AuditEntry {
  id: number;
  event_type: string;
  event_type_label: string;
  action: string;
  action_label: string;
  entity_type: string;
  entity_id: number;
  entity_name: string;
  user: {
    id: number;
    name: string;
    email: string;
    department: string;
  };
  ip_address: string;
  user_agent: string;
  changes?: {
    old_values: Record<string, any>;
    new_values: Record<string, any>;
  };
  metadata?: Record<string, any>;
  severity: string;
  severity_label: string;
  created_at: string;
  vehicle?: {
    id: number;
    registration_number: string;
    make_model: string;
  };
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

interface AuditStats {
  total_entries: number;
  entries_today: number;
  critical_events: number;
  unique_users: number;
  most_active_user: string;
  most_common_action: string;
}

interface AuditTrailProps extends PageProps {
  auditEntries: {
    data: AuditEntry[];
    links: any[];
    meta: any;
  };
  filters: {
    search?: string;
    event_type?: string;
    action?: string;
    user_id?: string;
    entity_type?: string;
    severity?: string;
    date_from?: string;
    date_to?: string;
    sort?: string;
    direction?: string;
  };
  eventTypes: Record<string, string>;
  actions: Record<string, string>;
  entityTypes: Record<string, string>;
  severities: Record<string, string>;
  users: Array<{ id: number; name: string; department: string }>;
  stats: AuditStats;
}

export default function AuditTrail({
  auth,
  auditEntries,
  filters,
  eventTypes,
  actions,
  entityTypes,
  severities,
  users,
  stats,
}: AuditTrailProps) {
  const [searchTerm, setSearchTerm] = useState(filters.search || '');
  const [selectedEventType, setSelectedEventType] = useState(filters.event_type || '');
  const [selectedAction, setSelectedAction] = useState(filters.action || '');
  const [selectedUser, setSelectedUser] = useState(filters.user_id || '');
  const [selectedEntityType, setSelectedEntityType] = useState(filters.entity_type || '');
  const [selectedSeverity, setSelectedSeverity] = useState(filters.severity || '');
  const [dateFrom, setDateFrom] = useState(filters.date_from || '');
  const [dateTo, setDateTo] = useState(filters.date_to || '');
  const [showFilters, setShowFilters] = useState(false);

  const handleSearch = () => {
    router.get(route('transport.disposal.documentation.audit-trail'), {
      ...filters,
      search: searchTerm,
      event_type: selectedEventType,
      action: selectedAction,
      user_id: selectedUser,
      entity_type: selectedEntityType,
      severity: selectedSeverity,
      date_from: dateFrom,
      date_to: dateTo,
    });
  };

  const handleSort = (field: string) => {
    const direction = filters.sort === field && filters.direction === 'asc' ? 'desc' : 'asc';
    router.get(route('transport.disposal.documentation.audit-trail'), {
      ...filters,
      sort: field,
      direction,
    });
  };

  const getSeverityBadge = (severity: string) => {
    const variants: Record<string, { variant: 'success' | 'warning' | 'error' | 'info'; icon: React.ReactNode }> = {
      low: { variant: 'info', icon: <CheckCircle size={14} /> },
      medium: { variant: 'warning', icon: <AlertTriangle size={14} /> },
      high: { variant: 'error', icon: <AlertTriangle size={14} /> },
      critical: { variant: 'error', icon: <Shield size={14} /> },
    };
    
    const config = variants[severity] || { variant: 'info', icon: <Activity size={14} /> };
    
    return (
      <SAPBadge variant={config.variant}>
        <div style={{ display: 'flex', alignItems: 'center', gap: '4px' }}>
          {config.icon}
          {severities[severity] || severity}
        </div>
      </SAPBadge>
    );
  };

  const getActionIcon = (action: string) => {
    switch (action) {
      case 'created':
      case 'uploaded':
        return <Upload size={16} color="#10b981" />;
      case 'updated':
      case 'edited':
        return <Edit size={16} color="#f59e0b" />;
      case 'deleted':
      case 'removed':
        return <Trash2 size={16} color="#ef4444" />;
      case 'viewed':
      case 'accessed':
        return <Eye size={16} color="#6b7280" />;
      case 'approved':
        return <CheckCircle size={16} color="#10b981" />;
      case 'rejected':
        return <AlertTriangle size={16} color="#ef4444" />;
      default:
        return <Activity size={16} color="#6b7280" />;
    }
  };

  const formatChanges = (changes: { old_values: Record<string, any>; new_values: Record<string, any> }) => {
    const changedFields = Object.keys(changes.new_values);
    return changedFields.map(field => (
      <div key={field} style={{ fontSize: '0.75rem', color: '#6b7280', marginTop: '2px' }}>
        <strong>{field}:</strong> {changes.old_values[field]} → {changes.new_values[field]}
      </div>
    ));
  };

  const clearFilters = () => {
    setSearchTerm('');
    setSelectedEventType('');
    setSelectedAction('');
    setSelectedUser('');
    setSelectedEntityType('');
    setSelectedSeverity('');
    setDateFrom('');
    setDateTo('');
    router.get(route('transport.disposal.documentation.audit-trail'));
  };

  return (
    <DashboardLayout
      title="Audit Trail"
      subtitle="Track all disposal management system activities"
      navigationConfig={transportNavigationConfig}
      dashboardType="transport"
      basePath="/transport"
    >
      <Head title="Audit Trail" />

      <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
        {/* Stats Overview */}
        <div style={{ display: 'grid', gridTemplateColumns: 'repeat(3, 1fr)', gap: 'var(--sap-space-md)' }}>
          <SAPCard>
            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between' }}>
              <div>
                <div style={{ fontSize: '2rem', fontWeight: '700', color: '#111827' }}>
                  {stats.total_entries}
                </div>
                <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Total Entries</div>
              </div>
              <Activity size={32} color="#6b7280" />
            </div>
          </SAPCard>

          <SAPCard>
            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between' }}>
              <div>
                <div style={{ fontSize: '2rem', fontWeight: '700', color: '#0284c7' }}>
                  {stats.entries_today}
                </div>
                <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Today's Activity</div>
              </div>
              <Calendar size={32} color="#0284c7" />
            </div>
          </SAPCard>

          <SAPCard>
            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between' }}>
              <div>
                <div style={{ fontSize: '2rem', fontWeight: '700', color: '#ef4444' }}>
                  {stats.critical_events}
                </div>
                <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Critical Events</div>
              </div>
              <AlertTriangle size={32} color="#ef4444" />
            </div>
          </SAPCard>
        </div>

        {/* Secondary Stats */}
        <div style={{ display: 'grid', gridTemplateColumns: 'repeat(3, 1fr)', gap: 'var(--sap-space-md)' }}>
          <SAPCard>
            <div style={{ textAlign: 'center' }}>
              <div style={{ fontSize: '1.5rem', fontWeight: '700', color: '#7c3aed' }}>
                {stats.unique_users}
              </div>
              <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Active Users</div>
            </div>
          </SAPCard>

          <SAPCard>
            <div style={{ textAlign: 'center' }}>
              <div style={{ fontSize: '1rem', fontWeight: '700', color: '#059669' }}>
                {stats.most_active_user}
              </div>
              <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Most Active User</div>
            </div>
          </SAPCard>

          <SAPCard>
            <div style={{ textAlign: 'center' }}>
              <div style={{ fontSize: '1rem', fontWeight: '700', color: '#f59e0b' }}>
                {stats.most_common_action}
              </div>
              <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Most Common Action</div>
            </div>
          </SAPCard>
        </div>

        {/* Main Content */}
        <SAPCard
          title="Activity Log"
          subtitle="Comprehensive audit trail of all system activities"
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
                icon={<BarChart3 size={16} />}
                onClick={() => router.get(route('transport.disposal.documentation.audit-analytics'))}
              >
                Analytics
              </SAPButton>
              <SAPButton
                variant="secondary"
                size="sm"
                icon={<Download size={16} />}
                onClick={() => router.get(route('transport.disposal.documentation.audit-export'))}
              >
                Export
              </SAPButton>
              <SAPButton
                variant="secondary"
                size="sm"
                icon={<Filter size={16} />}
                onClick={() => setShowFilters(!showFilters)}
              >
                {showFilters ? 'Hide' : 'Show'} Filters
              </SAPButton>
            </div>
          }
        >
          {/* Basic Search */}
          <div style={{ 
            display: 'flex', 
            gap: 'var(--sap-space-md)',
            marginBottom: showFilters ? 'var(--sap-space-md)' : 'var(--sap-space-lg)'
          }}>
            <div style={{ flex: 1 }}>
              <SAPInput
                placeholder="Search activities..."
                value={searchTerm}
                onChange={(e) => setSearchTerm(e.target.value)}
                onKeyPress={(e) => e.key === 'Enter' && handleSearch()}
                icon={<Search size={16} />}
              />
            </div>
            <SAPButton onClick={handleSearch} icon={<Search size={16} />}>
              Search
            </SAPButton>
          </div>

          {/* Advanced Filters */}
          {showFilters && (
            <div style={{ 
              padding: 'var(--sap-space-md)',
              backgroundColor: '#f9fafb',
              borderRadius: 'var(--sap-border-radius)',
              marginBottom: 'var(--sap-space-lg)'
            }}>
              <div style={{ display: 'grid', gridTemplateColumns: 'repeat(4, 1fr)', gap: 'var(--sap-space-md)', marginBottom: 'var(--sap-space-md)' }}>
                <SAPSelect
                  value={selectedEventType}
                  onChange={(e) => setSelectedEventType(e.target.value)}
                  options={[
                    { value: '', label: 'All Event Types' },
                    ...Object.entries(eventTypes).map(([key, label]) => ({ value: key, label }))
                  ]}
                />
                
                <SAPSelect
                  value={selectedAction}
                  onChange={(e) => setSelectedAction(e.target.value)}
                  options={[
                    { value: '', label: 'All Actions' },
                    ...Object.entries(actions).map(([key, label]) => ({ value: key, label }))
                  ]}
                />
                
                <SAPSelect
                  value={selectedUser}
                  onChange={(e) => setSelectedUser(e.target.value)}
                  options={[
                    { value: '', label: 'All Users' },
                    ...users.map(user => ({ 
                      value: user.id.toString(), 
                      label: `${user.name} (${user.department})` 
                    }))
                  ]}
                />
                
                <SAPSelect
                  value={selectedSeverity}
                  onChange={(e) => setSelectedSeverity(e.target.value)}
                  options={[
                    { value: '', label: 'All Severities' },
                    ...Object.entries(severities).map(([key, label]) => ({ value: key, label }))
                  ]}
                />
              </div>
              
              <div style={{ display: 'grid', gridTemplateColumns: 'repeat(4, 1fr)', gap: 'var(--sap-space-md)' }}>
                <SAPSelect
                  value={selectedEntityType}
                  onChange={(e) => setSelectedEntityType(e.target.value)}
                  options={[
                    { value: '', label: 'All Entity Types' },
                    ...Object.entries(entityTypes).map(([key, label]) => ({ value: key, label }))
                  ]}
                />
                
                <SAPInput
                  type="date"
                  placeholder="From Date"
                  value={dateFrom}
                  onChange={(e) => setDateFrom(e.target.value)}
                />
                
                <SAPInput
                  type="date"
                  placeholder="To Date"
                  value={dateTo}
                  onChange={(e) => setDateTo(e.target.value)}
                />
                
                <div style={{ display: 'flex', gap: 'var(--sap-space-sm)' }}>
                  <SAPButton onClick={handleSearch} size="sm">
                    Apply Filters
                  </SAPButton>
                  <SAPButton variant="secondary" size="sm" onClick={clearFilters}>
                    Clear
                  </SAPButton>
                </div>
              </div>
            </div>
          )}

          {/* Audit Entries Table */}
          <div style={{ overflowX: 'auto' }}>
            <table style={{ width: '100%', borderCollapse: 'collapse' }}>
              <thead>
                <tr style={{ borderBottom: '1px solid #e5e7eb' }}>
                  <th style={{ padding: 'var(--sap-space-md)', textAlign: 'left', cursor: 'pointer' }}
                      onClick={() => handleSort('created_at')}>
                    Timestamp
                  </th>
                  <th style={{ padding: 'var(--sap-space-md)', textAlign: 'left' }}>
                    Action
                  </th>
                  <th style={{ padding: 'var(--sap-space-md)', textAlign: 'left' }}>
                    Entity
                  </th>
                  <th style={{ padding: 'var(--sap-space-md)', textAlign: 'left', cursor: 'pointer' }}
                      onClick={() => handleSort('user.name')}>
                    User
                  </th>
                  <th style={{ padding: 'var(--sap-space-md)', textAlign: 'left' }}>
                    Severity
                  </th>
                  <th style={{ padding: 'var(--sap-space-md)', textAlign: 'left' }}>
                    Details
                  </th>
                  <th style={{ padding: 'var(--sap-space-md)', textAlign: 'center' }}>
                    Actions
                  </th>
                </tr>
              </thead>
              <tbody>
                {auditEntries.data.map((entry) => (
                  <tr key={entry.id} style={{ borderBottom: '1px solid #f3f4f6' }}>
                    <td style={{ padding: 'var(--sap-space-md)' }}>
                      <div>
                        <div style={{ fontWeight: '600' }}>
                          {new Date(entry.created_at).toLocaleDateString()}
                        </div>
                        <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>
                          {new Date(entry.created_at).toLocaleTimeString()}
                        </div>
                      </div>
                    </td>
                    <td style={{ padding: 'var(--sap-space-md)' }}>
                      <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
                        {getActionIcon(entry.action)}
                        <div>
                          <div style={{ fontWeight: '600' }}>{entry.action_label}</div>
                          <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>
                            {entry.event_type_label}
                          </div>
                        </div>
                      </div>
                    </td>
                    <td style={{ padding: 'var(--sap-space-md)' }}>
                      <div>
                        <div style={{ fontWeight: '600' }}>{entry.entity_name}</div>
                        <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>
                          {entry.entity_type} #{entry.entity_id}
                        </div>
                        {entry.vehicle && (
                          <div style={{ fontSize: '0.75rem', color: '#6b7280' }}>
                            Vehicle: {entry.vehicle.registration_number}
                          </div>
                        )}
                        {entry.disposal_request && (
                          <div style={{ fontSize: '0.75rem', color: '#6b7280' }}>
                            Disposal: #{entry.disposal_request.id}
                          </div>
                        )}
                      </div>
                    </td>
                    <td style={{ padding: 'var(--sap-space-md)' }}>
                      <div>
                        <div style={{ fontWeight: '600' }}>{entry.user.name}</div>
                        <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>
                          {entry.user.department}
                        </div>
                        <div style={{ fontSize: '0.75rem', color: '#6b7280' }}>
                          {entry.ip_address}
                        </div>
                      </div>
                    </td>
                    <td style={{ padding: 'var(--sap-space-md)' }}>
                      {getSeverityBadge(entry.severity)}
                    </td>
                    <td style={{ padding: 'var(--sap-space-md)' }}>
                      <div style={{ maxWidth: '300px' }}>
                        {entry.changes && (
                          <div>
                            <div style={{ fontSize: '0.875rem', fontWeight: '600', marginBottom: '4px' }}>
                              Changes:
                            </div>
                            {formatChanges(entry.changes)}
                          </div>
                        )}
                        {entry.metadata && Object.keys(entry.metadata).length > 0 && (
                          <div style={{ fontSize: '0.75rem', color: '#6b7280', marginTop: '4px' }}>
                            Additional data available
                          </div>
                        )}
                      </div>
                    </td>
                    <td style={{ padding: 'var(--sap-space-md)', textAlign: 'center' }}>
                      <SAPButton
                        variant="ghost"
                        size="sm"
                        icon={<Eye size={14} />}
                        onClick={() => router.get(route('transport.disposal.documentation.audit-detail', entry.id))}
                        title="View Details"
                      />
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>

          {/* Pagination */}
          {auditEntries.links && (
            <div style={{
              display: 'flex',
              justifyContent: 'center',
              gap: '8px',
              marginTop: 'var(--sap-space-lg)',
            }}>
              {auditEntries.links.map((link, index) => (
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