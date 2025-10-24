import { Head, router } from '@inertiajs/react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { transportNavigationConfig } from '@/config/transportNavigation';
import { PageProps } from '@/types';
import {
  SAPCard,
  SAPButton,
  SAPBadge,
  SAPAlert,
  SAPDetailItem,
  SAPTable,
  SAPTableHeader,
  SAPTableHead,
  SAPTableBody,
  SAPTableRow,
  SAPTableCell
} from '@/components/sap';
import {
  ArrowLeft,
  MapPin,
  Calendar,
  Users,
  Car,
  Clock,
  AlertTriangle,
  CheckCircle,
  Eye
} from 'lucide-react';
import { format, parseISO } from 'date-fns';

interface Assignment {
  id: number;
  vehicle_id: number;
  driver_id: number;
  start_date: string;
  end_date: string | null;
  expected_end_date: string | null;
  status: string;
  priority: string;
  purpose: string;
  pickup_location: string | null;
  destination: string | null;
  notes: string | null;
  created_at: string;
  updated_at: string;
  // Relationships
  vehicle?: { id: number; registration_number: string; make_model: string; year_of_purchase: number; status: string };
  driver?: { id: number; name: string; personal_number: string; phone: string; email: string; department: string; is_active: boolean };
}

interface AssignmentTracking {
  id: number;
  assignment_id: number;
  status_type: string;
  location_lat: number | null;
  location_lng: number | null;
  location_name: string | null;
  status_timestamp: string;
  odometer_reading: number | null;
  fuel_level: number | null;
  driver_notes: string | null;
  supervisor_notes: string | null;
  metadata: any | null;
  created_at: string;
  updated_at: string;
  // Computed
  status_label: string;
  formatted_location: string | null;
}

interface HistoryProps extends PageProps {
  assignment: Assignment;
  history: AssignmentTracking[];
}

export default function History({ assignment, history }: HistoryProps) {
  const getStatusBadge = (status: string) => {
    const variants = {
      departed: 'info',
      en_route: 'warning',
      arrived_pickup: 'neutral',
      arrived_destination: 'neutral',
      delayed: 'error',
      off_route: 'error',
      emergency_stop: 'error',
      completed: 'success',
    } as const;

    const labels = {
      departed: 'Departed',
      en_route: 'En Route',
      arrived_pickup: 'Arrived at Pickup',
      arrived_destination: 'Arrived at Destination',
      delayed: 'Delayed',
      off_route: 'Off Route',
      emergency_stop: 'Emergency Stop',
      completed: 'Completed',
    } as const;

    return (
      <SAPBadge variant={variants[status as keyof typeof variants] || 'neutral'}>
        {labels[status as keyof typeof labels] || status}
      </SAPBadge>
    );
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
        {priority.charAt(0).toUpperCase() + priority.slice(1)}
      </SAPBadge>
    );
  };

  const getStatusColor = (status: string) => {
    const colors = {
      requested: 'warning',
      approved: 'warning', 
      planning: 'warning',
      allocated: 'warning',
      scheduled: 'warning',
      active: 'info',
      in_progress: 'info',
      completed: 'success',
      verified: 'success',
      cancelled: 'neutral',
      disputed: 'error',
    } as const;

    return colors[status as keyof typeof colors] || 'neutral';
  };

  return (
    <DashboardLayout
      title="Assignment History"
      subtitle={`History for Assignment #${assignment.id}`}
      breadcrumbs={[
        { label: 'Transport', href: '/transport' },
        { label: 'Assignment Management', href: '/transport/assignments' },
        { label: `Assignment #${assignment.id}`, href: `/transport/assignments/${assignment.id}` },
        { label: 'History' }
      ]}
      navigationConfig={transportNavigationConfig}
      dashboardType="transport"
      basePath="/transport"
      actions={
        <>
          <SAPButton
            variant="secondary"
            onClick={() => router.visit(`/transport/assignments/${assignment.id}`)}
            icon={<ArrowLeft size={16} />}
          >
            Back to Assignment
          </SAPButton>
        </>
      }
    >
      <Head title={`Assignment #${assignment.id} - History`} />

      {/* Assignment Overview */}
      <div style={{ display: 'grid', gridTemplateColumns: '2fr 1fr', gap: 'var(--sap-space-lg)', marginBottom: 'var(--sap-space-lg)' }}>
        <SAPCard
          title="Assignment Information"
          subtitle="Basic details about this assignment"
        >
          <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 'var(--sap-space-lg)' }}>
            <div>
              <SAPDetailItem label="Assignment ID" value={`#${assignment.id}`} />
              <SAPDetailItem label="Purpose" value={assignment.purpose} />
              <SAPDetailItem 
                label="Status" 
                value={
                  <SAPBadge variant={getStatusColor(assignment.status) as any}>
                    {assignment.status.replace('_', ' ').charAt(0).toUpperCase() + assignment.status.replace('_', ' ').slice(1)}
                  </SAPBadge>
                } 
              />
              <SAPDetailItem 
                label="Priority" 
                value={<div>{getPriorityBadge(assignment.priority)}</div>} 
              />
            </div>
            <div>
              <SAPDetailItem 
                label="Start Date" 
                value={format(parseISO(assignment.start_date), 'MMM dd, yyyy')}
              />
              {assignment.end_date && (
                <SAPDetailItem 
                  label="End Date" 
                  value={format(parseISO(assignment.end_date), 'MMM dd, yyyy')}
                />
              )}
              {assignment.expected_end_date && (
                <SAPDetailItem 
                  label="Expected End Date" 
                  value={format(parseISO(assignment.expected_end_date), 'MMM dd, yyyy')}
                />
              )}
            </div>
          </div>
        </SAPCard>

        <SAPCard
          title="Resources"
          subtitle="Assigned vehicle and driver"
        >
          {assignment.vehicle && (
            <SAPDetailItem 
              label="Vehicle" 
              value={`${assignment.vehicle.registration_number} - ${assignment.vehicle.make_model}`}
              icon={<Car size={16} />}
            />
          )}
          
          {assignment.driver && (
            <SAPDetailItem 
              label="Driver" 
              value={`${assignment.driver.name} (${assignment.driver.personal_number})`}
              icon={<Users size={16} />}
            />
          )}
        </SAPCard>
      </div>

      {/* Location Information */}
      {(assignment.pickup_location || assignment.destination) && (
        <SAPCard
          title="Location Details"
          subtitle="Pickup and destination information"
          icon={<MapPin size={16} />}
          style={{ marginBottom: 'var(--sap-space-lg)' }}
        >
          <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 'var(--sap-space-lg)' }}>
            {assignment.pickup_location && (
              <SAPDetailItem 
                label="Pickup Location" 
                value={assignment.pickup_location}
              />
            )}
            {assignment.destination && (
              <SAPDetailItem 
                label="Destination" 
                value={assignment.destination}
              />
            )}
          </div>
        </SAPCard>
      )}

      {/* History Tracking */}
      <SAPCard
        title="Tracking History"
        subtitle="Timeline of status updates and location tracking"
      >
        {history.length > 0 ? (
          <SAPTable>
            <SAPTableHeader>
              <SAPTableRow>
                <SAPTableHead>Status</SAPTableHead>
                <SAPTableHead>Timestamp</SAPTableHead>
                <SAPTableHead>Location</SAPTableHead>
                <SAPTableHead>Odometer</SAPTableHead>
                <SAPTableHead>Notes</SAPTableHead>
              </SAPTableRow>
            </SAPTableHeader>
            <SAPTableBody>
              {history.map((tracking) => (
                <SAPTableRow key={tracking.id}>
                  <SAPTableCell>
                    {getStatusBadge(tracking.status_type)}
                  </SAPTableCell>
                  <SAPTableCell>
                    {format(parseISO(tracking.status_timestamp), 'MMM dd, yyyy HH:mm')}
                  </SAPTableCell>
                  <SAPTableCell>
                    {tracking.location_name || tracking.formatted_location || 'Not specified'}
                  </SAPTableCell>
                  <SAPTableCell>
                    {tracking.odometer_reading ? `${tracking.odometer_reading} km` : 'N/A'}
                  </SAPTableCell>
                  <SAPTableCell>
                    {tracking.driver_notes || tracking.supervisor_notes || 'No notes'}
                  </SAPTableCell>
                </SAPTableRow>
              ))}
            </SAPTableBody>
          </SAPTable>
        ) : (
          <SAPAlert
            variant="info"
            title="No Tracking History"
          >
            No tracking history available for this assignment.
          </SAPAlert>
        )}
      </SAPCard>
    </DashboardLayout>
  );
}