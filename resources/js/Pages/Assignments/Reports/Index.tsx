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
  Plus,
  Download,
  AlertTriangle,
  CheckCircle,
  Users,
  RefreshCw,
  Loader2,
  Eye,
  Edit,
  Trash2,
  Car,
  Clock,
  Calendar,
  MapPin,
  Archive,
  Shield,
  FileText,
  BarChart3,
  PieChart,
  TrendingUp,
  TrendingDown
} from 'lucide-react';
import { useState, useEffect } from 'react';
import { format, parseISO } from 'date-fns';
import ExportButton from '@/components/common/ExportButton';

interface KpiMetric {
  key: string;
  title: string;
  value: string | number;
  change: number;
  icon: any;
  variant: 'success' | 'warning' | 'error' | 'info' | 'neutral';
}

interface TrendAnalysis {
  period: string;
  assignments: number;
  completions: number;
  delays: number;
}

interface DepartmentalData {
  department: string;
  assignments: number;
  completions: number;
  avg_duration: number;
  efficiency: number;
}

interface ExecutiveSummary {
  total_assignments: number;
  completed_assignments: number;
  pending_assignments: number;
  avg_completion_time: number;
  on_time_rate: number;
}

interface ReportTemplate {
  id: string;
  name: string;
  description: string;
  category: string;
}

interface AssignmentsReportsIndexProps extends PageProps {
  analyticsData: any;
  kpiMetrics: KpiMetric[];
  trendAnalysis: {
    data: TrendAnalysis[];
  };
  departmentalData: {
    data: DepartmentalData[];
  };
  executiveSummary: ExecutiveSummary;
  reportTemplates: ReportTemplate[];
  dateRange: {
    start_date: string;
    end_date: string;
    period: string;
  };
  filters: {
    period?: string;
    department_id?: string;
    report_type?: string;
  };
}

export default function AssignmentsReportsIndex({ 
  analyticsData, 
  kpiMetrics, 
  trendAnalysis, 
  departmentalData, 
  executiveSummary, 
  reportTemplates,
  dateRange,
  filters
}: AssignmentsReportsIndexProps) {
  const [selectedPeriod, setSelectedPeriod] = useState(filters.period || '30_days');
  const [selectedDepartment, setSelectedDepartment] = useState(filters.department_id || 'all');
  const [isRefreshing, setIsRefreshing] = useState(false);

  const handlePeriodChange = (period: string) => {
    setSelectedPeriod(period);
    const params: any = { period };
    if (selectedDepartment !== 'all') params.department_id = selectedDepartment;
    
    router.get('/transport/assignments/reports', params, {
      preserveState: true,
      replace: true,
    });
  };

  const handleDepartmentChange = (departmentId: string) => {
    setSelectedDepartment(departmentId);
    const params: any = { department_id: departmentId };
    if (selectedPeriod !== '30_days') params.period = selectedPeriod;
    
    router.get('/transport/assignments/reports', params, {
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

  const handleGenerateReport = (templateId: string) => {
    router.post('/transport/assignments/reports/generate', {
      template_id: templateId,
      parameters: {
        start_date: dateRange.start_date,
        end_date: dateRange.end_date,
        department_id: selectedDepartment !== 'all' ? selectedDepartment : null
      },
      format: 'pdf'
    });
  };

  // Prepare chart data for trend analysis
  const trendChartData = {
    labels: trendAnalysis?.data?.map(item => item.period) || [],
    datasets: [
      {
        label: 'Assignments',
        data: trendAnalysis?.data?.map(item => item.assignments) || [],
        borderColor: '#3b82f6',
        backgroundColor: 'rgba(59, 130, 246, 0.1)',
        tension: 0.4
      },
      {
        label: 'Completions',
        data: trendAnalysis?.data?.map(item => item.completions) || [],
        borderColor: '#10b981',
        backgroundColor: 'rgba(16, 185, 129, 0.1)',
        tension: 0.4
      },
      {
        label: 'Delays',
        data: trendAnalysis?.data?.map(item => item.delays) || [],
        borderColor: '#f59e0b',
        backgroundColor: 'rgba(245, 158, 11, 0.1)',
        tension: 0.4
      }
    ]
  };

  return (
    <DashboardLayout
      title="Assignment Reports & Analytics"
      subtitle="Comprehensive analytics and reporting for assignment management"
      breadcrumbs={[
        { label: 'Transport', href: '/transport' },
        { label: 'Assignment Management', href: '/transport/assignments' },
        { label: 'Reports & Analytics' }
      ]}
      navigationConfig={transportNavigationConfig}
      dashboardType="transport"
      basePath="/transport"
      actions={
        <>
          <SAPButton
            variant="secondary"
            onClick={handleRefresh}
            disabled={isRefreshing}
            icon={isRefreshing ? <Loader2 size={16} className="animate-spin" /> : <RefreshCw size={16} />}
          >
            {isRefreshing ? 'Refreshing...' : 'Refresh'}
          </SAPButton>

          <ExportButton
            reportType="AssignmentAnalytics"
            exportEndpoint="/transport/assignments/reports/export"
            availableSections={[
              {
                key: 'executive_summary',
                label: 'Executive Summary',
                description: 'High-level overview of assignment metrics'
              },
              {
                key: 'trend_analysis',
                label: 'Trend Analysis',
                description: 'Historical trends and patterns'
              },
              {
                key: 'departmental_data',
                label: 'Departmental Performance',
                description: 'Performance by department'
              },
              {
                key: 'kpi_metrics',
                label: 'KPI Metrics',
                description: 'Key performance indicators'
              }
            ]}
            variant="secondary"
          >
            Export Report
          </ExportButton>
        </>
      }
    >
      <Head title="Assignment Reports & Analytics - Transport" />

      {/* Executive Summary */}
      <SAPCard
        title="Executive Summary"
        subtitle={`Reporting period: ${dateRange?.start_date ? format(parseISO(dateRange.start_date), 'MMM dd, yyyy') : 'N/A'} - ${dateRange?.end_date ? format(parseISO(dateRange.end_date), 'MMM dd, yyyy') : 'N/A'}`}
      >
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4">
          <div className="text-center p-4 bg-blue-50 rounded-lg">
            <div className="text-2xl font-bold text-blue-700">{executiveSummary?.total_assignments || 0}</div>
            <div className="text-sm text-blue-600">Total Assignments</div>
          </div>
          <div className="text-center p-4 bg-green-50 rounded-lg">
            <div className="text-2xl font-bold text-green-700">{executiveSummary?.completed_assignments || 0}</div>
            <div className="text-sm text-green-600">Completed</div>
          </div>
          <div className="text-center p-4 bg-yellow-50 rounded-lg">
            <div className="text-2xl font-bold text-yellow-700">{executiveSummary?.pending_assignments || 0}</div>
            <div className="text-sm text-yellow-600">Pending</div>
          </div>
          <div className="text-center p-4 bg-purple-50 rounded-lg">
            <div className="text-2xl font-bold text-purple-700">
              {executiveSummary?.avg_completion_time ? `${executiveSummary.avg_completion_time} days` : 'N/A'}
            </div>
            <div className="text-sm text-purple-600">Avg Completion</div>
          </div>
          <div className="text-center p-4 bg-indigo-50 rounded-lg">
            <div className="text-2xl font-bold text-indigo-700">
              {executiveSummary?.on_time_rate ? `${executiveSummary.on_time_rate}%` : 'N/A'}
            </div>
            <div className="text-sm text-indigo-600">On-Time Rate</div>
          </div>
        </div>
      </SAPCard>

      {/* KPI Metrics */}
      <div className="sap-metrics-grid">
        {kpiMetrics?.map((metric, index) => (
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
          />
        ))}
      </div>

      {/* Trend Analysis Chart */}
      <SAPCard
        title="Trend Analysis"
        subtitle="Assignment trends over time"
        actions={
          <div className="flex gap-2">
            <select
              value={selectedPeriod}
              onChange={(e) => handlePeriodChange(e.target.value)}
              className="sap-select"
            >
              <option value="30_days">Last 30 Days</option>
              <option value="90_days">Last 90 Days</option>
              <option value="6_months">Last 6 Months</option>
              <option value="1_year">Last Year</option>
            </select>
          </div>
        }
      >
        <div className="text-center py-8 text-gray-500">
          Chart visualization would appear here
        </div>
      </SAPCard>

      {/* Departmental Performance */}
      <SAPCard
        title="Departmental Performance"
        subtitle="Assignment performance by department"
        actions={
          <div className="flex gap-2">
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
        }
      >
        <div className="overflow-x-auto">
          <table className="sap-table">
            <thead>
              <tr>
                <th>Department</th>
                <th>Assignments</th>
                <th>Completions</th>
                <th>Avg Duration</th>
                <th>Efficiency</th>
              </tr>
            </thead>
            <tbody>
              {departmentalData?.data?.map((dept, index) => (
                <tr key={index}>
                  <td>{dept.department}</td>
                  <td>{dept.assignments}</td>
                  <td>{dept.completions}</td>
                  <td>{dept.avg_duration} days</td>
                  <td>
                    <SAPBadge variant={dept.efficiency >= 80 ? 'success' : dept.efficiency >= 60 ? 'warning' : 'error'}>
                      {dept.efficiency}%
                    </SAPBadge>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </SAPCard>

      {/* Report Templates */}
      <SAPCard
        title="Report Templates"
        subtitle="Generate custom reports"
      >
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
          {reportTemplates?.map((template) => (
            <SAPCard
              key={template.id}
              title={template.name}
              subtitle={template.description}
            >
              <div className="flex justify-between items-center mt-4">
                <SAPBadge variant="neutral">{template.category}</SAPBadge>
                <SAPButton
                  variant="primary"
                  size="sm"
                  onClick={() => handleGenerateReport(template.id)}
                >
                  Generate
                </SAPButton>
              </div>
            </SAPCard>
          ))}
        </div>
      </SAPCard>
    </DashboardLayout>
  );
}