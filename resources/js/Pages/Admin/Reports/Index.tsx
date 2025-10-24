import React, { useState } from 'react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { Head, router } from '@inertiajs/react';
import { PageProps } from '@/types';
import {
  SAPCard,
  SAPMetricTile,
  SAPButton,
  SAPBadge,
  SAPAlert,
  SAPTabsNew as SAPTabs,
  SAPTabsContent,
  SAPTabsList,
  SAPTabsTrigger,
} from '@/components/sap';
import {
  FileText,
  BarChart3,
  AlertTriangle,
  Activity,
  Shield,
  RefreshCw,
  ArrowRight,
  Clock,
  Loader2,
  TrendingUp,
  Monitor,
  Users,
} from 'lucide-react';

interface ReportsSummary {
  usage_analytics: {
    status: string;
    last_generated: string;
  };
  error_reports: {
    status: string;
    last_generated: string;
  };
  performance_reports: {
    status: string;
    last_generated: string;
  };
  security_reports: {
    status: string;
    last_generated: string;
  };
}

interface ReportsIndexProps extends PageProps {
  reportsSummary: ReportsSummary;
  lastUpdated: string;
  error?: string;
}

export default function ReportsIndex({
  auth,
  reportsSummary,
  lastUpdated,
  error,
}: ReportsIndexProps) {
  const [isRefreshing, setIsRefreshing] = useState(false);
  const [activeTab, setActiveTab] = useState('overview');

  const handleRefresh = () => {
    setIsRefreshing(true);
    router.reload({
      onFinish: () => setIsRefreshing(false),
    });
  };

  const formatTimeAgo = (dateString: string) => {
    try {
      const date = new Date(dateString);
      const now = new Date();
      const diffInMinutes = Math.floor((now.getTime() - date.getTime()) / (1000 * 60));

      if (diffInMinutes < 60) {
        return `${diffInMinutes}m ago`;
      } else if (diffInMinutes < 1440) {
        return `${Math.floor(diffInMinutes / 60)}h ago`;
      } else {
        return `${Math.floor(diffInMinutes / 1440)}d ago`;
      }
    } catch {
      return 'Unknown';
    }
  };

  const reports = [
    {
      title: 'Usage Analytics',
      description: 'Monitor system usage patterns and user activity',
      icon: BarChart3,
      href: '/admin/reports/usage',
      status: reportsSummary?.usage_analytics?.status || 'Available',
      lastGenerated: reportsSummary?.usage_analytics?.last_generated,
      category: 'analytics',
    },
    {
      title: 'Error Summary',
      description: 'Overview of system errors and failure rates',
      icon: AlertTriangle,
      href: '/admin/reports/errors',
      status: reportsSummary?.error_reports?.status || 'Available',
      lastGenerated: reportsSummary?.error_reports?.last_generated,
      category: 'monitoring',
    },
    {
      title: 'Response Times',
      description: 'Current response times and 24-hour averages',
      icon: Clock,
      href: '/admin/reports/performance',
      status: 'Available',
      lastGenerated: new Date().toISOString(),
      category: 'performance',
    },
    {
      title: 'Performance Reports',
      description: 'Monitor system performance metrics and optimization',
      icon: Activity,
      href: '/admin/reports/performance',
      status: reportsSummary?.performance_reports?.status || 'Available',
      lastGenerated: reportsSummary?.performance_reports?.last_generated,
      category: 'performance',
    },
    {
      title: 'Security Reports',
      description: 'Monitor security events and compliance status',
      icon: Shield,
      href: '/admin/reports/security',
      status: reportsSummary?.security_reports?.status || 'Available',
      lastGenerated: reportsSummary?.security_reports?.last_generated,
      category: 'security',
    },
  ];

  const getReportsByCategory = (category: string) => {
    return reports.filter(report => report.category === category);
  };

  return (
    <DashboardLayout
      title='System Reports'
      subtitle='Comprehensive system analysis and monitoring reports'
      breadcrumbs={[{ label: 'Admin', href: '/admin' }, { label: 'Reports' }]}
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
      <Head title='System Reports - Admin' />

      <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
        {error && (
          <SAPAlert
            variant='error'
            title='Error Loading Reports'
            icon={<AlertTriangle size={16} />}
          >
            {error}
          </SAPAlert>
        )}

        {/* System Overview Metrics */}
        <div
          style={{
            display: 'grid',
            gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))',
            gap: 'var(--sap-space-md)',
          }}
        >
          <SAPMetricTile
            title='Available Reports'
            value={reports.length}
            icon={<FileText size={16} />}
            variant='primary'
          />
          <SAPMetricTile
            title='Active Reports'
            value={reports.filter(r => r.status === 'Available').length}
            icon={<Activity size={16} />}
            variant='success'
          />
          <SAPMetricTile
            title='System Coverage'
            value='100%'
            icon={<BarChart3 size={16} />}
            variant='info'
          />
          <SAPMetricTile
            title='Data Updates'
            value='Real-time'
            icon={<RefreshCw size={16} />}
            variant='accent'
          />
        </div>

        {/* Reports by Category */}
        <SAPTabs value={activeTab} onValueChange={setActiveTab}>
          <SAPTabsList>
            <SAPTabsTrigger value='overview' icon={<Monitor size={16} />}>
              Overview
            </SAPTabsTrigger>
            <SAPTabsTrigger value='analytics' icon={<BarChart3 size={16} />}>
              Analytics
            </SAPTabsTrigger>
            <SAPTabsTrigger value='performance' icon={<Activity size={16} />}>
              Performance
            </SAPTabsTrigger>
            <SAPTabsTrigger value='monitoring' icon={<AlertTriangle size={16} />}>
              Monitoring
            </SAPTabsTrigger>
            <SAPTabsTrigger value='security' icon={<Shield size={16} />}>
              Security
            </SAPTabsTrigger>
          </SAPTabsList>

          <SAPTabsContent value='overview'>
            <SAPCard
              title='All System Reports'
              subtitle='Complete overview of available system analysis and monitoring reports'
              icon={<Monitor size={20} />}
            >
              <div
                style={{
                  display: 'grid',
                  gridTemplateColumns: 'repeat(auto-fit, minmax(320px, 1fr))',
                  gap: 'var(--sap-space-lg)',
                }}
              >
                {reports.map(report => {
                  const Icon = report.icon;
                  return (
                    <div
                      key={report.title}
                      onClick={() => router.visit(report.href)}
                      style={{
                        padding: 'var(--sap-space-lg)',
                        border: '1px solid var(--sap-border-color)',
                        borderRadius: 'var(--sap-border-radius)',
                        cursor: 'pointer',
                        transition: 'all 0.2s ease',
                        backgroundColor: '#ffffff',
                        boxShadow: '0 1px 3px rgba(0, 0, 0, 0.1)',
                      }}
                      onMouseEnter={e => {
                        e.currentTarget.style.borderColor = 'var(--sap-primary-color)';
                        e.currentTarget.style.transform = 'translateY(-2px)';
                        e.currentTarget.style.boxShadow = '0 4px 12px rgba(0, 0, 0, 0.1)';
                      }}
                      onMouseLeave={e => {
                        e.currentTarget.style.borderColor = 'var(--sap-border-color)';
                        e.currentTarget.style.transform = 'translateY(0)';
                        e.currentTarget.style.boxShadow = 'none';
                      }}
                    >
                      <div
                        style={{
                          display: 'flex',
                          alignItems: 'flex-start',
                          justifyContent: 'space-between',
                          marginBottom: 'var(--sap-space-md)',
                        }}
                      >
                        <div
                          style={{
                            width: '48px',
                            height: '48px',
                            borderRadius: 'var(--sap-border-radius)',
                            display: 'flex',
                            alignItems: 'center',
                            justifyContent: 'center',
                            backgroundColor: 'var(--sap-primary-background)',
                          }}
                        >
                          <Icon size={24} style={{ color: 'var(--sap-primary-color)' }} />
                        </div>
                        <ArrowRight size={20} style={{ color: 'var(--auth-gray-500)' }} />
                      </div>

                      <h3
                        style={{
                          fontSize: 'var(--sap-font-header-5)',
                          fontWeight: '600',
                          color: 'var(--auth-gray-900)',
                          marginBottom: 'var(--sap-space-sm)',
                          margin: '0 0 var(--sap-space-sm) 0',
                        }}
                      >
                        {report.title}
                      </h3>

                      <p
                        style={{
                          fontSize: 'var(--sap-font-body)',
                          color: 'var(--auth-gray-600)',
                          marginBottom: 'var(--sap-space-md)',
                          lineHeight: '1.5',
                          margin: '0 0 var(--sap-space-md) 0',
                        }}
                      >
                        {report.description}
                      </p>

                      <div
                        style={{
                          display: 'flex',
                          alignItems: 'center',
                          justifyContent: 'space-between',
                        }}
                      >
                        <SAPBadge variant={report.status === 'Available' ? 'success' : 'warning'}>
                          {report.status}
                        </SAPBadge>
                        {report.lastGenerated && (
                          <div
                            style={{
                              display: 'flex',
                              alignItems: 'center',
                              fontSize: 'var(--sap-font-caption)',
                              color: 'var(--auth-gray-600)',
                            }}
                          >
                            <Clock size={12} style={{ marginRight: 'var(--sap-space-xs)' }} />
                            {formatTimeAgo(report.lastGenerated)}
                          </div>
                        )}
                      </div>
                    </div>
                  );
                })}
              </div>
            </SAPCard>
          </SAPTabsContent>

          <SAPTabsContent value='analytics'>
            <SAPCard
              title='Usage Analytics'
              subtitle='Monitor system usage patterns and user activity'
              icon={<BarChart3 size={20} />}
            >
              <div
                style={{
                  display: 'grid',
                  gridTemplateColumns: 'repeat(auto-fit, minmax(320px, 1fr))',
                  gap: 'var(--sap-space-lg)',
                }}
              >
                {getReportsByCategory('analytics').map(report => {
                  const Icon = report.icon;
                  return (
                    <div
                      key={report.title}
                      onClick={() => router.visit(report.href)}
                      style={{
                        padding: 'var(--sap-space-lg)',
                        border: '1px solid var(--sap-border-color)',
                        borderRadius: 'var(--sap-border-radius)',
                        cursor: 'pointer',
                        transition: 'all 0.2s ease',
                        backgroundColor: '#ffffff',
                        boxShadow: '0 1px 3px rgba(0, 0, 0, 0.1)',
                      }}
                    >
                      <div
                        style={{
                          display: 'flex',
                          alignItems: 'center',
                          gap: 'var(--sap-space-md)',
                          marginBottom: 'var(--sap-space-md)',
                        }}
                      >
                        <Icon size={24} style={{ color: 'var(--sap-primary-color)' }} />
                        <div>
                          <h3
                            style={{
                              fontSize: 'var(--sap-font-header-5)',
                              fontWeight: '600',
                              color: 'var(--auth-gray-900)',
                              margin: '0 0 var(--sap-space-xs) 0',
                            }}
                          >
                            {report.title}
                          </h3>
                          <p
                            style={{
                              fontSize: 'var(--sap-font-body)',
                              color: 'var(--auth-gray-600)',
                              margin: 0,
                            }}
                          >
                            {report.description}
                          </p>
                        </div>
                      </div>
                      <div
                        style={{
                          display: 'flex',
                          alignItems: 'center',
                          justifyContent: 'space-between',
                        }}
                      >
                        <SAPBadge variant='success'>{report.status}</SAPBadge>
                        <ArrowRight size={16} style={{ color: 'var(--auth-gray-500)' }} />
                      </div>
                    </div>
                  );
                })}
              </div>
            </SAPCard>
          </SAPTabsContent>

          <SAPTabsContent value='performance'>
            <SAPCard
              title='Performance Reports'
              subtitle='Monitor system performance metrics and optimization'
              icon={<Activity size={20} />}
            >
              <div
                style={{
                  display: 'grid',
                  gridTemplateColumns: 'repeat(auto-fit, minmax(320px, 1fr))',
                  gap: 'var(--sap-space-lg)',
                }}
              >
                {getReportsByCategory('performance').map(report => {
                  const Icon = report.icon;
                  return (
                    <div
                      key={report.title}
                      onClick={() => router.visit(report.href)}
                      style={{
                        padding: 'var(--sap-space-lg)',
                        border: '1px solid var(--sap-border-color)',
                        borderRadius: 'var(--sap-border-radius)',
                        cursor: 'pointer',
                        transition: 'all 0.2s ease',
                        backgroundColor: '#ffffff',
                        boxShadow: '0 1px 3px rgba(0, 0, 0, 0.1)',
                      }}
                    >
                      <div
                        style={{
                          display: 'flex',
                          alignItems: 'center',
                          gap: 'var(--sap-space-md)',
                          marginBottom: 'var(--sap-space-md)',
                        }}
                      >
                        <Icon size={24} style={{ color: 'var(--sap-success-color)' }} />
                        <div>
                          <h3
                            style={{
                              fontSize: 'var(--sap-font-header-5)',
                              fontWeight: '600',
                              color: 'var(--auth-gray-900)',
                              margin: '0 0 var(--sap-space-xs) 0',
                            }}
                          >
                            {report.title}
                          </h3>
                          <p
                            style={{
                              fontSize: 'var(--sap-font-body)',
                              color: 'var(--auth-gray-600)',
                              margin: 0,
                            }}
                          >
                            {report.description}
                          </p>
                        </div>
                      </div>
                      <div
                        style={{
                          display: 'flex',
                          alignItems: 'center',
                          justifyContent: 'space-between',
                        }}
                      >
                        <SAPBadge variant='success'>{report.status}</SAPBadge>
                        <ArrowRight size={16} style={{ color: 'var(--auth-gray-500)' }} />
                      </div>
                    </div>
                  );
                })}
              </div>
            </SAPCard>
          </SAPTabsContent>

          <SAPTabsContent value='monitoring'>
            <SAPCard
              title='System Monitoring'
              subtitle='Overview of system errors and failure rates'
              icon={<AlertTriangle size={20} />}
            >
              <div
                style={{
                  display: 'grid',
                  gridTemplateColumns: 'repeat(auto-fit, minmax(320px, 1fr))',
                  gap: 'var(--sap-space-lg)',
                }}
              >
                {getReportsByCategory('monitoring').map(report => {
                  const Icon = report.icon;
                  return (
                    <div
                      key={report.title}
                      onClick={() => router.visit(report.href)}
                      style={{
                        padding: 'var(--sap-space-lg)',
                        border: '1px solid var(--sap-border-color)',
                        borderRadius: 'var(--sap-border-radius)',
                        cursor: 'pointer',
                        transition: 'all 0.2s ease',
                        backgroundColor: '#ffffff',
                        boxShadow: '0 1px 3px rgba(0, 0, 0, 0.1)',
                      }}
                    >
                      <div
                        style={{
                          display: 'flex',
                          alignItems: 'center',
                          gap: 'var(--sap-space-md)',
                          marginBottom: 'var(--sap-space-md)',
                        }}
                      >
                        <Icon size={24} style={{ color: 'var(--sap-warning-color)' }} />
                        <div>
                          <h3
                            style={{
                              fontSize: 'var(--sap-font-header-5)',
                              fontWeight: '600',
                              color: 'var(--auth-gray-900)',
                              margin: '0 0 var(--sap-space-xs) 0',
                            }}
                          >
                            {report.title}
                          </h3>
                          <p
                            style={{
                              fontSize: 'var(--sap-font-body)',
                              color: 'var(--auth-gray-600)',
                              margin: 0,
                            }}
                          >
                            {report.description}
                          </p>
                        </div>
                      </div>
                      <div
                        style={{
                          display: 'flex',
                          alignItems: 'center',
                          justifyContent: 'space-between',
                        }}
                      >
                        <SAPBadge variant='warning'>{report.status}</SAPBadge>
                        <ArrowRight size={16} style={{ color: 'var(--auth-gray-500)' }} />
                      </div>
                    </div>
                  );
                })}
              </div>
            </SAPCard>
          </SAPTabsContent>

          <SAPTabsContent value='security'>
            <SAPCard
              title='Security Reports'
              subtitle='Monitor security events and compliance status'
              icon={<Shield size={20} />}
            >
              <div
                style={{
                  display: 'grid',
                  gridTemplateColumns: 'repeat(auto-fit, minmax(320px, 1fr))',
                  gap: 'var(--sap-space-lg)',
                }}
              >
                {getReportsByCategory('security').map(report => {
                  const Icon = report.icon;
                  return (
                    <div
                      key={report.title}
                      onClick={() => router.visit(report.href)}
                      style={{
                        padding: 'var(--sap-space-lg)',
                        border: '1px solid var(--sap-border-color)',
                        borderRadius: 'var(--sap-border-radius)',
                        cursor: 'pointer',
                        transition: 'all 0.2s ease',
                        backgroundColor: '#ffffff',
                        boxShadow: '0 1px 3px rgba(0, 0, 0, 0.1)',
                      }}
                    >
                      <div
                        style={{
                          display: 'flex',
                          alignItems: 'center',
                          gap: 'var(--sap-space-md)',
                          marginBottom: 'var(--sap-space-md)',
                        }}
                      >
                        <Icon size={24} style={{ color: 'var(--sap-accent-color)' }} />
                        <div>
                          <h3
                            style={{
                              fontSize: 'var(--sap-font-header-5)',
                              fontWeight: '600',
                              color: 'var(--auth-gray-900)',
                              margin: '0 0 var(--sap-space-xs) 0',
                            }}
                          >
                            {report.title}
                          </h3>
                          <p
                            style={{
                              fontSize: 'var(--sap-font-body)',
                              color: 'var(--auth-gray-600)',
                              margin: 0,
                            }}
                          >
                            {report.description}
                          </p>
                        </div>
                      </div>
                      <div
                        style={{
                          display: 'flex',
                          alignItems: 'center',
                          justifyContent: 'space-between',
                        }}
                      >
                        <SAPBadge variant='info'>{report.status}</SAPBadge>
                        <ArrowRight size={16} style={{ color: 'var(--auth-gray-500)' }} />
                      </div>
                    </div>
                  );
                })}
              </div>
            </SAPCard>
          </SAPTabsContent>
        </SAPTabs>

        <div
          style={{
            fontSize: 'var(--sap-font-caption)',
            color: 'var(--auth-gray-600)',
            textAlign: 'center',
            marginTop: 'var(--sap-space-lg)',
          }}
        >
          Last updated: {new Date(lastUpdated).toLocaleString()}
        </div>
      </div>
    </DashboardLayout>
  );
}
