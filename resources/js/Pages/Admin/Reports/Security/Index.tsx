import React, { useState } from 'react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { Head, router } from '@inertiajs/react';
import { PageProps } from '@/types';
import ExportButton from '@/components/common/ExportButton';
import {
  SAPCard,
  SAPMetricTile,
  SAPButton,
  SAPBadge,
  SAPAlert
} from '@/components/sap';
import { 
  Shield, 
  AlertTriangle, 
  Lock,
  RefreshCw,
  Download,
  Eye,
  UserX,
  Activity,
  CheckCircle,
  Loader2,
  BarChart3,
  Monitor,
  Users
} from 'lucide-react';

interface SecurityData {
  security_events: {
    total_events: number;
    events_by_type: Record<string, number>;
    events_by_severity: Record<string, number>;
    recent_events: Array<{
      event_type: string;
      severity: string;
      ip_address: string;
      user_id: number;
      created_at: string;
      resolved: boolean;
      time_ago: string;
    }>;
    security_score: number;
    unresolved_events: number;
  };
  failed_logins: {
    failed_logins_today: number;
    failed_logins_week: number;
    failed_logins_month: number;
    failed_logins_by_ip: Array<{
      ip_address: string;
      attempts: number;
      risk_level: string;
    }>;
    recent_failed_logins: Array<{
      ip_address: string;
      user_agent: string;
      created_at: string;
      time_ago: string;
    }>;
    blocked_ips: number;
  };
  access_patterns: {
    logins_by_hour: Array<{
      hour: string;
      logins: number;
    }>;
    access_by_role: Record<string, number>;
    access_by_location: Array<{
      ip_address: string;
      access_count: number;
      location: string;
    }>;
    avg_session_duration: number;
    peak_access_hour: string;
    unique_ips_week: number;
  };
  suspicious_activity: {
    suspicious_events: Array<{
      event_type: string;
      severity: string;
      ip_address: string;
      created_at: string;
      resolved: boolean;
      time_ago: string;
    }>;
    risk_score: number;
    risk_level: string;
    total_suspicious_events: number;
    unresolved_suspicious: number;
  };
  security_trends: Array<{
    date: string;
    total_events: number;
    failed_logins: number;
    suspicious_activity: number;
    security_score: number;
  }>;
  compliance_status: {
    compliance_score: number;
    security_checks: Record<string, boolean>;
    passed_checks: number;
    total_checks: number;
    recommendations: string[];
  };
}

interface SecurityReportsProps extends PageProps {
  securityData: SecurityData;
  lastUpdated: string;
  error?: string;
}

export default function SecurityReports({ auth, securityData, lastUpdated, error }: SecurityReportsProps) {
  const [isRefreshing, setIsRefreshing] = useState(false);

  const handleRefresh = () => {
    setIsRefreshing(true);
    router.reload({
      onFinish: () => setIsRefreshing(false),
    });
  };

  return (
    <DashboardLayout
      title="Security Overview"
      subtitle="Monitor security events and compliance status"
      breadcrumbs={[
        { label: 'Admin', href: '/admin' },
        { label: 'Reports', href: '/admin/reports' },
        { label: 'Security Overview' }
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
          <ExportButton
            reportType="Security Reports"
            exportEndpoint="/admin/reports/security/export"
            availableSections={[
              {
                key: 'security_events',
                label: 'Security Events',
                description: 'Security incidents and event monitoring'
              },
              {
                key: 'failed_logins',
                label: 'Failed Logins',
                description: 'Failed login attempts and IP blocking'
              },
              {
                key: 'access_patterns',
                label: 'Access Patterns',
                description: 'User access patterns and behavior analysis'
              },
              {
                key: 'suspicious_activity',
                label: 'Suspicious Activity',
                description: 'Detected suspicious behavior and threats'
              },
              {
                key: 'compliance_status',
                label: 'Compliance Status',
                description: 'Security compliance checks and recommendations'
              }
            ]}
          />
        </div>
      }
    >
      <Head title="Security Overview - Admin" />
      
      <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
        {error && (
          <SAPAlert
            variant="error"
            title="Error Loading Security Reports"
            icon={<Shield size={16} />}
          >
            {error}
          </SAPAlert>
        )}

        {securityData && (
          <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
            {/* Security Overview Metrics */}
            <div style={{ 
              display: 'grid', 
              gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))', 
              gap: 'var(--sap-space-md)' 
            }}>
              <SAPMetricTile
                title="Security Score"
                value={securityData.security_events.security_score}
                icon={<Shield size={16} />}
                variant={
                  securityData.security_events.security_score > 80 ? 'success' :
                  securityData.security_events.security_score > 60 ? 'warning' : 'error'
                }
                change={{
                  value: securityData.security_events.security_score > 80 ? 'Excellent' : 
                         securityData.security_events.security_score > 60 ? 'Good' : 'Needs Attention',
                  trend: securityData.security_events.security_score > 80 ? 'up' : 'down'
                }}
              />
              <SAPMetricTile
                title="Total Events"
                value={securityData.security_events.total_events}
                icon={<Activity size={16} />}
                variant="primary"
                change={{
                  value: '30 days',
                  trend: 'neutral'
                }}
              />
              <SAPMetricTile
                title="Failed Logins"
                value={securityData.failed_logins.failed_logins_today}
                icon={<UserX size={16} />}
                variant={securityData.failed_logins.failed_logins_today === 0 ? 'success' : 'warning'}
                change={{
                  value: 'Today',
                  trend: securityData.failed_logins.failed_logins_today === 0 ? 'up' : 'down'
                }}
              />
              <SAPMetricTile
                title="Compliance Score"
                value={`${securityData.compliance_status.compliance_score}%`}
                icon={<CheckCircle size={16} />}
                variant={
                  securityData.compliance_status.compliance_score > 80 ? 'success' :
                  securityData.compliance_status.compliance_score > 60 ? 'warning' : 'error'
                }
                change={{
                  value: `${securityData.compliance_status.passed_checks}/${securityData.compliance_status.total_checks} checks`,
                  trend: securityData.compliance_status.compliance_score > 80 ? 'up' : 'down'
                }}
              />
            </div>

            {/* Security Details */}
            <SAPCard 
              title="Security Analysis"
              subtitle="Detailed security monitoring and threat analysis"
              icon={<Shield size={20} />}
            >
              <div style={{ 
                display: 'grid', 
                gridTemplateColumns: 'repeat(auto-fit, minmax(300px, 1fr))', 
                gap: 'var(--sap-space-lg)' 
              }}>
                <div>
                  <h4 style={{ 
                    fontSize: 'var(--sap-font-header-6)', 
                    fontWeight: '600',
                    color: 'var(--auth-gray-900)',
                    marginBottom: 'var(--sap-space-md)'
                  }}>
                    Failed Login Statistics
                  </h4>
                  <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}>
                    <div style={{ 
                      display: 'flex', 
                      justifyContent: 'space-between', 
                      alignItems: 'center',
                      padding: 'var(--sap-space-sm)',
                      backgroundColor: '#ffffff',
                      borderRadius: 'var(--sap-border-radius)',
                      border: '1px solid var(--sap-border-color)',
                      boxShadow: '0 1px 3px rgba(0, 0, 0, 0.1)'
                    }}>
                      <span style={{ color: 'var(--auth-gray-600)' }}>Today</span>
                      <SAPBadge variant={securityData.failed_logins.failed_logins_today > 5 ? 'error' : 'success'}>
                        {securityData.failed_logins.failed_logins_today}
                      </SAPBadge>
                    </div>
                    <div style={{ 
                      display: 'flex', 
                      justifyContent: 'space-between', 
                      alignItems: 'center',
                      padding: 'var(--sap-space-sm)',
                      backgroundColor: '#ffffff',
                      borderRadius: 'var(--sap-border-radius)',
                      border: '1px solid var(--sap-border-color)',
                      boxShadow: '0 1px 3px rgba(0, 0, 0, 0.1)'
                    }}>
                      <span style={{ color: 'var(--auth-gray-600)' }}>This Week</span>
                      <SAPBadge variant={securityData.failed_logins.failed_logins_week > 20 ? 'error' : 'success'}>
                        {securityData.failed_logins.failed_logins_week}
                      </SAPBadge>
                    </div>
                    <div style={{ 
                      display: 'flex', 
                      justifyContent: 'space-between', 
                      alignItems: 'center',
                      padding: 'var(--sap-space-sm)',
                      backgroundColor: '#ffffff',
                      borderRadius: 'var(--sap-border-radius)',
                      border: '1px solid var(--sap-border-color)',
                      boxShadow: '0 1px 3px rgba(0, 0, 0, 0.1)'
                    }}>
                      <span style={{ color: 'var(--auth-gray-600)' }}>Blocked IPs</span>
                      <SAPBadge variant={securityData.failed_logins.blocked_ips > 0 ? 'error' : 'success'}>
                        {securityData.failed_logins.blocked_ips}
                      </SAPBadge>
                    </div>
                  </div>
                </div>

                <div>
                  <h4 style={{ 
                    fontSize: 'var(--sap-font-header-6)', 
                    fontWeight: '600',
                    color: 'var(--auth-gray-900)',
                    marginBottom: 'var(--sap-space-md)'
                  }}>
                    Compliance Status
                  </h4>
                  <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}>
                    <div style={{ 
                      display: 'flex', 
                      justifyContent: 'space-between', 
                      alignItems: 'center',
                      padding: 'var(--sap-space-sm)',
                      backgroundColor: '#ffffff',
                      borderRadius: 'var(--sap-border-radius)',
                      border: '1px solid var(--sap-border-color)',
                      boxShadow: '0 1px 3px rgba(0, 0, 0, 0.1)'
                    }}>
                      <span style={{ color: 'var(--auth-gray-600)' }}>Compliance Score</span>
                      <SAPBadge variant={
                        securityData.compliance_status.compliance_score > 80 ? 'success' :
                        securityData.compliance_status.compliance_score > 60 ? 'warning' : 'error'
                      }>
                        {securityData.compliance_status.compliance_score}%
                      </SAPBadge>
                    </div>
                    <div style={{ 
                      display: 'flex', 
                      justifyContent: 'space-between', 
                      alignItems: 'center',
                      padding: 'var(--sap-space-sm)',
                      backgroundColor: '#ffffff',
                      borderRadius: 'var(--sap-border-radius)',
                      border: '1px solid var(--sap-border-color)',
                      boxShadow: '0 1px 3px rgba(0, 0, 0, 0.1)'
                    }}>
                      <span style={{ color: 'var(--auth-gray-600)' }}>Security Checks</span>
                      <SAPBadge variant="info">
                        {securityData.compliance_status.passed_checks}/{securityData.compliance_status.total_checks}
                      </SAPBadge>
                    </div>
                    <div style={{ 
                      display: 'flex', 
                      justifyContent: 'space-between', 
                      alignItems: 'center',
                      padding: 'var(--sap-space-sm)',
                      backgroundColor: '#ffffff',
                      borderRadius: 'var(--sap-border-radius)',
                      border: '1px solid var(--sap-border-color)',
                      boxShadow: '0 1px 3px rgba(0, 0, 0, 0.1)'
                    }}>
                      <span style={{ color: 'var(--auth-gray-600)' }}>Risk Level</span>
                      <SAPBadge variant={
                        securityData.suspicious_activity.risk_level === 'critical' ? 'error' :
                        securityData.suspicious_activity.risk_level === 'high' ? 'warning' : 'success'
                      }>
                        {securityData.suspicious_activity.risk_level}
                      </SAPBadge>
                    </div>
                  </div>
                </div>
              </div>
            </SAPCard>
          </div>
        )}

        {!securityData && !error && (
          <SAPCard 
            title="Security Reports"
            subtitle="Security data not available"
            icon={<Shield size={20} />}
          >
            <div style={{ 
              textAlign: 'center', 
              padding: 'var(--sap-space-xl)',
              color: 'var(--auth-gray-600)'
            }}>
              <Shield size={48} style={{ margin: '0 auto var(--sap-space-md)', opacity: 0.5 }} />
              <p>Security reports are currently unavailable</p>
            </div>
          </SAPCard>
        )}

        <div style={{ 
          fontSize: 'var(--sap-font-caption)', 
          color: 'var(--auth-gray-600)', 
          textAlign: 'center',
          marginTop: 'var(--sap-space-lg)'
        }}>
          Last updated: {new Date(lastUpdated).toLocaleString()}
        </div>
      </div>
    </DashboardLayout>
  );
}