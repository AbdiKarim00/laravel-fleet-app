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
  MapPin,
  Clock,
  CheckCircle,
  AlertTriangle,
  Users,
  Car,
  Calendar,
  Download,
  RefreshCw,
  Loader2,
  Eye
} from 'lucide-react';
import { useState, useEffect } from 'react';
import { format, parseISO } from 'date-fns';
import ExportButton from '@/components/common/ExportButton';

interface TrackingHistory {
  id: number;
  assignment_id: number;
  assignment_number: string;
  purpose: string;
  driver: {
    name: string;
    personal_number: string;
  };
  vehicle: {
    registration_number: string;
    make_model: string;
  };
  status: string;
  location: {
    latitude: number;
    longitude: number;
    timestamp: string;
  };
  event_type: string;
  notes?: string;
  created_at: string;
}

interface TrackingMetrics {
  total_events: number;
  location_updates: number;
  status_changes: number;
  alerts_triggered: number;
}

interface AssignmentsTrackingHistoryProps extends PageProps {
  trackingHistory: {
    data: TrackingHistory[];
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
  dateRange: {
    start_date: string;
    end_date: string;
    period: string;
  };
  filters: {
    period?: string;
    event_type?: string;
    status?: string;
    driver_id?: string;
  };
}

export default function AssignmentsTrackingHistory({ 
  trackingHistory, 
  metrics, 
  dateRange,
  filters
}: AssignmentsTrackingHistoryProps) {
  const [selectedPeriod, setSelectedPeriod] = useState(filters.period || '30_days');
  const [selectedEventType, setSelectedEventType] = useState(filters.event_type || 'all');
  const [selectedStatus, setSelectedStatus] = useState(filters.status || 'all');
  const [isRefreshing, setIsRefreshing] = useState(false);

  // Ensure tracking history data is properly structured
  const historyData = trackingHistory?.data || [];
  const totalHistory = trackingHistory?.total || trackingHistory?.meta?.total || historyData.length;
  const currentPage = trackingHistory?.current_page || trackingHistory?.meta?.current_page || 1;
  const lastPage = trackingHistory?.last_page || trackingHistory?.meta?.last_page || 1;
  const fromRecord = trackingHistory?.from || trackingHistory?.meta?.from || (historyData.length > 0 ? 1 : 0);
  const toRecord = trackingHistory?.to || trackingHistory?.meta?.to || historyData.length;
  const perPage = trackingHistory?.per_page || 10;

  const handleBack = () => {
    router.visit('/transport/assignments/tracking');
  };

  const handlePeriodChange = (period: string) => {
    setSelectedPeriod(period);
    const params: any = { period };
    if (selectedEventType !== 'all') params.event_type = selectedEventType;
    if (selectedStatus !== 'all') params.status = selectedStatus;
    
    router.get('/transport/assignments/tracking/history', params, {
      preserveState: true,
      replace: true,
    });
  };

  const handleEventTypeChange = (eventType: string) => {
    setSelectedEventType(eventType);
    const params: any = { event_type: eventType };
    if (selectedPeriod !== '30_days') params.period = selectedPeriod;
    if (selectedStatus !== 'all') params.status = selectedStatus;
    
    router.get('/transport/assignments/tracking/history', params, {
      preserveState: true,
      replace: true,
    });
  };

  const handleStatusChange = (status: string) => {
    setSelectedStatus(status);
    const params: any = { status };
    if (selectedPeriod !== '30_days') params.period = selectedPeriod;
    if (selectedEventType !== 'all') params.event_type = selectedEventType;
    
    router.get('/transport/assignments/tracking/history', params, {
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
    if (selectedEventType !== 'all') params.event_type = selectedEventType;
    if (selectedStatus !== 'all') params.status = selectedStatus;

    router.get('/transport/assignments/tracking/history', params, {
      preserveState: true,
      replace: true,
    });
  };

  const getEventTypeBadgeVariant = (eventType: string): 'success' | 'warning' | 'error' | 'info' | 'neutral' => {
    switch (eventType.toLowerCase()) {
      case 'location_update':
        return 'info';
      case 'status_change':
        return 'info'; // Changed from 'primary' to 'info' since 'primary' is not supported by SAPBadge
      case 'alert':
        return 'warning';
      case 'completion':
        return 'success';
      default:
        return 'neutral';
    }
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

  const historyColumns = [
    {
      key: 'timestamp',
      label: 'Timestamp',
      render: (_: any, history: TrackingHistory) => (
        <div>
          <div style={{ fontWeight: 'var(--auth-font-medium)' }}>
            {format(parseISO(history.created_at), 'MMM dd, yyyy')}
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            {format(parseISO(history.created_at), 'HH:mm:ss')}
          </div>
        </div>
      )
    },
    {
      key: 'assignment',
      label: 'Assignment',
      render: (_: any, history: TrackingHistory) => (
        <div>
          <div style={{ fontWeight: 'var(--auth-font-semibold)', marginBottom: 'var(--sap-space-xs)' }}>
            {history.assignment_number}
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            {history.purpose}
          </div>
        </div>
      )
    },
    {
      key: 'driver',
      label: 'Driver',
      render: (_: any, history: TrackingHistory) => (
        <div>
          <div style={{ fontWeight: 'var(--auth-font-medium)', marginBottom: 'var(--sap-space-xs)' }}>
            {history.driver?.name || 'Unknown'}
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            #{history.driver?.personal_number || 'N/A'}
          </div>
        </div>
      )
    },
    {
      key: 'vehicle',
      label: 'Vehicle',
      render: (_: any, history: TrackingHistory) => (
        <div>
          <div style={{ fontWeight: 'var(--auth-font-medium)', marginBottom: 'var(--sap-space-xs)' }}>
            {history.vehicle?.registration_number || 'Unknown'}
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            {history.vehicle?.make_model || 'N/A'}
          </div>
        </div>
      )
    },
    {
      key: 'event',
      label: 'Event Type',
      render: (_: any, history: TrackingHistory) => (
        <SAPBadge variant={getEventTypeBadgeVariant(history.event_type)}>
          {history.event_type.replace('_', ' ')}
        </SAPBadge>
      )
    },
    {
      key: 'status',
      label: 'Status',
      render: (_: any, history: TrackingHistory) => (
        <SAPBadge variant={getStatusBadgeVariant(history.status)}>
          {history.status}
        </SAPBadge>
      )
    },
    {
      key: 'location',
      label: 'Location',
      render: (_: any, history: TrackingHistory) => (
        <div>
          {history.location ? (
            <div>
              <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)', marginBottom: 'var(--sap-space-xs)' }}>
                {history.location.latitude.toFixed(6)}, {history.location.longitude.toFixed(6)}
              </div>
              <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                {format(parseISO(history.location.timestamp), 'HH:mm')}
              </div>
            </div>
          ) : (
            <span className="text-gray-500">N/A</span>
          )}
        </div>
      )
    },
    {
      key: 'actions',
      label: 'Actions',
      render: (_: any, history: TrackingHistory) => (
        <div className="sap-action-group">
          <SAPButton
            variant="action"
            actionType="view"
            onClick={() => router.visit(`/transport/assignments/${history.assignment_id}`)}
            title="View Assignment"
          >
            <Eye size={16} />
          </SAPButton>
        </div>
      )
    }
  ];

  return (
    <DashboardLayout
      title="Tracking History"
      subtitle="Historical tracking events and location updates"
      breadcrumbs={[
        { label: 'Transport', href: '/transport' },
        { label: 'Assignment Management', href: '/transport/assignments' },
        { label: 'Trip Tracking', href: '/transport/assignments/tracking' },
        { label: 'History' }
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
            Back to Tracking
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
            reportType="TrackingHistory"
            exportEndpoint="/transport/assignments/tracking/history/export"
            availableSections={[
              {
                key: 'tracking_summary',
                label: 'Tracking Summary',
                description: 'Overview of tracking events'
              },
              {
                key: 'tracking_details',
                label: 'Tracking Details',
                description: 'Detailed tracking history'
              }
            ]}
            variant="secondary"
          >
            Export History
          </ExportButton>
        </div>
      }
    >
      <Head title="Tracking History - Transport" />

      <div className="max-w-7xl mx-auto">
        {/* Tracking Metrics */}
        <div className="sap-metrics-grid">
          <SAPMetricTile
            title="Total Events"
            value={metrics.total_events.toString()}
            icon={<MapPin size={16} />}
            variant="info"
          />

          <SAPMetricTile
            title="Location Updates"
            value={metrics.location_updates.toString()}
            icon={<MapPin size={16} />}
            variant="primary"
          />

          <SAPMetricTile
            title="Status Changes"
            value={metrics.status_changes.toString()}
            icon={<Clock size={16} />}
            variant="success"
          />

          <SAPMetricTile
            title="Alerts Triggered"
            value={metrics.alerts_triggered.toString()}
            icon={<AlertTriangle size={16} />}
            variant="warning"
          />
        </div>

        {/* Filters */}
        <SAPCard
          title="History Filters"
          subtitle="Filter tracking history by various criteria"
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
                Event Type
              </label>
              <select
                value={selectedEventType}
                onChange={(e) => handleEventTypeChange(e.target.value)}
                className="sap-select"
              >
                <option value="all">All Event Types</option>
                <option value="location_update">Location Update</option>
                <option value="status_change">Status Change</option>
                <option value="alert">Alert</option>
                <option value="completion">Completion</option>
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
                <option value="en_route">En Route</option>
                <option value="in_progress">In Progress</option>
                <option value="delayed">Delayed</option>
                <option value="completed">Completed</option>
                <option value="cancelled">Cancelled</option>
              </select>
            </div>
            
            <div className="flex items-end">
              <div className="text-sm text-gray-600">
                Reporting Period: {dateRange?.start_date ? format(parseISO(dateRange.start_date), 'MMM dd, yyyy') : 'N/A'} - {dateRange?.end_date ? format(parseISO(dateRange.end_date), 'MMM dd, yyyy') : 'N/A'}
              </div>
            </div>
          </div>
        </SAPCard>

        {/* Tracking History Table */}
        <SAPCard
          title={`Tracking History (${totalHistory})`}
          subtitle="Historical tracking events and location updates"
        >
          <SAPTable
            columns={historyColumns}
            data={historyData}
            emptyMessage="No tracking history found"
            emptyIcon={<MapPin size={48} style={{ opacity: 0.5 }} />}
          />

          {/* Pagination */}
          {totalHistory > perPage && (
            <SAPPagination
              currentPage={currentPage}
              lastPage={lastPage}
              total={totalHistory}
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