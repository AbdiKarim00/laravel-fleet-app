import React, { useState } from 'react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { Head, router } from '@inertiajs/react';
import { PageProps } from '@/types';
import { 
  SAPCard, 
  SAPTable, 
  SAPButton, 
  SAPBadge,
  SAPAlert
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
  Bell,
  BellOff
} from 'lucide-react';

interface SecurityAlert {
  id: number;
  event_type: string;
  event_type_label: string;
  severity: string;
  severity_label: string;
  user_id?: number;
  user?: {
    id: number;
    name: string;
    email: string;
    personal_number: string;
  };
  ip_address?: string;
  details?: any;
  resolved: boolean;
  created_at: string;
}

interface SecurityAlertsProps extends PageProps {
  alerts: {
    data: SecurityAlert[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number;
    to: number;
  };
}

export default function Alerts({ 
  auth, 
  alerts
}: SecurityAlertsProps) {
  const [isRefreshing, setIsRefreshing] = useState(false);

  const handleRefresh = () => {
    setIsRefreshing(true);
    router.reload({
      onFinish: () => {
        setTimeout(() => setIsRefreshing(false), 500);
      }
    });
  };

  const getSeverityVariant = (severity: string) => {
    switch (severity) {
      case 'critical':
        return 'error';
      case 'high':
        return 'warning';
      default:
        return 'info';
    }
  };

  const alertColumns = [
    {
      key: 'severity',
      label: 'Priority',
      render: (value: any, item: SecurityAlert) => (
        <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-xs)' }}>
          <AlertTriangle size={16} />
          <SAPBadge variant={getSeverityVariant(item.severity)}>
            {item.severity_label}
          </SAPBadge>
        </div>
      )
    },
    {
      key: 'event_type',
      label: 'Alert Type',
      render: (value: any, item: SecurityAlert) => (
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
      key: 'user',
      label: 'Affected User',
      render: (value: any, item: SecurityAlert) => (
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
              System Alert
            </span>
          )}
        </div>
      )
    },
    {
      key: 'ip_address',
      label: 'Source IP',
      render: (value: any, item: SecurityAlert) => (
        <div style={{ fontFamily: 'monospace', fontSize: 'var(--sap-font-caption)' }}>
          {item.ip_address || 'N/A'}
        </div>
      )
    },
    {
      key: 'created_at',
      label: 'Time',
      render: (value: any, item: SecurityAlert) => (
        <div>
          <div style={{ fontWeight: 'var(--auth-font-medium)' }}>
            {new Date(item.created_at).toLocaleDateString()}
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            {new Date(item.created_at).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'})}
          </div>
        </div>
      )
    },
    {
      key: 'status',
      label: 'Status',
      render: (value: any, item: SecurityAlert) => (
        <SAPBadge variant={item.resolved ? 'success' : 'error'}>
          {item.resolved ? 'Resolved' : 'Active'}
        </SAPBadge>
      )
    },
    {
      key: 'actions',
      label: 'Actions',
      render: (value: any, item: SecurityAlert) => (
        <div style={{ display: 'flex', gap: 'var(--sap-space-xs)' }}>
          <SAPButton
            variant="secondary"
            size="small"
            onClick={() => router.visit(`/admin/security/events/${item.id}`)}
            icon={<Eye size={14} />}
          >
            Investigate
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

  const criticalAlerts = alerts.data.filter(alert => alert.severity === 'critical' && !alert.resolved);
  const highAlerts = alerts.data.filter(alert => alert.severity === 'high' && !alert.resolved);

  return (
    <DashboardLayout
      title="Security Alerts"
      subtitle="High-priority security events requiring immediate attention"
      breadcrumbs={[
        { label: 'Security', href: '/admin/security/dashboard' },
        { label: 'Alerts' }
      ]}
      actions={
        <SAPButton 
          variant="secondary"
          onClick={handleRefresh}
          disabled={isRefreshing}
          icon={isRefreshing ? <Loader2 size={16} className="animate-spin" /> : <RefreshCw size={16} />}
        >
          {isRefreshing ? 'Refreshing...' : 'Refresh'}
        </SAPButton>
      }
    >
      <Head title="Security Alerts - Admin" />
      
      {/* Alert Summary */}
      {(criticalAlerts.length > 0 || highAlerts.length > 0) && (
        <div style={{ marginBottom: 'var(--sap-space-lg)' }}>
          {criticalAlerts.length > 0 && (
            <SAPAlert variant="error" icon={<AlertTriangle size={20} />}>
              <strong>Critical Alert:</strong> {criticalAlerts.length} critical security {criticalAlerts.length === 1 ? 'event' : 'events'} requiring immediate attention.
            </SAPAlert>
          )}
          
          {highAlerts.length > 0 && (
            <div style={{ marginTop: criticalAlerts.length > 0 ? 'var(--sap-space-sm)' : 0 }}>
              <SAPAlert variant="warning" icon={<AlertTriangle size={20} />}>
                <strong>High Priority:</strong> {highAlerts.length} high-severity security {highAlerts.length === 1 ? 'event' : 'events'} need investigation.
              </SAPAlert>
            </div>
          )}
        </div>
      )}

      {/* No Active Alerts */}
      {criticalAlerts.length === 0 && highAlerts.length === 0 && alerts.data.length === 0 && (
        <SAPAlert variant="success" icon={<CheckCircle size={20} />}>
          <strong>All Clear:</strong> No active security alerts at this time. System is operating normally.
        </SAPAlert>
      )}

      {/* Alerts Table */}
      <SAPCard 
        title="Security Alerts" 
        subtitle={`Showing ${alerts.from || 0}-${alerts.to || 0} of ${alerts.total} alerts`}
      >
        <SAPTable
          columns={alertColumns}
          data={alerts.data}
          emptyMessage="No security alerts found"
          emptyIcon={<Bell size={48} style={{ opacity: 0.5 }} />}
          pagination={alerts.total > alerts.per_page ? {
            currentPage: alerts.current_page,
            lastPage: alerts.last_page,
            perPage: alerts.per_page,
            total: alerts.total,
            onPageChange: (page) => {
              router.get('/admin/security/alerts', { page }, {
                preserveState: true,
                preserveScroll: true,
              });
            }
          } : undefined}
        />
      </SAPCard>

      {/* Alert Management Actions */}
      <SAPCard title="Alert Management" subtitle="Bulk actions and alert configuration">
        <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))', gap: 'var(--sap-space-md)' }}>
          <SAPButton
            variant="secondary"
            onClick={() => router.visit('/admin/security/events')}
            icon={<Activity size={16} />}
          >
            View All Events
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
            onClick={() => router.visit('/admin/security/dashboard')}
            icon={<Shield size={16} />}
          >
            Security Dashboard
          </SAPButton>
        </div>
      </SAPCard>
    </DashboardLayout>
  );
}