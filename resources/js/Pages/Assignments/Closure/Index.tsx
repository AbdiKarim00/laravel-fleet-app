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
  Check
} from 'lucide-react';
import { useState, useEffect } from 'react';
import { format, parseISO } from 'date-fns';
import ExportButton from '@/components/common/ExportButton';

interface PendingClosure {
  id: number;
  assignment_number: string;
  purpose: string;
  status: string;
  closure_status: string;
  driver: {
    name: string;
    personal_number: string;
  };
  vehicle: {
    registration_number: string;
    make_model: string;
  };
  completed_date: string;
  quality_rating?: number;
}

interface RecentCompletion {
  id: number;
  assignment_number: string;
  purpose: string;
  driver: {
    name: string;
  };
  vehicle: {
    registration_number: string;
  };
  completed_date: string;
  verified_by?: {
    name: string;
  };
  quality_score: number;
}

interface ClosureStatistics {
  pending_closures: number;
  verified_closures: number;
  rejected_closures: number;
  avg_quality_score: number;
}

interface QualityMetrics {
  on_time_completion: number;
  fuel_efficiency: number;
  vehicle_condition: number;
  driver_satisfaction: number;
}

interface VerificationItem {
  id: number;
  assignment_id: number;
  assignment_number: string;
  purpose: string;
  submitted_date: string;
  status: string;
  priority: string;
}

interface AssignmentsClosureIndexProps extends PageProps {
  pendingClosures: {
    data: PendingClosure[];
    links?: any[];
    meta?: any;
    current_page?: number;
    last_page?: number;
    per_page?: number;
    total?: number;
    from?: number;
    to?: number;
  };
  recentCompletions: {
    data: RecentCompletion[];
    links?: any[];
    meta?: any;
    current_page?: number;
    last_page?: number;
    per_page?: number;
    total?: number;
    from?: number;
    to?: number;
  };
  statistics: ClosureStatistics;
  qualityMetrics: QualityMetrics;
  verificationQueue: {
    data: VerificationItem[];
    links?: any[];
    meta?: any;
    current_page?: number;
    last_page?: number;
    per_page?: number;
    total?: number;
    from?: number;
    to?: number;
  };
  filters: {
    status?: string;
    priority?: string;
    closure_status?: string;
    date_from?: string;
    date_to?: string;
    search?: string;
  };
  statusOptions: Record<string, string>;
  priorityOptions: Record<string, string>;
  closureStatuses: Record<string, string>;
}

export default function AssignmentsClosureIndex({ 
  pendingClosures, 
  recentCompletions, 
  statistics, 
  qualityMetrics, 
  verificationQueue,
  filters,
  statusOptions,
  priorityOptions,
  closureStatuses
}: AssignmentsClosureIndexProps) {
  const [searchTerm, setSearchTerm] = useState(filters.search || '');
  const [selectedStatus, setSelectedStatus] = useState(filters.status || 'all');
  const [selectedClosureStatus, setSelectedClosureStatus] = useState(filters.closure_status || 'all');
  const [isRefreshing, setIsRefreshing] = useState(false);
  const [actionLoading, setActionLoading] = useState<number | null>(null);

  // Ensure data is properly structured
  const pendingClosuresData = pendingClosures?.data || [];
  const recentCompletionsData = recentCompletions?.data || [];
  const verificationQueueData = verificationQueue?.data || [];
  
  const totalPendingClosures = pendingClosures?.total || pendingClosures?.meta?.total || pendingClosuresData.length;
  const totalRecentCompletions = recentCompletions?.total || recentCompletions?.meta?.total || recentCompletionsData.length;
  const totalVerificationQueue = verificationQueue?.total || verificationQueue?.meta?.total || verificationQueueData.length;

  const handleSearch = () => {
    const params: any = {};

    if (searchTerm) params.search = searchTerm;
    if (selectedStatus !== 'all') params.status = selectedStatus;
    if (selectedClosureStatus !== 'all') params.closure_status = selectedClosureStatus;

    router.get('/transport/assignments/closure', params, {
      preserveState: true,
      replace: true,
    });
  };

  const handleReset = () => {
    setSearchTerm('');
    setSelectedStatus('all');
    setSelectedClosureStatus('all');

    router.get('/transport/assignments/closure', {}, {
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

  const getClosureStatusBadgeVariant = (status: string): 'success' | 'warning' | 'error' | 'info' | 'neutral' => {
    switch (status.toLowerCase()) {
      case 'completed':
        return 'success';
      case 'pending':
        return 'warning';
      case 'verified':
        return 'info'; // Changed from 'primary' to 'info' since 'primary' is not supported
      case 'rejected':
        return 'error';
      case 'requires_review':
        return 'info';
      default:
        return 'neutral';
    }
  };

  const getQualityRatingBadgeVariant = (rating: number): 'success' | 'warning' | 'error' | 'info' | 'neutral' => {
    if (rating >= 8) return 'success';
    if (rating >= 6) return 'warning';
    if (rating >= 4) return 'neutral';
    return 'error';
  };

  const pendingClosureColumns = [
    {
      key: 'assignment',
      label: 'Assignment',
      render: (_: any, closure: PendingClosure) => (
        <div>
          <div style={{ fontWeight: 'var(--auth-font-semibold)', marginBottom: 'var(--sap-space-xs)' }}>
            {closure.assignment_number}
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            {closure.purpose}
          </div>
        </div>
      )
    },
    {
      key: 'driver',
      label: 'Driver',
      render: (_: any, closure: PendingClosure) => (
        <div>
          <div style={{ fontWeight: 'var(--auth-font-medium)', marginBottom: 'var(--sap-space-xs)' }}>
            {closure.driver?.name || 'Unassigned'}
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            #{closure.driver?.personal_number || 'N/A'}
          </div>
        </div>
      )
    },
    {
      key: 'vehicle',
      label: 'Vehicle',
      render: (_: any, closure: PendingClosure) => (
        <div>
          <div style={{ fontWeight: 'var(--auth-font-medium)', marginBottom: 'var(--sap-space-xs)' }}>
            {closure.vehicle?.registration_number || 'Unassigned'}
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            {closure.completed_date ? format(parseISO(closure.completed_date), 'MMM dd, yyyy') : 'N/A'}
          </div>
        </div>
      )
    },
    {
      key: 'closure_status',
      label: 'Closure Status',
      render: (_: any, closure: PendingClosure) => (
        <SAPBadge variant={getClosureStatusBadgeVariant(closure.closure_status)}>
          {closureStatuses[closure.closure_status] || closure.closure_status}
        </SAPBadge>
      )
    },
    {
      key: 'quality',
      label: 'Quality',
      render: (_: any, closure: PendingClosure) => (
        closure.quality_rating ? (
          <SAPBadge variant={getQualityRatingBadgeVariant(closure.quality_rating)}>
            {closure.quality_rating}/10
          </SAPBadge>
        ) : (
          <span className="text-gray-500">N/A</span>
        )
      )
    },
    {
      key: 'actions',
      label: 'Actions',
      render: (_: any, closure: PendingClosure) => (
        <div className="sap-action-group">
          <SAPButton
            variant="action"
            actionType="view"
            onClick={() => router.visit(`/transport/assignments/${closure.id}`)}
            title="View Assignment"
          >
            <Eye size={16} />
          </SAPButton>

          <SAPButton
            variant="action"
            actionType="implement"
            onClick={() => router.visit(`/transport/assignments/closure/${closure.id}/close`)}
            title="Close Assignment"
          >
            <Archive size={16} />
          </SAPButton>
        </div>
      )
    }
  ];

  const verificationColumns = [
    {
      key: 'assignment',
      label: 'Assignment',
      render: (_: any, item: VerificationItem) => (
        <div>
          <div style={{ fontWeight: 'var(--auth-font-semibold)', marginBottom: 'var(--sap-space-xs)' }}>
            {item.assignment_number}
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            {item.purpose}
          </div>
        </div>
      )
    },
    {
      key: 'submitted',
      label: 'Submitted',
      render: (_: any, item: VerificationItem) => (
        <div>
          {format(parseISO(item.submitted_date), 'MMM dd, yyyy')}
        </div>
      )
    },
    {
      key: 'status',
      label: 'Status',
      render: (_: any, item: VerificationItem) => (
        <SAPBadge variant={getClosureStatusBadgeVariant(item.status)}>
          {item.status}
        </SAPBadge>
      )
    },
    {
      key: 'priority',
      label: 'Priority',
      render: (_: any, item: VerificationItem) => (
        <SAPBadge variant={getClosureStatusBadgeVariant(item.priority)}>
          {priorityOptions[item.priority] || item.priority}
        </SAPBadge>
      )
    },
    {
      key: 'actions',
      label: 'Actions',
      render: (_: any, item: VerificationItem) => (
        <div className="sap-action-group">
          <SAPButton
            variant="action"
            actionType="view"
            onClick={() => router.visit(`/transport/assignments/${item.assignment_id}`)}
            title="View Assignment"
          >
            <Eye size={16} />
          </SAPButton>

          <SAPButton
            variant="action"
            actionType="implement"
            onClick={() => router.visit(`/transport/assignments/closure/${item.assignment_id}/verify`)}
            title="Verify Closure"
          >
            <Check size={16} />
          </SAPButton>
        </div>
      )
    }
  ];

  return (
    <DashboardLayout
      title="Assignment Closure"
      subtitle="Manage assignment completion and verification"
      breadcrumbs={[
        { label: 'Transport', href: '/transport' },
        { label: 'Assignment Management', href: '/transport/assignments' },
        { label: 'Assignment Closure' }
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

          <SAPButton
            variant="primary"
            onClick={() => router.visit('/transport/assignments/closure/bulk')}
            icon={<Archive size={16} />}
          >
            Bulk Closure
          </SAPButton>
        </>
      }
    >
      <Head title="Assignment Closure - Transport" />

      {/* Metrics Overview */}
      <div className="sap-metrics-grid">
        <SAPMetricTile
          title="Pending Closures"
          value={statistics.pending_closures.toString()}
          icon={<Clock size={16} />}
          variant="warning"
        />

        <SAPMetricTile
          title="Verified Closures"
          value={statistics.verified_closures.toString()}
          icon={<CheckCircle size={16} />}
          variant="success"
        />

        <SAPMetricTile
          title="Rejected Closures"
          value={statistics.rejected_closures.toString()}
          icon={<AlertTriangle size={16} />}
          variant="error"
        />

        <SAPMetricTile
          title="Avg Quality Score"
          value={`${statistics.avg_quality_score.toFixed(1)}/10`}
          icon={<Shield size={16} />}
          variant="info"
        />
      </div>

      {/* Quality Metrics */}
      <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        <SAPCard
          title="On-Time Completion"
          subtitle="Percentage of assignments completed on time"
        >
          <div className="text-center">
            <div className="text-3xl font-bold text-green-600">{qualityMetrics.on_time_completion}%</div>
            <div className="text-sm text-gray-600 mt-2">Target: 95%</div>
          </div>
        </SAPCard>

        <SAPCard
          title="Fuel Efficiency"
          subtitle="Average fuel efficiency rating"
        >
          <div className="text-center">
            <div className="text-3xl font-bold text-blue-600">{qualityMetrics.fuel_efficiency}/10</div>
            <div className="text-sm text-gray-600 mt-2">Target: 8.0</div>
          </div>
        </SAPCard>

        <SAPCard
          title="Vehicle Condition"
          subtitle="Average vehicle condition rating"
        >
          <div className="text-center">
            <div className="text-3xl font-bold text-purple-600">{qualityMetrics.vehicle_condition}/10</div>
            <div className="text-sm text-gray-600 mt-2">Target: 8.5</div>
          </div>
        </SAPCard>

        <SAPCard
          title="Driver Satisfaction"
          subtitle="Average driver satisfaction rating"
        >
          <div className="text-center">
            <div className="text-3xl font-bold text-orange-600">{qualityMetrics.driver_satisfaction}/5</div>
            <div className="text-sm text-gray-600 mt-2">Target: 4.5</div>
          </div>
        </SAPCard>
      </div>

      {/* Filters */}
      <SAPFilterCard
        title="Filters"
        subtitle="Filter pending closures by status and closure status"
        fields={[
          {
            name: 'search',
            label: 'Search',
            type: 'search',
            placeholder: 'Search assignments...',
            value: searchTerm,
            onChange: setSearchTerm,
            onKeyDown: (e) => e.key === 'Enter' && handleSearch()
          },
          {
            name: 'status',
            label: 'Status',
            type: 'select',
            value: selectedStatus,
            onChange: setSelectedStatus,
            options: [
              { value: 'all', label: 'All statuses' },
              ...Object.entries(statusOptions).map(([key, value]) => ({
                value: key,
                label: value
              }))
            ]
          },
          {
            name: 'closure_status',
            label: 'Closure Status',
            type: 'select',
            value: selectedClosureStatus,
            onChange: setSelectedClosureStatus,
            options: [
              { value: 'all', label: 'All closure statuses' },
              ...Object.entries(closureStatuses).map(([key, value]) => ({
                value: key,
                label: value
              }))
            ]
          }
        ]}
        onSearch={handleSearch}
        onReset={handleReset}
      />

      {/* Pending Closures Table */}
      <SAPCard
        title={`Pending Closures (${totalPendingClosures})`}
        subtitle="Assignments awaiting closure"
      >
        <SAPTable
          columns={pendingClosureColumns}
          data={pendingClosuresData}
          emptyMessage="No pending closures found"
          emptyIcon={<Archive size={48} style={{ opacity: 0.5 }} />}
        />
      </SAPCard>

      {/* Verification Queue */}
      <SAPCard
        title={`Verification Queue (${totalVerificationQueue})`}
        subtitle="Assignments requiring verification"
      >
        <SAPTable
          columns={verificationColumns}
          data={verificationQueueData}
          emptyMessage="No items in verification queue"
          emptyIcon={<Shield size={48} style={{ opacity: 0.5 }} />}
        />
      </SAPCard>
    </DashboardLayout>
  );
}