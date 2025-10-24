import { Head, router } from '@inertiajs/react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { transportNavigationConfig } from '@/config/transportNavigation';
import { PageProps } from '@/types';
import {
  SAPCard,
  SAPMetricTile,
  SAPTable,
  SAPButton,
  SAPFilterCard,
  SAPBadge,
  SAPPagination,
  SAPAlert
} from '@/components/sap';
import {
  ArrowLeft,
  BarChart3,
  PieChart,
  TrendingUp,
  TrendingDown,
  Car,
  Users,
  Calendar,
  Download,
  RefreshCw,
  Loader2,
  Target,
  CheckCircle,
  Clock,
  AlertTriangle
} from 'lucide-react';
import { useState, useEffect } from 'react';
import { format, parseISO } from 'date-fns';
import ExportButton from '@/components/common/ExportButton';

interface PerformanceMetric {
  key: string;
  title: string;
  value: string | number;
  change: number;
  target: number;
  icon: any;
  variant: 'success' | 'warning' | 'error' | 'info' | 'neutral';
}

interface PerformanceTrend {
  period: string;
  on_time_rate: number;
  completion_rate: number;
  quality_score: number;
  efficiency_score: number;
}

interface DepartmentPerformance {
  department: string;
  assignments: number;
  on_time_rate: number;
  avg_completion_time: number;
  quality_score: number;
  efficiency_score: number;
}

interface DriverPerformance {
  driver_id: number;
  name: string;
  personal_number: string;
  assignments: number;
  on_time_rate: number;
  quality_score: number;
  efficiency_score: number;
  ranking: number;
}

interface AssignmentsReportsPerformanceProps extends PageProps {
  performanceMetrics: PerformanceMetric[];
  performanceTrends: {
    data: PerformanceTrend[];
  };
  departmentPerformance: {
    data: DepartmentPerformance[];
  };
  driverPerformance: {
    data: DriverPerformance[];
  };
  dateRange: {
    start_date: string;
    end_date: string;
    period: string;
  };
  filters: {
    period?: string;
    department?: string;
    driver_ranking?: string;
  };
}

export default function AssignmentsReportsPerformance({ 
  performanceMetrics, 
  performanceTrends, 
  departmentPerformance, 
  driverPerformance,
  dateRange,
  filters
}: AssignmentsReportsPerformanceProps) {
  const [selectedPeriod, setSelectedPeriod] = useState(filters.period || '30_days');
  const [selectedDepartment, setSelectedDepartment] = useState(filters.department || 'all');
  const [isRefreshing, setIsRefreshing] = useState(false);

  const handleBack = () => {
    router.visit('/transport/assignments/reports');
  };

  const handlePeriodChange = (period: string) => {
    setSelectedPeriod(period);
    const params: any = { period };
    if (selectedDepartment !== 'all') params.department = selectedDepartment;
    
    router.get('/transport/assignments/reports/performance', params, {
      preserveState: true,
      replace: true,
    });
  };

  const handleDepartmentChange = (department: string) => {
    setSelectedDepartment(department);
    const params: any = { department };
    if (selectedPeriod !== '30_days') params.period = selectedPeriod;
    
    router.get('/transport/assignments/reports/performance', params, {
      preserveState: true,
      replace: true,
    });
  };

  const handleRefresh = () => {
    setIsRefreshing(true);
    router.reload({
      onFinish: () => {
        setTimeout(() => setIsRefreshing(false), 500);
      }
    });
  };

  const getPerformanceBadgeVariant = (score: number) => {
    if (score >= 8) return 'success';
    if (score >= 6) return 'info';
    if (score >= 4) return 'warning';
    return 'error';
  };

  const departmentColumns = [
    {
      key: 'department',
      label: 'Department',
      render: (_: any, dept: DepartmentPerformance) => (
        <div className="font-medium">{dept.department}</div>
      )
    },
    {
      key: 'assignments',
      label: 'Assignments',
      render: (_: any, dept: DepartmentPerformance) => (
        <div className="text-center">{dept.assignments}</div>
      )
    },
    {
      key: 'on_time',
      label: 'On-Time Rate',
      render: (_: any, dept: DepartmentPerformance) => (
        <div className="flex items-center gap-2">
          <div className="w-full bg-gray-200 rounded-full h-2">
            <div 
              className="bg-green-600 h-2 rounded-full" 
              style={{ width: `${dept.on_time_rate}%` }}
            ></div>
          </div>
          <span className="text-sm font-medium">{dept.on_time_rate}%</span>
        </div>
      )
    },
    {
      key: 'completion',
      label: 'Avg Completion',
      render: (_: any, dept: DepartmentPerformance) => (
        <div className="text-center">{dept.avg_completion_time} days</div>
      )
    },
    {
      key: 'quality',
      label: 'Quality Score',
      render: (_: any, dept: DepartmentPerformance) => (
        <div className="text-center">
          <SAPBadge variant={getPerformanceBadgeVariant(dept.quality_score)}>
            {dept.quality_score.toFixed(1)}/10
          </SAPBadge>
        </div>
      )
    },
    {
      key: 'efficiency',
      label: 'Efficiency',
      render: (_: any, dept: DepartmentPerformance) => (
        <div className="text-center">
          <SAPBadge variant={getPerformanceBadgeVariant(dept.efficiency_score)}>
            {dept.efficiency_score.toFixed(1)}/10
          </SAPBadge>
        </div>
      )
    }
  ];

  const driverColumns = [
    {
      key: 'ranking',
      label: 'Rank',
      render: (_: any, driver: DriverPerformance) => (
        <div className="font-bold text-lg">#{driver.ranking}</div>
      )
    },
    {
      key: 'driver',
      label: 'Driver',
      render: (_: any, driver: DriverPerformance) => (
        <div>
          <div style={{ fontWeight: 'var(--auth-font-semibold)', marginBottom: 'var(--sap-space-xs)' }}>
            {driver.name}
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            #{driver.personal_number}
          </div>
        </div>
      )
    },
    {
      key: 'assignments',
      label: 'Assignments',
      render: (_: any, driver: DriverPerformance) => (
        <div className="text-center">{driver.assignments}</div>
      )
    },
    {
      key: 'on_time',
      label: 'On-Time Rate',
      render: (_: any, driver: DriverPerformance) => (
        <div className="flex items-center gap-2">
          <div className="w-full bg-gray-200 rounded-full h-2">
            <div 
              className="bg-green-600 h-2 rounded-full" 
              style={{ width: `${driver.on_time_rate}%` }}
            ></div>
          </div>
          <span className="text-sm">{driver.on_time_rate}%</span>
        </div>
      )
    },
    {
      key: 'quality',
      label: 'Quality Score',
      render: (_: any, driver: DriverPerformance) => (
        <div className="text-center">
          <SAPBadge variant={getPerformanceBadgeVariant(driver.quality_score)}>
            {driver.quality_score.toFixed(1)}/10
          </SAPBadge>
        </div>
      )
    },
    {
      key: 'efficiency',
      label: 'Efficiency',
      render: (_: any, driver: DriverPerformance) => (
        <div className="text-center">
          <SAPBadge variant={getPerformanceBadgeVariant(driver.efficiency_score)}>
            {driver.efficiency_score.toFixed(1)}/10
          </SAPBadge>
        </div>
      )
    }
  ];

  return (
    <DashboardLayout
      title="Performance Analytics"
      subtitle="Comprehensive performance metrics and insights"
      breadcrumbs={[
        { label: 'Transport', href: '/transport' },
        { label: 'Assignment Management', href: '/transport/assignments' },
        { label: 'Reports & Analytics', href: '/transport/assignments/reports' },
        { label: 'Performance' }
      ]}
      navigationConfig={transportNavigationConfig}
      dashboardType="transport"
      basePath="/transport"
      actions={
        <div className="flex gap-2">
          <SAPButton
            variant="secondary"
            onClick={handleBack}
            icon={<ArrowLeft size={16} />}
          >
            Back to Reports
          </SAPButton>
          
          <SAPButton
            variant="secondary"
            onClick={handleRefresh}
            disabled={isRefreshing}
            icon={isRefreshing ? <Loader2 size={16} className="animate-spin" /> : <RefreshCw size={16} />}
          >
            {isRefreshing ? 'Refreshing...' : 'Refresh'}
          </SAPButton>
          
          <ExportButton
            reportType="PerformanceReport"
            exportEndpoint="/transport/assignments/reports/performance/export"
            availableSections={[
              {
                key: 'performance_metrics',
                label: 'Performance Metrics',
                description: 'Key performance indicators'
              },
              {
                key: 'performance_trends',
                label: 'Performance Trends',
                description: 'Historical performance patterns'
              },
              {
                key: 'department_performance',
                label: 'Department Performance',
                description: 'Performance by department'
              },
              {
                key: 'driver_performance',
                label: 'Driver Performance',
                description: 'Individual driver rankings'
              }
            ]}
            variant="secondary"
          >
            Export Report
          </ExportButton>
        </div>
      }
    >
      <Head title="Performance Analytics - Transport" />

      <div className="max-w-7xl mx-auto">
        {/* Performance Metrics */}
        <div className="sap-metrics-grid">
          {performanceMetrics?.map((metric, index) => (
            <SAPMetricTile
              key={index}
              title={metric.title}
              value={metric.value}
              icon={metric.icon}
              variant={metric.variant}
              change={{
                value: metric.change !== 0 ? `${Math.abs(metric.change)}%` : '0%',
                trend: metric.change > 0 ? 'up' : metric.change < 0 ? 'down' : 'neutral'
              }}
              subtitle={metric.target ? `Target: ${metric.target}` : undefined}
            />
          ))}
        </div>

        {/* Filters */}
        <SAPCard
          title="Report Filters"
          subtitle="Customize the performance report data"
        >
          <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
              <label className="block text-sm font-medium text-gray-700 mb-1">
                Time Period
              </label>
              <select
                value={selectedPeriod}
                onChange={(e) => handlePeriodChange(e.target.value)}
                className="sap-select"
              >
                <option value="7_days">Last 7 Days</option>
                <option value="30_days">Last 30 Days</option>
                <option value="90_days">Last 90 Days</option>
                <option value="6_months">Last 6 Months</option>
                <option value="1_year">Last Year</option>
              </select>
            </div>
            
            <div>
              <label className="block text-sm font-medium text-gray-700 mb-1">
                Department
              </label>
              <select
                value={selectedDepartment}
                onChange={(e) => handleDepartmentChange(e.target.value)}
                className="sap-select"
              >
                <option value="all">All Departments</option>
                <option value="operations">Operations</option>
                <option value="logistics">Logistics</option>
                <option value="maintenance">Maintenance</option>
                <option value="administration">Administration</option>
              </select>
            </div>
            
            <div className="flex items-end">
              <div className="text-sm text-gray-600">
                Reporting Period: {dateRange?.start_date ? format(parseISO(dateRange.start_date), 'MMM dd, yyyy') : 'N/A'} - {dateRange?.end_date ? format(parseISO(dateRange.end_date), 'MMM dd, yyyy') : 'N/A'}
              </div>
            </div>
          </div>
        </SAPCard>

        {/* Performance Trends Visualization */}
        <SAPCard
          title="Performance Trends"
          subtitle="Historical performance metrics over time"
        >
          <div className="space-y-4">
            <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
              {performanceTrends?.data?.slice(0, 4).map((trend, index) => (
                <div key={index} className="p-4 bg-gray-50 rounded-lg">
                  <div className="text-sm text-gray-600">{trend.period}</div>
                  <div className="mt-2 space-y-2">
                    <div className="flex justify-between">
                      <span className="text-xs">On-Time:</span>
                      <span className="text-xs font-medium">{trend.on_time_rate}%</span>
                    </div>
                    <div className="w-full bg-gray-200 rounded-full h-1">
                      <div 
                        className="bg-green-600 h-1 rounded-full" 
                        style={{ width: `${trend.on_time_rate}%` }}
                      ></div>
                    </div>
                    <div className="flex justify-between">
                      <span className="text-xs">Quality:</span>
                      <span className="text-xs font-medium">{trend.quality_score}/10</span>
                    </div>
                    <div className="w-full bg-gray-200 rounded-full h-1">
                      <div 
                        className="bg-blue-600 h-1 rounded-full" 
                        style={{ width: `${trend.quality_score * 10}%` }}
                      ></div>
                    </div>
                  </div>
                </div>
              ))}
            </div>
          </div>
        </SAPCard>

        <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
          {/* Department Performance */}
          <SAPCard
            title="Department Performance"
            subtitle="Performance metrics by department"
          >
            <SAPTable
              columns={departmentColumns}
              data={departmentPerformance?.data || []}
              emptyMessage="No department performance data available"
              emptyIcon={<Target size={48} style={{ opacity: 0.5 }} />}
            />
          </SAPCard>

          {/* Top Performing Drivers */}
          <SAPCard
            title="Top Performing Drivers"
            subtitle="Driver rankings based on performance metrics"
          >
            <SAPTable
              columns={driverColumns}
              data={driverPerformance?.data?.slice(0, 10) || []}
              emptyMessage="No driver performance data available"
              emptyIcon={<Users size={48} style={{ opacity: 0.5 }} />}
            />
          </SAPCard>
        </div>

        {/* Full Driver Performance Table */}
        <SAPCard
          title="Complete Driver Performance Report"
          subtitle="Detailed performance data for all drivers"
        >
          <SAPTable
            columns={driverColumns}
            data={driverPerformance?.data || []}
            emptyMessage="No driver performance data available"
            emptyIcon={<Users size={48} style={{ opacity: 0.5 }} />}
          />
        </SAPCard>
      </div>
    </DashboardLayout>
  );
}