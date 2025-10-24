import React, { useState } from 'react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { Head, router } from '@inertiajs/react';
import { PageProps } from '@/types';
import { 
  SAPCard, 
  SAPButton, 
  SAPBadge,
  SAPMetricTile
} from '@/components/sap';
import { Database, Activity, Clock, RefreshCw, HardDrive, Server, DatabaseZap } from 'lucide-react';

interface DatabaseProps extends PageProps {
  databaseMetrics: any;
  lastUpdated: string;
}

export default function DatabaseMonitoring({ auth, databaseMetrics, lastUpdated }: DatabaseProps) {
  const [isRefreshing, setIsRefreshing] = useState(false);

  const handleRefresh = () => {
    setIsRefreshing(true);
    router.reload({
      onFinish: () => setIsRefreshing(false),
    });
  };

  // Calculate database health status
  const getDatabaseHealthStatus = () => {
    if (!databaseMetrics) return 'error';
    
    const { connection, query_performance } = databaseMetrics;
    if (!connection || !query_performance) return 'warning';
    
    // Simple health check - adjust thresholds as needed
    if (query_performance > 1000) return 'error'; // Slow queries
    if (query_performance > 500) return 'warning';
    return 'success';
  };

  return (
    <DashboardLayout
      title="Database Status"
      subtitle="Monitor database performance and health"
      breadcrumbs={[
        { label: 'Admin', href: '/admin' },
        { label: 'System', href: '/admin/system' },
        { label: 'Database' }
      ]}
      actions={
        <SAPButton 
          onClick={handleRefresh}
          loading={isRefreshing}
          variant="ghost"
          icon={<RefreshCw className={`h-4 w-4 ${isRefreshing ? 'animate-spin' : ''}`} />}
        >
          {isRefreshing ? 'Refreshing...' : 'Refresh'}
        </SAPButton>
      }
    >
      <Head title="Database Status - Admin" />
      
      <div className="space-y-6">
        {/* Database Health Overview */}
        <div className="grid grid-cols-1 md:grid-cols-4 gap-4">
          <SAPMetricTile
            title="Database Status"
            value={databaseMetrics?.connection ? 'Connected' : 'Disconnected'}
            icon={<Database className="h-5 w-5" />}
            variant={databaseMetrics?.connection ? 'success' : 'error'}
            subtitle={databaseMetrics?.connection?.driver || 'N/A'}
          />
          
          <SAPMetricTile
            title="Query Performance"
            value={databaseMetrics?.query_performance ? `${databaseMetrics.query_performance}ms` : 'N/A'}
            icon={<Clock className="h-5 w-5" />}
            variant={getDatabaseHealthStatus()}
            subtitle="Avg. query time"
          />
          
          <SAPMetricTile
            title="Total Tables"
            value={databaseMetrics?.tables ? Object.keys(databaseMetrics.tables).length.toString() : '0'}
            icon={<HardDrive className="h-5 w-5" />}
            variant="info"
            subtitle="In database"
          />
          
          <SAPMetricTile
            title="Last Updated"
            value={new Date(lastUpdated).toLocaleTimeString()}
            icon={<RefreshCw className="h-5 w-5" />}
            variant="neutral"
            subtitle={new Date(lastUpdated).toLocaleDateString()}
          />
        </div>

        {/* Database Connection Details */}
        <SAPCard
          title="Connection Details"
          icon={<Server className="h-5 w-5" />}
          className="mt-6"
        >
          {databaseMetrics?.connection ? (
            <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
              <SAPCard className="bg-background">
                <div className="text-sm text-muted-foreground">Driver</div>
                <div className="font-medium">{databaseMetrics.connection.driver}</div>
              </SAPCard>
              
              <SAPCard className="bg-background">
                <div className="text-sm text-muted-foreground">Database</div>
                <div className="font-medium">{databaseMetrics.connection.database}</div>
              </SAPCard>
              
              <SAPCard className="bg-background">
                <div className="text-sm text-muted-foreground">Version</div>
                <div className="font-medium">{databaseMetrics.connection.version}</div>
              </SAPCard>
              
              <SAPCard className="md:col-span-3 bg-background">
                <div className="text-sm text-muted-foreground mb-2">Connection String</div>
                <div className="font-mono text-sm p-2 bg-muted/50 rounded">
                  {databaseMetrics.connection.host}:{databaseMetrics.connection.port}/{databaseMetrics.connection.database}
                </div>
              </SAPCard>
            </div>
          ) : (
            <div className="text-center py-8">
              <Database className="h-12 w-12 mx-auto text-muted-foreground mb-4" />
              <p className="text-muted-foreground">Database metrics not available</p>
              <SAPButton 
                onClick={handleRefresh}
                loading={isRefreshing}
                className="mt-4"
                variant="outline"
              >
                <RefreshCw className="h-4 w-4 mr-2" />
                Retry
              </SAPButton>
            </div>
          )}
        </SAPCard>

        {/* Table Statistics */}
        {databaseMetrics?.tables && (
          <SAPCard
            title="Table Statistics"
            icon={<HardDrive className="h-5 w-5" />}
          >
            <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
              {Object.entries(databaseMetrics.tables)
                .sort(([a], [b]) => a.localeCompare(b))
                .map(([table, count]) => (
                  <SAPCard key={table} className="bg-background">
                    <div className="flex items-center justify-between">
                      <div>
                        <div className="text-sm text-muted-foreground">Table</div>
                        <div className="font-medium capitalize">{table.replace(/_/g, ' ')}</div>
                      </div>
                      <div className="text-2xl font-bold">{String(count)}</div>
                    </div>
                  </SAPCard>
                ))}
            </div>
          </SAPCard>
        )}

        {/* Query Performance Details */}
        {databaseMetrics?.query_performance && (
          <SAPCard
            title="Performance Metrics"
            icon={<DatabaseZap className="h-5 w-5" />}
          >
            <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
              <SAPCard className="bg-background">
                <div className="text-sm text-muted-foreground">Average Query Time</div>
                <div className="text-2xl font-bold">{databaseMetrics.query_performance}ms</div>
                <div className="text-xs text-muted-foreground mt-1">
                  {databaseMetrics.query_performance > 1000 ? '⚠️ Performance warning' : 'Within normal range'}
                </div>
              </SAPCard>
              
              <SAPCard className="bg-background">
                <div className="text-sm text-muted-foreground">Active Connections</div>
                <div className="text-2xl font-bold">{databaseMetrics.active_connections || 'N/A'}</div>
                <div className="text-xs text-muted-foreground mt-1">
                  {databaseMetrics.max_connections ? 
                    `Max: ${databaseMetrics.max_connections}` : 'Max connections not available'}
                </div>
              </SAPCard>
              
              <SAPCard className="bg-background">
                <div className="text-sm text-muted-foreground">Slow Queries</div>
                <div className="text-2xl font-bold">{databaseMetrics.slow_queries?.length || 0}</div>
                <div className="text-xs text-muted-foreground mt-1">
                  {databaseMetrics.slow_queries?.length ? 
                    '⚠️ Review recommended' : 'No slow queries detected'}
                </div>
              </SAPCard>
              
              <SAPCard className="bg-background">
                <div className="text-sm text-muted-foreground">Cache Hit Rate</div>
                <div className="text-2xl font-bold">
                  {databaseMetrics.cache_hit_rate ? 
                    `${Math.round(databaseMetrics.cache_hit_rate * 100)}%` : 'N/A'}
                </div>
                <div className="text-xs text-muted-foreground mt-1">
                  {databaseMetrics.cache_hit_rate > 0.9 ? 
                    'Excellent' : 'Could be improved'}
                </div>
              </SAPCard>
            </div>
          </SAPCard>
        )}
      </div>
    </DashboardLayout>
  );
}