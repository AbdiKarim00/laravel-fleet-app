import React, { useState } from 'react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { Head, router } from '@inertiajs/react';
import { PageProps } from '@/types';
import { SAPCard, SAPButton, SAPAlert, SAPMetricTile, SAPTable, SAPBadge } from '@/components/sap';
import {
  Shield,
  Activity,
  RefreshCw,
  Loader2,
  Download,
  Search,
  AlertTriangle,
  Users,
  Lock,
} from 'lucide-react';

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
    user_name?: string;
    ip_address: string;
    status: string;
    failure_reason?: string;
    timestamp: string;
    user_agent?: string;
  }>;
  security_alerts: Array<{
    id: number;
    type: string;
    event_type_label: string;
    severity: string;
    severity_color: string;
    title: string;
    description: string;
    user_name?: string;
    ip_address?: string;
    status: string;
    resolved: boolean;
    created_at: string;
  }>;
  access_changes: Array<{
    id: number;
    user_name?: string;
    user_email?: string;
    action: string;
    change_type_label: string;
    field_name: string;
    old_value: string;
    new_value: string;
    changed_by?: string;
    reason?: string;
    timestamp: string;
  }>;
  user_activities: Array<{
    id: number;
    user_name?: string;
    user_email?: string;
    action: string;
    activity_type_label: string;
    resource: string;
    description: string;
    ip_address: string;
    timestamp: string;
  }>;
}

interface SecurityAuditProps extends PageProps {
  auditData?: AuditData;
  lastUpdated?: string;
  error?: string;
}

export default function Audit({ auditData, lastUpdated, error }: SecurityAuditProps) {
  const [isRefreshing, setIsRefreshing] = useState(false);

  // Fallback data when auditData is not available
  const defaultSummary = {
    total_events_today: 0,
    total_events_week: 0,
    total_events_month: 0,
    failed_logins_today: 0,
    security_alerts_active: 0,
    high_risk_events: 0,
  };

  const handleRefresh = () => {
    setIsRefreshing(true);
    router.reload({
      onFinish: () => {
        setTimeout(() => setIsRefreshing(false), 500);
      },
    });
  };

  return (
    <DashboardLayout
      title='Security Audit'
      subtitle='Comprehensive security audit logs and compliance reporting'
      breadcrumbs={[{ label: 'Security', href: '/admin/security/dashboard' }, { label: 'Audit' }]}
      actions={
        <SAPButton
          variant='secondary'
          onClick={handleRefresh}
          disabled={isRefreshing}
          icon={
            isRefreshing ? <Loader2 size={16} className='animate-spin' /> : <RefreshCw size={16} />
          }
        >
          {isRefreshing ? 'Refreshing...' : 'Refresh'}
        </SAPButton>
      }
    >
      <Head title='Security Audit - Admin' />

      {/* Error Alert */}
      {error && (
        <SAPAlert variant='error' icon={<AlertTriangle size={20} />}>
          <strong>Audit System Error:</strong> {error}
        </SAPAlert>
      )}

      {/* Success Message */}
      {auditData && lastUpdated && (
        <SAPAlert variant='success' icon={<Shield size={20} />}>
          <strong>Audit Data Loaded:</strong> Security audit data successfully loaded. Last updated:{' '}
          {new Date(lastUpdated).toLocaleString()}
        </SAPAlert>
      )}

      {/* Audit Overview Metrics */}
      <SAPCard
        title='Security Audit Overview'
        subtitle='Real-time security metrics and audit statistics'
      >
        <div className='sap-metrics-grid'>
          <SAPMetricTile
            title='Events Today'
            value={auditData?.summary?.total_events_today ?? defaultSummary.total_events_today}
            icon={<Activity size={16} />}
            variant='primary'
            subtitle='All security events today'
          />

          <SAPMetricTile
            title='Failed Logins'
            value={auditData?.summary?.failed_logins_today ?? defaultSummary.failed_logins_today}
            icon={<Lock size={16} />}
            variant={(auditData?.summary?.failed_logins_today ?? 0) > 5 ? 'error' : 'success'}
            subtitle='Failed login attempts today'
          />

          <SAPMetricTile
            title='Active Alerts'
            value={
              auditData?.summary?.security_alerts_active ?? defaultSummary.security_alerts_active
            }
            icon={<AlertTriangle size={16} />}
            variant={(auditData?.summary?.security_alerts_active ?? 0) > 0 ? 'warning' : 'success'}
            subtitle='Unresolved security alerts'
          />

          <SAPMetricTile
            title='High Risk Events'
            value={auditData?.summary?.high_risk_events ?? defaultSummary.high_risk_events}
            icon={<Shield size={16} />}
            variant={(auditData?.summary?.high_risk_events ?? 0) > 0 ? 'error' : 'success'}
            subtitle='Critical & high severity events'
          />
        </div>
      </SAPCard>

      {/* Recent Security Events */}
      {auditData && auditData.security_alerts && auditData.security_alerts.length > 0 && (
        <SAPCard title='Recent Security Events' subtitle='Latest security alerts and incidents'>
          <SAPTable
            columns={[
              {
                key: 'type',
                label: 'Event Type',
                render: (value: unknown, item: unknown) => {
                  const typedItem = item as { event_type_label?: string; type?: string };
                  return (
                    <div>
                      <div style={{ fontWeight: 'var(--auth-font-semibold)' }}>
                        {typedItem.event_type_label}
                      </div>
                      <div
                        style={{
                          fontSize: 'var(--sap-font-caption)',
                          color: 'var(--auth-gray-600)',
                        }}
                      >
                        {typedItem.type}
                      </div>
                    </div>
                  );
                },
              },
              {
                key: 'severity',
                label: 'Severity',
                render: (value: unknown, item: unknown) => {
                  const typedItem = item as { severity: string };
                  return (
                    <SAPBadge
                      variant={
                        typedItem.severity === 'critical'
                          ? 'error'
                          : typedItem.severity === 'high'
                            ? 'warning'
                            : typedItem.severity === 'medium'
                              ? 'info'
                              : 'neutral'
                      }
                    >
                      {typedItem.severity.charAt(0).toUpperCase() + typedItem.severity.slice(1)}
                    </SAPBadge>
                  );
                },
              },
              {
                key: 'user',
                label: 'User',
                render: (value: unknown, item: unknown) => {
                  const typedItem = item as { user_name?: string };
                  return (
                    <div>
                      {typedItem.user_name ? (
                        <div style={{ fontWeight: 'var(--auth-font-medium)' }}>
                          {typedItem.user_name}
                        </div>
                      ) : (
                        <span style={{ color: 'var(--auth-gray-500)', fontStyle: 'italic' }}>
                          Unknown User
                        </span>
                      )}
                    </div>
                  );
                },
              },
              {
                key: 'ip_address',
                label: 'IP Address',
                render: (value: unknown, item: unknown) => {
                  const typedItem = item as { ip_address?: string };
                  return (
                    <div style={{ fontFamily: 'monospace', fontSize: 'var(--sap-font-caption)' }}>
                      {typedItem.ip_address || 'N/A'}
                    </div>
                  );
                },
              },
              {
                key: 'status',
                label: 'Status',
                render: (value: unknown, item: unknown) => {
                  const typedItem = item as { resolved?: boolean };
                  return (
                    <SAPBadge variant={typedItem.resolved ? 'success' : 'warning'}>
                      {typedItem.resolved ? 'Resolved' : 'Active'}
                    </SAPBadge>
                  );
                },
              },
              {
                key: 'created_at',
                label: 'Date/Time',
                render: (value: unknown, item: unknown) => {
                  const typedItem = item as { created_at?: string };
                  return (
                    <div>
                      <div style={{ fontWeight: 'var(--auth-font-medium)' }}>
                        {typedItem.created_at
                          ? new Date(typedItem.created_at).toLocaleDateString()
                          : 'N/A'}
                      </div>
                      <div
                        style={{
                          fontSize: 'var(--sap-font-caption)',
                          color: 'var(--auth-gray-600)',
                        }}
                      >
                        {typedItem.created_at
                          ? new Date(typedItem.created_at).toLocaleTimeString([], {
                              hour: '2-digit',
                              minute: '2-digit',
                            })
                          : 'N/A'}
                      </div>
                    </div>
                  );
                },
              },
            ]}
            data={auditData.security_alerts.slice(0, 10)}
            emptyMessage='No recent security events found'
            emptyIcon={<Shield size={48} style={{ opacity: 0.5 }} />}
          />
        </SAPCard>
      )}

      {/* Recent Login Attempts */}
      {auditData && auditData.login_attempts && auditData.login_attempts.length > 0 && (
        <SAPCard
          title='Recent Login Attempts'
          subtitle='Latest authentication attempts and failures'
        >
          <SAPTable
            columns={[
              {
                key: 'user_email',
                label: 'User',
                render: (value: unknown, item: unknown) => {
                  const typedItem = item as { user_name?: string; user_email?: string };
                  return (
                    <div>
                      <div style={{ fontWeight: 'var(--auth-font-medium)' }}>
                        {typedItem.user_name || 'Unknown User'}
                      </div>
                      <div
                        style={{
                          fontSize: 'var(--sap-font-caption)',
                          color: 'var(--auth-gray-600)',
                        }}
                      >
                        {typedItem.user_email}
                      </div>
                    </div>
                  );
                },
              },
              {
                key: 'status',
                label: 'Status',
                render: (value: unknown, item: unknown) => {
                  const typedItem = item as { status?: string };
                  return (
                    <SAPBadge variant={typedItem.status === 'success' ? 'success' : 'error'}>
                      {typedItem.status === 'success' ? 'Success' : 'Failed'}
                    </SAPBadge>
                  );
                },
              },
              {
                key: 'ip_address',
                label: 'IP Address',
                render: (value: unknown, item: unknown) => {
                  const typedItem = item as { ip_address?: string };
                  return (
                    <div style={{ fontFamily: 'monospace', fontSize: 'var(--sap-font-caption)' }}>
                      {typedItem.ip_address}
                    </div>
                  );
                },
              },
              {
                key: 'failure_reason',
                label: 'Details',
                render: (value: unknown, item: unknown) => {
                  const typedItem = item as { failure_reason?: string; status?: string };
                  return (
                    <div style={{ fontSize: 'var(--sap-font-caption)' }}>
                      {typedItem.failure_reason ||
                        (typedItem.status === 'success' ? 'Login successful' : 'Login failed')}
                    </div>
                  );
                },
              },
              {
                key: 'timestamp',
                label: 'Date/Time',
                render: (value: unknown, item: unknown) => {
                  const typedItem = item as { timestamp?: string };
                  return (
                    <div>
                      <div style={{ fontWeight: 'var(--auth-font-medium)' }}>
                        {typedItem.timestamp
                          ? new Date(typedItem.timestamp).toLocaleDateString()
                          : 'N/A'}
                      </div>
                      <div
                        style={{
                          fontSize: 'var(--sap-font-caption)',
                          color: 'var(--auth-gray-600)',
                        }}
                      >
                        {typedItem.timestamp
                          ? new Date(typedItem.timestamp).toLocaleTimeString([], {
                              hour: '2-digit',
                              minute: '2-digit',
                            })
                          : 'N/A'}
                      </div>
                    </div>
                  );
                },
              },
            ]}
            data={auditData.login_attempts.slice(0, 10)}
            emptyMessage='No recent login attempts found'
            emptyIcon={<Users size={48} style={{ opacity: 0.5 }} />}
          />
        </SAPCard>
      )}

      {/* Available Security Tools */}
      <SAPCard
        title='Available Security Tools'
        subtitle='Current security monitoring and analysis tools'
      >
        <div
          style={{
            display: 'grid',
            gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))',
            gap: 'var(--sap-space-md)',
          }}
        >
          <SAPButton
            variant='primary'
            onClick={() => router.visit('/admin/security/dashboard')}
            icon={<Shield size={16} />}
          >
            Security Dashboard
          </SAPButton>

          <SAPButton
            variant='secondary'
            onClick={() => router.visit('/admin/security/events')}
            icon={<Activity size={16} />}
          >
            Security Events
          </SAPButton>

          <SAPButton
            variant='secondary'
            onClick={() => router.visit('/admin/security/alerts')}
            icon={<Activity size={16} />}
          >
            Security Alerts
          </SAPButton>

          <SAPButton
            variant='secondary'
            onClick={() => router.visit('/admin/security/failed-logins')}
            icon={<Activity size={16} />}
          >
            Failed Login Analysis
          </SAPButton>

          <SAPButton
            variant='secondary'
            onClick={() => router.visit('/admin/security/suspicious-patterns')}
            icon={<Search size={16} />}
          >
            Suspicious Patterns
          </SAPButton>

          <SAPButton
            variant='secondary'
            onClick={() => router.visit('/admin/security/export')}
            icon={<Download size={16} />}
          >
            Export Security Data
          </SAPButton>
        </div>
      </SAPCard>

      {/* Planned Features */}
      <SAPCard
        title='Planned Audit Features'
        subtitle='Upcoming security audit and compliance capabilities'
      >
        <div
          style={{
            display: 'grid',
            gridTemplateColumns: 'repeat(auto-fit, minmax(250px, 1fr))',
            gap: 'var(--sap-space-md)',
          }}
        >
          <div
            style={{
              padding: 'var(--sap-space-md)',
              border: '1px solid var(--auth-gray-200)',
              borderRadius: 'var(--sap-border-radius-medium)',
              background: 'var(--auth-gray-50)',
            }}
          >
            <h4 style={{ margin: '0 0 var(--sap-space-sm) 0', color: 'var(--auth-gray-900)' }}>
              Audit Trail Viewer
            </h4>
            <p
              style={{
                margin: 0,
                fontSize: 'var(--sap-font-caption)',
                color: 'var(--auth-gray-700)',
              }}
            >
              Detailed chronological view of all system activities with advanced filtering and
              search capabilities.
            </p>
          </div>

          <div
            style={{
              padding: 'var(--sap-space-md)',
              border: '1px solid var(--auth-gray-200)',
              borderRadius: 'var(--sap-border-radius-medium)',
              background: 'var(--auth-gray-50)',
            }}
          >
            <h4 style={{ margin: '0 0 var(--sap-space-sm) 0', color: 'var(--auth-gray-900)' }}>
              Compliance Reports
            </h4>
            <p
              style={{
                margin: 0,
                fontSize: 'var(--sap-font-caption)',
                color: 'var(--auth-gray-700)',
              }}
            >
              Automated generation of compliance reports for various security standards and
              regulations.
            </p>
          </div>

          <div
            style={{
              padding: 'var(--sap-space-md)',
              border: '1px solid var(--auth-gray-200)',
              borderRadius: 'var(--sap-border-radius-medium)',
              background: 'var(--auth-gray-50)',
            }}
          >
            <h4 style={{ margin: '0 0 var(--sap-space-sm) 0', color: 'var(--auth-gray-900)' }}>
              Forensic Analysis
            </h4>
            <p
              style={{
                margin: 0,
                fontSize: 'var(--sap-font-caption)',
                color: 'var(--auth-gray-700)',
              }}
            >
              Advanced forensic tools for investigating security incidents and analyzing attack
              patterns.
            </p>
          </div>

          <div
            style={{
              padding: 'var(--sap-space-md)',
              border: '1px solid var(--auth-gray-200)',
              borderRadius: 'var(--sap-border-radius-medium)',
              background: 'var(--auth-gray-50)',
            }}
          >
            <h4 style={{ margin: '0 0 var(--sap-space-sm) 0', color: 'var(--auth-gray-900)' }}>
              Real-time Monitoring
            </h4>
            <p
              style={{
                margin: 0,
                fontSize: 'var(--sap-font-caption)',
                color: 'var(--auth-gray-700)',
              }}
            >
              Live monitoring dashboard with real-time alerts and automated response capabilities.
            </p>
          </div>
        </div>
      </SAPCard>
    </DashboardLayout>
  );
}
