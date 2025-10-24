import React, { useState } from 'react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { Head, router } from '@inertiajs/react';
import { PageProps } from '@/types';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { HardDrive, Clock, CheckCircle, AlertTriangle, Calendar, RefreshCw } from 'lucide-react';

interface BackupMetricsProps extends PageProps {
  backupMetrics: any;
  lastUpdated: string;
  error?: string;
}

export default function BackupManagement({ auth, backupMetrics, lastUpdated, error }: BackupMetricsProps) {
  const [isRefreshing, setIsRefreshing] = useState(false);

  const handleRefresh = () => {
    setIsRefreshing(true);
    router.reload({
      onFinish: () => setIsRefreshing(false),
    });
  };

  const getStatusColor = (status: string) => {
    switch (status.toLowerCase()) {
      case 'completed':
      case 'success':
        return 'text-green-600';
      case 'failed':
      case 'error':
        return 'text-red-600';
      case 'running':
      case 'in_progress':
        return 'text-blue-600';
      default:
        return 'text-gray-600';
    }
  };

  const getStatusIcon = (status: string) => {
    switch (status.toLowerCase()) {
      case 'completed':
      case 'success':
        return <CheckCircle className="h-4 w-4 text-green-600" />;
      case 'failed':
      case 'error':
        return <AlertTriangle className="h-4 w-4 text-red-600" />;
      default:
        return <Clock className="h-4 w-4 text-gray-600" />;
    }
  };

  return (
    <DashboardLayout
      title="Backup Management"
      subtitle="Monitor and manage database backups"
      breadcrumbs={[
        { label: 'Admin', href: '/admin' },
        { label: 'Database', href: '/admin/database' },
        { label: 'Backup Management' }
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
      <Head title="Backup Management - Admin" />
      
      <div className="space-y-6">
        {error && (
          <Card>
            <CardHeader>
              <CardTitle className="flex items-center space-x-2 text-red-600">
                <AlertTriangle className="h-5 w-5" />
                <span>Error Loading Backup Metrics</span>
              </CardTitle>
            </CardHeader>
            <CardContent>
              <p className="text-red-600">{error}</p>
            </CardContent>
          </Card>
        )}

        {backupMetrics && (
          <>
            {/* Backup Health Status */}
            {backupMetrics.backup_health && (
              <Card>
                <CardHeader>
                  <CardTitle className="flex items-center space-x-2">
                    <CheckCircle className="h-5 w-5" />
                    <span>Backup Health</span>
                  </CardTitle>
                  <CardDescription>
                    Overall backup system status and health
                  </CardDescription>
                </CardHeader>
                <CardContent>
                  <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div className="p-4 border rounded-lg text-center">
                      <div className={`text-2xl font-bold ${getStatusColor(backupMetrics.backup_health.last_backup_status)}`}>
                        {backupMetrics.backup_health.last_backup_status}
                      </div>
                      <div className="text-sm text-muted-foreground">Last Backup Status</div>
                    </div>
                    <div className="p-4 border rounded-lg text-center">
                      <div className="text-2xl font-bold text-blue-600">
                        {backupMetrics.backup_health.backup_failures_24h}
                      </div>
                      <div className="text-sm text-muted-foreground">Failures (24h)</div>
                    </div>
                    <div className="p-4 border rounded-lg text-center">
                      <div className="text-2xl font-bold text-green-600">
                        {backupMetrics.backup_health.average_backup_time}
                      </div>
                      <div className="text-sm text-muted-foreground">Avg Duration</div>
                    </div>
                    <div className="p-4 border rounded-lg text-center">
                      <div className="text-2xl font-bold text-purple-600">
                        {new Date(backupMetrics.backup_health.last_backup_time).toLocaleDateString()}
                      </div>
                      <div className="text-sm text-muted-foreground">Last Backup</div>
                    </div>
                  </div>
                </CardContent>
              </Card>
            )}

            {/* Storage Usage */}
            {backupMetrics.storage_usage && (
              <Card>
                <CardHeader>
                  <CardTitle className="flex items-center space-x-2">
                    <HardDrive className="h-5 w-5" />
                    <span>Storage Usage</span>
                  </CardTitle>
                  <CardDescription>
                    Backup storage space utilization
                  </CardDescription>
                </CardHeader>
                <CardContent>
                  <div className="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div className="p-4 border rounded-lg text-center">
                      <div className="text-2xl font-bold text-blue-600">
                        {backupMetrics.storage_usage.total_space}
                      </div>
                      <div className="text-sm text-muted-foreground">Total Space</div>
                    </div>
                    <div className="p-4 border rounded-lg text-center">
                      <div className="text-2xl font-bold text-orange-600">
                        {backupMetrics.storage_usage.used_space}
                      </div>
                      <div className="text-sm text-muted-foreground">Used Space</div>
                    </div>
                    <div className="p-4 border rounded-lg text-center">
                      <div className="text-2xl font-bold text-green-600">
                        {backupMetrics.storage_usage.free_space}
                      </div>
                      <div className="text-sm text-muted-foreground">Free Space</div>
                    </div>
                    <div className="p-4 border rounded-lg text-center">
                      <div className="text-2xl font-bold text-purple-600">
                        {backupMetrics.storage_usage.usage_percent}%
                      </div>
                      <div className="text-sm text-muted-foreground">Usage</div>
                    </div>
                  </div>
                  
                  {/* Progress bar */}
                  <div className="mt-4">
                    <div className="w-full bg-gray-200 rounded-full h-2">
                      <div 
                        className="bg-blue-600 h-2 rounded-full" 
                        style={{ width: `${backupMetrics.storage_usage.usage_percent}%` }}
                      ></div>
                    </div>
                  </div>
                </CardContent>
              </Card>
            )}

            {/* Recent Backups */}
            {backupMetrics.recent_backups && backupMetrics.recent_backups.length > 0 && (
              <Card>
                <CardHeader>
                  <CardTitle className="flex items-center space-x-2">
                    <Clock className="h-5 w-5" />
                    <span>Recent Backups</span>
                  </CardTitle>
                  <CardDescription>
                    Latest backup operations and their status
                  </CardDescription>
                </CardHeader>
                <CardContent>
                  <div className="space-y-4">
                    {backupMetrics.recent_backups.map((backup: any, index: number) => (
                      <div key={index} className="p-4 border rounded-lg">
                        <div className="flex justify-between items-start mb-2">
                          <div className="flex items-center space-x-2">
                            {getStatusIcon(backup.status)}
                            <span className="font-medium">{backup.name}</span>
                          </div>
                          <Badge variant="outline" className={getStatusColor(backup.status)}>
                            {backup.status}
                          </Badge>
                        </div>
                        <div className="grid grid-cols-2 md:grid-cols-4 gap-4 text-sm text-muted-foreground">
                          <div>Type: {backup.type}</div>
                          <div>Size: {backup.size}</div>
                          <div>Duration: {backup.duration}</div>
                          <div>Created: {new Date(backup.created_at).toLocaleDateString()}</div>
                        </div>
                      </div>
                    ))}
                  </div>
                </CardContent>
              </Card>
            )}

            {/* Backup Schedule */}
            {backupMetrics.backup_schedule && (
              <Card>
                <CardHeader>
                  <CardTitle className="flex items-center space-x-2">
                    <Calendar className="h-5 w-5" />
                    <span>Backup Schedule</span>
                  </CardTitle>
                  <CardDescription>
                    Configured backup schedules and settings
                  </CardDescription>
                </CardHeader>
                <CardContent>
                  <div className="space-y-4">
                    {Object.entries(backupMetrics.backup_schedule).map(([key, schedule]: [string, any]) => (
                      <div key={key} className="p-4 border rounded-lg">
                        <div className="flex justify-between items-start mb-2">
                          <h4 className="font-medium capitalize">{key.replace('_', ' ')}</h4>
                          <Badge variant={schedule.enabled ? "default" : "secondary"}>
                            {schedule.enabled ? 'Enabled' : 'Disabled'}
                          </Badge>
                        </div>
                        <div className="grid grid-cols-2 md:grid-cols-4 gap-4 text-sm text-muted-foreground">
                          <div>Time: {schedule.time}</div>
                          <div>Type: {schedule.type}</div>
                          <div>Retention: {schedule.retention}</div>
                          {schedule.day && <div>Day: {schedule.day}</div>}
                        </div>
                      </div>
                    ))}
                  </div>
                </CardContent>
              </Card>
            )}
          </>
        )}

        {!backupMetrics && !error && (
          <Card>
            <CardHeader>
              <CardTitle className="flex items-center space-x-2">
                <HardDrive className="h-5 w-5" />
                <span>Backup Management</span>
              </CardTitle>
            </CardHeader>
            <CardContent>
              <div className="text-center py-8">
                <HardDrive className="h-12 w-12 mx-auto text-muted-foreground mb-4" />
                <p className="text-muted-foreground">Backup metrics not available</p>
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