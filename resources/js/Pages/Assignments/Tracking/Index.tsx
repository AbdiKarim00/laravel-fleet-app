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
  Navigation,
  Radio,
  Wifi
} from 'lucide-react';
import { useState, useEffect } from 'react';
import { format, parseISO } from 'date-fns';
import ExportButton from '@/components/common/ExportButton';

interface ActiveAssignment {
  id: number;
  assignment_number: string;
  purpose: string;
  status: string;
  tracking_status: string;
  driver: {
    name: string;
    personal_number: string;
  };
  vehicle: {
    registration_number: string;
    make_model: string;
  };
  start_date: string;
  end_date: string;
  current_location?: {
    latitude: number;
    longitude: number;
    last_updated: string;
  };
  estimated_arrival?: string;
  delay_minutes?: number;
}

interface TrackingMetrics {
  active_trips: number;
  on_time_trips: number;
  delayed_trips: number;
  completed_today: number;
}

interface RealTimeData {
  last_update: string;
  connected_devices: number;
  gps_accuracy: number;
}

interface Alert {
  id: number;
  type: string;
  severity: string;
  message: string;
  assignment_id: number;
  created_at: string;
}

interface AssignmentsTrackingIndexProps extends PageProps {
  activeAssignments: {
    data: ActiveAssignment[];
    links?: any[];
    meta?: any;
    current_page?: number;
    last_page?: number;
    per_page?: number;
    total?: number;
    from?: number;
    to?: number;
  };
  metrics: TrackingMetrics;
  realTimeData: RealTimeData;
  alerts: Alert[];
  filters: {
    search?: string;
    status?: string;
    priority?: string;
    region?: string;
    vehicle_type?: string;
  };
}

export default function AssignmentsTrackingIndex({ 
  activeAssignments, 
  metrics, 
  realTimeData, 
  alerts,
  filters 
}: AssignmentsTrackingIndexProps) {
  const [searchTerm, setSearchTerm] = useState(filters.search || '');
  const [selectedStatus, setSelectedStatus] = useState(filters.status || 'all');
  const [selectedRegion, setSelectedRegion] = useState(filters.region || '');
  const [isRefreshing, setIsRefreshing] = useState(false);
  const [actionLoading, setActionLoading] = useState<number | null>(null);

  // Ensure activeAssignments is properly structured
  const assignmentsData = activeAssignments?.data || [];
  const totalAssignments = activeAssignments?.total || activeAssignments?.meta?.total || assignmentsData.length;
  const currentPage = activeAssignments?.current_page || activeAssignments?.meta?.current_page || 1;
  const lastPage = activeAssignments?.last_page || activeAssignments?.meta?.last_page || 1;
  const fromRecord = activeAssignments?.from || activeAssignments?.meta?.from || (assignmentsData.length > 0 ? 1 : 0);
  const toRecord = activeAssignments?.to || activeAssignments?.meta?.to || assignmentsData.length;
  const perPage = activeAssignments?.per_page || 10;

  const handleSearch = () => {
    const params: any = {};

    if (searchTerm) params.search = searchTerm;
    if (selectedStatus !== 'all') params.status = selectedStatus;
    if (selectedRegion) params.region = selectedRegion;

    router.get('/transport/assignments/tracking', params, {
      preserveState: true,
      replace: true,
    });
  };

  const handleReset = () => {
    setSearchTerm('');
    setSelectedStatus('all');
    setSelectedRegion('');

    router.get('/transport/assignments/tracking', {}, {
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
    if (selectedRegion) params.region = selectedRegion;

    router.get('/transport/assignments/tracking', params, {
      preserveState: true,
      replace: true,
    });
  };

  const getStatusBadgeVariant = (status: string): 'success' | 'warning' | 'error' | 'info' | 'neutral' => {
    switch (status.toLowerCase()) {
      case 'active':
      case 'in_progress':
        return 'success';
      case 'en_route':
        return 'info';
      case 'delayed':
        return 'warning';
      case 'completed':
        return 'info'; // Changed from 'primary' to 'info' since 'primary' is not supported by SAPBadge
      case 'cancelled':
        return 'error';
      default:
        return 'neutral';
    }
  };

  const getTrackingStatusBadgeVariant = (trackingStatus: string) => {
    switch (trackingStatus.toLowerCase()) {
      case 'on_time':
        return 'success';
      case 'delayed':
        return 'warning';
      case 'off_route':
        return 'error';
      case 'no_signal':
        return 'neutral';
      default:
        return 'info';
    }
  };

  const trackingColumns = [
    {
      key: 'assignment',
      label: 'Assignment',
      render: (_: any, assignment: ActiveAssignment) => (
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
      render: (_: any, assignment: ActiveAssignment) => (
        <div>
          <div style={{ fontWeight: 'var(--auth-font-medium)', marginBottom: 'var(--sap-space-xs)' }}>
            {assignment.driver?.name || 'Unassigned'}
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            #{assignment.driver?.personal_number || 'N/A'}
          </div>
        </div>
      )
    },
    {
      key: 'vehicle',
      label: 'Vehicle',
      render: (_: any, assignment: ActiveAssignment) => (
        <div>
          <div style={{ fontWeight: 'var(--auth-font-medium)', marginBottom: 'var(--sap-space-xs)' }}>
            {assignment.vehicle?.registration_number || 'Unassigned'}
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            {assignment.vehicle?.make_model || 'N/A'}
          </div>
        </div>
      )
    },
    {
      key: 'dates',
      label: 'Schedule',
      render: (_: any, assignment: ActiveAssignment) => (
        <div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)', marginBottom: 'var(--sap-space-xs)' }}>
            Start: {format(parseISO(assignment.start_date), 'MMM dd, yyyy')}
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            End: {format(parseISO(assignment.end_date), 'MMM dd, yyyy')}
          </div>
        </div>
      )
    },
    {
      key: 'tracking',
      label: 'Tracking',
      render: (_: any, assignment: ActiveAssignment) => (
        <div>
          <div style={{ marginBottom: 'var(--sap-space-xs)' }}>
            <SAPBadge variant={getTrackingStatusBadgeVariant(assignment.tracking_status)}>
              {assignment.tracking_status}
            </SAPBadge>
          </div>
          {assignment.current_location && (
            <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
              Updated: {format(parseISO(assignment.current_location.last_updated), 'HH:mm')}
            </div>
          )}
        </div>
      )
    },
    {
      key: 'status',
      label: 'Status',
      render: (_: any, assignment: ActiveAssignment) => (
        <SAPBadge variant={getStatusBadgeVariant(assignment.status)}>
          {assignment.status}
        </SAPBadge>
      )
    },
    {
      key: 'actions',
      label: 'Actions',
      render: (_: any, assignment: ActiveAssignment) => (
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
            onClick={() => router.visit(`/transport/assignments/tracking/${assignment.id}/location`)}
            title="View Location"
          >
            <MapPin size={16} />
          </SAPButton>
        </div>
      )
    }
  ];

  return (
    <DashboardLayout
      title="Trip Tracking"
      subtitle="Monitor active assignments in real-time"
      breadcrumbs={[
        { label: 'Transport', href: '/transport' },
        { label: 'Assignment Management', href: '/transport/assignments' },
        { label: 'Trip Tracking' }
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
            onClick={() => router.visit('/transport/assignments/tracking/map')}
            icon={<MapPin size={16} />}
          >
            Map View
          </SAPButton>
        </>
      }
    >
      <Head title="Trip Tracking - Transport" />

      {/* Metrics Overview */}
      <div className="sap-metrics-grid">
        <SAPMetricTile
          title="Active Trips"
          value={metrics.active_trips.toString()}
          icon={<Navigation size={16} />}
          variant="info"
        />

        <SAPMetricTile
          title="On-Time Trips"
          value={metrics.on_time_trips.toString()}
          icon={<CheckCircle size={16} />}
          variant="success"
        />

        <SAPMetricTile
          title="Delayed Trips"
          value={metrics.delayed_trips.toString()}
          icon={<Clock size={16} />}
          variant="warning"
        />

        <SAPMetricTile
          title="Completed Today"
          value={metrics.completed_today.toString()}
          icon={<CheckCircle size={16} />}
          variant="primary"
        />
      </div>

      {/* Real-Time Status */}
      <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <SAPCard
          title="Tracking System Status"
          subtitle="Real-time monitoring system"
        >
          <div className="space-y-4">
            <div className="flex items-center justify-between">
              <span className="text-sm text-gray-600">System Status</span>
              <SAPBadge variant="success">Operational</SAPBadge>
            </div>
            <div className="flex items-center justify-between">
              <span className="text-sm text-gray-600">Connected Devices</span>
              <span className="font-medium">{realTimeData?.connected_devices || 0}</span>
            </div>
            <div className="flex items-center justify-between">
              <span className="text-sm text-gray-600">GPS Accuracy</span>
              <span className="font-medium">{realTimeData?.gps_accuracy || 0}%</span>
            </div>
            <div className="flex items-center justify-between">
              <span className="text-sm text-gray-600">Last Update</span>
              <span className="font-medium text-sm">
                {realTimeData?.last_update ? format(parseISO(realTimeData.last_update), 'HH:mm:ss') : 'N/A'}
              </span>
            </div>
          </div>
        </SAPCard>

        <SAPCard
          title="System Connectivity"
          subtitle="Device connection status"
        >
          <div className="space-y-4">
            <div className="flex items-center gap-3">
              <Wifi className="h-5 w-5 text-green-500" />
              <div>
                <div className="font-medium">GPS Tracking</div>
                <div className="text-sm text-gray-600">All devices connected</div>
              </div>
            </div>
            <div className="flex items-center gap-3">
              <Radio className="h-5 w-5 text-green-500" />
              <div>
                <div className="font-medium">Radio Communication</div>
                <div className="text-sm text-gray-600">Operational</div>
              </div>
            </div>
          </div>
        </SAPCard>

        <SAPCard
          title="Quick Actions"
          subtitle="Common tracking operations"
        >
          <div className="grid grid-cols-2 gap-3">
            <SAPButton
              variant="secondary"
              size="sm"
              onClick={() => router.visit('/transport/assignments/tracking/alerts')}
            >
              View Alerts
            </SAPButton>
            <SAPButton
              variant="secondary"
              size="sm"
              onClick={() => router.visit('/transport/assignments/tracking/history')}
            >
              History
            </SAPButton>
            <SAPButton
              variant="secondary"
              size="sm"
              onClick={() => router.visit('/transport/assignments/tracking/reports')}
            >
              Reports
            </SAPButton>
            <SAPButton
              variant="secondary"
              size="sm"
              onClick={() => router.visit('/transport/assignments/tracking/settings')}
            >
              Settings
            </SAPButton>
          </div>
        </SAPCard>
      </div>

      {/* Alerts */}
      {alerts && alerts.length > 0 && (
        <SAPCard
          title="Tracking Alerts"
          subtitle="Recent tracking system alerts"
        >
          <div className="space-y-3">
            {alerts.slice(0, 3).map(alert => (
              <div key={alert.id} className="flex items-start gap-3 p-3 bg-yellow-50 rounded-lg">
                <AlertTriangle className="h-5 w-5 text-yellow-500 mt-0.5" />
                <div>
                  <div className="font-medium text-sm">{alert.message}</div>
                  <div className="text-xs text-gray-600">
                    {format(parseISO(alert.created_at), 'MMM dd, yyyy HH:mm')}
                  </div>
                </div>
              </div>
            ))}
            {alerts.length > 3 && (
              <div className="text-center">
                <SAPButton
                  variant="ghost"
                  onClick={() => router.visit('/transport/assignments/tracking/alerts')}
                >
                  View all {alerts.length} alerts
                </SAPButton>
              </div>
            )}
          </div>
        </SAPCard>
      )}

      {/* Filters */}
      <SAPFilterCard
        title="Filters"
        subtitle="Filter active assignments by status and region"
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
              { value: 'en_route', label: 'En Route' },
              { value: 'in_progress', label: 'In Progress' },
              { value: 'delayed', label: 'Delayed' },
              { value: 'completed', label: 'Completed' }
            ]
          },
          {
            name: 'region',
            label: 'Region',
            type: 'search',
            placeholder: 'Filter by region...',
            value: selectedRegion,
            onChange: setSelectedRegion,
            onKeyDown: (e) => e.key === 'Enter' && handleSearch(),
            icon: null
          }
        ]}
        onSearch={handleSearch}
        onReset={handleReset}
      />

      {/* Active Assignments Table */}
      <SAPCard
        title={`Active Assignments (${totalAssignments})`}
        subtitle="Monitor real-time assignment progress"
      >
        <SAPTable
          columns={trackingColumns}
          data={assignmentsData}
          emptyMessage="No active assignments found"
          emptyIcon={<Navigation size={48} style={{ opacity: 0.5 }} />}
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