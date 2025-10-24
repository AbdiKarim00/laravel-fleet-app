import React, { useState } from 'react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { Head, router } from '@inertiajs/react';
import { PageProps } from '@/types';
import ExportButton from '@/components/common/ExportButton';
// Using SAP design system components instead of shadcn
import {
  Activity,
  Zap,
  Database,
  RefreshCw,
  Download,
  TrendingUp,
  Clock,
  MemoryStick,
  Cpu,
} from 'lucide-react';
// Using SAP progress bars instead

interface PerformanceData {
  response_times: {
    current: {
      database_ms: number;
      cache_ms: number;
      api_ms: number;
    };
    averages: {
      database_24h: number;
      cache_24h: number;
      api_24h: number;
    };
    status: string;
  };
  database_performance: {
    performance_score: number;
    connection_pool: {
      current: number;
      max: number;
      usage_percent: number;
    };
    database_size: {
      total_mb: number;
      data_mb: number;
      index_mb: number;
    };
    slow_queries: Array<{
      query: string;
      avg_time_ms: number;
      calls: number;
    }>;
    recommendations: string[];
  };
  memory_usage: {
    current: {
      used_bytes: number;
      peak_bytes: number;
      limit_bytes: number;
      usage_percent: number;
    };
    breakdown: {
      php_memory: number;
      database_cache: number;
      session_data: number;
      application_data: number;
    };
    recommendations: string[];
    status: string;
  };
  cpu_utilization: {
    current: {
      usage_percent: number;
      load_average: {
        '1min': number;
        '5min': number;
        '15min': number;
      };
      cores: number;
    };
    recommendations: string[];
    status: string;
  };
  performance_trends: Array<{
    date: string;
    avg_response_time: number;
    session_count: number;
    performance_score: number;
  }>;
}

interface PerformanceReportsProps extends PageProps {
  performanceData: PerformanceData;
  lastUpdated: string;
  error?: string;
}

export default function PerformanceReports({
  auth,
  performanceData,
  lastUpdated,
  error,
}: PerformanceReportsProps) {
  const [isRefreshing, setIsRefreshing] = useState(false);

  const handleRefresh = () => {
    setIsRefreshing(true);
    router.reload({
      onFinish: () => setIsRefreshing(false),
    });
  };

  return (
    <DashboardLayout
      title='Performance Reports'
      subtitle='Monitor system performance metrics and optimization'
      breadcrumbs={[
        { label: 'Admin', href: '/admin' },
        { label: 'Reports', href: '/admin/reports' },
        { label: 'Performance Reports' },
      ]}
      actions={
        <div className='sap-action-grid'>
          <button
            onClick={handleRefresh}
            disabled={isRefreshing}
            className='sap-btn sap-btn-secondary'
          >
            <RefreshCw size={16} className={isRefreshing ? 'animate-spin' : ''} />
            {isRefreshing ? 'Refreshing...' : 'Refresh'}
          </button>
          <ExportButton
            reportType='Performance'
            exportEndpoint='/admin/reports/performance/export'
            availableSections={[
              {
                key: 'response_times',
                label: 'Response Times',
                description: 'Database, cache, and API response time metrics',
              },
              {
                key: 'database_performance',
                label: 'Database Performance',
                description: 'Connection pool, query performance, and optimization recommendations',
              },
              {
                key: 'memory_usage',
                label: 'Memory Usage',
                description: 'Memory allocation, usage patterns, and recommendations',
              },
              {
                key: 'cpu_utilization',
                label: 'CPU Utilization',
                description: 'CPU usage, load averages, and system performance',
              },
            ]}
          />
        </div>
      }
    >
      <Head title='Performance Reports - Admin' />

      <div className='sap-page-content'>
        {error && (
          <div className='sap-card'>
            <div className='sap-card-header'>
              <div className='sap-card-header-content'>
                <Activity size={20} />
                <div className='sap-card-title' style={{ color: 'var(--auth-error)' }}>
                  Error Loading Performance Reports
                </div>
              </div>
            </div>
            <div className='sap-card-content'>
              <p style={{ color: 'var(--auth-error)', fontSize: 'var(--sap-font-body)' }}>
                {error}
              </p>
            </div>
          </div>
        )}

        {performanceData && (
          <>
            {/* Response Times */}
            <div className='sap-card'>
              <div className='sap-card-header'>
                <div className='sap-card-header-content'>
                  <Clock size={20} />
                  <div className='sap-card-title'>Response Times</div>
                </div>
              </div>
              <div className='sap-card-content'>
                <div className='sap-card-grid'>
                  <div>
                    <h4
                      className='font-medium mb-3'
                      style={{ fontSize: 'var(--sap-font-body)', color: 'var(--auth-gray-800)' }}
                    >
                      Current Response Times
                    </h4>
                    <div className='sap-detail-list'>
                      <div className='sap-detail-item'>
                        <span>Database</span>
                        <span
                          className={`sap-badge ${performanceData.response_times.current.database_ms < 100 ? 'success' : 'error'}`}
                        >
                          {performanceData.response_times.current.database_ms}ms
                        </span>
                      </div>
                      <div className='sap-detail-item'>
                        <span>Cache</span>
                        <span
                          className={`sap-badge ${performanceData.response_times.current.cache_ms < 50 ? 'success' : 'error'}`}
                        >
                          {performanceData.response_times.current.cache_ms}ms
                        </span>
                      </div>
                      <div className='sap-detail-item'>
                        <span>API</span>
                        <span
                          className={`sap-badge ${performanceData.response_times.current.api_ms < 200 ? 'success' : 'error'}`}
                        >
                          {performanceData.response_times.current.api_ms}ms
                        </span>
                      </div>
                    </div>
                  </div>
                  <div>
                    <h4
                      className='font-medium mb-3'
                      style={{ fontSize: 'var(--sap-font-body)', color: 'var(--auth-gray-800)' }}
                    >
                      24-Hour Averages
                    </h4>
                    <div className='sap-detail-list'>
                      <div className='sap-detail-item'>
                        <span>Database</span>
                        <span className='sap-detail-value'>
                          {performanceData.response_times.averages.database_24h}ms
                        </span>
                      </div>
                      <div className='sap-detail-item'>
                        <span>Cache</span>
                        <span className='sap-detail-value'>
                          {performanceData.response_times.averages.cache_24h}ms
                        </span>
                      </div>
                      <div className='sap-detail-item'>
                        <span>API</span>
                        <span className='sap-detail-value'>
                          {performanceData.response_times.averages.api_24h}ms
                        </span>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            {/* Database Performance */}
            <div className='sap-card'>
              <div className='sap-card-header'>
                <div className='sap-card-header-content'>
                  <Database size={20} />
                  <div>
                    <div className='sap-card-title'>Database Performance</div>
                    <div className='sap-card-subtitle'>
                      Database optimization insights and connection statistics
                    </div>
                  </div>
                </div>
              </div>
              <div className='sap-card-content'>
                <div className='sap-card-grid'>
                  <div>
                    <div
                      className='sap-metric-tile primary'
                      style={{ textAlign: 'center', marginBottom: 'var(--sap-space-lg)' }}
                    >
                      <div
                        style={{
                          fontSize: 'var(--sap-font-header-2)',
                          fontWeight: 'var(--auth-font-bold)',
                          color: 'var(--auth-primary)',
                          marginBottom: 'var(--sap-space-xs)',
                        }}
                      >
                        {performanceData.database_performance.performance_score}
                      </div>
                      <div
                        style={{
                          fontSize: 'var(--sap-font-caption)',
                          color: 'var(--auth-gray-600)',
                        }}
                      >
                        Performance Score
                      </div>
                    </div>

                    <h4
                      className='font-medium mb-3'
                      style={{ fontSize: 'var(--sap-font-body)', color: 'var(--auth-gray-800)' }}
                    >
                      Connection Pool
                    </h4>
                    <div className='sap-detail-list'>
                      <div className='sap-detail-item'>
                        <span>Current</span>
                        <span className='sap-detail-value'>
                          {performanceData.database_performance.connection_pool.current}
                        </span>
                      </div>
                      <div className='sap-detail-item'>
                        <span>Maximum</span>
                        <span className='sap-detail-value'>
                          {performanceData.database_performance.connection_pool.max}
                        </span>
                      </div>
                      <div className='sap-detail-item'>
                        <span>Usage</span>
                        <span
                          className={`sap-badge ${performanceData.database_performance.connection_pool.usage_percent > 80 ? 'error' : 'success'}`}
                        >
                          {performanceData.database_performance.connection_pool.usage_percent}%
                        </span>
                      </div>
                    </div>
                  </div>

                  <div>
                    <h4
                      className='font-medium mb-3'
                      style={{ fontSize: 'var(--sap-font-body)', color: 'var(--auth-gray-800)' }}
                    >
                      Database Size
                    </h4>
                    <div
                      className='sap-detail-list'
                      style={{ marginBottom: 'var(--sap-space-lg)' }}
                    >
                      <div className='sap-detail-item'>
                        <span>Total Size</span>
                        <span className='sap-detail-value'>
                          {performanceData.database_performance.database_size.total_mb} MB
                        </span>
                      </div>
                      <div className='sap-detail-item'>
                        <span>Data</span>
                        <span className='sap-detail-value'>
                          {performanceData.database_performance.database_size.data_mb} MB
                        </span>
                      </div>
                      <div className='sap-detail-item'>
                        <span>Indexes</span>
                        <span className='sap-detail-value'>
                          {performanceData.database_performance.database_size.index_mb} MB
                        </span>
                      </div>
                    </div>

                    {performanceData.database_performance.slow_queries.length > 0 && (
                      <div>
                        <h4
                          className='font-medium mb-3'
                          style={{
                            fontSize: 'var(--sap-font-body)',
                            color: 'var(--auth-gray-800)',
                          }}
                        >
                          Slow Queries
                        </h4>
                        <div className='sap-query-list'>
                          {performanceData.database_performance.slow_queries
                            .slice(0, 3)
                            .map((query, index) => (
                              <div key={index} className='sap-query-item'>
                                <div className='sap-code-block'>{query.query}</div>
                                <div className='sap-query-meta'>
                                  <span>{query.avg_time_ms}ms avg</span>
                                  <span>{query.calls} calls</span>
                                </div>
                              </div>
                            ))}
                        </div>
                      </div>
                    )}
                  </div>
                </div>

                {performanceData.database_performance.recommendations.length > 0 && (
                  <div
                    style={{
                      marginTop: 'var(--sap-space-lg)',
                      padding: 'var(--sap-space-lg)',
                      background: 'var(--auth-info-light)',
                      border: '1px solid var(--auth-info)',
                      borderRadius: 'var(--sap-border-radius-medium)',
                    }}
                  >
                    <h4
                      className='font-medium mb-2'
                      style={{ fontSize: 'var(--sap-font-body)', color: 'var(--auth-gray-800)' }}
                    >
                      Recommendations
                    </h4>
                    <ul
                      style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-700)' }}
                    >
                      {performanceData.database_performance.recommendations.map((rec, index) => (
                        <li
                          key={index}
                          style={{
                            display: 'flex',
                            alignItems: 'flex-start',
                            marginBottom: 'var(--sap-space-xs)',
                          }}
                        >
                          <span
                            style={{
                              color: 'var(--auth-info)',
                              marginRight: 'var(--sap-space-xs)',
                            }}
                          >
                            •
                          </span>
                          {rec}
                        </li>
                      ))}
                    </ul>
                  </div>
                )}
              </div>
            </div>

            {/* Memory Usage */}
            <div className='sap-card'>
              <div className='sap-card-header'>
                <div className='sap-card-header-content'>
                  <MemoryStick size={20} />
                  <div>
                    <div className='sap-card-title'>Memory Usage</div>
                    <div className='sap-card-subtitle'>
                      Memory allocation patterns and usage analysis
                    </div>
                  </div>
                </div>
              </div>
              <div className='sap-card-content'>
                <div className='sap-card-grid'>
                  <div>
                    <h4
                      className='font-medium mb-3'
                      style={{ fontSize: 'var(--sap-font-body)', color: 'var(--auth-gray-800)' }}
                    >
                      Current Usage
                    </h4>
                    <div className='sap-resource-item'>
                      <div className='sap-resource-header'>
                        <div className='sap-detail-list'>
                          <div className='sap-detail-item'>
                            <span>Used Memory</span>
                            <span className='sap-detail-value'>
                              {Math.round(
                                performanceData.memory_usage.current.used_bytes / (1024 * 1024)
                              )}{' '}
                              MB
                            </span>
                          </div>
                          <div className='sap-detail-item'>
                            <span>Memory Limit</span>
                            <span className='sap-detail-value'>
                              {Math.round(
                                performanceData.memory_usage.current.limit_bytes / (1024 * 1024)
                              )}{' '}
                              MB
                            </span>
                          </div>
                        </div>
                        <div
                          className='sap-progress-bar'
                          style={{ marginTop: 'var(--sap-space-md)' }}
                        >
                          <div
                            className='sap-progress-fill'
                            style={{
                              width: `${performanceData.memory_usage.current.usage_percent}%`,
                              backgroundColor:
                                performanceData.memory_usage.current.usage_percent > 80
                                  ? 'var(--auth-error)'
                                  : performanceData.memory_usage.current.usage_percent > 60
                                    ? 'var(--auth-warning)'
                                    : 'var(--auth-success)',
                            }}
                          ></div>
                        </div>
                        <div
                          style={{
                            textAlign: 'center',
                            fontSize: 'var(--sap-font-caption)',
                            color: 'var(--auth-gray-600)',
                            marginTop: 'var(--sap-space-xs)',
                          }}
                        >
                          {performanceData.memory_usage.current.usage_percent}% used
                        </div>
                      </div>
                    </div>
                  </div>

                  <div>
                    <h4
                      className='font-medium mb-3'
                      style={{ fontSize: 'var(--sap-font-body)', color: 'var(--auth-gray-800)' }}
                    >
                      Memory Breakdown
                    </h4>
                    <div className='sap-detail-list'>
                      <div className='sap-detail-item'>
                        <span>PHP Memory</span>
                        <span className='sap-detail-value'>
                          {Math.round(
                            performanceData.memory_usage.breakdown.php_memory / (1024 * 1024)
                          )}{' '}
                          MB
                        </span>
                      </div>
                      <div className='sap-detail-item'>
                        <span>Database Cache</span>
                        <span className='sap-detail-value'>
                          {Math.round(
                            performanceData.memory_usage.breakdown.database_cache / (1024 * 1024)
                          )}{' '}
                          MB
                        </span>
                      </div>
                      <div className='sap-detail-item'>
                        <span>Session Data</span>
                        <span className='sap-detail-value'>
                          {Math.round(
                            performanceData.memory_usage.breakdown.session_data / (1024 * 1024)
                          )}{' '}
                          MB
                        </span>
                      </div>
                      <div className='sap-detail-item'>
                        <span>Application Data</span>
                        <span className='sap-detail-value'>
                          {Math.round(
                            performanceData.memory_usage.breakdown.application_data / (1024 * 1024)
                          )}{' '}
                          MB
                        </span>
                      </div>
                    </div>
                  </div>
                </div>

                {performanceData.memory_usage.recommendations.length > 0 && (
                  <div
                    style={{
                      marginTop: 'var(--sap-space-lg)',
                      padding: 'var(--sap-space-lg)',
                      background: 'var(--auth-accent-light)',
                      border: '1px solid var(--auth-accent)',
                      borderRadius: 'var(--sap-border-radius-medium)',
                    }}
                  >
                    <h4
                      className='font-medium mb-2'
                      style={{ fontSize: 'var(--sap-font-body)', color: 'var(--auth-gray-800)' }}
                    >
                      Memory Recommendations
                    </h4>
                    <ul
                      style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-700)' }}
                    >
                      {performanceData.memory_usage.recommendations.map((rec, index) => (
                        <li
                          key={index}
                          style={{
                            display: 'flex',
                            alignItems: 'flex-start',
                            marginBottom: 'var(--sap-space-xs)',
                          }}
                        >
                          <span
                            style={{
                              color: 'var(--auth-accent)',
                              marginRight: 'var(--sap-space-xs)',
                            }}
                          >
                            •
                          </span>
                          {rec}
                        </li>
                      ))}
                    </ul>
                  </div>
                )}
              </div>
            </div>

            {/* CPU Utilization */}
            <div className='sap-card'>
              <div className='sap-card-header'>
                <div className='sap-card-header-content'>
                  <Cpu size={20} />
                  <div>
                    <div className='sap-card-title'>CPU Utilization</div>
                    <div className='sap-card-subtitle'>
                      Processing load analysis and system performance
                    </div>
                  </div>
                </div>
              </div>
              <div className='sap-card-content'>
                <div className='sap-card-grid'>
                  <div>
                    <div
                      className='sap-metric-tile'
                      style={{ textAlign: 'center', marginBottom: 'var(--sap-space-lg)' }}
                    >
                      <div
                        style={{
                          fontSize: 'var(--sap-font-header-2)',
                          fontWeight: 'var(--auth-font-bold)',
                          marginBottom: 'var(--sap-space-xs)',
                          color:
                            performanceData.cpu_utilization.current.usage_percent > 80
                              ? 'var(--auth-error)'
                              : performanceData.cpu_utilization.current.usage_percent > 60
                                ? 'var(--auth-warning)'
                                : 'var(--auth-success)',
                        }}
                      >
                        {performanceData.cpu_utilization.current.usage_percent}%
                      </div>
                      <div
                        style={{
                          fontSize: 'var(--sap-font-caption)',
                          color: 'var(--auth-gray-600)',
                        }}
                      >
                        CPU Usage
                      </div>
                    </div>

                    <h4
                      className='font-medium mb-3'
                      style={{ fontSize: 'var(--sap-font-body)', color: 'var(--auth-gray-800)' }}
                    >
                      System Info
                    </h4>
                    <div className='sap-detail-list'>
                      <div className='sap-detail-item'>
                        <span>CPU Cores</span>
                        <span className='sap-detail-value'>
                          {performanceData.cpu_utilization.current.cores}
                        </span>
                      </div>
                      <div className='sap-detail-item'>
                        <span>Status</span>
                        <span
                          className={`sap-badge ${
                            performanceData.cpu_utilization.status === 'good'
                              ? 'success'
                              : performanceData.cpu_utilization.status === 'warning'
                                ? 'warning'
                                : 'error'
                          }`}
                        >
                          {performanceData.cpu_utilization.status}
                        </span>
                      </div>
                    </div>
                  </div>

                  <div>
                    <h4
                      className='font-medium mb-3'
                      style={{ fontSize: 'var(--sap-font-body)', color: 'var(--auth-gray-800)' }}
                    >
                      Load Average
                    </h4>
                    <div className='sap-detail-list'>
                      <div className='sap-detail-item'>
                        <span>1 minute</span>
                        <span className='sap-detail-value'>
                          {performanceData.cpu_utilization.current.load_average['1min']}
                        </span>
                      </div>
                      <div className='sap-detail-item'>
                        <span>5 minutes</span>
                        <span className='sap-detail-value'>
                          {performanceData.cpu_utilization.current.load_average['5min']}
                        </span>
                      </div>
                      <div className='sap-detail-item'>
                        <span>15 minutes</span>
                        <span className='sap-detail-value'>
                          {performanceData.cpu_utilization.current.load_average['15min']}
                        </span>
                      </div>
                    </div>
                  </div>
                </div>

                {performanceData.cpu_utilization.recommendations.length > 0 && (
                  <div
                    style={{
                      marginTop: 'var(--sap-space-lg)',
                      padding: 'var(--sap-space-lg)',
                      background: 'var(--auth-warning-light)',
                      border: '1px solid var(--auth-warning)',
                      borderRadius: 'var(--sap-border-radius-medium)',
                    }}
                  >
                    <h4
                      className='font-medium mb-2'
                      style={{ fontSize: 'var(--sap-font-body)', color: 'var(--auth-gray-800)' }}
                    >
                      CPU Recommendations
                    </h4>
                    <ul
                      style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-700)' }}
                    >
                      {performanceData.cpu_utilization.recommendations.map((rec, index) => (
                        <li
                          key={index}
                          style={{
                            display: 'flex',
                            alignItems: 'flex-start',
                            marginBottom: 'var(--sap-space-xs)',
                          }}
                        >
                          <span
                            style={{
                              color: 'var(--auth-warning)',
                              marginRight: 'var(--sap-space-xs)',
                            }}
                          >
                            •
                          </span>
                          {rec}
                        </li>
                      ))}
                    </ul>
                  </div>
                )}
              </div>
            </div>

            {/* Performance Trends */}
            {performanceData.performance_trends.length > 0 && (
              <div className='sap-card'>
                <div className='sap-card-header'>
                  <div className='sap-card-header-content'>
                    <TrendingUp size={20} />
                    <div>
                      <div className='sap-card-title'>Performance Trends</div>
                      <div className='sap-card-subtitle'>7-day performance trend analysis</div>
                    </div>
                  </div>
                </div>
                <div className='sap-card-content'>
                  <div className='sap-resource-grid'>
                    {performanceData.performance_trends.map((trend, index) => (
                      <div key={index} className='sap-resource-item'>
                        <div className='sap-resource-header'>
                          <div>
                            <div
                              style={{
                                fontSize: 'var(--sap-font-body)',
                                fontWeight: 'var(--auth-font-medium)',
                                color: 'var(--auth-gray-900)',
                              }}
                            >
                              {trend.date}
                            </div>
                            <div
                              style={{
                                fontSize: 'var(--sap-font-caption)',
                                color: 'var(--auth-gray-600)',
                              }}
                            >
                              {trend.session_count} sessions
                            </div>
                          </div>
                          <div style={{ textAlign: 'right' }}>
                            <div className='sap-detail-value'>{trend.avg_response_time}ms</div>
                            <div style={{ marginTop: 'var(--sap-space-xs)' }}>
                              <span
                                className={`sap-badge ${trend.performance_score > 80 ? 'success' : 'neutral'}`}
                              >
                                Score: {trend.performance_score}
                              </span>
                            </div>
                          </div>
                        </div>
                      </div>
                    ))}
                  </div>
                </div>
              </div>
            )}
          </>
        )}

        {!performanceData && !error && (
          <div className='sap-card'>
            <div className='sap-card-header'>
              <div className='sap-card-header-content'>
                <Activity size={20} />
                <div className='sap-card-title'>Performance Reports</div>
              </div>
            </div>
            <div className='sap-card-content'>
              <div className='sap-table-empty'>
                <Activity size={48} className='sap-table-empty-icon' />
                <p className='sap-table-empty-message'>Performance data not available</p>
              </div>
            </div>
          </div>
        )}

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
