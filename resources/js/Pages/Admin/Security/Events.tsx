import React, { useState } from 'react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { Head, router } from '@inertiajs/react';
import { PageProps } from '@/types';
import { 
  SAPCard, 
  SAPTable, 
  SAPButton, 
  SAPBadge,
  SAPAlert,
  SAPInput,
  SAPSelect
} from '@/components/sap';
import { 
  Shield, 
  AlertTriangle, 
  Activity, 
  Eye,
  CheckCircle,
  XCircle,
  Clock,
  RefreshCw,
  Loader2,
  Search,
  Filter,
  Download
} from 'lucide-react';

interface SecurityEvent {
  id: number;
  event_type: string;
  event_type_label: string;
  severity: string;
  severity_label: string;
  severity_color: string;
  user_id?: number;
  user?: {
    id: number;
    name: string;
    email: string;
    personal_number: string;
  };
  ip_address?: string;
  user_agent?: string;
  details?: any;
  resolved: boolean;
  resolved_at?: string;
  resolved_by?: number;
  resolution_notes?: string;
  created_at: string;
  updated_at: string;
}

interface SecurityEventsProps extends PageProps {
  events: {
    data: SecurityEvent[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number;
    to: number;
  };
  filters: {
    type?: string;
    severity?: string;
    date_from?: string;
    date_to?: string;
  };
  eventTypes: Record<string, string>;
  severityLevels: Record<string, string>;
}

export default function Events({ 
  auth, 
  events,
  filters,
  eventTypes,
  severityLevels
}: SecurityEventsProps) {
  const [isRefreshing, setIsRefreshing] = useState(false);
  const [localFilters, setLocalFilters] = useState(filters);

  const handleRefresh = () => {
    setIsRefreshing(true);
    router.reload({
      onFinish: () => {
        setTimeout(() => setIsRefreshing(false), 500);
      }
    });
  };

  const handleFilter = () => {
    router.get('/admin/security/events', localFilters, {
      preserveState: true,
      preserveScroll: true,
    });
  };

  const handleClearFilters = () => {
    const clearedFilters = {};
    setLocalFilters(clearedFilters);
    router.get('/admin/security/events', clearedFilters);
  };

  const getSeverityVariant = (severity: string) => {
    switch (severity) {
      case 'critical':
        return 'error';
      case 'high':
        return 'warning';
      case 'medium':
        return 'info';
      case 'low':
        return 'neutral';
      default:
        return 'neutral';
    }
  };

  const eventColumns = [
    {
      key: 'event_type',
      label: 'Event Type',
      render: (value: any, item: SecurityEvent) => (
        <div>
          <div style={{ fontWeight: 'var(--auth-font-semibold)' }}>
            {item.event_type_label}
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            {item.event_type}
          </div>
        </div>
      )
    },
    {
      key: 'severity',
      label: 'Severity',
      render: (value: any, item: SecurityEvent) => (
        <SAPBadge variant={getSeverityVariant(item.severity)}>
          {item.severity_label}
        </SAPBadge>
      )
    },
    {
      key: 'user',
      label: 'User',
      render: (value: any, item: SecurityEvent) => (
        <div>
          {item.user ? (
            <>
              <div style={{ fontWeight: 'var(--auth-font-medium)' }}>
                {item.user.name}
              </div>
              <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                {item.user.personal_number}
              </div>
            </>
          ) : (
            <span style={{ color: 'var(--auth-gray-500)', fontStyle: 'italic' }}>
              Unknown User
            </span>
          )}
        </div>
      )
    },
    {
      key: 'ip_address',
      label: 'IP Address',
      render: (value: any, item: SecurityEvent) => (
        <div style={{ fontFamily: 'monospace', fontSize: 'var(--sap-font-caption)' }}>
          {item.ip_address || 'N/A'}
        </div>
      )
    },
    {
      key: 'status',
      label: 'Status',
      render: (value: any, item: SecurityEvent) => (
        <SAPBadge variant={item.resolved ? 'success' : 'warning'}>
          {item.resolved ? 'Resolved' : 'Open'}
        </SAPBadge>
      )
    },
    {
      key: 'created_at',
      label: 'Date/Time',
      render: (value: any, item: SecurityEvent) => (
        <div>
          <div style={{ fontWeight: 'var(--auth-font-medium)' }}>
            {item.created_at ? new Date(item.created_at).toLocaleDateString() : 'N/A'}
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            {item.created_at ? new Date(item.created_at).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'}) : 'N/A'}
          </div>
        </div>
      )
    },
    {
      key: 'actions',
      label: 'Actions',
      render: (value: any, item: SecurityEvent) => (
        <div style={{ display: 'flex', gap: 'var(--sap-space-xs)' }}>
          <SAPButton
            variant="secondary"
            size="small"
            onClick={() => router.visit(`/admin/security/events/${item.id}`)}
            icon={<Eye size={14} />}
          >
            View
          </SAPButton>
          {!item.resolved && (
            <SAPButton
              variant="primary"
              size="small"
              onClick={() => router.post(`/admin/security/events/${item.id}/resolve`)}
              icon={<CheckCircle size={14} />}
            >
              Resolve
            </SAPButton>
          )}
        </div>
      )
    }
  ];

  return (
    <DashboardLayout
      title="Security Events"
      subtitle="Monitor and investigate security events"
      breadcrumbs={[
        { label: 'Security', href: '/admin/security/dashboard' },
        { label: 'Events' }
      ]}
      actions={
        <div style={{ display: 'flex', gap: 'var(--sap-space-sm)' }}>
          <SAPButton 
            variant="secondary"
            onClick={handleRefresh}
            disabled={isRefreshing}
            icon={isRefreshing ? <Loader2 size={16} className="animate-spin" /> : <RefreshCw size={16} />}
          >
            {isRefreshing ? 'Refreshing...' : 'Refresh'}
          </SAPButton>
          <SAPButton 
            variant="secondary"
            onClick={() => router.visit('/admin/security/export')}
            icon={<Download size={16} />}
          >
            Export
          </SAPButton>
        </div>
      }
    >
      <Head title="Security Events - Admin" />
      
      {/* Filters */}
      <SAPCard title="Filters" subtitle="Filter security events by type, severity, and date range">
        <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))', gap: 'var(--sap-space-md)', marginBottom: 'var(--sap-space-md)' }}>
          <SAPSelect
            label="Event Type"
            value={localFilters.type || ''}
            onChange={(value) => setLocalFilters(prev => ({ ...prev, type: value }))}
            options={[
              { value: '', label: 'All Types' },
              ...Object.entries(eventTypes).map(([key, label]) => ({ value: key, label }))
            ]}
          />
          
          <SAPSelect
            label="Severity"
            value={localFilters.severity || ''}
            onChange={(value) => setLocalFilters(prev => ({ ...prev, severity: value }))}
            options={[
              { value: '', label: 'All Severities' },
              ...Object.entries(severityLevels).map(([key, label]) => ({ value: key, label }))
            ]}
          />
          
          <SAPInput
            type="date"
            label="From Date"
            value={localFilters.date_from || ''}
            onChange={(e) => setLocalFilters(prev => ({ ...prev, date_from: e.target.value }))}
          />
          
          <SAPInput
            type="date"
            label="To Date"
            value={localFilters.date_to || ''}
            onChange={(e) => setLocalFilters(prev => ({ ...prev, date_to: e.target.value }))}
          />
        </div>
        
        <div style={{ display: 'flex', gap: 'var(--sap-space-sm)' }}>
          <SAPButton
            variant="primary"
            onClick={handleFilter}
            icon={<Filter size={16} />}
          >
            Apply Filters
          </SAPButton>
          <SAPButton
            variant="secondary"
            onClick={handleClearFilters}
          >
            Clear Filters
          </SAPButton>
        </div>
      </SAPCard>

      {/* Events Table */}
      <SAPCard 
        title="Security Events" 
        subtitle={`Showing ${events.from}-${events.to} of ${events.total} events`}
      >
        <SAPTable
          columns={eventColumns}
          data={events.data}
          emptyMessage="No security events found"
          emptyIcon={<Shield size={48} style={{ opacity: 0.5 }} />}
          pagination={{
            currentPage: events.current_page,
            lastPage: events.last_page,
            perPage: events.per_page,
            total: events.total,
            onPageChange: (page) => {
              router.get('/admin/security/events', { ...localFilters, page }, {
                preserveState: true,
                preserveScroll: true,
              });
            }
          }}
        />
      </SAPCard>

      {/* Quick Actions */}
      <SAPCard title="Quick Actions" subtitle="Common security management tasks">
        <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))', gap: 'var(--sap-space-md)' }}>
          <SAPButton
            variant="secondary"
            onClick={() => router.visit('/admin/security/alerts')}
            icon={<AlertTriangle size={16} />}
          >
            View Alerts
          </SAPButton>
          
          <SAPButton
            variant="secondary"
            onClick={() => router.visit('/admin/security/failed-logins')}
            icon={<XCircle size={16} />}
          >
            Failed Logins
          </SAPButton>
          
          <SAPButton
            variant="secondary"
            onClick={() => router.visit('/admin/security/suspicious-patterns')}
            icon={<Eye size={16} />}
          >
            Suspicious Patterns
          </SAPButton>
          
          <SAPButton
            variant="secondary"
            onClick={() => router.visit('/admin/security/audit')}
            icon={<Activity size={16} />}
          >
            Audit Logs
          </SAPButton>
        </div>
      </SAPCard>
    </DashboardLayout>
  );
}