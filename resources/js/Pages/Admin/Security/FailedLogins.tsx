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
  SAPMetricTile
} from '@/components/sap';
import { 
  Shield, 
  AlertTriangle, 
  Activity, 
  Eye,
  XCircle,
  Lock,
  RefreshCw,
  Loader2,
  Globe,
  User,
  TrendingUp,
  Clock
} from 'lucide-react';

interface FailedLogin {
  id: number;
  user_id?: number;
  user?: {
    id: number;
    name: string;
    email: string;
    personal_number: string;
  };
  ip_address?: string;
  user_agent?: string;
  details?: {
    attempted_personal_number?: string;
    reason?: string;
  };
  created_at: string;
}

interface FailedLoginsProps extends PageProps {
  failedLogins: {
    data: FailedLogin[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number;
    to: number;
  };
  stats: {
    total_today: number;
    total_this_week: number;
    unique_ips_today: number;
    most_targeted_user?: string;
  };
}

export default function FailedLogins({ 
  auth, 
  failedLogins,
  stats
}: FailedLoginsProps) {
  const [isRefreshing, setIsRefreshing] = useState(false);

  const handleRefresh = () => {
    setIsRefreshing(true);
    router.reload({
      onFinish: () => {
        setTimeout(() => setIsRefreshing(false), 500);
      }
    });
  };

  const failedLoginColumns = [
    {
      key: 'attempted_user',
      label: 'Attempted Login',
      render: (value: any, item: FailedLogin) => (
        <div>
          <div style={{ fontWeight: 'var(--auth-font-semibold)' }}>
            {item.details?.attempted_personal_number || 'Unknown'}
          </div>
          {item.user && (
            <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
              Valid user: {item.user.name}
            </div>
          )}
        </div>
      )
    },
    {
      key: 'ip_address',
      label: 'Source IP',
      render: (value: any, item: FailedLogin) => (
        <div style={{ fontFamily: 'monospace', fontSize: 'var(--sap-font-caption)' }}>
          {item.ip_address || 'N/A'}
        </div>
      )
    },
    {
      key: 'reason',
      label: 'Failure Reason',
      render: (value: any, item: FailedLogin) => (
        <SAPBadge variant="error">
          {item.details?.reason === 'invalid_credentials' ? 'Invalid Credentials' : 'Authentication Failed'}
        </SAPBadge>
      )
    },
    {
      key: 'user_agent',
      label: 'User Agent',
      render: (value: any, item: FailedLogin) => (
        <div style={{ 
          fontSize: 'var(--sap-font-caption)', 
          color: 'var(--auth-gray-700)',
          maxWidth: '200px',
          overflow: 'hidden',
          textOverflow: 'ellipsis',
          whiteSpace: 'nowrap'
        }}>
          {item.user_agent || 'Unknown'}
        </div>
      )
    },
    {
      key: 'created_at',
      label: 'Time',
      render: (value: any, item: FailedLogin) => (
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
      key: 'actions',
      label: 'Actions',
      render: (value: any, item: FailedLogin) => (
        <div style={{ display: 'flex', gap: 'var(--sap-space-xs)' }}>
          <SAPButton
            variant="secondary"
            size="sm"
            onClick={() => router.visit(`/admin/security/events/${item.id}`)}
            icon={<Eye size={14} />}
          >
            Details
          </SAPButton>
          {item.ip_address && (
            <SAPButton
              variant="secondary"
              size="sm"
              onClick={() => router.visit(`/admin/security/events?ip_address=${item.ip_address}`)}
              icon={<Globe size={14} />}
            >
              Block IP
            </SAPButton>
          )}
        </div>
      )
    }
  ];

  return (
    <DashboardLayout title="Failed Login Attempts"
      subtitle="Monitor and analyze authentication failures"
      breadcrumbs={[
        { label: 'Security', href: '/admin/security/dashboard' },
        { label: 'Failed Logins' }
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
      <Head title="Failed Logins - Security - Admin" />
      
      {/* Alert for High Activity */}
      {stats.total_today > 10 && (
        <div style={{ marginBottom: 'var(--sap-space-lg)' }}>
          <SAPAlert variant="warning" icon={<AlertTriangle size={20} />}>
            <strong>High Failed Login Activity:</strong> {stats.total_today} failed login attempts detected today. Consider reviewing security measures.
          </SAPAlert>
        </div>
      )}

      {/* Statistics Overview */}
      <SAPCard title="Failed Login Statistics" subtitle="Overview of authentication failures">
        <div className="sap-metrics-grid">
          <SAPMetricTile
            title="Today"
            value={stats.total_today}
            icon={<Clock size={16} />}
            variant={stats.total_today > 10 ? 'error' : stats.total_today > 5 ? 'warning' : 'success'}
            subtitle="Failed attempts today"
          />
          
          <SAPMetricTile
            title="This Week"
            value={stats.total_this_week}
            icon={<TrendingUp size={16} />}
            variant={stats.total_this_week > 50 ? 'error' : stats.total_this_week > 20 ? 'warning' : 'info'}
            subtitle="Failed attempts this week"
          />
          
          <SAPMetricTile
            title="Unique IPs Today"
            value={stats.unique_ips_today}
            icon={<Globe size={16} />}
            variant={stats.unique_ips_today > 5 ? 'warning' : 'info'}
            subtitle="Different source IPs"
          />
          
          <SAPMetricTile
            title="Most Targeted"
            value={stats.most_targeted_user || 'N/A'}
            icon={<User size={16} />}
            variant="neutral"
            subtitle="Most attempted username"
          />
        </div>
      </SAPCard>

      {/* Failed Logins Table */}
      <SAPCard 
        title="Recent Failed Login Attempts" 
        subtitle={`Showing ${failedLogins.from || 0}-${failedLogins.to || 0} of ${failedLogins.total} failed attempts`}
      >
        <SAPTable
          columns={failedLoginColumns}
          data={failedLogins.data}
          emptyMessage="No failed login attempts found"
          emptyIcon={<Lock size={48} style={{ opacity: 0.5 }} />}
          pagination={failedLogins.total > failedLogins.per_page ? {
            currentPage: failedLogins.current_page,
            lastPage: failedLogins.last_page,
            perPage: failedLogins.per_page,
            total: failedLogins.total,
            onPageChange: (page) => {
              router.get('/admin/security/failed-logins', { page }, {
                preserveState: true,
                preserveScroll: true,
              });
            }
          } : undefined}
        />
      </SAPCard>

      {/* Security Recommendations */}
      <SAPCard title="Security Recommendations" subtitle="Suggested actions based on failed login patterns">
        <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(300px, 1fr))', gap: 'var(--sap-space-md)' }}>
          <div style={{ 
            padding: 'var(--sap-space-md)', 
            border: '1px solid var(--auth-gray-200)', 
            borderRadius: 'var(--sap-border-radius-medium)',
            background: 'var(--auth-gray-50)'
          }}>
            <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)', marginBottom: 'var(--sap-space-sm)' }}>
              <Shield size={16} style={{ color: 'var(--auth-primary)' }} />
              <span style={{ fontWeight: 'var(--auth-font-semibold)' }}>Account Security</span>
            </div>
            <p style={{ margin: 0, fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-700)' }}>
              Consider implementing account lockout policies for users with multiple failed attempts.
            </p>
          </div>
          
          <div style={{ 
            padding: 'var(--sap-space-md)', 
            border: '1px solid var(--auth-gray-200)', 
            borderRadius: 'var(--sap-border-radius-medium)',
            background: 'var(--auth-gray-50)'
          }}>
            <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)', marginBottom: 'var(--sap-space-sm)' }}>
              <Globe size={16} style={{ color: 'var(--auth-primary)' }} />
              <span style={{ fontWeight: 'var(--auth-font-semibold)' }}>IP Monitoring</span>
            </div>
            <p style={{ margin: 0, fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-700)' }}>
              Monitor and potentially block IP addresses with suspicious activity patterns.
            </p>
          </div>
          
          <div style={{ 
            padding: 'var(--sap-space-md)', 
            border: '1px solid var(--auth-gray-200)', 
            borderRadius: 'var(--sap-border-radius-medium)',
            background: 'var(--auth-gray-50)'
          }}>
            <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)', marginBottom: 'var(--sap-space-sm)' }}>
              <AlertTriangle size={16} style={{ color: 'var(--auth-primary)' }} />
              <span style={{ fontWeight: 'var(--auth-font-semibold)' }}>Alert Thresholds</span>
            </div>
            <p style={{ margin: 0, fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-700)' }}>
              Set up automated alerts for unusual patterns of failed login attempts.
            </p>
          </div>
        </div>
      </SAPCard>

      {/* Quick Actions */}
      <SAPCard title="Security Actions" subtitle="Quick access to related security tools">
        <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))', gap: 'var(--sap-space-md)' }}>
          <SAPButton
            variant="secondary"
            onClick={() => router.visit('/admin/security/alerts')}
            icon={<AlertTriangle size={16} />}
          >
            Security Alerts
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
            onClick={() => router.visit('/admin/security/events')}
            icon={<Activity size={16} />}
          >
            All Security Events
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