import React, { useState } from 'react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { Head, router } from '@inertiajs/react';
import { PageProps } from '@/types';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Server, HardDrive, MemoryStick, Cpu, RefreshCw } from 'lucide-react';

interface ResourcesProps extends PageProps {
  resourceMetrics: any;
  lastUpdated: string;
}

export default function ResourcesMonitoring({
  auth,
  resourceMetrics,
  lastUpdated,
}: ResourcesProps) {
  const [isRefreshing, setIsRefreshing] = useState(false);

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

  return (
    <DashboardLayout
      title='System Resources'
      subtitle='Monitor server resource usage and performance'
      breadcrumbs={[
        { label: 'Admin', href: '/admin' },
        { label: 'System', href: '/admin/system' },
        { label: 'Resources' },
      ]}
      actions={
        <Button
          onClick={handleRefresh}
          disabled={isRefreshing}
          variant='outline'
          size='sm'
          className='gap-2'
        >
          <RefreshCw className={`h-4 w-4 ${isRefreshing ? 'animate-spin' : ''}`} />
          {isRefreshing ? 'Refreshing...' : 'Refresh'}
        </Button>
      }
    >
      <Head title='Server Resources - Admin' />

      <div className='space-y-6'>
        {/* Memory Usage */}
        {resourceMetrics?.memory && (
          <Card>
            <CardHeader>
              <CardTitle className='flex items-center space-x-2'>
                <MemoryStick className='h-5 w-5' />
                <span>Memory Usage</span>
              </CardTitle>
              <CardDescription>Current PHP memory usage and limits</CardDescription>
            </CardHeader>
            <CardContent>
              <div className='grid grid-cols-1 md:grid-cols-3 gap-4'>
                <div className='p-4 border rounded-lg text-center'>
                  <div className='text-2xl font-bold text-blue-600'>
                    {formatBytes(resourceMetrics.memory.current)}
                  </div>
                  <div className='text-sm text-muted-foreground'>Current Usage</div>
                </div>
                <div className='p-4 border rounded-lg text-center'>
                  <div className='text-2xl font-bold text-orange-600'>
                    {formatBytes(resourceMetrics.memory.peak)}
                  </div>
                  <div className='text-sm text-muted-foreground'>Peak Usage</div>
                </div>
                <div className='p-4 border rounded-lg text-center'>
                  <div className='text-2xl font-bold text-green-600'>
                    {resourceMetrics.memory.limit}
                  </div>
                  <div className='text-sm text-muted-foreground'>Memory Limit</div>
                </div>
              </div>
            </CardContent>
          </Card>
        )}

        {/* Disk Space */}
        {resourceMetrics?.disk && (
          <Card>
            <CardHeader>
              <CardTitle className='flex items-center space-x-2'>
                <HardDrive className='h-5 w-5' />
                <span>Disk Space</span>
              </CardTitle>
              <CardDescription>Available disk space on the server</CardDescription>
            </CardHeader>
            <CardContent>
              <div className='grid grid-cols-1 md:grid-cols-2 gap-4'>
                <div className='p-4 border rounded-lg text-center'>
                  <div className='text-2xl font-bold text-green-600'>
                    {formatBytes(resourceMetrics.disk.free)}
                  </div>
                  <div className='text-sm text-muted-foreground'>Free Space</div>
                </div>
                <div className='p-4 border rounded-lg text-center'>
                  <div className='text-2xl font-bold text-blue-600'>
                    {formatBytes(resourceMetrics.disk.total)}
                  </div>
                  <div className='text-sm text-muted-foreground'>Total Space</div>
                </div>
              </div>
            </CardContent>
          </Card>
        )}

        {/* Server Load */}
        {resourceMetrics?.load && (
          <Card>
            <CardHeader>
              <CardTitle className='flex items-center space-x-2'>
                <Cpu className='h-5 w-5' />
                <span>Server Load</span>
              </CardTitle>
              <CardDescription>System load averages</CardDescription>
            </CardHeader>
            <CardContent>
              <div className='grid grid-cols-1 md:grid-cols-3 gap-4'>
                <div className='p-4 border rounded-lg text-center'>
                  <div className='text-2xl font-bold'>{resourceMetrics.load[0]?.toFixed(2)}</div>
                  <div className='text-sm text-muted-foreground'>1 minute</div>
                </div>
                <div className='p-4 border rounded-lg text-center'>
                  <div className='text-2xl font-bold'>{resourceMetrics.load[1]?.toFixed(2)}</div>
                  <div className='text-sm text-muted-foreground'>5 minutes</div>
                </div>
                <div className='p-4 border rounded-lg text-center'>
                  <div className='text-2xl font-bold'>{resourceMetrics.load[2]?.toFixed(2)}</div>
                  <div className='text-sm text-muted-foreground'>15 minutes</div>
                </div>
              </div>
            </CardContent>
          </Card>
        )}

        {/* Error State */}
        {resourceMetrics?.error && (
          <Card>
            <CardHeader>
              <CardTitle className='flex items-center space-x-2'>
                <Server className='h-5 w-5' />
                <span>Resource Monitoring</span>
              </CardTitle>
            </CardHeader>
            <CardContent>
              <div className='text-center py-8'>
                <Server className='h-12 w-12 mx-auto text-muted-foreground mb-4' />
                <p className='text-muted-foreground'>Resource metrics not available</p>
                <p className='text-sm text-red-600 mt-2'>{resourceMetrics.error}</p>
              </div>
            </CardContent>
          </Card>
        )}
      </div>
    </DashboardLayout>
  );
}
