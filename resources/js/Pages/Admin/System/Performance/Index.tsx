import React, { useState, useEffect } from 'react';
import axios from 'axios';
import DashboardLayout from '@/layouts/DashboardLayout';
import { router } from '@inertiajs/react';
import { PageProps } from '@/types';
import {
  SAPCard,
  SAPButton,
  SAPBadge,
  SAPMetricTile,
  SAPCardHeader,
  SAPCardTitle,
  SAPCardDescription,
  SAPCardContent
} from '@/components/sap';
import {
  Activity,
  Database,
  HardDrive,
  Zap,
  RefreshCw,
  Cpu,
  MemoryStick,
  Timer,
  AlertTriangle,
  CheckCircle
} from 'lucide-react';

// Helper functions
const formatBytes = (bytes: number, decimals = 2): string => {
  if (bytes === 0) return '0 Bytes';
  const k = 1024;
  const dm = decimals < 0 ? 0 : decimals;
  const sizes = ['Bytes', 'KB', 'MB', 'GB', 'TB', 'PB', 'EB', 'ZB', 'YB'];
  const i = Math.floor(Math.log(bytes) / Math.log(k));
  return parseFloat((bytes / Math.pow(k, i)).toFixed(dm)) + ' ' + sizes[i];
};

// Status helper functions
const getPerformanceStatus = (value: number, thresholds: { good: number; warning: number }) => {
  if (value <= thresholds.good) return { status: 'success' as const, color: 'text-green-600' };
  if (value <= thresholds.warning) return { status: 'warning' as const, color: 'text-yellow-600' };
  return { status: 'error' as const, color: 'text-red-600' };
};

const getMemoryStatus = (percentage: number) => {
  return getPerformanceStatus(percentage, { good: 70, warning: 85 });
};

const getResponseTimeStatus = (ms: number) => {
  return getPerformanceStatus(ms, { good: 100, warning: 500 });
};

// Interfaces
interface PerformanceMetrics {
  response_times: {
    database: number;
    cache: number;
    average_page_load: number;
  };
  database: {
    avg_query_time: number;
    total_queries: number;
    queries_per_second: number;
    version: string;
    connections: number;
    max_connections: number;
    slow_queries: number;
  };
  memory: {
    current_usage: string;
    peak_usage: string;
    limit: string;
    usage_percentage: number;
  };
  php: {
    version: string;
    max_execution_time: string;
    opcache_enabled: boolean;
    xdebug_enabled: boolean;
  };
}

interface DatabaseMetrics {
  version: string;
  connections: number;
  max_connections: number;
  slow_queries: number;
  avg_query_time: number;
  queries_per_second: number;
  total_queries: number;
}

interface SystemResources {
  cpu: {
    usage: number;
    cores: number;
    load_average: number[];
  };
  memory: {
    used: number;
    total: number;
    percentage_used: number;
  };
  disk: {
    used: number;
    total: number;
    percentage_used: number;
  };
  network: {
    interfaces: Array<{
      name: string;
      rx_bytes: number;
      tx_bytes: number;
    }>;
  };
}

interface SystemPerformanceProps extends PageProps {
  performanceMetrics: PerformanceMetrics;
  databaseMetrics: DatabaseMetrics;
  cacheMetrics: any;
  systemResources: SystemResources;
  slowQueries: any[];
  lastUpdated: string;
}

const defaultMetrics: PerformanceMetrics = {
  response_times: {
    database: 0,
    cache: 0,
    average_page_load: 0
  },
  database: {
    connections: 0,
    max_connections: 0,
    slow_queries: 0,
    queries_per_second: 0,
    avg_query_time: 0,
    total_queries: 0,
    version: ''
  },
  memory: {
    current_usage: '0B',
    peak_usage: '0B',
    limit: '0B',
    usage_percentage: 0
  },
  php: {
    version: '',
    max_execution_time: '0',
    opcache_enabled: false,
    xdebug_enabled: false
  }
};

const defaultSystemResources: SystemResources = {
  cpu: {
    cores: 0,
    usage: 0,
    load_average: [0, 0, 0]
  },
  memory: {
    total: 0,
    used: 0,
    percentage_used: 0
  },
  disk: {
    total: 0,
    used: 0,
    percentage_used: 0
  },
  network: {
    interfaces: []
  }
};

const SystemPerformance: React.FC<SystemPerformanceProps> = ({
  performanceMetrics: initialMetrics = defaultMetrics,
  systemResources: initialSystemResources = defaultSystemResources,
  databaseMetrics = {
    version: '',
    connections: 0,
    max_connections: 0,
    slow_queries: 0,
    avg_query_time: 0,
    queries_per_second: 0,
    total_queries: 0
  },
  cacheMetrics = {
    hits: 0,
    misses: 0,
    hit_rate: 0,
    memory_usage: 0,
    memory_limit: 0,
    status: 'healthy',
    performance: {
      read_time: 0
    }
  },
  slowQueries = [],
  lastUpdated = new Date().toISOString()
}) => {
  const [isLoading, setIsLoading] = useState<boolean>(true);
  const [error, setError] = useState<string | null>(null);
  const [performanceData, setPerformanceData] = useState<PerformanceMetrics>(initialMetrics);
  const [systemResources, setSystemResources] = useState<SystemResources>(initialSystemResources);
  const [lastUpdateTime, setLastUpdateTime] = useState<string>(lastUpdated);
  const [isRefreshing, setIsRefreshing] = useState<boolean>(false);

  // Fetch data from API
  const fetchData = async (isManualRefresh = false) => {
    if (isManualRefresh) {
      setIsRefreshing(true);
    } else {
      setIsLoading(true);
    }
    setError(null);

    try {
      // Fetch performance metrics and system resources in parallel
      const [metricsResponse, resourcesResponse] = await Promise.all([
        axios.get('/admin/system/api/performance/metrics'),
        axios.get('/admin/system/api/performance/resources')
      ]);

      if (metricsResponse.data.status === 'success' && resourcesResponse.data.status === 'success') {
        setPerformanceData(prev => ({
          ...prev,
          ...metricsResponse.data.data
        }));
        setSystemResources(resourcesResponse.data.data);
        setLastUpdateTime(new Date().toISOString());
      } else {
        throw new Error('Failed to fetch performance data');
      }
    } catch (err) {
      console.error('Error fetching performance data:', err);
      setError('Failed to load performance data. Please try again later.');
    } finally {
      setIsLoading(false);
      setIsRefreshing(false);
    }
  };

  // Initial data fetch
  useEffect(() => {
    fetchData();
  }, []);

  // Set up polling
  useEffect(() => {
    const interval = setInterval(() => {
      fetchData();
    }, 30000); // Poll every 30 seconds

    return () => clearInterval(interval);
  }, []);

  // Handle manual refresh
  const handleRefresh = () => {
    fetchData(true);
  };

  // Get database metrics from performance data
  const currentDatabaseMetrics = {
    version: performanceData.database?.version || databaseMetrics?.version || 'N/A',
    connections: performanceData.database?.connections || databaseMetrics?.connections || 0,
    max_connections: performanceData.database?.max_connections || databaseMetrics?.max_connections || 0,
    slow_queries: performanceData.database?.slow_queries || databaseMetrics?.slow_queries || 0,
    avg_query_time: performanceData.database?.avg_query_time || databaseMetrics?.avg_query_time || 0,
    queries_per_second: performanceData.database?.queries_per_second || databaseMetrics?.queries_per_second || 0,
    total_queries: performanceData.database?.total_queries || databaseMetrics?.total_queries || 0
  };

  // Clean up any resources when component unmounts
  useEffect(() => {
    return () => {
      // Clean up any resources if needed
    };
  }, []);

  // Show loading state
  if (isLoading && !isRefreshing) {
    return (
      <DashboardLayout
        title="System Performance"
        subtitle="Loading performance data..."
        breadcrumbs={[
          { label: 'Dashboard', href: '/admin/dashboard' },
          { label: 'System', href: '/admin/system' },
          { label: 'Performance', href: '/admin/system/performance' },
        ]}
      >
        <div className="flex items-center justify-center h-64">
          <div className="animate-spin rounded-full h-12 w-12 border-t-2 border-b-2 border-blue-500"></div>
        </div>
      </DashboardLayout>
    );
  }

  // Show error state
  if (error) {
    return (
      <DashboardLayout
        title="System Performance"
        subtitle="Error loading performance data"
        breadcrumbs={[
          { label: 'Dashboard', href: '/admin/dashboard' },
          { label: 'System', href: '/admin/system' },
          { label: 'Performance', href: '/admin/system/performance' },
        ]}
      >
        <div className="bg-red-50 border-l-4 border-red-500 p-4">
          <div className="flex">
            <div className="flex-shrink-0">
              <AlertTriangle className="h-5 w-5 text-red-500" />
            </div>
            <div className="ml-3">
              <p className="text-sm text-red-700">
                {error}
              </p>
              <div className="mt-2">
                <SAPButton
                  variant="ghost"
                  size="sm"
                  onClick={handleRefresh}
                  disabled={isRefreshing}
                >
                  <RefreshCw className={`mr-2 h-4 w-4 ${isRefreshing ? 'animate-spin' : ''}`} />
                  Try Again
                </SAPButton>
              </div>
            </div>
          </div>
        </div>
      </DashboardLayout>
    );
  }

  return (
    <DashboardLayout
      title="System Performance"
      subtitle="Monitor system performance and resource usage"
      breadcrumbs={[
        { label: 'Dashboard', href: '/admin/dashboard' },
        { label: 'System', href: '/admin/system' },
        { label: 'Performance', href: '/admin/system/performance' },
      ]}
      actions={
        <>
          <SAPButton
            variant="secondary"
            onClick={handleRefresh}
            disabled={isRefreshing}
            icon={isRefreshing ? <RefreshCw className="animate-spin" size={16} /> : <RefreshCw size={16} />}
          >
            {isRefreshing ? 'Refreshing...' : 'Refresh'}
          </SAPButton>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-500)' }}>
            Last updated: {new Date(lastUpdateTime).toLocaleTimeString()}
          </div>
        </>
      }
    >
      <div className="sap-page-content">
        {/* Performance Metrics Overview */}
        <div className="sap-metrics-grid">
          <SAPMetricTile
            title="Response Time"
            value={`${performanceData.response_times?.database?.toFixed(2) || '0'}ms`}
            icon={<Timer size={16} />}
            variant={getResponseTimeStatus(performanceData.response_times?.database || 0).status as any}
            subtitle="Database query time"
          />

          <SAPMetricTile
            title="Memory Usage"
            value={performanceData.memory?.current_usage || '0 B'}
            icon={<MemoryStick size={16} />}
            variant={getMemoryStatus(performanceData.memory?.usage_percentage || 0).status as any}
            subtitle={`${performanceData.memory?.usage_percentage?.toFixed(1) || '0'}% of ${performanceData.memory?.limit || '0 B'}`}
          />

          <SAPMetricTile
            title="Database Queries"
            value={currentDatabaseMetrics.queries_per_second.toFixed(1)}
            icon={<Database size={16} />}
            variant="info"
            subtitle={`${currentDatabaseMetrics.total_queries} total`}
          />

          <SAPMetricTile
            title="Disk Usage"
            value={systemResources?.disk?.percentage_used ? `${systemResources.disk.percentage_used.toFixed(1)}%` : 'N/A'}
            icon={<HardDrive size={16} />}
            variant={
              !systemResources?.disk?.percentage_used ? 'neutral' :
                systemResources.disk.percentage_used > 80 ? 'error' :
                  systemResources.disk.percentage_used > 60 ? 'warning' : 'success'
            }
            subtitle={
              systemResources?.disk ?
                `${formatBytes(systemResources.disk.used || 0)} / ${formatBytes(systemResources.disk.total || 0)}` :
                'N/A'
            }
          />
        </div>

        {/* Performance Details */}
        <div className="sap-card-grid">
          <SAPCard>
            <SAPCardHeader>
              <div className="sap-card-header-content">
                <Database size={20} />
                <SAPCardTitle>Database Performance</SAPCardTitle>
              </div>
              <SAPBadge
                variant={getResponseTimeStatus(performanceData?.response_times?.database || 0).status as any}
              >
                {(performanceData?.database?.queries_per_second || 0)}/s
              </SAPBadge>
            </SAPCardHeader>
            <SAPCardContent>
              <div className="sap-detail-list">
                <div className="sap-detail-item">
                  <span>Avg Query Time</span>
                  <span style={{ fontWeight: 'var(--auth-font-medium)' }}>
                    {(performanceData?.database?.avg_query_time || 0).toFixed(2)}ms
                  </span>
                </div>
                <div className="sap-detail-item">
                  <span>Total Queries</span>
                  <span style={{ fontWeight: 'var(--auth-font-medium)' }}>
                    {performanceData?.database?.total_queries || 0}
                  </span>
                </div>
                <div className="sap-detail-item">
                  <span>Connections</span>
                  <span style={{ fontWeight: 'var(--auth-font-medium)' }}>
                    {currentDatabaseMetrics.connections}/{currentDatabaseMetrics.max_connections}
                  </span>
                </div>
              </div>
            </SAPCardContent>
          </SAPCard>

          <SAPCard>
            <SAPCardHeader>
              <div className="sap-card-header-content">
                <Zap size={20} />
                <SAPCardTitle>Cache Performance</SAPCardTitle>
              </div>
              <SAPBadge
                variant={cacheMetrics.status === 'healthy' ? 'success' : 'warning'}
              >
                {cacheMetrics.status === 'healthy' ? 'Healthy' : 'Warning'}
              </SAPBadge>
            </SAPCardHeader>
            <SAPCardContent>
              <div className="sap-detail-list">
                <div className="sap-detail-item">
                  <span>Read Time</span>
                  <div className="sap-detail-value">
                    <span style={{ fontWeight: 'var(--auth-font-medium)' }}>
                      {cacheMetrics.performance?.read_time || 'N/A'}ms
                    </span>
                    {cacheMetrics.status === 'healthy' ? (
                      <CheckCircle size={16} style={{ color: 'var(--sap-success)' }} />
                    ) : (
                      <AlertTriangle size={16} style={{ color: 'var(--sap-warning)' }} />
                    )}
                  </div>
                </div>
                <div className="sap-detail-item">
                  <span>Hit Rate</span>
                  <span style={{ fontWeight: 'var(--auth-font-medium)' }}>
                    {cacheMetrics.hit_rate}%
                  </span>
                </div>
                <div className="sap-detail-item">
                  <span>Memory Usage</span>
                  <span style={{ fontWeight: 'var(--auth-font-medium)' }}>
                    {formatBytes(cacheMetrics.memory_usage || 0)}
                  </span>
                </div>
              </div>
            </SAPCardContent>
          </SAPCard>
        </div>

        {/* System Resources */}
        <SAPCard>
          <SAPCardHeader>
            <div className="sap-card-header-content">
              <Cpu size={20} />
              <SAPCardTitle>System Resources</SAPCardTitle>
            </div>
            <SAPCardDescription>
              Real-time system resource utilization
            </SAPCardDescription>
          </SAPCardHeader>
          <SAPCardContent>
            <div className="sap-resource-grid">
              <div className="sap-resource-item">
                <div className="sap-resource-header">
                  <span style={{ fontWeight: 'var(--auth-font-medium)' }}>CPU Usage</span>
                  <SAPBadge
                    variant={
                      !systemResources?.cpu?.usage ? 'neutral' :
                        systemResources.cpu.usage > 80 ? 'error' :
                          systemResources.cpu.usage > 60 ? 'warning' : 'success'
                    }
                  >
                    {systemResources?.cpu?.usage?.toFixed(1) || '0'}%
                  </SAPBadge>
                </div>
                <div className="sap-progress-bar">
                  <div
                    className="sap-progress-fill"
                    style={{
                      width: `${systemResources?.cpu?.usage || 0}%`,
                      backgroundColor: !systemResources?.cpu?.usage ? 'var(--sap-neutral)' :
                        systemResources.cpu.usage > 80 ? 'var(--sap-error)' :
                          systemResources.cpu.usage > 60 ? 'var(--sap-warning)' : 'var(--sap-success)'
                    }}
                  ></div>
                </div>
                <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-500)' }}>
                  {systemResources?.cpu?.cores || 'N/A'} cores, {systemResources?.cpu?.load_average?.[0]?.toFixed(2) || '0.00'} load avg
                </div>
              </div>

              <div className="sap-resource-item">
                <div className="sap-resource-header">
                  <span style={{ fontWeight: 'var(--auth-font-medium)' }}>Memory Usage</span>
                  <SAPBadge
                    variant={
                      !systemResources?.memory?.percentage_used ? 'neutral' :
                        (systemResources.memory.percentage_used || 0) > 80 ? 'error' :
                          (systemResources.memory.percentage_used || 0) > 60 ? 'warning' : 'success'
                    }
                  >
                    {systemResources?.memory?.percentage_used?.toFixed(1) || '0'}%
                  </SAPBadge>
                </div>
                <div className="sap-progress-bar">
                  <div
                    className="sap-progress-fill"
                    style={{
                      width: `${systemResources?.memory?.percentage_used || 0}%`,
                      backgroundColor: !systemResources?.memory?.percentage_used ? 'var(--sap-neutral)' :
                        (systemResources.memory.percentage_used || 0) > 80 ? 'var(--sap-error)' :
                          (systemResources.memory.percentage_used || 0) > 60 ? 'var(--sap-warning)' : 'var(--sap-success)'
                    }}
                  ></div>
                </div>
                <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-500)' }}>
                  {systemResources?.memory?.used ? formatBytes(systemResources.memory.used) : '0 B'} /
                  {systemResources?.memory?.total ? formatBytes(systemResources.memory.total) : '0 B'}
                </div>
              </div>

              <div className="sap-resource-item">
                <div className="sap-resource-header">
                  <span style={{ fontWeight: 'var(--auth-font-medium)' }}>Disk Usage</span>
                  <SAPBadge
                    variant={
                      !systemResources?.disk?.percentage_used ? 'neutral' :
                        systemResources.disk.percentage_used > 80 ? 'error' :
                          systemResources.disk.percentage_used > 60 ? 'warning' : 'success'
                    }
                  >
                    {systemResources?.disk?.percentage_used?.toFixed(1) || '0'}%
                  </SAPBadge>
                </div>
                <div className="sap-progress-bar">
                  <div
                    className="sap-progress-fill"
                    style={{
                      width: `${systemResources?.disk?.percentage_used || 0}%`,
                      backgroundColor: !systemResources?.disk?.percentage_used ? 'var(--sap-neutral)' :
                        systemResources.disk.percentage_used > 80 ? 'var(--sap-error)' :
                          systemResources.disk.percentage_used > 60 ? 'var(--sap-warning)' : 'var(--sap-success)'
                    }}
                  ></div>
                </div>
                <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-500)' }}>
                  {systemResources?.disk ? formatBytes(systemResources.disk.used || 0) : '0 B'} /
                  {systemResources?.disk ? formatBytes(systemResources.disk.total || 0) : '0 B'}
                </div>
              </div>

              <div className="sap-resource-item">
                <div className="sap-resource-header">
                  <span style={{ fontWeight: 'var(--auth-font-medium)' }}>Network</span>
                  <SAPBadge variant="info">
                    {systemResources?.network?.interfaces?.[0]?.name || 'eth0'}
                  </SAPBadge>
                </div>
                <div className="sap-network-stats">
                  <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-500)' }}>
                    ↓ {formatBytes(systemResources?.network?.interfaces?.[0]?.rx_bytes || 0)}/s
                  </div>
                  <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-500)' }}>
                    ↑ {formatBytes(systemResources?.network?.interfaces?.[0]?.tx_bytes || 0)}/s
                  </div>
                </div>
                <div className="sap-progress-bar sap-progress-thin">
                  <div
                    className="sap-progress-fill"
                    style={{
                      width: systemResources?.network?.interfaces?.[0]?.rx_bytes ?
                        `${Math.min(100, ((systemResources.network.interfaces[0].rx_bytes || 0) / 1024 / 1024) * 10)}%` : '0%',
                      backgroundColor: 'var(--sap-info)'
                    }}
                  ></div>
                </div>
              </div>
            </div>
          </SAPCardContent>
        </SAPCard>

        {/* Slow Queries */}
        {slowQueries.length > 0 && (
          <SAPCard>
            <SAPCardHeader>
              <div className="sap-card-header-content">
                <Activity size={20} />
                <SAPCardTitle>Slow Queries</SAPCardTitle>
              </div>
              <SAPCardDescription>
                Recent slow database queries that may need optimization
              </SAPCardDescription>
            </SAPCardHeader>
            <SAPCardContent>
              <div className="sap-query-list">
                {slowQueries.map((query, index) => (
                  <div key={index} className="sap-query-item">
                    <div className="sap-query-header">
                      <code className="sap-code-block">
                        {query.query}
                      </code>
                      <SAPBadge variant="neutral">{query.execution_time}ms</SAPBadge>
                    </div>
                    <div className="sap-query-meta">
                      <span style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-500)' }}>
                        Rows examined: {query.rows_examined}
                      </span>
                      <span style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-500)' }}>
                        {new Date(query.timestamp).toLocaleString()}
                      </span>
                    </div>
                  </div>
                ))}
              </div>
            </SAPCardContent>
          </SAPCard>
        )}

        {/* Performance Actions */}
        <SAPCard>
          <SAPCardHeader>
            <div className="sap-card-header-content">
              <Activity size={20} />
              <SAPCardTitle>Performance Optimization</SAPCardTitle>
            </div>
            <SAPCardDescription>
              Tools and actions to improve system performance
            </SAPCardDescription>
          </SAPCardHeader>
          <SAPCardContent>
            <div className="sap-action-grid">
              <SAPButton
                variant="secondary"
                onClick={() => router.get('/admin/system/health')}
                icon={<Activity size={16} />}
              >
                System Health
              </SAPButton>

              <SAPButton
                variant="secondary"
                onClick={() => router.get('/admin/system/configuration')}
                icon={<Cpu size={16} />}
              >
                System Config
              </SAPButton>

              <SAPButton
                variant="secondary"
                onClick={() => router.get('/admin/system/database')}
                icon={<Database size={16} />}
              >
                Database Status
              </SAPButton>
            </div>
          </SAPCardContent>
        </SAPCard>
      </div>
    </DashboardLayout>
  );
}

export default SystemPerformance;