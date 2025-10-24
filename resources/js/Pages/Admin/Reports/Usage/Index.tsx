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
  BarChart3, 
  Users, 
  Activity, 
  Clock, 
  Database, 
  RefreshCw,
  Download,
  TrendingUp,
  TrendingDown,
  Monitor,
  HardDrive,
  Loader2
} from 'lucide-react';

interface UsageData {
  user_activity: {
    active_today: number;
    active_this_week: number;
    active_this_month: number;
    total_users: number;
    users_by_role: Record<string, number>;
    activity_rate: number;
  };
  session_analytics: {
    active_sessions: number;
    avg_session_duration: number;
    sessions_by_hour: Record<string, number>;
    peak_hour: number;
  };
  feature_usage: {
    feature_usage: Record<string, number>;
    most_used_feature: string;
    total_feature_interactions: number;
  };
  system_load: {
    cpu_load: {
      '1min': number;
      '5min': number;
      '15min': number;
    };
    memory: {
      used_bytes: number;
      limit_bytes: number;
      usage_percent: number;
    };
    disk: {
      used_bytes: number;
      total_bytes: number;
      free_bytes: number;
      usage_percent: number;
    };
  };
  database_usage: {
    table_statistics: Array<{
      table_name: string;
      row_count: number;
      size: string;
    }>;
    connections: {
      current: number;
      max: number;
      usage_percent: number;
    };
    total_tables: number;
  };
  trends: Array<{
    date: string;
    active_users: number;
    sessions: number;
  }>;
}

interface UsageAnalyticsProps extends PageProps {
  usageData: UsageData;
  lastUpdated: string;
  error?: string;
}

export default function UsageAnalytics({ auth, usageData, lastUpdated, error }: UsageAnalyticsProps) {
  const [isRefreshing, setIsRefreshing] = useState(false);
  const [activeTab, setActiveTab] = useState('overview');

  const handleRefresh = () => {
    setIsRefreshing(true);
    router.reload({
      onFinish: () => setIsRefreshing(false),
    });
  };

  const formatBytes = (bytes: number) => {
    if (!bytes) return '0 B';
    const k = 1024;
    const sizes = ['B', 'KB', 'MB', 'GB', 'TB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
  };

  const formatDuration = (minutes: number) => {
    if (minutes < 60) return `${Math.round(minutes)}m`;
    const hours = Math.floor(minutes / 60);
    const mins = Math.round(minutes % 60);
    return `${hours}h ${mins}m`;
  };

  return (
    <DashboardLayout
      title="Usage Analytics"
      subtitle="Monitor system usage patterns and user activity"
      breadcrumbs={[
        { label: 'Admin', href: '/admin' },
        { label: 'Reports', href: '/admin/reports' },
        { label: 'Usage Analytics' }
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
            reportType="Usage Analytics"
            exportEndpoint="/admin/reports/usage/export"
            availableSections={[
              {
                key: 'user_activity',
                label: 'User Activity',
                description: 'Active user statistics and engagement metrics'
              },
              {
                key: 'session_analytics',
                label: 'Session Analytics',
                description: 'Session duration and activity patterns'
              },
              {
                key: 'feature_usage',
                label: 'Feature Usage',
                description: 'Feature interaction statistics and popular features'
              },
              {
                key: 'system_load',
                label: 'System Load',
                description: 'CPU, memory, and disk usage metrics'
              },
              {
                key: 'database_usage',
                label: 'Database Usage',
                description: 'Database statistics and connection information'
              }
            ]}
          />
        </div>
      }
    >
      <Head title="Usage Analytics - Admin" />
      
      <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
        {error && (
          <SAPAlert
            variant="error"
            title="Error Loading Usage Analytics"
            icon={<Activity size={16} />}
          >
            {error}
          </SAPAlert>
        )}

        {usageData && (
          <>
            {/* Overview Metrics */}
            <div style={{ 
              display: 'grid', 
              gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))', 
              gap: 'var(--sap-space-md)' 
            }}>
              <SAPMetricTile
                title="Active Today"
                value={usageData.user_activity.active_today}
                icon={<Users size={16} />}
                variant="primary"
                change={{
                  value: `${usageData.user_activity.activity_rate}%`,
                  trend: 'up'
                }}
              />
              <SAPMetricTile
                title="Active Sessions"
                value={usageData.session_analytics.active_sessions}
                icon={<Activity size={16} />}
                variant="success"
                change={{
                  value: formatDuration(usageData.session_analytics.avg_session_duration),
                  trend: 'neutral'
                }}
              />
              <SAPMetricTile
                title="Peak Hour"
                value={`${usageData.session_analytics.peak_hour}:00`}
                icon={<Clock size={16} />}
                variant="info"
              />
              <SAPMetricTile
                title="Memory Usage"
                value={`${usageData.system_load.memory.usage_percent}%`}
                icon={<Monitor size={16} />}
                variant={usageData.system_load.memory.usage_percent > 80 ? 'warning' : 'accent'}
              />
            </div>

            {/* Detailed Analytics Tabs */}
            <SAPTabs value={activeTab} onValueChange={setActiveTab}>
              <SAPTabsList>
                <SAPTabsTrigger value="overview" icon={<BarChart3 size={16} />}>
                  Overview
                </SAPTabsTrigger>
                <SAPTabsTrigger value="users" icon={<Users size={16} />}>
                  User Activity
                </SAPTabsTrigger>
                <SAPTabsTrigger value="sessions" icon={<Clock size={16} />}>
                  Sessions
                </SAPTabsTrigger>
                <SAPTabsTrigger value="system" icon={<Monitor size={16} />}>
                  System Load
                </SAPTabsTrigger>
                <SAPTabsTrigger value="database" icon={<Database size={16} />}>
                  Database
                </SAPTabsTrigger>
              </SAPTabsList>

              <SAPTabsContent value="overview">
                <SAPCard 
                  title="Usage Overview"
                  subtitle="Comprehensive system usage statistics and trends"
                  icon={<BarChart3 size={20} />}
                >
                  <div style={{ 
                    display: 'grid', 
                    gridTemplateColumns: 'repeat(auto-fit, minmax(250px, 1fr))', 
                    gap: 'var(--sap-space-lg)' 
                  }}>
                    <div>
                      <h4 style={{ 
                        fontSize: 'var(--sap-font-header-6)', 
                        fontWeight: '600',
                        color: 'var(--auth-gray-900)',
                        marginBottom: 'var(--sap-space-md)'
                      }}>
                        User Activity Summary
                      </h4>
                      <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}>
                        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                          <span style={{ color: 'var(--auth-gray-600)' }}>Active This Week</span>
                          <SAPBadge variant="success">{usageData.user_activity.active_this_week}</SAPBadge>
                        </div>
                        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                          <span style={{ color: 'var(--auth-gray-600)' }}>Active This Month</span>
                          <SAPBadge variant="info">{usageData.user_activity.active_this_month}</SAPBadge>
                        </div>
                        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                          <span style={{ color: 'var(--auth-gray-600)' }}>Total Users</span>
                          <SAPBadge variant="neutral">{usageData.user_activity.total_users}</SAPBadge>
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
                        System Performance
                      </h4>
                      <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}>
                        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                          <span style={{ color: 'var(--auth-gray-600)' }}>CPU Load (1min)</span>
                          <SAPBadge variant={usageData.system_load.cpu_load['1min'] > 2 ? 'warning' : 'success'}>
                            {usageData.system_load.cpu_load['1min']}
                          </SAPBadge>
                        </div>
                        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                          <span style={{ color: 'var(--auth-gray-600)' }}>Memory Usage</span>
                          <SAPBadge variant={usageData.system_load.memory.usage_percent > 80 ? 'warning' : 'success'}>
                            {usageData.system_load.memory.usage_percent}%
                          </SAPBadge>
                        </div>
                        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                          <span style={{ color: 'var(--auth-gray-600)' }}>Disk Usage</span>
                          <SAPBadge variant={usageData.system_load.disk.usage_percent > 80 ? 'warning' : 'success'}>
                            {usageData.system_load.disk.usage_percent}%
                          </SAPBadge>
                        </div>
                      </div>
                    </div>
                  </div>
                </SAPCard>
              </SAPTabsContent>

              <SAPTabsContent value="users">
                <SAPCard 
                  title="User Activity"
                  subtitle="Active user statistics and engagement metrics"
                  icon={<Users size={20} />}
                >
                  <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
                    <div style={{ 
                      display: 'grid', 
                      gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))', 
                      gap: 'var(--sap-space-md)' 
                    }}>
                      <SAPMetricTile
                        title="Active Today"
                        value={usageData.user_activity.active_today}
                        icon={<Users size={16} />}
                        variant="primary"
                      />
                      <SAPMetricTile
                        title="Active This Week"
                        value={usageData.user_activity.active_this_week}
                        icon={<TrendingUp size={16} />}
                        variant="success"
                      />
                      <SAPMetricTile
                        title="Active This Month"
                        value={usageData.user_activity.active_this_month}
                        icon={<BarChart3 size={16} />}
                        variant="info"
                      />
                      <SAPMetricTile
                        title="Activity Rate"
                        value={`${usageData.user_activity.activity_rate}%`}
                        icon={<Activity size={16} />}
                        variant="accent"
                      />
                    </div>

                    <div>
                      <h4 style={{ 
                        fontSize: 'var(--sap-font-header-6)', 
                        fontWeight: '600',
                        color: 'var(--auth-gray-900)',
                        marginBottom: 'var(--sap-space-md)'
                      }}>
                        Users by Role
                      </h4>
                      <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}>
                        {Object.entries(usageData.user_activity.users_by_role).map(([role, count]) => (
                          <div key={role} style={{ 
                            display: 'flex', 
                            justifyContent: 'space-between', 
                            alignItems: 'center',
                            padding: 'var(--sap-space-sm)',
                            backgroundColor: '#ffffff',
                            boxShadow: '0 1px 3px rgba(0, 0, 0, 0.1)',
                            borderRadius: 'var(--sap-border-radius)',
                            border: '1px solid var(--sap-border-color)'
                          }}>
                            <span style={{ 
                              textTransform: 'capitalize',
                              color: 'var(--auth-gray-700)'
                            }}>
                              {role.replace('_', ' ')}
                            </span>
                            <SAPBadge variant="neutral">{count}</SAPBadge>
                          </div>
                        ))}
                      </div>
                    </div>
                  </div>
                </SAPCard>
              </SAPTabsContent>

              <SAPTabsContent value="sessions">
                <SAPCard 
                  title="Session Analytics"
                  subtitle="Session duration and activity patterns"
                  icon={<Clock size={20} />}
                >
                  <div style={{ 
                    display: 'grid', 
                    gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))', 
                    gap: 'var(--sap-space-md)' 
                  }}>
                    <SAPMetricTile
                      title="Active Sessions"
                      value={usageData.session_analytics.active_sessions}
                      icon={<Activity size={16} />}
                      variant="primary"
                    />
                    <SAPMetricTile
                      title="Avg Duration"
                      value={formatDuration(usageData.session_analytics.avg_session_duration)}
                      icon={<Clock size={16} />}
                      variant="success"
                    />
                    <SAPMetricTile
                      title="Peak Hour"
                      value={`${usageData.session_analytics.peak_hour}:00`}
                      icon={<TrendingUp size={16} />}
                      variant="info"
                    />
                  </div>
                </SAPCard>
              </SAPTabsContent>

              <SAPTabsContent value="system">
                <SAPCard 
                  title="System Load"
                  subtitle="Current system resource utilization"
                  icon={<Monitor size={20} />}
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
                        CPU Load Average
                      </h4>
                      <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}>
                        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                          <span style={{ color: 'var(--auth-gray-600)' }}>1 minute</span>
                          <SAPBadge variant={usageData.system_load.cpu_load['1min'] > 2 ? 'warning' : 'success'}>
                            {usageData.system_load.cpu_load['1min']}
                          </SAPBadge>
                        </div>
                        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                          <span style={{ color: 'var(--auth-gray-600)' }}>5 minutes</span>
                          <SAPBadge variant={usageData.system_load.cpu_load['5min'] > 2 ? 'warning' : 'success'}>
                            {usageData.system_load.cpu_load['5min']}
                          </SAPBadge>
                        </div>
                        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                          <span style={{ color: 'var(--auth-gray-600)' }}>15 minutes</span>
                          <SAPBadge variant={usageData.system_load.cpu_load['15min'] > 2 ? 'warning' : 'success'}>
                            {usageData.system_load.cpu_load['15min']}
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
                        Memory Usage
                      </h4>
                      <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}>
                        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                          <span style={{ color: 'var(--auth-gray-600)' }}>Used</span>
                          <span style={{ fontFamily: 'monospace', color: 'var(--auth-gray-700)' }}>
                            {formatBytes(usageData.system_load.memory.used_bytes)}
                          </span>
                        </div>
                        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                          <span style={{ color: 'var(--auth-gray-600)' }}>Limit</span>
                          <span style={{ fontFamily: 'monospace', color: 'var(--auth-gray-700)' }}>
                            {formatBytes(usageData.system_load.memory.limit_bytes)}
                          </span>
                        </div>
                        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                          <span style={{ color: 'var(--auth-gray-600)' }}>Usage</span>
                          <SAPBadge variant={usageData.system_load.memory.usage_percent > 80 ? 'warning' : 'success'}>
                            {usageData.system_load.memory.usage_percent}%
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
                        Disk Usage
                      </h4>
                      <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}>
                        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                          <span style={{ color: 'var(--auth-gray-600)' }}>Used</span>
                          <span style={{ fontFamily: 'monospace', color: 'var(--auth-gray-700)' }}>
                            {formatBytes(usageData.system_load.disk.used_bytes)}
                          </span>
                        </div>
                        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                          <span style={{ color: 'var(--auth-gray-600)' }}>Total</span>
                          <span style={{ fontFamily: 'monospace', color: 'var(--auth-gray-700)' }}>
                            {formatBytes(usageData.system_load.disk.total_bytes)}
                          </span>
                        </div>
                        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                          <span style={{ color: 'var(--auth-gray-600)' }}>Usage</span>
                          <SAPBadge variant={usageData.system_load.disk.usage_percent > 80 ? 'warning' : 'success'}>
                            {usageData.system_load.disk.usage_percent}%
                          </SAPBadge>
                        </div>
                      </div>
                    </div>
                  </div>
                </SAPCard>
              </SAPTabsContent>

              <SAPTabsContent value="database">
                <SAPCard 
                  title="Database Usage"
                  subtitle="Database statistics and connection information"
                  icon={<Database size={20} />}
                >
                  <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
                    <div style={{ 
                      display: 'grid', 
                      gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))', 
                      gap: 'var(--sap-space-md)' 
                    }}>
                      <SAPMetricTile
                        title="Total Tables"
                        value={usageData.database_usage.total_tables}
                        icon={<Database size={16} />}
                        variant="primary"
                      />
                      <SAPMetricTile
                        title="Active Connections"
                        value={usageData.database_usage.connections.current}
                        icon={<Activity size={16} />}
                        variant="success"
                      />
                      <SAPMetricTile
                        title="Max Connections"
                        value={usageData.database_usage.connections.max}
                        icon={<TrendingUp size={16} />}
                        variant="info"
                      />
                      <SAPMetricTile
                        title="Connection Usage"
                        value={`${usageData.database_usage.connections.usage_percent}%`}
                        icon={<BarChart3 size={16} />}
                        variant={usageData.database_usage.connections.usage_percent > 80 ? 'warning' : 'accent'}
                      />
                    </div>

                    <div>
                      <h4 style={{ 
                        fontSize: 'var(--sap-font-header-6)', 
                        fontWeight: '600',
                        color: 'var(--auth-gray-900)',
                        marginBottom: 'var(--sap-space-md)'
                      }}>
                        Table Statistics
                      </h4>
                      <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}>
                        {usageData.database_usage.table_statistics.slice(0, 5).map((table) => (
                          <div key={table.table_name} style={{ 
                            display: 'flex', 
                            justifyContent: 'space-between', 
                            alignItems: 'center',
                            padding: 'var(--sap-space-sm)',
                            backgroundColor: '#ffffff',
                            boxShadow: '0 1px 3px rgba(0, 0, 0, 0.1)',
                            borderRadius: 'var(--sap-border-radius)',
                            border: '1px solid var(--sap-border-color)'
                          }}>
                            <div>
                              <span style={{ 
                                fontWeight: '500',
                                color: 'var(--auth-gray-900)'
                              }}>
                                {table.table_name}
                              </span>
                              <div style={{ 
                                fontSize: 'var(--sap-font-caption)', 
                                color: 'var(--auth-gray-600)' 
                              }}>
                                {table.row_count.toLocaleString()} rows
                              </div>
                            </div>
                            <SAPBadge variant="neutral">{table.size}</SAPBadge>
                          </div>
                        ))}
                      </div>
                    </div>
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