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
  SAPAlert,
  SAPTabsNew as SAPTabs,
  SAPTabsContent,
  SAPTabsList,
  SAPTabsTrigger,
  SAPModal
} from '@/components/sap';
import {
  MapPin,
  Navigation,
  Clock,
  Route,
  Plus,
  RefreshCw,
  Loader2,
  Eye,
  Play,
  Square,
  AlertTriangle,
  CheckCircle,
  Activity,
  Gauge,
  Timer,
  TrendingUp,
  Car,
  Users,
  Flag
} from 'lucide-react';
import { useState, useEffect } from 'react';
import { format, parseISO } from 'date-fns';
import ExportButton from '@/components/common/ExportButton';

// Interfaces following driver page pattern
interface Assignment {
  id: number;
  vehicle_id: number | null;
  driver_id: number | null;
  scheduled_start_date: string | null;
  scheduled_end_date: string | null;
  status: 'in_progress' | 'en_route' | 'started' | 'completed' | 'delayed';
  priority: 'low' | 'normal' | 'high' | 'urgent' | 'emergency';
  purpose: string | null;
  created_at: string;
  vehicle?: { id: number; registration_number: string; make_model: string };
  driver?: { id: number; name: string; personal_number: string; phone?: string };
  tracking?: AssignmentTracking;
  request?: {
    id: number;
    purpose: string;
    destination_address: string;
    requested_by_user?: { name: string };
  };
}

interface AssignmentTracking {
  id: number;
  assignment_id: number;
  current_latitude: number | null;
  current_longitude: number | null;
  current_status: string;
  distance_traveled: number | null;
  actual_start_time: string | null;
  actual_end_time: string | null;
  estimated_arrival_time: string | null;
  last_location_update: string | null;
  trip_completed: boolean;
}

interface TripAlert {
  id: string;
  type: 'delay' | 'fuel' | 'incident';
  severity: 'low' | 'medium' | 'high' | 'critical';
  assignment_id: number;
  title: string;
  message: string;
  timestamp: string;
}

interface LiveTrackingData {
  vehicles: Array<{
    assignment_id: number;
    vehicle: string;
    driver: string;
    status: string;
    location: {
      latitude: number;
      longitude: number;
      timestamp: string;
    };
    trip_info: {
      distance_traveled: number;
      estimated_arrival: string | null;
      is_delayed: boolean;
    };
  }>;
  last_updated: string;
  total_active: number;
}

interface TripTrackingProps extends PageProps {
  activeTrips: Assignment[];
  statistics: {
    active_trips: number;
    completed_today: number;
    delayed_trips: number;
    total_distance_today: number;
    average_trip_duration: number;
    on_time_percentage: number;
  };
  recentTrips: Assignment[];
  liveTrackingData: LiveTrackingData;
  tripAlerts: TripAlert[];
  performanceMetrics: any;
  filters: {
    status?: string;
    priority?: string;
    driver_id?: string;
    vehicle_id?: string;
    search?: string;
  };
  statusOptions: Record<string, string>;
  priorityOptions: Record<string, string>;
}

export default function TripTracking({
  activeTrips,
  statistics,
  recentTrips,
  liveTrackingData,
  tripAlerts,
  performanceMetrics,
  filters,
  statusOptions,
  priorityOptions
}: TripTrackingProps) {
  const [selectedView, setSelectedView] = useState('live');
  const [selectedTrip, setSelectedTrip] = useState<Assignment | null>(null);
  const [showTripModal, setShowTripModal] = useState(false);
  const [isRefreshing, setIsRefreshing] = useState(false);
  const [liveData, setLiveData] = useState(liveTrackingData);

  // Ensure data consistency following driver page pattern
  const activeTripsData = activeTrips || [];
  const recentTripsData = recentTrips || [];
  const alertsData = tripAlerts || [];

  // Calculate metrics from data if not provided by backend
  const displayStatistics = statistics || {
    active_trips: activeTripsData.length,
    completed_today: recentTripsData.filter(t => t.status === 'completed').length,
    delayed_trips: activeTripsData.filter(t => t.status === 'delayed').length,
    total_distance_today: 0,
    average_trip_duration: 120,
    on_time_percentage: 85.5,
  };

  // Auto-refresh live data every 30 seconds
  useEffect(() => {
    const interval = setInterval(() => {
      if (selectedView === 'live') {
        fetch('/transport/assignments/tracking/live-data')
          .then(response => response.json())
          .then(data => {
            if (data.success) {
              setLiveData(data.map_data);
            }
          })
          .catch(console.error);
      }
    }, 30000);

    return () => clearInterval(interval);
  }, [selectedView]);

  const handleRefresh = () => {
    setIsRefreshing(true);
    router.reload({
      onFinish: () => {
        setTimeout(() => setIsRefreshing(false), 500);
      }
    });
  };

  const handleTripAction = async (tripId: number, action: 'start' | 'end', data: any = {}) => {
    try {
      await router.post(`/transport/assignments/tracking/${tripId}/${action}`, data);
    } catch (error) {
      console.error(`Failed to ${action} trip:`, error);
    }
  };

  const handleViewTrip = (trip: Assignment) => {
    setSelectedTrip(trip);
    setShowTripModal(true);
  };

  const getPriorityBadge = (priority: string) => {
    const variants = {
      low: 'neutral',
      normal: 'neutral', 
      high: 'warning',
      urgent: 'error',
      emergency: 'error',
    } as const;

    return (
      <SAPBadge variant={variants[priority as keyof typeof variants] || 'neutral'}>
        {priorityOptions[priority] || priority.charAt(0).toUpperCase() + priority.slice(1)}
      </SAPBadge>
    );
  };

  const getStatusBadge = (status: string) => {
    const variants = {
      in_progress: 'info',
      en_route: 'info',
      started: 'success',
      completed: 'success',
      delayed: 'warning',
    } as const;

    return (
      <SAPBadge variant={variants[status as keyof typeof variants] || 'neutral'}>
        {statusOptions[status] || status.charAt(0).toUpperCase() + status.slice(1)}
      </SAPBadge>
    );
  };

  const getAlertBadge = (severity: string) => {
    const variants = {
      low: 'neutral',
      medium: 'warning',
      high: 'error',
      critical: 'error',
    } as const;

    return (
      <SAPBadge variant={variants[severity as keyof typeof variants] || 'neutral'}>
        {severity.charAt(0).toUpperCase() + severity.slice(1)}
      </SAPBadge>
    );
  };

  // Table columns for active trips
  const activeTripsColumns = [
    {
      key: 'trip_info',
      label: 'Trip Information',
      render: (_: any, trip: Assignment) => (
        <div>
          <div style={{ fontWeight: 'var(--auth-font-semibold)', marginBottom: 'var(--sap-space-xs)' }}>
            {trip.request?.purpose || 'No purpose specified'}
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)', marginBottom: '2px' }}>
            <MapPin size={12} style={{ display: 'inline', marginRight: '4px' }} />
            {trip.request?.destination_address || 'No destination'}
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-500)' }}>
            Trip ID: {trip.id}
          </div>
        </div>
      )
    },
    {
      key: 'vehicle_driver',
      label: 'Vehicle & Driver',
      render: (_: any, trip: Assignment) => (
        <div>
          {trip.vehicle && (
            <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)', marginBottom: '2px' }}>
              <Car size={12} style={{ display: 'inline', marginRight: '4px' }} />
              {trip.vehicle.registration_number}
            </div>
          )}
          {trip.driver && (
            <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
              <Users size={12} style={{ display: 'inline', marginRight: '4px' }} />
              {trip.driver.name}
            </div>
          )}
        </div>
      )
    },
    {
      key: 'status_priority',
      label: 'Status & Priority',
      render: (_: any, trip: Assignment) => (
        <div>
          <div style={{ marginBottom: 'var(--sap-space-xs)' }}>
            {getStatusBadge(trip.status)}
          </div>
          <div>
            {getPriorityBadge(trip.priority)}
          </div>
        </div>
      )
    },
    {
      key: 'tracking_info',
      label: 'Tracking Info',
      render: (_: any, trip: Assignment) => (
        <div>
          {trip.tracking?.distance_traveled && (
            <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)', marginBottom: '2px' }}>
              Distance: {trip.tracking.distance_traveled} km
            </div>
          )}
          {trip.tracking?.last_location_update && (
            <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)', marginBottom: '2px' }}>
              Last Update: {format(parseISO(trip.tracking.last_location_update), 'HH:mm')}
            </div>
          )}
          {trip.tracking?.estimated_arrival_time && (
            <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-green-600)' }}>
              ETA: {format(parseISO(trip.tracking.estimated_arrival_time), 'HH:mm')}
            </div>
          )}
        </div>
      )
    },
    {
      key: 'actions',
      label: 'Actions',
      render: (_: any, trip: Assignment) => (
        <div className="sap-action-group">
          <SAPButton
            variant="action"
            actionType="view"
            onClick={() => handleViewTrip(trip)}
            title="View Trip Details"
          >
            <Eye size={16} />
          </SAPButton>

          {trip.status === 'started' && (
            <SAPButton
              variant="action"
              actionType="reject"
              onClick={() => handleTripAction(trip.id, 'end')}
              title="End Trip"
            >
              <Square size={16} />
            </SAPButton>
          )}

          <SAPButton
            variant="action"
            actionType="implement"
            onClick={() => router.visit(`/transport/assignments/tracking/${trip.id}/details`)}
            title="Live Tracking"
          >
            <Navigation size={16} />
          </SAPButton>
        </div>
      )
    }
  ];

  const renderLiveMap = () => (
    <SAPCard
      title="Live Vehicle Tracking"
      subtitle={`${liveData.total_active} vehicles currently tracked • Last updated: ${format(parseISO(liveData.last_updated), 'HH:mm:ss')}`}
    >
      <div style={{ height: '500px', backgroundColor: 'var(--sap-background-section)', borderRadius: 'var(--sap-border-radius)', display: 'flex', alignItems: 'center', justifyContent: 'center', position: 'relative' }}>
        <div style={{ textAlign: 'center' }}>
          <MapPin size={48} style={{ opacity: 0.5, marginBottom: 'var(--sap-space-md)' }} />
          <h3>Live Map View</h3>
          <p style={{ color: 'var(--auth-gray-600)' }}>
            Interactive map showing real-time vehicle locations will be implemented here.
          </p>
          <div style={{ marginTop: 'var(--sap-space-md)' }}>
            <SAPButton variant="secondary" onClick={handleRefresh}>
              Refresh Location Data
            </SAPButton>
          </div>
        </div>
        
        {/* Vehicle count indicator */}
        <div style={{ 
          position: 'absolute', 
          top: 'var(--sap-space-md)', 
          right: 'var(--sap-space-md)',
          backgroundColor: 'var(--sap-accent-color)',
          color: 'white',
          padding: 'var(--sap-space-sm)',
          borderRadius: 'var(--sap-border-radius-sm)',
          fontSize: 'var(--sap-font-caption)'
        }}>
          {liveData.total_active} Active Vehicles
        </div>
      </div>
    </SAPCard>
  );

  const renderAnalytics = () => (
    <SAPCard
      title="Trip Analytics & Performance"
      subtitle="Performance metrics and analytics for trip management"
    >
      <div className="sap-metrics-grid" style={{ marginBottom: 'var(--sap-space-lg)' }}>
        <SAPMetricTile
          title="Avg Trip Duration"
          value={`${displayStatistics.average_trip_duration} min`}
          icon={<Timer size={16} />}
          variant="info"
        />

        <SAPMetricTile
          title="Distance Today"
          value={`${displayStatistics.total_distance_today.toFixed(1)} km`}
          icon={<Route size={16} />}
          variant="info"
        />

        <SAPMetricTile
          title="On-Time Rate"
          value={`${displayStatistics.on_time_percentage.toFixed(1)}%`}
          icon={<TrendingUp size={16} />}
          variant="success"
        />

        <SAPMetricTile
          title="Efficiency Score"
          value="8.5/10"
          icon={<Gauge size={16} />}
          variant="success"
        />
      </div>

      <div style={{ textAlign: 'center', padding: 'var(--sap-space-lg)' }}>
        <Activity size={48} style={{ opacity: 0.5, marginBottom: 'var(--sap-space-md)' }} />
        <h3>Analytics Dashboard</h3>
        <p style={{ color: 'var(--auth-gray-600)' }}>
          Detailed analytics charts and performance reports will be displayed here.
        </p>
      </div>
    </SAPCard>
  );

  return (
    <DashboardLayout
      title="Trip Tracking Dashboard"
      subtitle="Real-time trip monitoring and GPS tracking with comprehensive analytics"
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

          <ExportButton
            reportType="Trip Tracking"
            exportEndpoint="/transport/assignments/tracking/export"
            availableSections={[
              {
                key: 'tracking_data',
                label: 'Tracking Data',
                description: 'GPS locations and trip progress'
              },
              {
                key: 'performance_metrics',
                label: 'Performance Metrics',
                description: 'Trip performance and analytics'
              }
            ]}
            variant="secondary"
          >
            Export
          </ExportButton>

          <SAPButton
            variant="primary"
            onClick={() => router.visit('/transport/assignments/requests/create')}
            icon={<Plus size={16} />}
          >
            Create Assignment
          </SAPButton>
        </>
      }
    >
      <Head title="Trip Tracking Dashboard - Transport" />

      {/* Alert for trip alerts */}
      {alertsData.length > 0 && (
        <SAPAlert
          variant="warning"
          title="Active Trip Alerts"
          actions={
            <SAPButton
              variant="secondary"
              onClick={() => setSelectedView('alerts')}
            >
              View Alerts
            </SAPButton>
          }
        >
          {`You have ${alertsData.length} active trip alerts that require attention.`}
        </SAPAlert>
      )}

      {/* Metrics Overview following driver page pattern */}
      <div className="sap-metrics-grid">
        <SAPMetricTile
          title="Active Trips"
          value={displayStatistics.active_trips}
          icon={<Navigation size={16} />}
          variant="primary"
        />

        <SAPMetricTile
          title="Completed Today"
          value={displayStatistics.completed_today}
          icon={<CheckCircle size={16} />}
          variant="success"
        />

        <SAPMetricTile
          title="Delayed Trips"
          value={displayStatistics.delayed_trips}
          icon={<AlertTriangle size={16} />}
          variant="warning"
        />

        <SAPMetricTile
          title="On-Time Performance"
          value={`${displayStatistics.on_time_percentage.toFixed(1)}%`}
          icon={<Clock size={16} />}
          variant="info"
        />
      </div>

      {/* Main Tracking View */}
      <SAPTabs value={selectedView} onValueChange={setSelectedView}>
        <SAPTabsList>
          <SAPTabsTrigger value="live">Live Map</SAPTabsTrigger>
          <SAPTabsTrigger value="active">Active Trips</SAPTabsTrigger>
          <SAPTabsTrigger value="analytics">Analytics</SAPTabsTrigger>
          <SAPTabsTrigger value="alerts">Alerts ({alertsData.length})</SAPTabsTrigger>
        </SAPTabsList>

        <SAPTabsContent value="live">
          {renderLiveMap()}
        </SAPTabsContent>

        <SAPTabsContent value="active">
          <SAPCard
            title={`Active Trips (${activeTripsData.length})`}
            subtitle="Currently ongoing trips with real-time tracking"
          >
            <SAPTable
              columns={activeTripsColumns}
              data={activeTripsData}
              emptyMessage="No active trips"
              emptyIcon={<Navigation size={48} style={{ opacity: 0.5 }} />}
            />
          </SAPCard>
        </SAPTabsContent>

        <SAPTabsContent value="analytics">
          {renderAnalytics()}
        </SAPTabsContent>

        <SAPTabsContent value="alerts">
          <SAPCard
            title={`Trip Alerts (${alertsData.length})`}
            subtitle="Active alerts and notifications requiring attention"
          >
            <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}>
              {alertsData.map((alert) => (
                <div key={alert.id} style={{
                  padding: 'var(--sap-space-md)',
                  border: '1px solid var(--sap-border-color)',
                  borderRadius: 'var(--sap-border-radius)',
                  backgroundColor: 'var(--sap-background-section)'
                }}>
                  <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                    <div>
                      <div style={{ fontWeight: 'var(--sap-font-semibold)', marginBottom: 'var(--sap-space-xs)' }}>
                        {alert.title}
                      </div>
                      <div style={{ color: 'var(--auth-gray-600)', marginBottom: 'var(--sap-space-xs)' }}>
                        {alert.message}
                      </div>
                      <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-500)' }}>
                        {format(parseISO(alert.timestamp), 'MMM dd, HH:mm')}
                      </div>
                    </div>
                    <div style={{ display: 'flex', gap: 'var(--sap-space-sm)' }}>
                      {getAlertBadge(alert.severity)}
                      <SAPButton
                        variant="action"
                        actionType="view"
                        onClick={() => router.visit(`/transport/assignments/${alert.assignment_id}`)}
                      >
                        View Trip
                      </SAPButton>
                    </div>
                  </div>
                </div>
              ))}
              {alertsData.length === 0 && (
                <div style={{ textAlign: 'center', padding: 'var(--sap-space-lg)' }}>
                  <CheckCircle size={48} style={{ opacity: 0.5, marginBottom: 'var(--sap-space-md)' }} />
                  <h3>No Active Alerts</h3>
                  <p style={{ color: 'var(--auth-gray-600)' }}>
                    All trips are running smoothly without any alerts.
                  </p>
                </div>
              )}
            </div>
          </SAPCard>
        </SAPTabsContent>
      </SAPTabs>

      {/* Recent Trips Summary */}
      <SAPCard
        title={`Recent Trips (${recentTripsData.length})`}
        subtitle="Recently completed and ongoing trips"
      >
        <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(300px, 1fr))', gap: 'var(--sap-space-md)' }}>
          {recentTripsData.slice(0, 6).map((trip) => (
            <div key={trip.id} style={{
              padding: 'var(--sap-space-md)',
              border: '1px solid var(--sap-border-color)',
              borderRadius: 'var(--sap-border-radius)',
              backgroundColor: 'var(--sap-background-section)'
            }}>
              <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: 'var(--sap-space-sm)' }}>
                <div style={{ fontWeight: '500' }}>
                  {trip.vehicle?.registration_number || 'No Vehicle'}
                </div>
                {getStatusBadge(trip.status)}
              </div>
              <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)', marginBottom: 'var(--sap-space-xs)' }}>
                {trip.request?.destination_address || 'No destination'}
              </div>
              <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-500)' }}>
                Driver: {trip.driver?.name || 'Unassigned'}
              </div>
            </div>
          ))}
        </div>
      </SAPCard>

      {/* Trip Details Modal */}
      {showTripModal && selectedTrip && (
        <SAPModal
          isOpen={showTripModal}
          onClose={() => setShowTripModal(false)}
          title="Trip Details"
          subtitle={`Trip ${selectedTrip.id} - ${selectedTrip.request?.purpose || 'Unknown'}`}
        >
          <div style={{ padding: 'var(--sap-space-md)' }}>
            <p>Detailed trip tracking information would be displayed here...</p>
            <div style={{ display: 'flex', gap: 'var(--sap-space-sm)', justifyContent: 'flex-end', marginTop: 'var(--sap-space-lg)' }}>
              <SAPButton variant="secondary" onClick={() => setShowTripModal(false)}>
                Close
              </SAPButton>
              <SAPButton variant="primary" onClick={() => router.visit(`/transport/assignments/tracking/${selectedTrip.id}/details`)}>
                View Full Details
              </SAPButton>
            </div>
          </div>
        </SAPModal>
      )}
    </DashboardLayout>
  );
}