import { Head, router } from '@inertiajs/react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { transportNavigationConfig } from '@/config/transportNavigation';
import { PageProps } from '@/types';
import { SAPCard, SAPButton, SAPBadge } from '@/components/sap';
import { ArrowLeft, Edit, Calendar, MapPin, User, Car, Clock, FileText } from 'lucide-react';

interface Assignment {
  id: number;
  vehicle_id: number | null;
  driver_id: number | null;
  status: string;
  priority: string;
  start_date: string | null;
  end_date: string | null;
  scheduled_start_time: string | null;
  scheduled_end_time: string | null;
  expected_end_date: string | null;
  purpose: string | null;
  pickup_location: string | null;
  destination: string | null;
  notes: string | null;
  allocation_notes: string | null;
  completion_notes: string | null;
  created_at: string;
  updated_at: string;
  // Relationships
  vehicle?: {
    id: number;
    registration_number: string;
    make_model: string;
  };
  driver?: {
    id: number;
    name: string;
    personal_number: string;
  };
}

interface Props extends PageProps {
  assignment: Assignment;
}

export default function AssignmentShow({ assignment }: Props) {
  const getStatusColor = (status: string) => {
    switch (status.toLowerCase()) {
      case 'pending': return 'warning';
      case 'active': return 'success';
      case 'completed': return 'info';
      case 'cancelled': return 'error';
      default: return 'neutral';
    }
  };

  const getPriorityColor = (priority: string) => {
    switch (priority.toLowerCase()) {
      case 'low': return 'info';
      case 'normal': return 'neutral';
      case 'high': return 'warning';
      case 'urgent': return 'error';
      case 'emergency': return 'error';
      default: return 'neutral';
    }
  };

  const formatDate = (dateString: string | null) => {
    if (!dateString) return 'Not set';
    return new Date(dateString).toLocaleDateString('en-US', {
      year: 'numeric',
      month: 'long',
      day: 'numeric'
    });
  };

  const formatDateTime = (dateString: string | null) => {
    if (!dateString) return 'Not set';
    return new Date(dateString).toLocaleString('en-US', {
      year: 'numeric',
      month: 'short',
      day: 'numeric',
      hour: '2-digit',
      minute: '2-digit'
    });
  };

  return (
    <DashboardLayout
      title={`Assignment #${assignment.id}`}
      subtitle="View assignment details"
      breadcrumbs={[
        { label: 'Transport', href: '/transport' },
        { label: 'Assignments', href: '/transport/assignments' },
        { label: `Assignment #${assignment.id}` }
      ]}
      navigationConfig={transportNavigationConfig}
      dashboardType="transport"
      basePath="/transport"
      actions={
        <div className="flex gap-2">
          <SAPButton
            variant="secondary"
            onClick={() => router.visit('/transport/assignments')}
            icon={<ArrowLeft size={16} />}
          >
            Back to Assignments
          </SAPButton>
          <SAPButton
            variant="primary"
            onClick={() => router.visit(`/transport/assignments/${assignment.id}/edit`)}
            icon={<Edit size={16} />}
          >
            Edit Assignment
          </SAPButton>
        </div>
      }
    >
      <Head title={`Assignment #${assignment.id} - Transport`} />

      <div className="space-y-6">
        {/* Status Overview */}
        <SAPCard
          title="Assignment Overview"
          subtitle={`Created ${formatDateTime(assignment.created_at)}`}
        >
          <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div className="flex items-center gap-3">
              <div className="p-2 bg-blue-50 rounded-lg">
                <FileText className="h-5 w-5 text-blue-600" />
              </div>
              <div>
                <p className="text-sm text-gray-600">Status</p>
                <SAPBadge variant={getStatusColor(assignment.status)}>
                  {assignment.status}
                </SAPBadge>
              </div>
            </div>
            
            <div className="flex items-center gap-3">
              <div className="p-2 bg-orange-50 rounded-lg">
                <Clock className="h-5 w-5 text-orange-600" />
              </div>
              <div>
                <p className="text-sm text-gray-600">Priority</p>
                <SAPBadge variant={getPriorityColor(assignment.priority)}>
                  {assignment.priority}
                </SAPBadge>
              </div>
            </div>

            <div className="flex items-center gap-3">
              <div className="p-2 bg-green-50 rounded-lg">
                <Calendar className="h-5 w-5 text-green-600" />
              </div>
              <div>
                <p className="text-sm text-gray-600">Last Updated</p>
                <p className="font-medium">{formatDateTime(assignment.updated_at)}</p>
              </div>
            </div>
          </div>
        </SAPCard>

        <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
          {/* Assignment Details */}
          <SAPCard
            title="Assignment Information"
            subtitle="Core assignment details"
          >
            <div className="space-y-4">
              <div>
                <label className="text-sm font-medium text-gray-700">Purpose</label>
                <p className="mt-1 text-gray-900">{assignment.purpose || 'No purpose specified'}</p>
              </div>

              <div>
                <label className="text-sm font-medium text-gray-700">Notes</label>
                <p className="mt-1 text-gray-900">{assignment.notes || 'No notes available'}</p>
              </div>

              {assignment.allocation_notes && (
                <div>
                  <label className="text-sm font-medium text-gray-700">Allocation Notes</label>
                  <p className="mt-1 text-gray-900">{assignment.allocation_notes}</p>
                </div>
              )}

              {assignment.completion_notes && (
                <div>
                  <label className="text-sm font-medium text-gray-700">Completion Notes</label>
                  <p className="mt-1 text-gray-900">{assignment.completion_notes}</p>
                </div>
              )}
            </div>
          </SAPCard>

          {/* Resource Assignment */}
          <SAPCard
            title="Assigned Resources"
            subtitle="Vehicle and driver information"
          >
            <div className="space-y-4">
              <div className="flex items-center gap-3">
                <div className="p-2 bg-blue-50 rounded-lg">
                  <Car className="h-5 w-5 text-blue-600" />
                </div>
                <div className="flex-1">
                  <label className="text-sm font-medium text-gray-700">Vehicle</label>
                  {assignment.vehicle ? (
                    <p className="mt-1 text-gray-900">
                      {assignment.vehicle.registration_number} - {assignment.vehicle.make_model}
                    </p>
                  ) : (
                    <p className="mt-1 text-gray-500">No vehicle assigned</p>
                  )}
                </div>
              </div>

              <div className="flex items-center gap-3">
                <div className="p-2 bg-green-50 rounded-lg">
                  <User className="h-5 w-5 text-green-600" />
                </div>
                <div className="flex-1">
                  <label className="text-sm font-medium text-gray-700">Driver</label>
                  {assignment.driver ? (
                    <p className="mt-1 text-gray-900">
                      {assignment.driver.name} ({assignment.driver.personal_number})
                    </p>
                  ) : (
                    <p className="mt-1 text-gray-500">No driver assigned</p>
                  )}
                </div>
              </div>
            </div>
          </SAPCard>

          {/* Location Information */}
          <SAPCard
            title="Location Details"
            subtitle="Pickup and destination information"
          >
            <div className="space-y-4">
              <div className="flex items-start gap-3">
                <div className="p-2 bg-purple-50 rounded-lg">
                  <MapPin className="h-5 w-5 text-purple-600" />
                </div>
                <div className="flex-1">
                  <label className="text-sm font-medium text-gray-700">Pickup Location</label>
                  <p className="mt-1 text-gray-900">{assignment.pickup_location || 'Not specified'}</p>
                </div>
              </div>

              <div className="flex items-start gap-3">
                <div className="p-2 bg-red-50 rounded-lg">
                  <MapPin className="h-5 w-5 text-red-600" />
                </div>
                <div className="flex-1">
                  <label className="text-sm font-medium text-gray-700">Destination</label>
                  <p className="mt-1 text-gray-900">{assignment.destination || 'Not specified'}</p>
                </div>
              </div>
            </div>
          </SAPCard>

          {/* Schedule Information */}
          <SAPCard
            title="Schedule Information"
            subtitle="Assignment timing details"
          >
            <div className="space-y-4">
              <div>
                <label className="text-sm font-medium text-gray-700">Start Date</label>
                <p className="mt-1 text-gray-900">{formatDate(assignment.start_date)}</p>
              </div>

              <div>
                <label className="text-sm font-medium text-gray-700">End Date</label>
                <p className="mt-1 text-gray-900">{formatDate(assignment.end_date)}</p>
              </div>

              <div>
                <label className="text-sm font-medium text-gray-700">Expected End Date</label>
                <p className="mt-1 text-gray-900">{formatDate(assignment.expected_end_date)}</p>
              </div>

              {assignment.scheduled_start_time && (
                <div>
                  <label className="text-sm font-medium text-gray-700">Scheduled Start Time</label>
                  <p className="mt-1 text-gray-900">{assignment.scheduled_start_time}</p>
                </div>
              )}

              {assignment.scheduled_end_time && (
                <div>
                  <label className="text-sm font-medium text-gray-700">Scheduled End Time</label>
                  <p className="mt-1 text-gray-900">{assignment.scheduled_end_time}</p>
                </div>
              )}
            </div>
          </SAPCard>
        </div>
      </div>
    </DashboardLayout>
  );
}