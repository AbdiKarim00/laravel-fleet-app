import React, { useState } from 'react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { Head, router } from '@inertiajs/react';
import { PageProps } from '@/types';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Activity, Clock, Database, TrendingUp, AlertTriangle, RefreshCw } from 'lucide-react';

interface QueryMetricsProps extends PageProps {
  queryMetrics: any;
  lastUpdated: string;
  error?: string;
}

export default function QueryPerformance({ auth, queryMetrics, lastUpdated, error }: QueryMetricsProps) {
  const [isRefreshing, setIsRefreshing] = useState(false);

  const handleRefresh = () => {
    setIsRefreshing(true);
    router.reload({
      onFinish: () => setIsRefreshing(false),
    });
  };

  return (
    <DashboardLayout
      title="Query Performance"
      subtitle="Monitor database query performance and optimization"
      breadcrumbs={[
        { label: 'Admin', href: '/admin' },
        { label: 'Database', href: '/admin/database' },
        { label: 'Query Performance' }
      ]}
      actions={
        <Button 
          onClick={handleRefresh} 
          disabled={isRefreshing}
          variant="outline"
          size="sm"
          className="gap-2"
        >
          <RefreshCw className={`h-4 w-4 ${isRefreshing ? 'animate-spin' : ''}`} />
          {isRefreshing ? 'Refreshing...' : 'Refresh'}
        </Button>
      }
    >
      <Head title="Query Performance - Admin" />
      
      <div className="space-y-6">
        {error && (
          <Card>
            <CardHeader>
              <CardTitle className="flex items-center space-x-2 text-red-600">
                <AlertTriangle className="h-5 w-5" />
                <span>Error Loading Query Metrics</span>
              </CardTitle>
            </CardHeader>
            <CardContent>
              <p className="text-red-600">{error}</p>
            </CardContent>
          </Card>
        )}

        {queryMetrics && (
          <>
            {/* Query Statistics */}
            {queryMetrics.query_stats && (
              <Card>
                <CardHeader>
                  <CardTitle className="flex items-center space-x-2">
                    <Activity className="h-5 w-5" />
                    <span>Query Statistics</span>
                  </CardTitle>
                  <CardDescription>
                    Overall query performance metrics
                  </CardDescription>
                </CardHeader>
                <CardContent>
                  <div className="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-5 gap-4">
                    <div className="p-4 border rounded-lg text-center">
                      <div className="text-2xl font-bold text-blue-600">
                        {queryMetrics.query_stats.total_queries_today?.toLocaleString() || '0'}
                      </div>
                      <div className="text-sm text-muted-foreground">Total Queries Today</div>
                    </div>
                    <div className="p-4 border rounded-lg text-center">
                      <div className="text-2xl font-bold text-green-600">
                        {queryMetrics.query_stats.avg_query_time || '0ms'}
                      </div>
                      <div className="text-sm text-muted-foreground">Avg Query Time</div>
                    </div>
                    <div className="p-4 border rounded-lg text-center">
                      <div className="text-2xl font-bold text-orange-600">
                        {queryMetrics.query_stats.slow_queries_count || '0'}
                      </div>
                      <div className="text-sm text-muted-foreground">Slow Queries</div>
                    </div>
                    <div className="p-4 border rounded-lg text-center">
                      <div className="text-2xl font-bold text-red-600">
                        {queryMetrics.query_stats.failed_queries_count || '0'}
                      </div>
                      <div className="text-sm text-muted-foreground">Failed Queries</div>
                    </div>
                    <div className="p-4 border rounded-lg text-center">
                      <div className="text-2xl font-bold text-purple-600">
                        {queryMetrics.query_stats.cache_hit_ratio || '0%'}
                      </div>
                      <div className="text-sm text-muted-foreground">Cache Hit Ratio</div>
                    </div>
                  </div>
                </CardContent>
              </Card>
            )}

            {/* Slow Queries */}
            {queryMetrics.slow_queries && queryMetrics.slow_queries.length > 0 && (
              <Card>
                <CardHeader>
                  <CardTitle className="flex items-center space-x-2">
                    <Clock className="h-5 w-5" />
                    <span>Slow Queries</span>
                  </CardTitle>
                  <CardDescription>
                    Queries that are taking longer than expected
                  </CardDescription>
                </CardHeader>
                <CardContent>
                  <div className="space-y-4">
                    {queryMetrics.slow_queries.map((query: any, index: number) => (
                      <div key={index} className="p-4 border rounded-lg">
                        <div className="flex justify-between items-start mb-2">
                          <code className="text-sm bg-gray-100 px-2 py-1 rounded flex-1 mr-4">
                            {query.query}
                          </code>
                          <Badge variant="outline" className="text-orange-600">
                            {query.avg_time}
                          </Badge>
                        </div>
                        <div className="grid grid-cols-3 gap-4 text-sm text-muted-foreground mb-2">
                          <div>Calls: {query.calls}</div>
                          <div>Total Time: {query.total_time}</div>
                          <div>Rows: {query.rows_affected}</div>
                        </div>
                        {query.recommendation && (
                          <div className="mt-2 p-2 bg-blue-50 border-l-4 border-blue-400 text-sm">
                            <strong>💡 Recommendation:</strong> {query.recommendation}
                          </div>
                        )}
                      </div>
                    ))}
                  </div>
                </CardContent>
              </Card>
            )}

            {/* Active Queries */}
            {queryMetrics.active_queries && queryMetrics.active_queries.length > 0 && (
              <Card>
                <CardHeader>
                  <CardTitle className="flex items-center space-x-2">
                    <Database className="h-5 w-5" />
                    <span>Active Queries</span>
                  </CardTitle>
                  <CardDescription>
                    Currently running database queries
                  </CardDescription>
                </CardHeader>
                <CardContent>
                  <div className="space-y-4">
                    {queryMetrics.active_queries.map((query: any, index: number) => (
                      <div key={index} className="p-4 border rounded-lg">
                        <div className="flex justify-between items-start mb-2">
                          <code className="text-sm bg-gray-100 px-2 py-1 rounded flex-1 mr-4">
                            {query.query}
                          </code>
                          <Badge variant="outline">
                            {query.duration}
                          </Badge>
                        </div>
                        <div className="grid grid-cols-4 gap-4 text-sm text-muted-foreground">
                          <div>PID: {query.pid}</div>
                          <div>User: {query.user}</div>
                          <div>App: {query.application}</div>
                          <div>Client: {query.client_ip}</div>
                        </div>
                      </div>
                    ))}
                  </div>
                </CardContent>
              </Card>
            )}

            {/* Query Cache */}
            {queryMetrics.query_cache && (
              <Card>
                <CardHeader>
                  <CardTitle className="flex items-center space-x-2">
                    <TrendingUp className="h-5 w-5" />
                    <span>Query Cache</span>
                  </CardTitle>
                  <CardDescription>
                    Query cache performance and statistics
                  </CardDescription>
                </CardHeader>
                <CardContent>
                  <div className="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div className="p-4 border rounded-lg text-center">
                      <div className="text-2xl font-bold text-blue-600">
                        {queryMetrics.query_cache.cache_size}
                      </div>
                      <div className="text-sm text-muted-foreground">Cache Size</div>
                    </div>
                    <div className="p-4 border rounded-lg text-center">
                      <div className="text-2xl font-bold text-green-600">
                        {queryMetrics.query_cache.cached_queries}
                      </div>
                      <div className="text-sm text-muted-foreground">Cached Queries</div>
                    </div>
                    <div className="p-4 border rounded-lg text-center">
                      <div className="text-2xl font-bold text-purple-600">
                        {queryMetrics.query_cache.hit_ratio}
                      </div>
                      <div className="text-sm text-muted-foreground">Hit Ratio</div>
                    </div>
                    <div className="p-4 border rounded-lg text-center">
                      <div className="text-2xl font-bold text-orange-600">
                        {queryMetrics.query_cache.memory_usage}
                      </div>
                      <div className="text-sm text-muted-foreground">Memory Usage</div>
                    </div>
                  </div>
                </CardContent>
              </Card>
            )}
          </>
        )}

        {!queryMetrics && !error && (
          <Card>
            <CardHeader>
              <CardTitle className="flex items-center space-x-2">
                <Database className="h-5 w-5" />
                <span>Query Performance</span>
              </CardTitle>
            </CardHeader>
            <CardContent>
              <div className="text-center py-8">
                <Database className="h-12 w-12 mx-auto text-muted-foreground mb-4" />
                <p className="text-muted-foreground">Query metrics not available</p>
              </div>
            </CardContent>
          </Card>
        )}

        <div className="text-sm text-muted-foreground text-center">
          Last updated: {new Date(lastUpdated).toLocaleString()}
        </div>
      </div>
    </DashboardLayout>
  );
}