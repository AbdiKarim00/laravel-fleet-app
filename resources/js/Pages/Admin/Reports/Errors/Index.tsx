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
  SAPAlert,
  SAPTabsNew as SAPTabs,
  SAPTabsContent,
  SAPTabsList,
  SAPTabsTrigger
} from '@/components/sap';
import { 
  AlertTriangle, 
  XCircle, 
  AlertCircle,
  RefreshCw,
  Download,
  TrendingUp,
  Clock,
  Database,
  Shield,
  Loader2,
  BarChart3,
  Monitor
} from 'lucide-react';

interface ErrorData {
  error_summary: {
    total_errors: number;
    recent_errors: number;
    security_events: number;
    error_rate: number;
    critical_errors: number;
  };
}

interface ErrorReportsProps extends PageProps {
  errorData: ErrorData;
  lastUpdated: string;
  error?: string;
}

export default function ErrorReports({ auth, errorData, lastUpdated, error }: ErrorReportsProps) {
  const [isRefreshing, setIsRefreshing] = useState(false);
  const [activeTab, setActiveTab] = useState('overview');

  const handleRefresh = () => {
    setIsRefreshing(true);
    router.reload({
      onFinish: () => setIsRefreshing(false),
    });
  };

  const getErrorSeverityVariant = (count: number) => {
    if (count === 0) return 'success';
    if (count < 5) return 'warning';
    if (count < 20) return 'error';
    return 'error';
  };

  const getErrorSeverityLabel = (count: number) => {
    if (count === 0) return 'Good';
    if (count < 5) return 'Low';
    if (count < 20) return 'Medium';
    return 'High';
  };

  return (
    <DashboardLayout
      title="Error Summary"
      subtitle="Overview of system errors and failure rates"
      breadcrumbs={[
        { label: 'Admin', href: '/admin' },
        { label: 'Reports', href: '/admin/reports' },
        { label: 'Error Summary' }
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
            reportType="Error Reports"
            exportEndpoint="/admin/reports/errors/export"
            availableSections={[
              {
                key: 'error_summary',
                label: 'Error Summary',
                description: 'Overview of system errors and failure rates'
              },
              {
                key: 'recent_errors',
                label: 'Recent Errors',
                description: 'Latest error occurrences and details'
              },
              {
                key: 'error_trends',
                label: 'Error Trends',
                description: 'Historical error patterns and analysis'
              },
              {
                key: 'error_categories',
                label: 'Error Categories',
                description: 'Error classification and distribution'
              }
            ]}
            availableFilters={[
              {
                key: 'severity',
                label: 'Severity Level',
                options: [
                  { value: 'low', label: 'Low' },
                  { value: 'medium', label: 'Medium' },
                  { value: 'high', label: 'High' },
                  { value: 'critical', label: 'Critical' }
                ]
              }
            ]}
          />
        </div>
      }
    >
      <Head title="Error Summary - Admin" />
      
      <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
        {error && (
          <SAPAlert
            variant="error"
            title="Error Loading Error Reports"
            icon={<AlertTriangle size={16} />}
          >
            {error}
          </SAPAlert>
        )}

        {errorData && (
          <>
            {/* Error Overview Metrics */}
            <div style={{ 
              display: 'grid', 
              gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))', 
              gap: 'var(--sap-space-md)' 
            }}>
              <SAPMetricTile
                title="Total Errors"
                value={errorData.error_summary.total_errors}
                icon={<AlertTriangle size={16} />}
                variant={getErrorSeverityVariant(errorData.error_summary.total_errors)}
                change={{
                  value: getErrorSeverityLabel(errorData.error_summary.total_errors),
                  trend: errorData.error_summary.total_errors === 0 ? 'up' : 'down'
                }}
              />
              <SAPMetricTile
                title="Recent Errors"
                value={errorData.error_summary.recent_errors}
                icon={<Clock size={16} />}
                variant={getErrorSeverityVariant(errorData.error_summary.recent_errors)}
                change={{
                  value: '7 days',
                  trend: 'neutral'
                }}
              />
              <SAPMetricTile
                title="Critical Errors"
                value={errorData.error_summary.critical_errors}
                icon={<XCircle size={16} />}
                variant={getErrorSeverityVariant(errorData.error_summary.critical_errors)}
                change={{
                  value: getErrorSeverityLabel(errorData.error_summary.critical_errors),
                  trend: errorData.error_summary.critical_errors === 0 ? 'up' : 'down'
                }}
              />
              <SAPMetricTile
                title="Security Events"
                value={errorData.error_summary.security_events}
                icon={<Shield size={16} />}
                variant={getErrorSeverityVariant(errorData.error_summary.security_events)}
                change={{
                  value: `${errorData.error_summary.error_rate}%`,
                  trend: errorData.error_summary.error_rate < 5 ? 'up' : 'down'
                }}
              />
            </div>

            {/* Detailed Error Analysis */}
            <SAPTabs value={activeTab} onValueChange={setActiveTab}>
              <SAPTabsList>
                <SAPTabsTrigger value="overview" icon={<Monitor size={16} />}>
                  Overview
                </SAPTabsTrigger>
                <SAPTabsTrigger value="critical" icon={<XCircle size={16} />}>
                  Critical Errors
                </SAPTabsTrigger>
                <SAPTabsTrigger value="security" icon={<Shield size={16} />}>
                  Security Events
                </SAPTabsTrigger>
                <SAPTabsTrigger value="trends" icon={<BarChart3 size={16} />}>
                  Error Trends
                </SAPTabsTrigger>
              </SAPTabsList>

              <SAPTabsContent value="overview">
                <SAPCard 
                  title="Error Overview"
                  subtitle="Comprehensive system error analysis and monitoring"
                  icon={<AlertTriangle size={20} />}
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
                        Error Distribution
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
                          <span style={{ color: 'var(--auth-gray-600)' }}>Application Errors</span>
                          <SAPBadge variant={getErrorSeverityVariant(errorData.error_summary.total_errors - errorData.error_summary.critical_errors)}>
                            {errorData.error_summary.total_errors - errorData.error_summary.critical_errors}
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
                          <span style={{ color: 'var(--auth-gray-600)' }}>Database Errors</span>
                          <SAPBadge variant="neutral">0</SAPBadge>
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
                          <span style={{ color: 'var(--auth-gray-600)' }}>Network Errors</span>
                          <SAPBadge variant="neutral">0</SAPBadge>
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
                        System Health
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
                          <span style={{ color: 'var(--auth-gray-600)' }}>Error Rate</span>
                          <SAPBadge variant={getErrorSeverityVariant(errorData.error_summary.error_rate)}>
                            {errorData.error_summary.error_rate}%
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
                          <span style={{ color: 'var(--auth-gray-600)' }}>System Status</span>
                          <SAPBadge variant={errorData.error_summary.total_errors === 0 ? 'success' : 'warning'}>
                            {errorData.error_summary.total_errors === 0 ? 'Healthy' : 'Monitoring'}
                          </SAPBadge>
                        </div>
                      </div>
                    </div>
                  </div>
                </SAPCard>
              </SAPTabsContent>

              <SAPTabsContent value="critical">
                <SAPCard 
                  title="Critical Errors"
                  subtitle="High-priority errors requiring immediate attention"
                  icon={<XCircle size={20} />}
                >
                  {errorData.error_summary.critical_errors === 0 ? (
                    <div style={{ 
                      textAlign: 'center', 
                      padding: 'var(--sap-space-xl) var(--sap-space-lg)' 
                    }}>
                      <XCircle 
                        size={48} 
                        style={{ 
                          color: 'var(--sap-success-color)', 
                          margin: '0 auto var(--sap-space-md) auto' 
                        }} 
                      />
                      <p style={{ 
                        fontSize: 'var(--sap-font-body)', 
                        color: 'var(--auth-gray-600)' 
                      }}>
                        No critical errors detected
                      </p>
                    </div>
                  ) : (
                    <div style={{ 
                      display: 'grid', 
                      gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))', 
                      gap: 'var(--sap-space-md)' 
                    }}>
                      <SAPMetricTile
                        title="Critical Errors"
                        value={errorData.error_summary.critical_errors}
                        icon={<XCircle size={16} />}
                        variant="error"
                      />
                    </div>
                  )}
                </SAPCard>
              </SAPTabsContent>

              <SAPTabsContent value="security">
                <SAPCard 
                  title="Security Events"
                  subtitle="Security-related errors and events monitoring"
                  icon={<Shield size={20} />}
                >
                  <div style={{ 
                    display: 'grid', 
                    gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))', 
                    gap: 'var(--sap-space-md)' 
                  }}>
                    <SAPMetricTile
                      title="Security Events"
                      value={errorData.error_summary.security_events}
                      icon={<Shield size={16} />}
                      variant={getErrorSeverityVariant(errorData.error_summary.security_events)}
                    />
                    <SAPMetricTile
                      title="Failed Logins"
                      value="0"
                      icon={<AlertCircle size={16} />}
                      variant="success"
                    />
                    <SAPMetricTile
                      title="Access Violations"
                      value="0"
                      icon={<XCircle size={16} />}
                      variant="success"
                    />
                  </div>
                </SAPCard>
              </SAPTabsContent>

              <SAPTabsContent value="trends">
                <SAPCard 
                  title="Error Trends"
                  subtitle="Historical error patterns and trend analysis"
                  icon={<BarChart3 size={20} />}
                >
                  <div style={{ 
                    display: 'grid', 
                    gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))', 
                    gap: 'var(--sap-space-md)' 
                  }}>
                    <SAPMetricTile
                      title="Error Rate Trend"
                      value={`${errorData.error_summary.error_rate}%`}
                      icon={<TrendingUp size={16} />}
                      variant={errorData.error_summary.error_rate < 5 ? 'success' : 'warning'}
                      change={{
                        value: errorData.error_summary.error_rate < 5 ? 'Improving' : 'Needs Attention',
                        trend: errorData.error_summary.error_rate < 5 ? 'up' : 'down'
                      }}
                    />
                    <SAPMetricTile
                      title="Weekly Trend"
                      value={errorData.error_summary.recent_errors}
                      icon={<Clock size={16} />}
                      variant={getErrorSeverityVariant(errorData.error_summary.recent_errors)}
                      change={{
                        value: '7 days',
                        trend: 'neutral'
                      }}
                    />
                  </div>
                </SAPCard>
              </SAPTabsContent>
            </SAPTabs>
          </>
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