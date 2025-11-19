import React, { useState, useEffect } from 'react';
import { Head, usePage } from '@inertiajs/react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { getTransportNavigationForRole } from '@/config/transportNavigation';
import { PageProps } from '@/types';
import { 
  SAPCard, 
  SAPButton, 
  SAPBadge
} from '@/components/sap';
import { 
  AlertTriangle, 
  Car, 
  Activity,
  Navigation,
  Loader2,
  PanelLeft,
  PanelRight,
  PanelBottom,
  XCircle
} from 'lucide-react';
import AssignmentQueue from '@/components/trip-tracking/AssignmentQueue';
import ContextPanel from '@/components/trip-tracking/ContextPanel';
import OperationalTimeline from '@/components/trip-tracking/OperationalTimeline';
import DispatcherMap from '@/components/maps/DispatcherMap';

interface Trip {
  id: number;
  trip_number: string;
  status: string;
  status_color: string;
  vehicle: {
    id: number;
    registration_number: string;
    make_model: string;
  } | null;
  driver: {
    id: number;
    name: string;
    phone: string;
  } | null;
  route: {
    departure: string;
    destinations: string[];
    primary_destination: string;
  };
  schedule: {
    scheduled_departure: string;
    scheduled_return: string;
    actual_departure: string;
  };
  current_position: {
    latitude: number;
    longitude: number;
    speed_kph: number;
    heading: number;
    timestamp: string;
    address: string;
    is_recent: boolean;
  } | null;
  progress: {
    percentage: number;
    status: string;
    delay_minutes: number;
  };
  alerts: any[];
  eta: string;
  distance_traveled: number;
}

interface EmergencyAlert {
  id: number;
  event_type: string;
  event_label: string;
  severity: string;
  severity_color: string;
  description: string;
  timestamp: string;
  time_ago: string;
  location: string;
  vehicle: {
    id: number;
    registration_number: string;
  };
  driver: {
    id: number;
    name: string;
    phone: string;
  };
  trip: {
    id: number;
    trip_number: string;
    status: string;
  } | null;
  requires_action: boolean;
  dispatcher_notified: boolean;
}

interface RouteDeviation {
  id: number;
  vehicle_id: number;
  registration_number: string;
  driver_name: string;
  trip_number: string;
  deviation_distance: number;
  location: string;
  timestamp: string;
  time_ago: string;
  severity: string;
}

interface FleetSummary {
  total_vehicles: number;
  active_trips: number;
  available_vehicles: number;
  emergency_alerts_24h: number;
  utilization_rate: number;
}

interface TripTrackingDashboardProps extends PageProps {
  activeTrips: Trip[];
  emergencyAlerts: EmergencyAlert[];
  routeDeviations: RouteDeviation[];
  fleetSummary: FleetSummary;
}

export default function TripTrackingDashboard({ 
  activeTrips: initialActiveTrips,
  emergencyAlerts: initialEmergencyAlerts,
  routeDeviations: initialRouteDeviations,
  fleetSummary: initialFleetSummary
}: TripTrackingDashboardProps) {
  const { auth } = usePage<PageProps>().props;
  const userRole = auth?.user?.role;
  const [activeTrips, setActiveTrips] = useState<Trip[]>(initialActiveTrips);
  const [emergencyAlerts, setEmergencyAlerts] = useState<EmergencyAlert[]>(initialEmergencyAlerts);
  const [routeDeviations, setRouteDeviations] = useState<RouteDeviation[]>(initialRouteDeviations);
  const [fleetSummary, setFleetSummary] = useState<FleetSummary>(initialFleetSummary);
  const [lastUpdated, setLastUpdated] = useState<Date>(new Date());
  const [selectedTrip, setSelectedTrip] = useState<Trip | null>(null);
  const [isRefreshing, setIsRefreshing] = useState<boolean>(false);
  
  // Panel visibility state
  const [panels, setPanels] = useState({
    leftSidebar: true,
    rightSidebar: true,
    bottomBar: true
  });
  
  // Selected vehicle state for map highlighting
  const [selectedVehicleId, setSelectedVehicleId] = useState<number | null>(null);

  // Auto-refresh every 30 seconds
  useEffect(() => {
    const interval = setInterval(async () => {
      try {
        const response = await fetch('/transport/trip-tracking/data');
        const data = await response.json();
        
        setActiveTrips(data.activeTrips);
        setEmergencyAlerts(data.emergencyAlerts);
        setRouteDeviations(data.routeDeviations);
        setFleetSummary(data.fleetSummary);
        setLastUpdated(new Date(data.lastUpdated));
      } catch (error) {
        console.error('Failed to refresh tracking data:', error);
      }
    }, 30000);

    return () => clearInterval(interval);
  }, []);

  const handleRefresh = async () => {
    setIsRefreshing(true);
    try {
      const response = await fetch('/transport/trip-tracking/data');
      const data = await response.json();
      
      setActiveTrips(data.activeTrips);
      setEmergencyAlerts(data.emergencyAlerts);
      setRouteDeviations(data.routeDeviations);
      setFleetSummary(data.fleetSummary);
      setLastUpdated(new Date(data.lastUpdated));
    } catch (error) {
      console.error('Failed to refresh tracking data:', error);
    } finally {
      setIsRefreshing(false);
    }
  };

  // Update the transform functions to include more details for map highlighting
  // Transform active trips to VehicleLocation format for the map
  const transformTripsToVehicleLocations = (): Array<{assignment_id: number, vehicle: string, driver: string, status: string, location: {latitude: number, longitude: number, timestamp: string}, trip_info: {distance_traveled: number, estimated_arrival: string | null, is_delayed: boolean}}> => {
    if (!activeTrips) return [];
    
    return activeTrips
      .filter(trip => trip.current_position && trip.vehicle && trip.driver)
      .map(trip => ({
        assignment_id: trip.id,
        vehicle: trip.vehicle?.registration_number || 'Unknown',
        driver: trip.driver?.name || 'Unknown',
        status: trip.status || 'en_route',
        location: {
          latitude: trip.current_position?.latitude || 0,
          longitude: trip.current_position?.longitude || 0,
          timestamp: trip.current_position?.timestamp || new Date().toISOString()
        },
        trip_info: {
          distance_traveled: trip.distance_traveled || 0,
          estimated_arrival: trip.eta || null,
          is_delayed: trip.progress?.delay_minutes > 0 || false
        }
      }));
  };

  // Transform emergency alerts to Incident format for the map
  const transformAlertsToIncidents = (): Array<{id: number, assignment_id: number, type: string, description: string, severity: string, location: {latitude: number, longitude: number}, reported_at: string, status: string, vehicle: string, driver: string}> => {
    if (!emergencyAlerts) return [];
    
    return emergencyAlerts.map(alert => ({
      id: alert.id,
      assignment_id: alert.trip?.id || 0,
      type: alert.event_type || 'incident',
      description: alert.description || 'No description',
      severity: alert.severity || 'medium',
      location: {
        latitude: 0, // Would need actual coordinates from alert
        longitude: 0
      },
      reported_at: alert.timestamp || new Date().toISOString(),
      status: 'active',
      vehicle: alert.vehicle?.registration_number || 'Unknown',
      driver: alert.driver?.name || 'Unknown'
    }));
  };

  // Handle trip selection and update selected vehicle for map highlighting
  const handleTripSelect = (trip: Trip | null) => {
    setSelectedTrip(trip);
    if (trip && trip.vehicle && trip.vehicle.id) {
      setSelectedVehicleId(trip.vehicle.id);
    } else if (trip && trip.id) {
      // Fallback to trip id if vehicle id is not available
      setSelectedVehicleId(trip.id);
    } else {
      setSelectedVehicleId(null);
    }
  };

  // Toggle panel visibility
  const togglePanel = (panel: 'leftSidebar' | 'rightSidebar' | 'bottomBar') => {
    setPanels(prev => ({
      ...prev,
      [panel]: !prev[panel]
    }));
  };

  return (
    <DashboardLayout
      title="Fleet Dispatcher Dashboard"
      subtitle="Real-time tracking and monitoring of active trips"
      breadcrumbs={[
        { label: 'Transport', href: '/transport' },
        { label: 'Trip Tracking' }
      ]}
      navigationConfig={getTransportNavigationForRole(userRole)}
      dashboardType="transport"
      actions={
        <SAPButton
          variant="secondary"
          onClick={handleRefresh}
          disabled={isRefreshing}
          icon={isRefreshing ? <Loader2 size={16} className="animate-spin" /> : <Activity size={16} />}
        >
          {isRefreshing ? 'Refreshing...' : 'Refresh Data'}
        </SAPButton>
      }
    >
      <Head title="Fleet Dispatcher Dashboard" />

      <div className="sap-margin-bottom-small">
        <div className="sap-flex sap-justify-content--space-between sap-align-items--center">
          <SAPBadge variant="neutral" className="sap-text--small">
            Last Updated: {lastUpdated.toLocaleTimeString()}
          </SAPBadge>
          <div className="sap-flex sap-align-items--center">
            <div className="sap-status-indicator sap-status-indicator--success"></div>
            <span className="sap-text--small sap-margin-left--tiny">Live</span>
          </div>
        </div>
      </div>

      {/* Fleet Summary Cards */}
      <div className="sap-metrics-grid sap-margin-bottom--medium">
        <SAPCard>
          <div className="sap-flex sap-align-items--center">
            <div className="sap-metric-icon sap-metric-icon--primary">
              <Car size={20} />
            </div>
            <div className="sap-margin-left--small">
              <div className="sap-text--small sap-text-color--secondary">Total Vehicles</div>
              <div className="sap-text--x-large sap-font-weight--bold">{fleetSummary?.total_vehicles || 0}</div>
            </div>
          </div>
        </SAPCard>

        <SAPCard>
          <div className="sap-flex sap-align-items--center">
            <div className="sap-metric-icon sap-metric-icon--success">
              <Navigation size={20} />
            </div>
            <div className="sap-margin-left--small">
              <div className="sap-text--small sap-text-color--secondary">Active Trips</div>
              <div className="sap-text--x-large sap-font-weight--bold">{fleetSummary?.active_trips || 0}</div>
            </div>
          </div>
        </SAPCard>

        <SAPCard>
          <div className="sap-flex sap-align-items--center">
            <div className="sap-metric-icon sap-metric-icon--info">
              <Car size={20} />
            </div>
            <div className="sap-margin-left--small">
              <div className="sap-text--small sap-text-color--secondary">Available Vehicles</div>
              <div className="sap-text--x-large sap-font-weight--bold">{fleetSummary?.available_vehicles || 0}</div>
            </div>
          </div>
        </SAPCard>

        <SAPCard>
          <div className="sap-flex sap-align-items--center">
            <div className="sap-metric-icon sap-metric-icon--error">
              <AlertTriangle size={20} />
            </div>
            <div className="sap-margin-left--small">
              <div className="sap-text--small sap-text-color--secondary">Emergency Alerts (24h)</div>
              <div className="sap-text--x-large sap-font-weight--bold">{fleetSummary?.emergency_alerts_24h || 0}</div>
            </div>
          </div>
        </SAPCard>
      </div>

      {/* Command & Control Room Layout */}
      <div className="control-room-layout sap-margin-top--small" style={{ 
        display: 'grid', 
        gridTemplateColumns: `${panels.leftSidebar ? 350 : 0}px 1fr ${panels.rightSidebar ? 350 : 0}px`, 
        gridTemplateRows: `1fr ${panels.bottomBar ? 180 : 0}px`, 
        gap: '16px', 
        height: 'calc(100vh - 250px)',
        minHeight: '600px'
      }}>
        {/* Left Sidebar - Assignment Queue */}
        {panels.leftSidebar && (
          <div className="assignment-queue-panel sap-shadow--level-1" style={{ 
            gridRow: '1', 
            gridColumn: '1', 
            overflowY: 'auto',
            backgroundColor: 'white',
            borderRadius: '8px',
            border: '1px solid #e5e7eb',
            padding: '16px',
            display: 'flex',
            flexDirection: 'column'
          }}>
            <div className="sap-flex sap-align-items--center sap-margin-bottom--small">
              <h2 className="sap-title sap-title--medium sap-margin-bottom--none">Assignment Queue</h2>
              <div className="sap-margin-left--auto">
                <SAPButton 
                  variant="ghost" 
                  size="sm" 
                  icon={<XCircle size={16} />}
                  onClick={() => togglePanel('leftSidebar')}
                />
              </div>
            </div>
            <div style={{ flex: 1, overflowY: 'auto' }}>
              <AssignmentQueue 
                activeTrips={activeTrips}
                emergencyAlerts={emergencyAlerts}
                onTripSelect={handleTripSelect}
              />
            </div>
          </div>
        )}

        {/* Center Main Panel - Live Map */}
        <div className="map-panel sap-shadow--level-1" style={{ 
          gridRow: '1', 
          gridColumn: panels.leftSidebar ? (panels.rightSidebar ? '2' : '2 / span 2') : (panels.rightSidebar ? '1 / span 2' : '1 / span 3'),
          backgroundColor: 'white',
          borderRadius: '8px',
          border: '1px solid #e5e7eb',
          overflow: 'hidden',
          display: 'flex',
          flexDirection: 'column'
        }}>
          <div className="sap-flex sap-align-items--center sap-padding--small" style={{ 
            borderBottom: '1px solid #e5e7eb',
            backgroundColor: '#f9fafb'
          }}>
            <h2 className="sap-title sap-title--medium sap-margin-bottom--none">Fleet Tracking Map</h2>
            <div className="sap-margin-left--auto sap-flex sap-gap--tiny">
              {panels.leftSidebar && (
                <SAPButton 
                  variant="ghost" 
                  size="sm" 
                  icon={<PanelLeft size={16} />}
                  onClick={() => togglePanel('leftSidebar')}
                />
              )}
              {panels.rightSidebar && (
                <SAPButton 
                  variant="ghost" 
                  size="sm" 
                  icon={<PanelRight size={16} />}
                  onClick={() => togglePanel('rightSidebar')}
                />
              )}
              {panels.bottomBar && (
                <SAPButton 
                  variant="ghost" 
                  size="sm" 
                  icon={<PanelBottom size={16} />}
                  onClick={() => togglePanel('bottomBar')}
                />
              )}
            </div>
          </div>
          <div style={{ flex: 1, position: 'relative' }}>
            <div style={{ height: '100%', width: '100%' }}>
              <DispatcherMap
                vehicles={transformTripsToVehicleLocations()}
                incidents={transformAlertsToIncidents()}
                selectedVehicleId={selectedVehicleId}
                onVehicleSelect={(vehicle) => {
                  // Find the corresponding trip and select it
                  const trip = activeTrips.find(t => t.id === vehicle.assignment_id);
                  if (trip) handleTripSelect(trip);
                }}
                onIncidentSelect={(incident) => {
                  // Find the corresponding trip and select it
                  const trip = activeTrips.find(t => t.id === incident.assignment_id);
                  if (trip) handleTripSelect(trip);
                }}
              />
            </div>
          </div>
        </div>

        {/* Right Sidebar - Context Panel */}
        {panels.rightSidebar && (
          <div className="context-panel sap-shadow--level-1" style={{ 
            gridRow: '1', 
            gridColumn: '3', 
            overflowY: 'auto',
            backgroundColor: 'white',
            borderRadius: '8px',
            border: '1px solid #e5e7eb',
            padding: '16px',
            display: 'flex',
            flexDirection: 'column'
          }}>
            <div className="sap-flex sap-align-items--center sap-margin-bottom--small">
              <h2 className="sap-title sap-title--medium sap-margin-bottom--none">Context Panel</h2>
              <div className="sap-margin-left--auto">
                <SAPButton 
                  variant="ghost" 
                  size="sm" 
                  icon={<XCircle size={16} />}
                  onClick={() => togglePanel('rightSidebar')}
                />
              </div>
            </div>
            <div style={{ flex: 1, overflowY: 'auto' }}>
              <ContextPanel 
                selectedTrip={selectedTrip}
                activeTrips={activeTrips}
              />
            </div>
          </div>
        )}

        {/* Bottom Bar - Operational Timeline */}
        {panels.bottomBar && (
          <div className="timeline-panel sap-shadow--level-1" style={{ 
            gridRow: '2', 
            gridColumn: '1 / span 3',
            backgroundColor: 'white',
            borderRadius: '8px',
            border: '1px solid #e5e7eb',
            padding: '16px',
            maxHeight: '180px',
            overflowY: 'auto'
          }}>
            <div className="sap-flex sap-align-items--center sap-margin-bottom--small">
              <h2 className="sap-title sap-title--medium sap-margin-bottom--none">Operational Timeline</h2>
              <div className="sap-margin-left--auto">
                <SAPButton 
                  variant="ghost" 
                  size="sm" 
                  icon={<XCircle size={16} />}
                  onClick={() => togglePanel('bottomBar')}
                />
              </div>
            </div>
            <OperationalTimeline 
              emergencyAlerts={emergencyAlerts}
              routeDeviations={routeDeviations}
            />
          </div>
        )}
      </div>
    </DashboardLayout>
  );
}