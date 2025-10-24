import { Head, router } from '@inertiajs/react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { transportNavigationConfig } from '@/config/transportNavigation';
import { PageProps, Assignment } from '@/types';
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
  Calendar
} from 'lucide-react';
import { useState } from 'react';
import { format, parseISO } from 'date-fns';
import ExportButton from '@/components/common/ExportButton';

// Extended Assignment interface with additional properties used in the component
type ExtendedAssignment = Assignment & {
  driver?: { name: string; personal_number: string } | null;
  vehicle?: { registration_number: string; make: string; model: string } | null;
  status_badge?: 'active' | 'pending' | 'completed' | 'cancelled';
};

interface AssignmentsIndexProps extends PageProps {
  assignments: {
    data: ExtendedAssignment[];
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
    search?: string;
    status?: string;
    vehicle_type?: string;
    date_range?: string;
  };
  statistics: {
    total_active: number;
    pending_assignments: number;
    upcoming_assignments: number;
    completed_today: number;
    conflicts: number;
    utilization_rate: number;
  };
}

export default function AssignmentsIndex({ assignments, filters, statistics }: AssignmentsIndexProps) {
  const [searchTerm, setSearchTerm] = useState(filters.search || '');
  const [selectedStatus, setSelectedStatus] = useState(filters.status || 'all');
  const [selectedVehicleType, setSelectedVehicleType] = useState(filters.vehicle_type || '');
  const [isRefreshing, setIsRefreshing] = useState(false);
  const [actionLoading, setActionLoading] = useState<number | null>(null);

  // Ensure assignments is properly structured
  const assignmentsData = assignments?.data || [];
  const totalAssignments = assignments?.total || assignments?.meta?.total || assignmentsData.length;
  const currentPage = assignments?.current_page || assignments?.meta?.current_page || 1;
  const lastPage = assignments?.last_page || assignments?.meta?.last_page || 1;
  const fromRecord = assignments?.from || assignments?.meta?.from || (assignmentsData.length > 0 ? 1 : 0);
  const toRecord = assignments?.to || assignments?.meta?.to || assignmentsData.length;
  const perPage = assignments?.per_page || 10;

  const handleSearch = () => {
    const params: any = {};

    if (searchTerm) params.search = searchTerm;
    if (selectedStatus !== 'all') params.status = selectedStatus;
    if (selectedVehicleType) params.vehicle_type = selectedVehicleType;

    router.get('/transport/assignments', params, {
      preserveState: true,
      replace: true,
    });
  };

  const handleReset = () => {
    setSearchTerm('');
    setSelectedStatus('all');
    setSelectedVehicleType('');

    router.get('/transport/assignments', {}, {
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

    if (searchTerm) params.search = searchTerm;
    if (selectedStatus !== 'all') params.status = selectedStatus;
    if (selectedVehicleType) params.vehicle_type = selectedVehicleType;

    router.get('/transport/assignments', params, {
      preserveState: true,
      replace: true,
    });
  };

  const getStatusBadge = (status: string) => {
    const statusMap: Record<string, { variant: 'success' | 'warning' | 'error' | 'neutral' | 'info'; label: string }> = {
      active: { variant: 'success', label: 'Active' },
      pending: { variant: 'warning', label: 'Pending' },
      completed: { variant: 'info', label: 'Completed' },
      cancelled: { variant: 'error', label: 'Cancelled' },
    };

    const statusInfo = statusMap[status.toLowerCase()] || { variant: 'neutral', label: status };
    return <SAPBadge variant={statusInfo.variant}>{statusInfo.label}</SAPBadge>;
  };

  const tableColumns = [
    {
      key: 'assignment',
      label: 'Assignment',
      render: (assignment: ExtendedAssignment) => (
        <div>
          <div style={{ fontWeight: 'var(--auth-font-semibold)', marginBottom: 'var(--sap-space-xs)' }}>
            {assignment.assignment_number}
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            {assignment.purpose}
          </div>
        </div>
      )
    },
    {
      key: 'driver',
      label: 'Driver',
      render: (assignment: ExtendedAssignment) => (
        <div>
          <div style={{ fontWeight: 'var(--auth-font-medium)', marginBottom: 'var(--sap-space-xs)' }}>
            {assignment.driver?.name || 'Unassigned'}
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            {assignment.driver?.personal_number || 'N/A'}
          </div>
        </div>
      )
    },
    {
      key: 'vehicle',
      label: 'Vehicle',
      render: (assignment: ExtendedAssignment) => (
        <div>
          <div style={{ fontWeight: 'var(--auth-font-medium)', marginBottom: 'var(--sap-space-xs)' }}>
            {assignment.vehicle?.registration_number || 'Unassigned'}
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            {assignment.vehicle ? `${assignment.vehicle.make} ${assignment.vehicle.model}` : 'N/A'}
          </div>
        </div>
      )
    },
    {
      key: 'dates',
      label: 'Dates',
      render: (assignment: ExtendedAssignment) => (
        <div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)', marginBottom: 'var(--sap-space-xs)' }}>
            Start: {assignment.start_date ? format(parseISO(assignment.start_date), 'MMM dd, yyyy') : 'N/A'}
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            End: {assignment.end_date ? format(parseISO(assignment.end_date), 'MMM dd, yyyy') : 'N/A'}
          </div>
        </div>
      )
    },
    {
      key: 'status',
      label: 'Status',
      render: (assignment: ExtendedAssignment) => getStatusBadge(assignment.status)
    },
    {
      key: 'actions',
      label: 'Actions',
      render: (assignment: ExtendedAssignment) => (
        <div className="sap-action-group">
          <SAPButton
            variant="action"
            actionType="view"
            onClick={() => router.visit(`/transport/assignments/${assignment.id}`)}
            title="View Assignment"
          >
            <Eye size={16} />
          </SAPButton>

          <SAPButton
            variant="action"
            actionType="implement"
            onClick={() => router.visit(`/transport/assignments/${assignment.id}/edit`)}
            title="Edit Assignment"
          >
            <Edit size={16} />
          </SAPButton>

          <SAPButton
            variant="action"
            actionType="reject"
            onClick={() => {
              if (confirm('Are you sure you want to delete this assignment?')) {
                setActionLoading(assignment.id);
                router.delete(`/transport/assignments/${assignment.id}`, {
                  onFinish: () => setActionLoading(null)
                });
              }
            }}
            disabled={actionLoading === assignment.id}
            title="Delete Assignment"
          >
            {actionLoading === assignment.id ? (
              <Loader2 size={16} className="animate-spin" />
            ) : (
              <Trash2 size={16} />
            )}
          </SAPButton>
        </div>
      )
    }
  ];

  return (
    <DashboardLayout
      title="Assignment Management"
      subtitle="Manage vehicle and driver assignments"
      breadcrumbs={[
        { label: 'Transport', href: '/transport' },
        { label: 'Assignment Management' }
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
            reportType="Assignments"
            exportEndpoint="/transport/assignments/export"
            availableSections={[
              {
                key: 'assignment_info',
                label: 'Assignment Information',
                description: 'Basic assignment details (number, purpose, dates)'
              },
              {
                key: 'driver_data',
                label: 'Driver Data',
                description: 'Assigned driver information'
              },
              {
                key: 'vehicle_data',
                label: 'Vehicle Data',
                description: 'Assigned vehicle information'
              },
              {
                key: 'status_data',
                label: 'Status Data',
                description: 'Assignment status and history'
              }
            ]}
            availableFilters={[
              {
                key: 'search',
                label: 'Search Filter',
                options: searchTerm ? [{ value: searchTerm, label: `Search: "${searchTerm}"` }] : []
              },
              {
                key: 'status',
                label: 'Status Filter',
                options: selectedStatus && selectedStatus !== 'all' ? [{ value: selectedStatus, label: `Status: ${selectedStatus}` }] : []
              }
            ].filter(filter => filter.options.length > 0)}
            variant="secondary"
          >
            Export
          </ExportButton>

          <SAPButton
            variant="primary"
            onClick={() => router.visit('/transport/assignments/create')}
            icon={<Plus size={16} />}
          >
            Create Assignment
          </SAPButton>
        </>
      }
    >
      <Head title="Assignment Management - Transport" />

      {/* Metrics Overview */}
      <div className="sap-metrics-grid">
        <SAPMetricTile
          title="Active Assignments"
          value={statistics.total_active.toString()}
          icon={<CheckCircle size={16} />}
          variant="info"
        />

        <SAPMetricTile
          title="Pending Assignments"
          value={statistics.pending_assignments.toString()}
          icon={<Clock size={16} />}
          variant="warning"
        />

        <SAPMetricTile
          title="Upcoming Assignments"
          value={statistics.upcoming_assignments.toString()}
          icon={<Calendar size={16} />}
          variant="success"
        />

        <SAPMetricTile
          title="Utilization Rate"
          value={`${statistics.utilization_rate}%`}
          icon={<Car size={16} />}
          variant="info"
        />
      </div>

      {/* Filters */}
      <SAPFilterCard
        title="Filters"
        subtitle="Search and filter assignments by status and vehicle type"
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
              { value: 'active', label: 'Active' },
              { value: 'pending', label: 'Pending' },
              { value: 'completed', label: 'Completed' },
              { value: 'cancelled', label: 'Cancelled' }
            ]
          },
          {
            name: 'vehicle_type',
            label: 'Vehicle Type',
            type: 'search',
            placeholder: 'Filter by vehicle type...',
            value: selectedVehicleType,
            onChange: setSelectedVehicleType,
            onKeyDown: (e) => e.key === 'Enter' && handleSearch(),
            icon: null
          }
        ]}
        onSearch={handleSearch}
        onReset={handleReset}
      />

      {/* System Status */}
      {statistics.conflicts > 0 && (
        <SAPAlert
          variant="warning"
          title="Assignment Conflicts Detected"
        >
          {`${statistics.conflicts} assignment conflicts require attention.`}
        </SAPAlert>
      )}

      {/* Assignments Table */}
      <SAPCard
        title={`Assignments (${totalAssignments})`}
        subtitle="Manage your vehicle and driver assignments"
      >
        <SAPTable
          columns={tableColumns}
          data={assignmentsData}
          emptyMessage="No assignments found"
          emptyIcon={<Users size={48} style={{ opacity: 0.5 }} />}
        />

        {/* Pagination */}
        {totalAssignments > perPage && (
          <SAPPagination
            currentPage={currentPage}
            lastPage={lastPage}
            total={totalAssignments}
            from={fromRecord}
            to={toRecord}
            perPage={perPage}
            onPageChange={handlePageChange}
          />
        )}
      </SAPCard>
    </DashboardLayout>
  );
}