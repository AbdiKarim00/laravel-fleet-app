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
  Search,
  RefreshCw,
  Loader2,
  Globe,
  User,
  Clock,
  TrendingUp,
  Zap
} from 'lucide-react';

interface SuspiciousPattern {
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
  details?: any;
  severity: string;
  severity_label: string;
  created_at: string;
}

interface SuspiciousPatternsProps extends PageProps {
  patterns: {
    data: SuspiciousPattern[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number;
    to: number;
  };
}

export default function SuspiciousPatterns({ 
  auth, 
  patterns
}: SuspiciousPatternsProps) {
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
      case 'medium':
        return 'info';
      case 'low':
        return 'neutral';
      default:
        return 'neutral';
    }
  };

  const patternColumns = [
    {
      key: 'severity',
      label: 'Risk Level',
      render: (value: any, item: SuspiciousPattern) => (
        <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-xs)' }}>
          <Eye size={16} />
          <SAPBadge variant={getSeverityVariant(item.severity)}>
            {item.severity_label}
          </SAPBadge>
        </div>
      )
    },
    {
      key: 'pattern_type',
      label: 'Pattern Type',
      render: (value: any, item: SuspiciousPattern) => (
        <div>
          <div style={{ fontWeight: 'var(--auth-font-semibold)' }}>
            Suspicious Activity
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            {item.details?.activity || 'Anomalous behavior detected'}
          </div>
        </div>
      )
    },
    {
      key: 'source',
      label: 'Source',
      render: (value: any, item: SuspiciousPattern) => (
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
            <div>
              <div style={{ fontWeight: 'var(--auth-font-medium)' }}>
                External Source
              </div>
              <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)', fontFamily: 'monospace' }}>
                {item.ip_address || 'Unknown IP'}
              </div>
            </div>
          )}
        </div>
      )
    },
    {
      key: 'details',
      label: 'Description',
      render: (value: any, item: SuspiciousPattern) => (
        <div style={{ maxWidth: '300px' }}>
          {item.details?.description || item.details?.activity || 'Suspicious activity pattern detected'}
        </div>
      )
    },
    {
      key: 'created_at',
      label: 'Detected',
      render: (value: any, item: SuspiciousPattern) => (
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
      render: (value: any, item: SuspiciousPattern) => (
        <div style={{ display: 'flex', gap: 'var(--sap-space-xs)' }}>
          <SAPButton
            variant="secondary"
            size="small"
            onClick={() => router.visit(`/admin/security/events/${item.id}`)}
            icon={<Eye size={14} />}
          >
            Investigate
          </SAPButton>
          <SAPButton
            variant="secondary"
            size="small"
            onClick={() => router.visit(`/admin/security/events?ip_address=${item.ip_address}`)}
            icon={<Search size={14} />}
          >
            Related
          </SAPButton>
        </div>
      )
    }
  ];

  const highRiskPatterns = patterns.data.filter(pattern => pattern.severity === 'high' || pattern.severity === 'critical');

  return (
    <DashboardLayout
      title="Suspicious Patterns"
      subtitle="Analyze and investigate suspicious activity patterns"
      breadcrumbs={[
        { label: 'Security', href: '/admin/security/dashboard' },
        { label: 'Suspicious Patterns' }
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
      <Head title="Suspicious Patterns - Security - Admin" />
      
      {/* High Risk Alert */}
      {highRiskPatterns.length > 0 && (
        <div style={{ marginBottom: 'var(--sap-space-lg)' }}>
          <SAPAlert variant="warning" icon={<AlertTriangle size={20} />}>
            <strong>High Risk Activity:</strong> {highRiskPatterns.length} high-risk suspicious {highRiskPatterns.length === 1 ? 'pattern' : 'patterns'} detected. Immediate investigation recommended.
          </SAPAlert>
        </div>
      )}

      {/* Pattern Analysis Overview */}
      <SAPCard title="Pattern Analysis" subtitle="Overview of suspicious activity detection">
        <div className="sap-metrics-grid">
          <SAPMetricTile
            title="Total Patterns"
            value={patterns.total}
            icon={<Eye size={16} />}
            variant="info"
            subtitle="Suspicious patterns detected"
          />
          
          <SAPMetricTile
            title="High Risk"
            value={highRiskPatterns.length}
            icon={<AlertTriangle size={16} />}
            variant={highRiskPatterns.length > 0 ? 'error' : 'success'}
            subtitle="Require immediate attention"
          />
          
          <SAPMetricTile
            title="Active Monitoring"
            value="24/7"
            icon={<Activity size={16} />}
            variant="primary"
            subtitle="Continuous surveillance"
          />
          
          <SAPMetricTile
            title="Detection Rate"
            value="Real-time"
            icon={<Zap size={16} />}
            variant="success"
            subtitle="Instant pattern recognition"
          />
        </div>
      </SAPCard>

      {/* Suspicious Patterns Table */}
      <SAPCard 
        title="Detected Patterns" 
        subtitle={`Showing ${patterns.from || 0}-${patterns.to || 0} of ${patterns.total} suspicious patterns`}
      >
        <SAPTable
          columns={patternColumns}
          data={patterns.data}
          emptyMessage="No suspicious patterns detected"
          emptyIcon={<Eye size={48} style={{ opacity: 0.5 }} />}
          pagination={patterns.total > patterns.per_page ? {
            currentPage: patterns.current_page,
            lastPage: patterns.last_page,
            perPage: patterns.per_page,
            total: patterns.total,
            onPageChange: (page) => {
              router.get('/admin/security/suspicious-patterns', { page }, {
                preserveState: true,
                preserveScroll: true,
              });
            }
          } : undefined}
        />
      </SAPCard>

      {/* Pattern Types */}
      <SAPCard title="Common Pattern Types" subtitle="Types of suspicious activities we monitor">
        <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(300px, 1fr))', gap: 'var(--sap-space-md)' }}>
          <div style={{ 
            padding: 'var(--sap-space-md)', 
            border: '1px solid var(--auth-gray-200)', 
            borderRadius: 'var(--sap-border-radius-medium)',
            background: 'var(--auth-gray-50)'
          }}>
            <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)', marginBottom: 'var(--sap-space-sm)' }}>
              <TrendingUp size={16} style={{ color: 'var(--sap-warning)' }} />
              <span style={{ fontWeight: 'var(--auth-font-semibold)' }}>Rapid Requests</span>
            </div>
            <p style={{ margin: 0, fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-700)' }}>
              Multiple requests in short time periods that may indicate automated attacks or scraping attempts.
            </p>
          </div>
          
          <div style={{ 
            padding: 'var(--sap-space-md)', 
            border: '1px solid var(--auth-gray-200)', 
            borderRadius: 'var(--sap-border-radius-medium)',
            background: 'var(--auth-gray-50)'
          }}>
            <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)', marginBottom: 'var(--sap-space-sm)' }}>
              <Globe size={16} style={{ color: 'var(--sap-error)' }} />
              <span style={{ fontWeight: 'var(--auth-font-semibold)' }}>Unusual Locations</span>
            </div>
            <p style={{ margin: 0, fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-700)' }}>
              Access attempts from geographic locations that are unusual for the user or organization.
            </p>
          </div>
          
          <div style={{ 
            padding: 'var(--sap-space-md)', 
            border: '1px solid var(--auth-gray-200)', 
            borderRadius: 'var(--sap-border-radius-medium)',
            background: 'var(--auth-gray-50)'
          }}>
            <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)', marginBottom: 'var(--sap-space-sm)' }}>
              <Clock size={16} style={{ color: 'var(--sap-info)' }} />
              <span style={{ fontWeight: 'var(--auth-font-semibold)' }}>Off-Hours Activity</span>
            </div>
            <p style={{ margin: 0, fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-700)' }}>
              System access during unusual hours that don't match normal business patterns.
            </p>
          </div>
          
          <div style={{ 
            padding: 'var(--sap-space-md)', 
            border: '1px solid var(--auth-gray-200)', 
            borderRadius: 'var(--sap-border-radius-medium)',
            background: 'var(--auth-gray-50)'
          }}>
            <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)', marginBottom: 'var(--sap-space-sm)' }}>
              <User size={16} style={{ color: 'var(--sap-warning)' }} />
              <span style={{ fontWeight: 'var(--auth-font-semibold)' }}>Privilege Escalation</span>
            </div>
            <p style={{ margin: 0, fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-700)' }}>
              Attempts to access resources or perform actions beyond normal user permissions.
            </p>
          </div>
        </div>
      </SAPCard>

      {/* Investigation Tools */}
      <SAPCard title="Investigation Tools" subtitle="Tools for analyzing suspicious patterns">
        <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))', gap: 'var(--sap-space-md)' }}>
          <SAPButton
            variant="secondary"
            onClick={() => router.visit('/admin/security/events')}
            icon={<Activity size={16} />}
          >
            All Security Events
          </SAPButton>
          
          <SAPButton
            variant="secondary"
            onClick={() => router.visit('/admin/security/failed-logins')}
            icon={<Shield size={16} />}
          >
            Failed Login Analysis
          </SAPButton>
          
          <SAPButton
            variant="secondary"
            onClick={() => router.visit('/admin/security/alerts')}
            icon={<AlertTriangle size={16} />}
          >
            Security Alerts
          </SAPButton>
          
          <SAPButton
            variant="secondary"
            onClick={() => router.visit('/admin/security/audit')}
            icon={<Search size={16} />}
          >
            Audit Logs
          </SAPButton>
        </div>
      </SAPCard>
    </DashboardLayout>
  );
}