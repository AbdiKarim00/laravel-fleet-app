import React, { useState, useEffect } from 'react';
import { toast } from 'sonner';
import {
  SAPCard,
  SAPButton,
  SAPSelect,
  SAPBadge,
  SAPMetricTile,
} from '@/components/sap';
import {
  Search,
  TrendingUp,
  Users,
  Clock,
  Target,
  BarChart3,
  Activity,
  Zap,
  Database,
  RefreshCw,
} from 'lucide-react';

interface SearchAnalytics {
  total_searches: number;
  unique_users: number;
  avg_results_per_search: number;
  avg_execution_time: number;
  popular_search_terms: Array<{
    term: string;
    count: number;
  }>;
  popular_filters: Array<{
    type: string;
    value: string;
    count: number;
  }>;
  search_trends: Array<{
    date: string;
    searches: number;
    unique_users: number;
    avg_results: number;
    avg_time: number;
  }>;
  user_engagement: {
    repeat_users: number;
    avg_searches_per_user: number;
    search_abandonment_rate: number;
  };
  performance_metrics: {
    slow_queries_count: number;
    zero_result_searches: number;
    high_result_searches: number;
  };
}

interface SearchAnalyticsDashboardProps {
  className?: string;
}

export default function SearchAnalyticsDashboard({
  className = '',
}: SearchAnalyticsDashboardProps) {
  const [analytics, setAnalytics] = useState<SearchAnalytics | null>(null);
  const [isLoading, setIsLoading] = useState(true);
  const [timeRange, setTimeRange] = useState('30');
  const [refreshing, setRefreshing] = useState(false);

  useEffect(() => {
    loadAnalytics();
  }, [timeRange]);

  const loadAnalytics = async () => {
    try {
      setIsLoading(true);
      const response = await fetch(`/api/search-analytics/dashboard?days=${timeRange}`);
      const data = await response.json();

      if (data.success) {
        setAnalytics(data.data);
      } else {
        toast.error('Failed to load analytics data');
      }
    } catch (error) {
      toast.error('Failed to load analytics data');
    } finally {
      setIsLoading(false);
    }
  };

  const handleRefresh = async () => {
    setRefreshing(true);
    await loadAnalytics();
    setRefreshing(false);
    toast.success('Analytics data refreshed');
  };

  const formatNumber = (num: number): string => {
    if (num >= 1000000) {
      return (num / 1000000).toFixed(1) + 'M';
    } else if (num >= 1000) {
      return (num / 1000).toFixed(1) + 'K';
    }
    return num.toString();
  };

  const formatTime = (ms: number): string => {
    if (ms < 1000) {
      return `${Math.round(ms)}ms`;
    }
    return `${(ms / 1000).toFixed(1)}s`;
  };

  const formatPercentage = (value: number): string => {
    return `${(value * 100).toFixed(1)}%`;
  };

  if (isLoading) {
    return (
      <div className={`search-analytics-dashboard ${className}`}>
        <SAPCard>
          <div style={{
            display: 'flex',
            justifyContent: 'center',
            alignItems: 'center',
            padding: 'var(--sap-space-xl)',
            color: 'var(--auth-gray-500)',
          }}>
            <RefreshCw size={24} style={{ animation: 'spin 1s linear infinite', marginRight: 'var(--sap-space-sm)' }} />
            Loading analytics data...
          </div>
        </SAPCard>
      </div>
    );
  }

  if (!analytics) {
    return (
      <div className={`search-analytics-dashboard ${className}`}>
        <SAPCard>
          <div style={{
            textAlign: 'center',
            padding: 'var(--sap-space-xl)',
            color: 'var(--auth-gray-500)',
          }}>
            No analytics data available
          </div>
        </SAPCard>
      </div>
    );
  }

  return (
    <div className={`search-analytics-dashboard ${className}`}>
      {/* Header */}
      <div style={{
        display: 'flex',
        justifyContent: 'space-between',
        alignItems: 'center',
        marginBottom: 'var(--sap-space-lg)',
      }}>
        <div>
          <h2 style={{
            margin: 0,
            fontSize: 'var(--sap-font-heading-2)',
            fontWeight: 'var(--auth-font-semibold)',
            color: 'var(--auth-gray-800)',
          }}>
            Search Analytics Dashboard
          </h2>
          <p style={{
            margin: 'var(--sap-space-xs) 0 0 0',
            fontSize: 'var(--sap-font-body)',
            color: 'var(--auth-gray-600)',
          }}>
            Monitor search performance and user behavior patterns
          </p>
        </div>

        <div style={{ display: 'flex', gap: 'var(--sap-space-sm)', alignItems: 'center' }}>
          <SAPSelect
            value={timeRange}
            onChange={setTimeRange}
            options={[
              { value: '7', label: 'Last 7 days' },
              { value: '30', label: 'Last 30 days' },
              { value: '90', label: 'Last 90 days' },
              { value: '365', label: 'Last year' },
            ]}
          />
          <SAPButton
            variant="secondary"
            onClick={handleRefresh}
            disabled={refreshing}
            icon={<RefreshCw size={16} style={{ animation: refreshing ? 'spin 1s linear infinite' : 'none' }} />}
          >
            Refresh
          </SAPButton>
        </div>
      </div>

      {/* Key Metrics */}
      <div className="sap-metrics-grid" style={{ marginBottom: 'var(--sap-space-lg)' }}>
        <SAPMetricTile
          title="Total Searches"
          value={formatNumber(analytics.total_searches)}
          icon={<Search size={16} />}
          variant="primary"
        />

        <SAPMetricTile
          title="Unique Users"
          value={formatNumber(analytics.unique_users)}
          icon={<Users size={16} />}
          variant="success"
        />

        <SAPMetricTile
          title="Avg Results"
          value={analytics.avg_results_per_search.toFixed(1)}
          icon={<Target size={16} />}
          variant="neutral"
        />

        <SAPMetricTile
          title="Avg Response Time"
          value={formatTime(analytics.avg_execution_time)}
          icon={<Clock size={16} />}
          variant="warning"
        />
      </div>

      <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 'var(--sap-space-lg)', marginBottom: 'var(--sap-space-lg)' }}>
        {/* Popular Search Terms */}
        <SAPCard
          title="Popular Search Terms"
          subtitle="Most frequently searched terms"
        >
          <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}>
            {analytics.popular_search_terms.slice(0, 10).map((term, index) => (
              <div
                key={index}
                style={{
                  display: 'flex',
                  justifyContent: 'space-between',
                  alignItems: 'center',
                  padding: 'var(--sap-space-sm)',
                  backgroundColor: index % 2 === 0 ? 'var(--sap-background-level-1)' : 'transparent',
                  borderRadius: 'var(--sap-border-radius-sm)',
                }}
              >
                <span style={{
                  fontWeight: 'var(--auth-font-medium)',
                  color: 'var(--auth-gray-700)',
                }}>
                  {term.term}
                </span>
                <SAPBadge variant="neutral">
                  {formatNumber(term.count)}
                </SAPBadge>
              </div>
            ))}
          </div>
        </SAPCard>

        {/* Popular Filters */}
        <SAPCard
          title="Popular Filters"
          subtitle="Most commonly used search filters"
        >
          <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}>
            {analytics.popular_filters.slice(0, 10).map((filter, index) => (
              <div
                key={index}
                style={{
                  display: 'flex',
                  justifyContent: 'space-between',
                  alignItems: 'center',
                  padding: 'var(--sap-space-sm)',
                  backgroundColor: index % 2 === 0 ? 'var(--sap-background-level-1)' : 'transparent',
                  borderRadius: 'var(--sap-border-radius-sm)',
                }}
              >
                <div>
                  <div style={{
                    fontWeight: 'var(--auth-font-medium)',
                    color: 'var(--auth-gray-700)',
                  }}>
                    {filter.value}
                  </div>
                  <div style={{
                    fontSize: 'var(--sap-font-caption)',
                    color: 'var(--auth-gray-500)',
                    textTransform: 'capitalize',
                  }}>
                    {filter.type}
                  </div>
                </div>
                <SAPBadge variant="secondary">
                  {formatNumber(filter.count)}
                </SAPBadge>
              </div>
            ))}
          </div>
        </SAPCard>
      </div>

      <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 'var(--sap-space-lg)' }}>
        {/* User Engagement */}
        <SAPCard
          title="User Engagement"
          subtitle="User behavior and engagement metrics"
        >
          <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-md)' }}>
            <div style={{
              display: 'flex',
              justifyContent: 'space-between',
              alignItems: 'center',
              padding: 'var(--sap-space-md)',
              backgroundColor: 'var(--sap-background-level-1)',
              borderRadius: 'var(--sap-border-radius)',
            }}>
              <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
                <Users size={16} style={{ color: 'var(--sap-text-primary)' }} />
                <span>Repeat Users</span>
              </div>
              <span style={{ fontWeight: 'var(--auth-font-semibold)' }}>
                {formatNumber(analytics.user_engagement.repeat_users)}
              </span>
            </div>

            <div style={{
              display: 'flex',
              justifyContent: 'space-between',
              alignItems: 'center',
              padding: 'var(--sap-space-md)',
              backgroundColor: 'var(--sap-background-level-1)',
              borderRadius: 'var(--sap-border-radius)',
            }}>
              <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
                <Activity size={16} style={{ color: 'var(--sap-text-success)' }} />
                <span>Avg Searches/User</span>
              </div>
              <span style={{ fontWeight: 'var(--auth-font-semibold)' }}>
                {analytics.user_engagement.avg_searches_per_user.toFixed(1)}
              </span>
            </div>

            <div style={{
              display: 'flex',
              justifyContent: 'space-between',
              alignItems: 'center',
              padding: 'var(--sap-space-md)',
              backgroundColor: 'var(--sap-background-level-1)',
              borderRadius: 'var(--sap-border-radius)',
            }}>
              <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
                <TrendingUp size={16} style={{ color: 'var(--sap-text-warning)' }} />
                <span>Abandonment Rate</span>
              </div>
              <span style={{ fontWeight: 'var(--auth-font-semibold)' }}>
                {formatPercentage(analytics.user_engagement.search_abandonment_rate)}
              </span>
            </div>
          </div>
        </SAPCard>

        {/* Performance Metrics */}
        <SAPCard
          title="Performance Metrics"
          subtitle="Search performance and optimization insights"
        >
          <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-md)' }}>
            <div style={{
              display: 'flex',
              justifyContent: 'space-between',
              alignItems: 'center',
              padding: 'var(--sap-space-md)',
              backgroundColor: 'var(--sap-background-level-1)',
              borderRadius: 'var(--sap-border-radius)',
            }}>
              <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
                <Clock size={16} style={{ color: 'var(--sap-text-error)' }} />
                <span>Slow Queries</span>
              </div>
              <SAPBadge variant={analytics.performance_metrics.slow_queries_count > 0 ? 'error' : 'success'}>
                {formatNumber(analytics.performance_metrics.slow_queries_count)}
              </SAPBadge>
            </div>

            <div style={{
              display: 'flex',
              justifyContent: 'space-between',
              alignItems: 'center',
              padding: 'var(--sap-space-md)',
              backgroundColor: 'var(--sap-background-level-1)',
              borderRadius: 'var(--sap-border-radius)',
            }}>
              <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
                <Target size={16} style={{ color: 'var(--sap-text-warning)' }} />
                <span>Zero Results</span>
              </div>
              <SAPBadge variant={analytics.performance_metrics.zero_result_searches > 0 ? 'warning' : 'success'}>
                {formatNumber(analytics.performance_metrics.zero_result_searches)}
              </SAPBadge>
            </div>

            <div style={{
              display: 'flex',
              justifyContent: 'space-between',
              alignItems: 'center',
              padding: 'var(--sap-space-md)',
              backgroundColor: 'var(--sap-background-level-1)',
              borderRadius: 'var(--sap-border-radius)',
            }}>
              <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
                <Database size={16} style={{ color: 'var(--sap-text-primary)' }} />
                <span>High Result Queries</span>
              </div>
              <span style={{ fontWeight: 'var(--auth-font-semibold)' }}>
                {formatNumber(analytics.performance_metrics.high_result_searches)}
              </span>
            </div>
          </div>
        </SAPCard>
      </div>

      <style jsx>{`
        @keyframes spin {
          from { transform: rotate(0deg); }
          to { transform: rotate(360deg); }
        }
      `}</style>
    </div>
  );
}