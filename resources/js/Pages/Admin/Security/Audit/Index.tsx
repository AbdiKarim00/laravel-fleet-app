import { useState, useEffect } from 'react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { Head } from '@inertiajs/react';
import { PageProps } from '@/types';
import { SAPCard, SAPMetricTile, SAPTable, SAPButton, SAPBadge, SAPAlert } from '@/components/sap';
import {
  Shield,
  Eye,
  AlertTriangle,
  CheckCircle,
  XCircle,
  RefreshCw,
  Loader2,
  Activity,
  Users,
  Lock,
  Clock,
  TrendingUp,
  Database,
  Server,
} from 'lucide-react';
import ExportButton from '@/components/common/ExportButton';

interface AuditData {
  summary: {
    total_events_today: number;
    total_events_week: number;
    total_events_month: number;
    failed_logins_today: number;
    security_alerts_active: number;
    high_risk_events: number;
  };
  login_attempts: Array<{
    id: number;
    user_email: string;
    ip_address: string;
    status: string;
    timestamp: string;
    user_agent: string;
  }>;
  access_changes: Array<{
    id: number;
    user_id: number;
    user_name: string;
    action: string;
    old_value: string;
    new_value: string;
    changed_by: string;
    timestamp: string;
  }>;
  system_events: Array<{
    id: number;
    event_type: string;
    severity: string;
    description: string;
    details: string;
    timestamp: string;
  }>;
  user_activities: Array<{
    id: number;
    user_id: number;
    user_name: string;
    action: string;
    resource: string;
    ip_address: string;
    timestamp: string;
  }>;
  security_alerts: Array<{
    id: number;
    type: string;
    severity: string;
    title: string;
    description: string;
    user_email: string;
    ip_address: string;
    status: string;
    created_at: string;
  }>;
}

interface Props extends PageProps {
  auditData: AuditData;
  lastUpdated: string;
  error?: string;
}

const StatusBadge = ({ status }: { status: string | null | undefined }) => {
  // Handle null/undefined status
  const safeStatus = status || 'unknown';

  const getVariant = (status: string) => {
    switch (status.toLowerCase()) {
      case 'success':
      case 'approved':
      case 'active':
        return 'success';
      case 'failed':
      case 'rejected':
      case 'blocked':
        return 'error';
      case 'pending':
      case 'warning':
        return 'warning';
      default:
        return 'neutral';
    }
  };

  return (
    <SAPBadge variant={getVariant(safeStatus)}>
      {safeStatus.charAt(0).toUpperCase() + safeStatus.slice(1)}
    </SAPBadge>
  );
};

const SeverityBadge = ({ severity }: { severity: string | null | undefined }) => {
  // Handle null/undefined severity
  const safeSeverity = severity || 'unknown';

  const getVariant = (severity: string) => {
    switch (severity.toLowerCase()) {
      case 'critical':
      case 'high':
        return 'error';
      case 'medium':
        return 'warning';
      case 'low':
        return 'success';
      default:
        return 'neutral';
    }
  };

  const getIcon = (severity: string) => {
    switch (severity.toLowerCase()) {
      case 'critical':
      case 'high':
        return <XCircle size={12} />;
      case 'medium':
        return <AlertTriangle size={12} />;
      case 'low':
        return <CheckCircle size={12} />;
      default:
        return <Activity size={12} />;
    }
  };

  return (
    <SAPBadge variant={getVariant(safeSeverity)} icon={getIcon(safeSeverity)}>
      {safeSeverity.charAt(0).toUpperCase() + safeSeverity.slice(1)}
    </SAPBadge>
  );
};

export default function SecurityAuditIndex({
  auditData: initialAuditData,
  lastUpdated,
  error,
}: Props) {
  const [auditData, setAuditData] = useState<AuditData>(initialAuditData);
  const [isRefreshing, setIsRefreshing] = useState(false);

  const refreshAuditData = async () => {
    setIsRefreshing(true);
    try {
      const response = await fetch('/admin/security/audit/api');
      const data = await response.json();
      if (data.success) {
        setAuditData(data.data);
      }
    } catch (error) {
      console.error('Failed to refresh audit data:', error);
    } finally {
      setIsRefreshing(false);
    }
  };

  if (error) {
    return (
      <DashboardLayout
        title='Security Audit'
        subtitle='Monitor security events and audit logs'
        breadcrumbs={[
          { label: 'Admin', href: '/admin' },
          { label: 'Security', href: '/admin/security' },
          { label: 'Audit Logs' },
        ]}
      >
        <Head title='Security Audit - Admin' />
        <SAPAlert variant='error' title='Error Loading Audit Data' icon={<XCircle size={16} />}>
          {error}
        </SAPAlert>
      </DashboardLayout>
    );
  }

  return (
    <DashboardLayout
      title='Security Audit'
      subtitle='Monitor security events and audit logs'
      breadcrumbs={[
        { label: 'Admin', href: '/admin' },
        { label: 'Security', href: '/admin/security' },
        { label: 'Audit Logs' },
      ]}
      actions={
        <>
          <SAPButton
            variant='secondary'
            onClick={refreshAuditData}
            disabled={isRefreshing}
            icon={
              isRefreshing ? (
                <Loader2 size={16} className='animate-spin' />
              ) : (
                <RefreshCw size={16} />
              )
            }
          >
            {isRefreshing ? 'Refreshing...' : 'Refresh'}
          </SAPButton>
          <ExportButton
            reportType='Security Audit'
            exportEndpoint='/admin/security/audit/export'
            availableSections={[
              {
                key: 'login_attempts',
                label: 'Login Attempts',
                description: 'User login attempts and authentication events',
              },
              {
                key: 'access_changes',
                label: 'Access Changes',
                description: 'Permission and role changes',
              },
              {
                key: 'system_events',
                label: 'System Events',
                description: 'System-level security events and scans',
              },
              {
                key: 'user_activities',
                label: 'User Activities',
                description: 'User actions and resource access',
              },
              {
                key: 'security_alerts',
                label: 'Security Alerts',
                description: 'Active security alerts and incidents',
              },
            ]}
            availableFilters={[
              {
                key: 'severity',
                label: 'Severity Level',
                options: [
                  { value: 'low', label: 'Low' },
                  { value: 'medium', label: 'Medium' },
                  { value: 'high', label: 'High' },
                  { value: 'critical', label: 'Critical' },
                ],
              },
            ]}
            variant='secondary'
          >
            Export Audit
          </ExportButton>
        </>
      }
    >
      <Head title='Security Audit - Admin' />

      {/* Audit Summary Metrics */}
      <div className='sap-metrics-grid'>
        <SAPMetricTile
          title='Events Today'
          value={auditData.summary.total_events_today}
          icon={<Activity size={16} />}
          variant='info'
        />

        <SAPMetricTile
          title='Failed Logins'
          value={auditData.summary.failed_logins_today}
          icon={<Lock size={16} />}
          variant={auditData.summary.failed_logins_today > 5 ? 'error' : 'success'}
        />

        <SAPMetricTile
          title='Active Alerts'
          value={auditData.summary.security_alerts_active}
          icon={<AlertTriangle size={16} />}
          variant={auditData.summary.security_alerts_active > 0 ? 'warning' : 'success'}
        />

        <SAPMetricTile
          title='High Risk Events'
          value={auditData.summary.high_risk_events}
          icon={<Shield size={16} />}
          variant={auditData.summary.high_risk_events > 0 ? 'error' : 'success'}
        />
      </div>

      {/* Active Security Alerts */}
      {auditData.security_alerts && auditData.security_alerts.length > 0 && (
        <SAPCard
          title='Active Security Alerts'
          subtitle={`${auditData.security_alerts.length} active alerts requiring attention`}
        >
          <SAPTable
            columns={[
              {
                key: 'severity',
                label: 'Severity',
                render: alert => <SeverityBadge severity={alert.severity} />,
              },
              { key: 'title', label: 'Alert' },
              { key: 'description', label: 'Description' },
              { key: 'user_email', label: 'User' },
              { key: 'ip_address', label: 'IP Address' },
              {
                key: 'created_at',
                label: 'Created',
                render: alert => new Date(alert.created_at).toLocaleString(),
              },
            ]}
            data={auditData.security_alerts}
            emptyMessage='No active security alerts'
          />
        </SAPCard>
      )}

      {/* Recent Login Attempts */}
      <SAPCard
        title='Recent Login Attempts'
        subtitle='Latest authentication attempts and their status'
      >
        <SAPTable
          columns={[
            {
              key: 'status',
              label: 'Status',
              render: attempt => <StatusBadge status={attempt.status} />,
            },
            { key: 'user_email', label: 'User Email' },
            { key: 'ip_address', label: 'IP Address' },
            {
              key: 'timestamp',
              label: 'Time',
              render: attempt => new Date(attempt.timestamp).toLocaleString(),
            },
            {
              key: 'user_agent',
              label: 'User Agent',
              render: attempt => (
                <span
                  className='text-sm text-gray-600 truncate max-w-xs'
                  title={attempt.user_agent}
                >
                  {attempt.user_agent}
                </span>
              ),
            },
          ]}
          data={auditData.login_attempts || []}
          emptyMessage='No recent login attempts'
        />
      </SAPCard>

      {/* Access Changes */}
      <SAPCard
        title='Access Permission Changes'
        subtitle='Recent changes to user permissions and roles'
      >
        <SAPTable
          columns={[
            { key: 'user_name', label: 'User' },
            { key: 'action', label: 'Action' },
            { key: 'old_value', label: 'From' },
            { key: 'new_value', label: 'To' },
            { key: 'changed_by', label: 'Changed By' },
            {
              key: 'timestamp',
              label: 'Time',
              render: change => new Date(change.timestamp).toLocaleString(),
            },
          ]}
          data={auditData.access_changes || []}
          emptyMessage='No recent access changes'
        />
      </SAPCard>

      {/* System Events */}
      <SAPCard
        title='System Security Events'
        subtitle='System-level security events and monitoring'
      >
        <SAPTable
          columns={[
            {
              key: 'severity',
              label: 'Severity',
              render: event => <SeverityBadge severity={event.severity} />,
            },
            { key: 'event_type', label: 'Event Type' },
            { key: 'description', label: 'Description' },
            {
              key: 'details',
              label: 'Details',
              render: event => {
                if (!event.details || typeof event.details !== 'object') {
                  return 'N/A';
                }
                // Convert object to readable string
                return Object.entries(event.details)
                  .map(([key, value]) => `${key}: ${value}`)
                  .join(', ');
              },
            },
            {
              key: 'timestamp',
              label: 'Time',
              render: event => new Date(event.timestamp).toLocaleString(),
            },
          ]}
          data={auditData.system_events || []}
          emptyMessage='No recent system events'
        />
      </SAPCard>

      {/* User Activities */}
      <SAPCard title='User Activities' subtitle='Recent user actions and resource access'>
        <SAPTable
          columns={[
            { key: 'user_name', label: 'User' },
            { key: 'action', label: 'Action' },
            { key: 'resource', label: 'Resource' },
            { key: 'ip_address', label: 'IP Address' },
            {
              key: 'timestamp',
              label: 'Time',
              render: activity => new Date(activity.timestamp).toLocaleString(),
            },
          ]}
          data={auditData.user_activities || []}
          emptyMessage='No recent user activities'
        />
      </SAPCard>
    </DashboardLayout>
  );
}
