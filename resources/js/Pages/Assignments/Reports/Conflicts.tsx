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
  AlertTriangle,
  CheckCircle,
  Users,
  Car,
  Calendar,
  Download,
  RefreshCw,
  Loader2,
  Eye,
  Shield
} from 'lucide-react';
import { useState, useEffect } from 'react';
import { format, parseISO } from 'date-fns';
import ExportButton from '@/components/common/ExportButton';

interface Conflict {
  id: number;
  type: string;
  severity: string;
  description: string;
  status: string;
  assignment_id?: number;
  assignment_number?: string;
  driver_id?: number;
  driver_name?: string;
  vehicle_id?: number;
  vehicle_registration?: string;
  created_at: string;
  resolved_at?: string;
  resolved_by?: string;
}

interface ConflictMetrics {
  total_conflicts: number;
  active_conflicts: number;
  resolved_conflicts: number;
  high_severity_conflicts: number;
}

interface ConflictTrend {
  period: string;
  total_conflicts: number;
  resolved_conflicts: number;
  active_conflicts: number;
}

interface AssignmentsReportsConflictsProps extends PageProps {
  conflicts: {
    data: Conflict[];
    links?: any[];
    meta?: any;
    current_page?: number;
    last_page?: number;
    per_page?: number;
    total?: number;
    from?: number;
    to?: number;
  };
  metrics: ConflictMetrics;
  conflictTrends: {
    data: ConflictTrend[];
  };
  dateRange: {
    start_date: string;
    end_date: string;
    period: string;
  };
  filters: {
    period?: string;
    severity?: string;
    status?: string;
    type?: string;
  };
}

export default function AssignmentsReportsConflicts({ 
  conflicts, 
  metrics, 
  conflictTrends,
  dateRange,
  filters
}: AssignmentsReportsConflictsProps) {
  const [selectedPeriod, setSelectedPeriod] = useState(filters.period || '30_days');
  const [selectedSeverity, setSelectedSeverity] = useState(filters.severity || 'all');
  const [selectedStatus, setSelectedStatus] = useState(filters.status || 'all');
  const [isRefreshing, setIsRefreshing] = useState(false);
  const [actionLoading, setActionLoading] = useState<number | null>(null);

  // Ensure conflicts data is properly structured
  const conflictsData = conflicts?.data || [];
  const totalConflicts = conflicts?.total || conflicts?.meta?.total || conflictsData.length;
  const currentPage = conflicts?.current_page || conflicts?.meta?.current_page || 1;
  const lastPage = conflicts?.last_page || conflicts?.meta?.last_page || 1;
  const fromRecord = conflicts?.from || conflicts?.meta?.from || (conflictsData.length > 0 ? 1 : 0);
  const toRecord = conflicts?.to || conflicts?.meta?.to || conflictsData.length;
  const perPage = conflicts?.per_page || 10;

  const handleBack = () => {
    router.visit('/transport/assignments/reports');
  };

  const handlePeriodChange = (period: string) => {
    setSelectedPeriod(period);
    const params: any = { period };
    if (selectedSeverity !== 'all') params.severity = selectedSeverity;
    if (selectedStatus !== 'all') params.status = selectedStatus;
    
    router.get('/transport/assignments/reports/conflicts', params, {
      preserveState: true,
      replace: true,
    });
  };

  const handleSeverityChange = (severity: string) => {
    setSelectedSeverity(severity);
    const params: any = { severity };
    if (selectedPeriod !== '30_days') params.period = selectedPeriod;
    if (selectedStatus !== 'all') params.status = selectedStatus;
    
    router.get('/transport/assignments/reports/conflicts', params, {
      preserveState: true,
      replace: true,
    });
  };

  const handleStatusChange = (status: string) => {
    setSelectedStatus(status);
    const params: any = { status };
    if (selectedPeriod !== '30_days') params.period = selectedPeriod;
    if (selectedSeverity !== 'all') params.severity = selectedSeverity;
    
    router.get('/transport/assignments/reports/conflicts', params, {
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

  const handlePageChange = (page: number) => {
    const params: any = { page };
    
    if (selectedPeriod !== '30_days') params.period = selectedPeriod;
    if (selectedSeverity !== 'all') params.severity = selectedSeverity;
    if (selectedStatus !== 'all') params.status = selectedStatus;

    router.get('/transport/assignments/reports/conflicts', params, {
      preserveState: true,
      replace: true,
    });
  };

  const getSeverityBadgeVariant = (severity: string) => {
    switch (severity.toLowerCase()) {
      case 'critical':
        return 'error';
      case 'high':
        return 'warning';
      case 'medium':
        return 'info';
      case 'low':
        return 'neutral';
      default:
        return 'neutral';
    }
  };

  const getStatusBadgeVariant = (status: string) => {
    switch (status.toLowerCase()) {
      case 'active':
        return 'warning';
      case 'resolved':
        return 'success';
      case 'acknowledged':
        return 'info';
      case 'ignored':
        return 'neutral';
      default:
        return 'neutral';
    }
  };

  const conflictColumns = [
    {
      key: 'conflict',
      label: 'Conflict',
      render: (_: any, conflict: Conflict) => (
        <div>
          <div style={{ fontWeight: 'var(--auth-font-semibold)', marginBottom: 'var(--sap-space-xs)' }}>
            {conflict.type}
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            {conflict.description}
          </div>
        </div>
      )
    },
    {
      key: 'assignment',
      label: 'Assignment',
      render: (_: any, conflict: Conflict) => (
        <div>
          {conflict.assignment_number ? (
            <div>
              <div style={{ fontWeight: 'var(--auth-font-medium)', marginBottom: 'var(--sap-space-xs)' }}>
                {conflict.assignment_number}
              </div>
              <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                {conflict.driver_name || 'Unknown Driver'}
              </div>
            </div>
          ) : (
            <span className="text-gray-500">N/A</span>
          )}
        </div>
      )
    },
    {
      key: 'severity',
      label: 'Severity',
      render: (_: any, conflict: Conflict) => (
        <SAPBadge variant={getSeverityBadgeVariant(conflict.severity)}>
          {conflict.severity}
        </SAPBadge>
      )
    },
    {
      key: 'status',
      label: 'Status',
      render: (_: any, conflict: Conflict) => (
        <SAPBadge variant={getStatusBadgeVariant(conflict.status)}>
          {conflict.status}
        </SAPBadge>
      )
    },
    {
      key: 'date',
      label: 'Created',
      render: (_: any, conflict: Conflict) => (
        <div>
          {format(parseISO(conflict.created_at), 'MMM dd, yyyy')}
        </div>
      )
    },
    {
      key: 'actions',
      label: 'Actions',
      render: (_: any, conflict: Conflict) => (
        <div className="sap-action-group">
          <SAPButton
            variant="action"
            actionType="view"
            onClick={() => router.visit(`/transport/assignments/conflicts/${conflict.id}`)}
            title="View Conflict"
          >
            <Eye size={16} />
          </SAPButton>

          <SAPButton
            variant="action"
            actionType="implement"
            onClick={() => {
              if (confirm('Are you sure you want to resolve this conflict?')) {
                setActionLoading(conflict.id);
                router.post(`/transport/assignments/conflicts/${conflict.id}/resolve`, {}, {
                  onFinish: () => setActionLoading(null)
                });
              }
            }}
            disabled={actionLoading === conflict.id}
            title="Resolve Conflict"
          >
            <CheckCircle size={16} />
          </SAPButton>
        </div>
      )
    }
  ];

  return (
    <DashboardLayout
      title="Conflict Reports"
      subtitle="Assignment conflict detection and resolution tracking"
      breadcrumbs={[
        { label: 'Transport', href: '/transport' },
        { label: 'Assignment Management', href: '/transport/assignments' },
        { label: 'Reports & Analytics', href: '/transport/assignments/reports' },
        { label: 'Conflicts' }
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
            reportType="ConflictReport"
            exportEndpoint="/transport/assignments/reports/conflicts/export"
            availableSections={[
              {
                key: 'conflict_summary',
                label: 'Conflict Summary',
                description: 'Overview of conflict metrics'
              },
              {
                key: 'conflict_details',
                label: 'Conflict Details',
                description: 'Detailed conflict information'
              },
              {
                key: 'conflict_trends',
                label: 'Conflict Trends',
                description: 'Historical conflict patterns'
              }
            ]}
            variant="secondary"
          >
            Export Report
          </ExportButton>
        </div>
      }
    >
      <Head title="Conflict Reports - Transport" />

      <div className="max-w-7xl mx-auto">
        {/* Conflict Metrics */}
        <div className="sap-metrics-grid">
          <SAPMetricTile
            title="Total Conflicts"
            value={metrics.total_conflicts.toString()}
            icon={<AlertTriangle size={16} />}
            variant="error"
          />

          <SAPMetricTile
            title="Active Conflicts"
            value={metrics.active_conflicts.toString()}
            icon={<AlertTriangle size={16} />}
            variant="warning"
          />

          <SAPMetricTile
            title="Resolved Conflicts"
            value={metrics.resolved_conflicts.toString()}
            icon={<CheckCircle size={16} />}
            variant="success"
          />

          <SAPMetricTile
            title="High Severity"
            value={metrics.high_severity_conflicts.toString()}
            icon={<Shield size={16} />}
            variant="error"
          />
        </div>

        {/* Filters */}
        <SAPCard
          title="Report Filters"
          subtitle="Filter conflicts by various criteria"
        >
          <div className="grid grid-cols-1 md:grid-cols-4 gap-4">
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
                Severity
              </label>
              <select
                value={selectedSeverity}
                onChange={(e) => handleSeverityChange(e.target.value)}
                className="sap-select"
              >
                <option value="all">All Severities</option>
                <option value="low">Low</option>
                <option value="medium">Medium</option>
                <option value="high">High</option>
                <option value="critical">Critical</option>
              </select>
            </div>
            
            <div>
              <label className="block text-sm font-medium text-gray-700 mb-1">
                Status
              </label>
              <select
                value={selectedStatus}
                onChange={(e) => handleStatusChange(e.target.value)}
                className="sap-select"
              >
                <option value="all">All Statuses</option>
                <option value="active">Active</option>
                <option value="resolved">Resolved</option>
                <option value="acknowledged">Acknowledged</option>
                <option value="ignored">Ignored</option>
              </select>
            </div>
            
            <div className="flex items-end">
              <div className="text-sm text-gray-600">
                Reporting Period: {dateRange?.start_date ? format(parseISO(dateRange.start_date), 'MMM dd, yyyy') : 'N/A'} - {dateRange?.end_date ? format(parseISO(dateRange.end_date), 'MMM dd, yyyy') : 'N/A'}
              </div>
            </div>
          </div>
        </SAPCard>

        {/* Conflict Trends Visualization */}
        <SAPCard
          title="Conflict Trends"
          subtitle="Historical conflict patterns over time"
        >
          <div className="space-y-4">
            <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
              {conflictTrends?.data?.slice(0, 3).map((trend, index) => (
                <div key={index} className="p-4 bg-gray-50 rounded-lg">
                  <div className="text-sm font-medium text-gray-900">{trend.period}</div>
                  <div className="mt-3 space-y-2">
                    <div className="flex justify-between">
                      <span className="text-xs text-gray-600">Total:</span>
                      <span className="text-xs font-medium">{trend.total_conflicts}</span>
                    </div>
                    <div className="flex justify-between">
                      <span className="text-xs text-gray-600">Active:</span>
                      <span className="text-xs font-medium text-orange-600">{trend.active_conflicts}</span>
                    </div>
                    <div className="flex justify-between">
                      <span className="text-xs text-gray-600">Resolved:</span>
                      <span className="text-xs font-medium text-green-600">{trend.resolved_conflicts}</span>
                    </div>
                  </div>
                </div>
              ))}
            </div>
          </div>
        </SAPCard>

        {/* Conflicts Table */}
        <SAPCard
          title={`Conflicts (${totalConflicts})`}
          subtitle="Detected assignment conflicts requiring attention"
        >
          <SAPTable
            columns={conflictColumns}
            data={conflictsData}
            emptyMessage="No conflicts found"
            emptyIcon={<AlertTriangle size={48} style={{ opacity: 0.5 }} />}
          />

          {/* Pagination */}
          {totalConflicts > perPage && (
            <SAPPagination
              currentPage={currentPage}
              lastPage={lastPage}
              total={totalConflicts}
              from={fromRecord}
              to={toRecord}
              perPage={perPage}
              onPageChange={handlePageChange}
            />
          )}
        </SAPCard>
      </div>
    </DashboardLayout>
  );
}