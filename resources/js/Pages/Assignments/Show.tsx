import { Head, router } from '@inertiajs/react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { transportNavigationConfig } from '@/config/transportNavigation';
import { PageProps } from '@/types';
import {
  SAPCard,
  SAPButton,
  SAPBadge,
  SAPAlert,
  SAPTable
} from '@/components/sap';
import {
  ArrowLeft,
  Edit,
  Calendar,
  Car,
  User,
  Clock,
  CheckCircle,
  AlertTriangle,
  FileText,
  MapPin
} from 'lucide-react';
import { format } from 'date-fns';

interface Vehicle {
  id: number;
  registration_number: string;
  make_model: string;
  status: string;
}

interface Driver {
  id: number;
  name: string;
  personal_number: string;
  license_number: string;
}

interface Assignment {
  id: number;
  vehicle_id: number;
  driver_id: number;
  scheduled_start_date: string;
  scheduled_end_date: string | null;
  actual_start_date: string | null;
  actual_end_date: string | null;
  status: string;
  priority: string;
  purpose: string;
  notes: string | null;
  created_at: string;
  updated_at: string;
  vehicle?: Vehicle;
  driver?: Driver;
  // Add the correct relationship properties
  requested_by?: number;
  approved_by?: number;
  assigned_by?: number;
  ended_by?: number;
  verified_by?: number;
  requestedBy?: User;
  approvedBy?: User;
  assignedBy?: User;
  endedBy?: User;
  verifiedBy?: User;
}

interface User {
  id: number;
  name: string;
  personal_number: string;
  email: string;
}

interface AssignmentsShowProps extends PageProps {
  assignment: Assignment;
  statuses: Record<string, string>;
  priorities: Record<string, string>;
}

export default function AssignmentsShow({
  assignment,
  statuses,
  priorities
}: AssignmentsShowProps) {
  const handleBack = () => {
    router.visit('/transport/assignments');
  };

  const handleEdit = () => {
    router.visit(`/transport/assignments/${assignment.id}/edit`);
  };

  const getStatusBadgeVariant = (status: string) => {
    switch (status) {
      case 'completed':
        return 'success';
      case 'cancelled':
        return 'error';
      case 'in_progress':
        return 'info';
      default:
        return 'neutral';
    }
  };

  const getPriorityBadgeVariant = (priority: string) => {
    switch (priority) {
      case 'urgent':
      case 'emergency':
        return 'error';
      case 'high':
        return 'warning';
      default:
        return 'neutral';
    }
  };

  return (
    <DashboardLayout
      title={`Assignment #${assignment.id}`}
      subtitle="View assignment details"
      breadcrumbs={[
        { label: 'Transport', href: '/transport' },
        { label: 'Assignment Management', href: '/transport/assignments' },
        { label: `Assignment #${assignment.id}` }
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
            Back to Assignments
          </SAPButton>
          <SAPButton
            variant="primary"
            onClick={handleEdit}
            icon={<Edit size={16} />}
          >
            Edit Assignment
          </SAPButton>
        </div>
      }
    >
      <Head title={`Assignment #${assignment.id} - Transport`} />

      <div className="space-y-6">
        {/* Assignment Overview */}
        <SAPCard title="Assignment Overview" subtitle="Key details about this assignment">
          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            <div className="space-y-1">
              <p className="text-sm text-gray-500">Status</p>
              <SAPBadge variant={getStatusBadgeVariant(assignment.status)}>
                {statuses[assignment.status] || assignment.status}
              </SAPBadge>
            </div>
            
            <div className="space-y-1">
              <p className="text-sm text-gray-500">Priority</p>
              <SAPBadge variant={getPriorityBadgeVariant(assignment.priority)}>
                {priorities[assignment.priority] || assignment.priority}
              </SAPBadge>
            </div>
            
            <div className="space-y-1">
              <p className="text-sm text-gray-500">Created</p>
              <p className="text-sm font-medium">
                {format(new Date(assignment.created_at), 'MMM d, yyyy')}
              </p>
            </div>
            
            <div className="space-y-1">
              <p className="text-sm text-gray-500">Last Updated</p>
              <p className="text-sm font-medium">
                {format(new Date(assignment.updated_at), 'MMM d, yyyy')}
              </p>
            </div>
          </div>
        </SAPCard>

        {/* Vehicle & Driver Information */}
        <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
          <SAPCard
            title="Vehicle Information"
            subtitle="Assigned vehicle details"
            icon={<Car className="h-5 w-5" />}
          >
            {assignment.vehicle ? (
              <div className="space-y-3">
                <div className="flex items-center gap-3">
                  <div className="bg-gray-100 p-2 rounded-lg">
                    <Car className="h-6 w-6 text-gray-600" />
                  </div>
                  <div>
                    <p className="font-medium">{assignment.vehicle.registration_number}</p>
                    <p className="text-sm text-gray-600">{assignment.vehicle.make_model}</p>
                  </div>
                </div>
                <div className="grid grid-cols-2 gap-4 text-sm">
                  <div>
                    <p className="text-gray-500">Status</p>
                    <p className="font-medium">{assignment.vehicle.status}</p>
                  </div>
                </div>
              </div>
            ) : (
              <p className="text-gray-500">No vehicle assigned</p>
            )}
          </SAPCard>

          <SAPCard
            title="Driver Information"
            subtitle="Assigned driver details"
            icon={<User className="h-5 w-5" />}
          >
            {assignment.driver ? (
              <div className="space-y-3">
                <div className="flex items-center gap-3">
                  <div className="bg-gray-100 p-2 rounded-lg">
                    <User className="h-6 w-6 text-gray-600" />
                  </div>
                  <div>
                    <p className="font-medium">{assignment.driver.name}</p>
                    <p className="text-sm text-gray-600">#{assignment.driver.personal_number}</p>
                  </div>
                </div>
                <div className="grid grid-cols-2 gap-4 text-sm">
                  <div>
                    <p className="text-gray-500">License</p>
                    <p className="font-medium">{assignment.driver.license_number}</p>
                  </div>
                </div>
              </div>
            ) : (
              <p className="text-gray-500">No driver assigned</p>
            )}
          </SAPCard>
        </div>

        {/* Schedule Information */}
        <SAPCard
          title="Schedule Details"
          subtitle="Assignment timing information"
          icon={<Calendar className="h-5 w-5" />}
        >
          <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div className="space-y-4">
              <h4 className="font-medium text-gray-900 mb-2">Planned Schedule</h4>
              <div className="space-y-3">
                <div className="flex items-center gap-3">
                  <Calendar className="h-5 w-5 text-gray-400" />
                  <div>
                    <p className="text-sm text-gray-500">Start Date</p>
                    <p className="font-medium">
                      {assignment.scheduled_start_date 
                        ? format(new Date(assignment.scheduled_start_date), 'MMM d, yyyy')
                        : 'Not set'}
                    </p>
                  </div>
                </div>
                
                <div className="flex items-center gap-3">
                  <Calendar className="h-5 w-5 text-gray-400" />
                  <div>
                    <p className="text-sm text-gray-500">End Date</p>
                    <p className="font-medium">
                      {assignment.scheduled_end_date 
                        ? format(new Date(assignment.scheduled_end_date), 'MMM d, yyyy')
                        : 'Not set'}
                    </p>
                  </div>
                </div>
              </div>
            </div>
            
            <div className="space-y-4">
              <h4 className="font-medium text-gray-900 mb-2">Actual Schedule</h4>
              <div className="space-y-3">
                <div className="flex items-center gap-3">
                  <CheckCircle className="h-5 w-5 text-gray-400" />
                  <div>
                    <p className="text-sm text-gray-500">Actual Start</p>
                    <p className="font-medium">
                      {assignment.actual_start_date 
                        ? format(new Date(assignment.actual_start_date), 'MMM d, yyyy')
                        : 'Not started'}
                    </p>
                  </div>
                </div>
                
                <div className="flex items-center gap-3">
                  <CheckCircle className="h-5 w-5 text-gray-400" />
                  <div>
                    <p className="text-sm text-gray-500">Actual End</p>
                    <p className="font-medium">
                      {assignment.actual_end_date 
                        ? format(new Date(assignment.actual_end_date), 'MMM d, yyyy')
                        : 'Not completed'}
                    </p>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </SAPCard>

        {/* Assignment Details */}
        <SAPCard title="Assignment Details" subtitle="Purpose and notes">
          <div className="space-y-4">
            <div>
              <h4 className="font-medium text-gray-900 mb-2">Purpose</h4>
              <p className="text-gray-700">{assignment.purpose || 'No purpose specified'}</p>
            </div>
            
            {assignment.notes && (
              <div>
                <h4 className="font-medium text-gray-900 mb-2">Notes</h4>
                <p className="text-gray-700 whitespace-pre-wrap">{assignment.notes}</p>
              </div>
            )}
          </div>
        </SAPCard>
      </div>
    </DashboardLayout>
  );
}