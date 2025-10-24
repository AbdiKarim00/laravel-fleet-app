import React, { useState } from 'react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { Head, router } from '@inertiajs/react';
import { PageProps } from '@/types';
import { 
  SAPCard, 
  SAPMetricTile, 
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
  Users,
  Server,
  Lock
} from 'lucide-react';

interface DashboardStats {
  total_events: number;
  unresolved_events: number;
  critical_events: number;
  high_severity_events: number;
  failed_logins: number;
  suspicious_activities: number;
  unauthorized_access: number;
  resolution_rate: number;
  avg_resolution_time: number;
  events_by_day: Array<{
    date: string;
    total: number;
    critical: number;
    high: number;
    medium: number;
    low: number;
  }>;
  events_by_severity: {
    critical: number;
    high: number;
    medium: number;
    low: number;
  };
  events_by_type: Record<string, {
    label: string;
    count: number;
  }>;
  top_ip_addresses: Array<{
    ip_address: string;
    event_count: number;
    critical_count: number;
    high_count: number;
    latest_event: string;
  }>;
  recent_critical_events: Array<any>;
}

interface SecurityDashboardProps extends PageProps {
  dashboardStats: DashboardStats;
  days: number;
  error?: string;
}

export default function Dashboard({ 
  auth, 
  dashboardStats,
  days,
  error
}: SecurityDashboardProps) {
  const [isRefreshing, setIsRefreshing] = useState(false);

  // Fallback data structure if dashboardStats is undefined
  const stats = dashboardStats || {
    total_events: 0,
    unresolved_events: 0,
    critical_events: 0,
    high_severity_events: 0,
    failed_logins: 0,
    suspicious_activities: 0,
    unauthorized_access: 0,
    resolution_rate: 0,
    avg_resolution_time: 0,
    events_by_day: [],
    events_by_severity: {
      critical: 0,
      high: 0,
      medium: 0,
      low: 0,
    },
    events_by_type: {},
    top_ip_addresses: [],
    recent_critical_events: [],
  };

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
      case 'medium':
        return 'info';
      case 'low':
        return 'neutral';
      default:
        return 'neutral';
    }
  };

  const ipAddressColumns = [
    {
      key: 'ip_address',
      label: 'IP Address',
      render: (value: any, item: any) => (
        <div style={{ fontWeight: 'var(--auth-font-semibold)' }}>
          {item.ip_address}
        </div>
      )
    },
    {
      key: 'events',
      label: 'Events',
      render: (value: any, item: any) => (
        <div>
          <div style={{ fontWeight: 'var(--auth-font-medium)' }}>
            Total: {item.event_count}
          </div>
          {item.critical_count > 0 && (
            <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--sap-error)' }}>
              Critical: {item.critical_count}
            </div>
          )}
          {item.high_count > 0 && (
            <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--sap-warning)' }}>
              High: {item.high_count}
            </div>
          )}
        </div>
      )
    },
    {
      key: 'latest_event',
      label: 'Latest Event',
      render: (value: any, item: any) => (
        <div>
          <div style={{ fontWeight: 'var(--auth-font-medium)' }}>
            {new Date(item.latest_event).toLocaleDateString()}
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            {new Date(item.latest_event).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'})}
          </div>
        </div>
      )
    }
  ];

  return (
    <DashboardLayout
      title="Security Dashboard"
      subtitle="Security monitoring and threat analysis"
      breadcrumbs={[
        { label: 'Security Dashboard' }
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
      <Head title="Security Dashboard - Admin" />
      
      {/* Error Alert */}
      {error && (
        <div style={{ marginBottom: 'var(--sap-space-lg)' }}>
          <SAPAlert variant="error" icon={<AlertTriangle size={20} />}>
            <strong>Dashboard Error:</strong> {error}
          </SAPAlert>
        </div>
      )}

      {/* Security Overview Metrics */}
      <SAPCard title="Security Overview" subtitle={`Security events and threats over the last ${days} days`}>
        <div className="sap-metrics-grid">
          <SAPMetricTile
            title="Total Events"
            value={stats.total_events}
            icon={<Activity size={16} />}
            variant="primary"
            subtitle="All security events"
          />
          
          <SAPMetricTile
            title="Critical Events"
            value={stats.critical_events}
            icon={<AlertTriangle size={16} />}
            variant="error"
            subtitle="Require immediate attention"
          />
          
          <SAPMetricTile
            title="Unresolved Events"
            value={stats.unresolved_events}
            icon={<XCircle size={16} />}
            variant="warning"
            subtitle="Pending investigation"
          />
          
          <SAPMetricTile
            title="Resolution Rate"
            value={`${stats.resolution_rate}%`}
            icon={<CheckCircle size={16} />}
            variant={stats.resolution_rate >= 80 ? 'success' : 'warning'}
            subtitle="Events resolved"
          />
        </div>
      </SAPCard>

      {/* Threat Analysis */}
      <SAPCard title="Threat Analysis" subtitle="Security incident breakdown and analysis">
        <div className="sap-metrics-grid">
          <SAPMetricTile
            title="Failed Logins"
            value={stats.failed_logins}
            icon={<Lock size={16} />}
            variant={stats.failed_logins > 10 ? 'error' : 'success'}
            subtitle="Authentication failures"
          />
          
          <SAPMetricTile
            title="Suspicious Activities"
            value={stats.suspicious_activities}
            icon={<Eye size={16} />}
            variant={stats.suspicious_activities > 5 ? 'warning' : 'success'}
            subtitle="Anomalous behavior detected"
          />
          
          <SAPMetricTile
            title="Unauthorized Access"
            value={stats.unauthorized_access}
            icon={<Shield size={16} />}
            variant={stats.unauthorized_access > 0 ? 'error' : 'success'}
            subtitle="Access violations"
          />
          
          <SAPMetricTile
            title="Avg Resolution Time"
            value={`${stats.avg_resolution_time.toFixed(1)}h`}
            icon={<Clock size={16} />}
            variant={stats.avg_resolution_time <= 24 ? 'success' : 'warning'}
            subtitle="Time to resolve incidents"
          />
        </div>
      </SAPCard>

      {/* Event Severity Breakdown */}
      <SAPCard title="Event Severity Distribution" subtitle="Security events categorized by severity level">
        <div className="sap-metrics-grid" style={{ gridTemplateColumns: 'repeat(4, 1fr)' }}>
          <SAPMetricTile
            title="Critical"
            value={stats.events_by_severity.critical || 0}
            icon={<AlertTriangle size={16} />}
            variant="error"
            subtitle="Immediate action required"
          />
          
          <SAPMetricTile
            title="High"
            value={stats.events_by_severity.high || 0}
            icon={<AlertTriangle size={16} />}
            variant="warning"
            subtitle="High priority incidents"
          />
          
          <SAPMetricTile
            title="Medium"
            value={stats.events_by_severity.medium || 0}
            icon={<Activity size={16} />}
            variant="info"
            subtitle="Medium priority events"
          />
          
          <SAPMetricTile
            title="Low"
            value={stats.events_by_severity.low || 0}
            icon={<Activity size={16} />}
            variant="neutral"
            subtitle="Low priority notifications"
          />
        </div>
      </SAPCard>

      {/* Top IP Addresses */}
      {stats.top_ip_addresses && stats.top_ip_addresses.length > 0 && (
        <SAPCard title="Top IP Addresses" subtitle="IP addresses with the most security events">
          <SAPTable
            columns={ipAddressColumns}
            data={stats.top_ip_addresses}
            emptyMessage="No IP address data available"
            emptyIcon={<Server size={48} style={{ opacity: 0.5 }} />}
          />
        </SAPCard>
      )}

      {/* Event Types Breakdown */}
      <SAPCard title="Event Types" subtitle="Security events categorized by type">
        <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))', gap: 'var(--sap-space-md)' }}>
          {Object.entries(stats.events_by_type).map(([type, data]) => (
            <div key={type} style={{ 
              padding: 'var(--sap-space-md)', 
              border: '1px solid var(--auth-gray-200)', 
              borderRadius: 'var(--sap-border-radius-medium)',
              background: 'var(--auth-gray-50)'
            }}>
              <div style={{ fontWeight: 'var(--auth-font-semibold)', color: 'var(--auth-gray-900)', marginBottom: 'var(--sap-space-xs)' }}>
                {data.label}
              </div>
              <div style={{ fontSize: 'var(--sap-font-header-3)', fontWeight: 'var(--auth-font-bold)', color: 'var(--auth-primary)' }}>
                {data.count}
              </div>
            </div>
          ))}
        </div>
      </SAPCard>

      {/* Quick Actions */}
      <SAPCard title="Security Actions" subtitle="Quick access to security management tools">
        <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))', gap: 'var(--sap-space-md)' }}>
          <SAPButton
            variant="primary"
            onClick={() => router.visit('/admin/security/events')}
            icon={<Activity size={16} />}
          >
            View All Events
          </SAPButton>
          
          <SAPButton
            variant="secondary"
            onClick={() => router.visit('/admin/security/access')}
            icon={<Shield size={16} />}
          >
            Access Control
          </SAPButton>
          
          <SAPButton
            variant="secondary"
            onClick={() => router.visit('/admin/security/audit')}
            icon={<Eye size={16} />}
          >
            Audit Logs
          </SAPButton>
          
          <SAPButton
            variant="secondary"
            onClick={() => router.visit('/admin/users')}
            icon={<Users size={16} />}
          >
            User Management
          </SAPButton>
        </div>
      </SAPCard>
    </DashboardLayout>
  );
}