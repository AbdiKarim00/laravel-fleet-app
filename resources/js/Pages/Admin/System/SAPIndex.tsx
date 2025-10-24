import React from 'react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { Head } from '@inertiajs/react';
import { PageProps } from '@/types';
import {
  Activity,
  AlertTriangle,
  BarChart3,
  Clock,
  Cpu,
  Database,
  HardDrive,
  Server,
  Shield,
} from 'lucide-react';
import { SAPCard, SAPMetricTile, SAPButton, SAPAlert } from '@/components/sap';

interface SAPSystemMonitorProps extends PageProps {
  metrics: {
    cpu_usage: number;
    memory_usage: number;
    disk_usage: number;
    database_status: string;
    queue_status: string;
    cache_status: string;
    last_checked: string;
    uptime: string;
    load_average: number[];
    active_connections: number;
    response_time: number;
  };
  systems: Array<{
    id: string;
    name: string;
    status: 'online' | 'degraded' | 'offline';
    last_checked: string;
    response_time: number;
  }>;
}

export default function SAPSystemMonitor({ auth, metrics, systems }: SAPSystemMonitorProps) {
  const getStatusColor = (status: string) => {
    switch (status.toLowerCase()) {
      case 'online':
        return 'primary';
      case 'degraded':
        return 'warning';
      case 'offline':
        return 'error';
      default:
        return 'ghost';
    }
  };

  // Format response time in milliseconds
  const formatResponseTime = (ms: number) => {
    return ms < 1000 ? `${ms}ms` : `${(ms / 1000).toFixed(2)}s`;
  };

  const [isRefreshing, setIsRefreshing] = React.useState(false);

  const handleRefresh = () => {
    setIsRefreshing(true);
    // This will trigger a page reload with fresh data
    window.location.reload();
  };

  return (
    <DashboardLayout
      title='SAP System Monitor'
      subtitle='Monitor SAP system health and performance'
      breadcrumbs={[
        { label: 'Admin', href: '/admin' },
        { label: 'System', href: '/admin/system' },
        { label: 'SAP Monitor' },
      ]}
      actions={
        <SAPButton
          variant='secondary'
          onClick={handleRefresh}
          disabled={isRefreshing}
          icon={
            isRefreshing ? (
              <svg
                className='animate-spin -ml-1 mr-2 h-4 w-4'
                xmlns='http://www.w3.org/2000/svg'
                fill='none'
                viewBox='0 0 24 24'
              >
                <circle
                  className='opacity-25'
                  cx='12'
                  cy='12'
                  r='10'
                  stroke='currentColor'
                  strokeWidth='4'
                ></circle>
                <path
                  className='opacity-75'
                  fill='currentColor'
                  d='M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z'
                ></path>
              </svg>
            ) : (
              <svg className='h-4 w-4 mr-1' fill='none' viewBox='0 0 24 24' stroke='currentColor'>
                <path
                  strokeLinecap='round'
                  strokeLinejoin='round'
                  strokeWidth={2}
                  d='M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15'
                />
              </svg>
            )
          }
        >
          {isRefreshing ? 'Refreshing...' : 'Refresh'}
        </SAPButton>
      }
    >
      <Head title='SAP System Monitor' />

      <div className='space-y-6'>
        {/* System Metrics Overview */}
        <div className='grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4'>
          <SAPMetricTile
            title='CPU Usage'
            value={`${metrics.cpu_usage}%`}
            icon={<Cpu className='h-5 w-5' />}
            variant={
              metrics.cpu_usage > 90 ? 'error' : metrics.cpu_usage > 70 ? 'warning' : 'success'
            }
            change={{
              value: '5%',
              trend: metrics.cpu_usage > 80 ? 'up' : 'down',
            }}
          />
          <SAPMetricTile
            title='Memory Usage'
            value={`${metrics.memory_usage}%`}
            icon={<Server className='h-5 w-5' />}
            variant={
              metrics.memory_usage > 90
                ? 'error'
                : metrics.memory_usage > 70
                  ? 'warning'
                  : 'success'
            }
            change={{
              value: '3%',
              trend: metrics.memory_usage > 80 ? 'up' : 'down',
            }}
          />
          <SAPMetricTile
            title='Disk Usage'
            value={`${metrics.disk_usage}%`}
            icon={<HardDrive className='h-5 w-5' />}
            variant={
              metrics.disk_usage > 90 ? 'error' : metrics.disk_usage > 70 ? 'warning' : 'success'
            }
            change={{
              value: '2%',
              trend: metrics.disk_usage > 80 ? 'up' : 'down',
            }}
          />
          <SAPMetricTile
            title='Active Connections'
            value={metrics.active_connections.toString()}
            icon={<Activity className='h-5 w-5' />}
            variant={metrics.active_connections > 150 ? 'warning' : 'success'}
          />
        </div>

        {/* Additional Metrics */}
        <div className='grid grid-cols-1 md:grid-cols-3 gap-4'>
          <SAPCard title='System Uptime' className='flex items-center space-x-2'>
            <Clock className='h-5 w-5 text-gray-500' />
            <span className='font-medium'>{metrics.uptime}</span>
          </SAPCard>
          <SAPCard title='Load Average' className='flex items-center space-x-2'>
            <BarChart3 className='h-5 w-5 text-gray-500' />
            <span className='font-mono'>
              {metrics.load_average.map((load, i) => `${load.toFixed(2)}${i < 2 ? ' / ' : ''}`)}
            </span>
          </SAPCard>
          <SAPCard title='Avg. Response Time' className='flex items-center space-x-2'>
            <Activity className='h-5 w-5 text-gray-500' />
            <span className='font-medium'>{formatResponseTime(metrics.response_time)}</span>
          </SAPCard>
        </div>

        {/* System Status */}
        <SAPCard title='SAP System Status' icon={<Activity className='h-5 w-5' />}>
          <div className='overflow-x-auto'>
            <table className='min-w-full divide-y divide-gray-200'>
              <thead className='bg-gray-50'>
                <tr>
                  <th className='px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider'>
                    System
                  </th>
                  <th className='px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider'>
                    Status
                  </th>
                  <th className='px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider'>
                    Last Checked
                  </th>
                  <th className='px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider'>
                    Response Time
                  </th>
                </tr>
              </thead>
              <tbody className='bg-white divide-y divide-gray-200'>
                {systems.map(system => (
                  <tr key={system.id} className='hover:bg-gray-50'>
                    <td className='px-6 py-4 whitespace-nowrap'>
                      <div className='flex items-center'>
                        <div className='ml-2'>
                          <div className='text-sm font-medium text-gray-900'>{system.name}</div>
                          <div className='text-xs text-gray-500'>{system.id}</div>
                        </div>
                      </div>
                    </td>
                    <td className='px-6 py-4 whitespace-nowrap'>
                      <SAPButton
                        variant={getStatusColor(system.status) as any}
                        size='sm'
                        className='capitalize'
                      >
                        {system.status}
                      </SAPButton>
                    </td>
                    <td className='px-6 py-4 whitespace-nowrap text-sm text-gray-500'>
                      {new Date(system.last_checked).toLocaleString()}
                    </td>
                    <td className='px-6 py-4 whitespace-nowrap text-sm font-mono'>
                      {formatResponseTime(system.response_time)}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </SAPCard>

        {/* System Health Alerts */}
        <SAPCard
          title='System Health Alerts'
          icon={<AlertTriangle className='h-5 w-5 text-yellow-500' />}
        >
          {systems && systems.length > 0 ? (
            systems
              .filter(system => system.status !== 'online')
              .map((system, index) => (
                <SAPAlert
                  key={index}
                  variant={system.status === 'degraded' ? 'warning' : 'error'}
                  title={`${system.name} ${system.status === 'degraded' ? 'Degraded' : 'Offline'}`}
                  className='mb-3'
                >
                  System {system.name} is currently {system.status}. Last checked:{' '}
                  {new Date(system.last_checked).toLocaleString()}. Response time:{' '}
                  {system.response_time}ms.
                </SAPAlert>
              ))
          ) : (
            <SAPAlert variant='success' title='All Systems Operational' className='mb-3'>
              All monitored systems are running normally. No alerts at this time.
            </SAPAlert>
          )}

          {/* CPU Usage Dynamic Alert */}
          {metrics.cpu_usage > 90 && (
            <SAPAlert variant='warning' title='High CPU Usage' className='mb-3'>
              CPU usage is at {metrics.cpu_usage}%. Consider optimizing processes or scaling
              infrastructure.
            </SAPAlert>
          )}

          {/* Memory Usage Dynamic Alert */}
          {metrics.memory_usage > 85 && (
            <SAPAlert
              variant={metrics.memory_usage > 95 ? 'error' : 'warning'}
              title='High Memory Usage'
              className='mb-3'
            >
              Memory usage is at {metrics.memory_usage}%. Consider optimizing memory usage or
              increasing available memory.
            </SAPAlert>
          )}

          {/* Disk Usage Dynamic Alert */}
          {metrics.disk_usage > 80 && (
            <SAPAlert
              variant={metrics.disk_usage > 95 ? 'error' : 'warning'}
              title='High Disk Usage'
              className='mb-3'
            >
              Disk usage is at {metrics.disk_usage}%. Consider cleaning up files or expanding
              storage.
            </SAPAlert>
          )}
        </SAPCard>
      </div>
    </DashboardLayout>
  );
}
