import { Head, router } from '@inertiajs/react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { transportNavigationConfig } from '@/config/transportNavigation';
import { PageProps } from '@/types';
import {
  SAPCard,
  SAPButton,
  SAPBadge,
  SAPDetailItem
} from '@/components/sap';
import {
  ArrowLeft,
  CheckCircle,
  Clock,
  FileCheck,
  Star,
  Calendar,
  User,
  Car,
  MapPin,
  AlertTriangle,
  List
} from 'lucide-react';
import { format, parseISO } from 'date-fns';

// Interfaces
interface Assignment {
  id: number;
  status: string;
  priority: string;
  created_at: string;
  updated_at: string;
  start_date: string;
  end_date: string;
  purpose: string;
  vehicle?: { 
    id: number;
    registration_number: string; 
    make_model: string;
    year_of_purchase: number;
    status: string;
  };
  driver?: { 
    id: number;
    name: string; 
    personal_number: string;
    phone: string;
    email: string;
    department: string;
    is_active: boolean;
  };
  request?: { 
    id: number;
    purpose: string; 
    destination_address: string; 
    requested_by_user?: { name: string; email: string };
  };
  approvedBy?: { id: number; name: string };
  assignedBy?: { id: number; name: string };
  closure?: AssignmentClosure;
}

interface AssignmentClosure {
  id: number;
  completion_status: string;
  quality_rating: number;
  closure_status: string;
  completion_notes: string | null;
  vehicle_condition: string;
  driver_feedback: string | null;
  closed_at: string;
  verified_at: string | null;
  verification_status: string;
  verification_notes: string | null;
  closedBy?: { id: number; name: string };
  verifiedBy?: { id: number; name: string };
}

interface ClosureShowProps extends PageProps {
  assignment: Assignment;
}

export default function AssignmentClosureShow({ assignment }: ClosureShowProps) {
  const getStatusBadge = (status: string) => {
    const variants = {
      completed: 'success',
      pending_closure: 'warning',
      verified: 'success',
      rejected: 'error',
      requires_review: 'warning',
    } as const;

    return (
      <SAPBadge variant={variants[status as keyof typeof variants] || 'neutral'}>
        {status.replace('_', ' ').charAt(0).toUpperCase() + status.replace('_', ' ').slice(1)}
      </SAPBadge>
    );
  };

  const getClosureStatusBadge = (status: string) => {
    const variants = {
      pending: 'warning',
      pending_verification: 'warning',
      verified: 'success',
      disputed: 'error',
      completed: 'success',
    } as const;

    const statusLabels = {
      pending: 'Pending',
      pending_verification: 'Pending Verification',
      verified: 'Verified',
      disputed: 'Disputed',
      completed: 'Completed',
    };

    return (
      <SAPBadge variant={variants[status as keyof typeof variants] || 'neutral'}>
        {statusLabels[status as keyof typeof statusLabels] || status}
      </SAPBadge>
    );
  };

  const getQualityRating = (rating: number) => {
    const color = rating >= 8 ? 'var(--auth-green-600)' : rating >= 6 ? 'var(--auth-orange-600)' : 'var(--auth-red-600)';
    return (
      <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
        <Star size={18} style={{ color }} />
        <span style={{ color, fontWeight: '500', fontSize: 'var(--sap-font-body)' }}>{rating}/10</span>
      </div>
    );
  };

  // Color-coded icons for different sections
  const getIconWithColor = (IconComponent: React.ComponentType<any>, color: string) => {
    return <IconComponent size={18} style={{ color }} />;
  };

  return (
    <DashboardLayout
      title="Assignment Closure Details"
      subtitle="View detailed information about assignment closure"
      breadcrumbs={[
        { label: 'Transport', href: '/transport' },
        { label: 'Assignment Management', href: '/transport/assignments' },
        { label: 'Closure & Verification', href: '/transport/assignments/closure' },
        { label: `Assignment #${assignment.id}` }
      ]}
      navigationConfig={transportNavigationConfig}
      dashboardType="transport"
      basePath="/transport"
      actions={
        <div style={{ display: 'flex', gap: 'var(--sap-space-sm)' }}>
          <SAPButton
            variant="secondary"
            onClick={() => router.visit('/transport/assignments/closure')}
            icon={<List size={16} />}
          >
            View Queue
          </SAPButton>
          <SAPButton
            variant="secondary"
            onClick={() => window.history.back()}
            icon={<ArrowLeft size={16} />}
          >
            Back to List
          </SAPButton>
        </div>
      }
    >
      <Head title={`Assignment Closure #${assignment.id} - Transport`} />

      <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 'var(--sap-space-xl)' }}>
        {/* Assignment Information */}
        <SAPCard title="Assignment Information" style={{ padding: 'var(--sap-space-lg)' }}>
          <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-md)' }}>
            <SAPDetailItem 
              label="Assignment ID" 
              value={`#${assignment.id}`} 
              icon={getIconWithColor(FileCheck, 'var(--auth-primary)')}
            />
            <SAPDetailItem 
              label="Status" 
              value={getStatusBadge(assignment.status)} 
              icon={getIconWithColor(AlertTriangle, 'var(--auth-warning)')}
            />
            <SAPDetailItem 
              label="Purpose" 
              value={assignment.purpose || assignment.request?.purpose || 'N/A'} 
              icon={getIconWithColor(MapPin, 'var(--auth-info)')}
            />
            <SAPDetailItem 
              label="Created" 
              value={assignment.created_at ? format(parseISO(assignment.created_at), 'MMM dd, yyyy HH:mm') : 'N/A'} 
              icon={getIconWithColor(Calendar, 'var(--auth-gray-500)')}
            />
            <SAPDetailItem 
              label="Completed" 
              value={assignment.end_date ? format(parseISO(assignment.end_date), 'MMM dd, yyyy HH:mm') : 'N/A'} 
              icon={getIconWithColor(CheckCircle, 'var(--auth-success)')}
            />
          </div>
        </SAPCard>

        {/* Vehicle Information */}
        <SAPCard title="Vehicle Information" style={{ padding: 'var(--sap-space-lg)' }}>
          <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-md)' }}>
            <SAPDetailItem 
              label="Registration" 
              value={assignment.vehicle?.registration_number || 'N/A'} 
              icon={getIconWithColor(Car, 'var(--auth-primary)')}
            />
            <SAPDetailItem 
              label="Make & Model" 
              value={assignment.vehicle?.make_model || 'N/A'} 
              icon={getIconWithColor(Car, 'var(--auth-primary)')}
            />
            <SAPDetailItem 
              label="Year" 
              value={assignment.vehicle?.year_of_purchase || 'N/A'} 
              icon={getIconWithColor(Calendar, 'var(--auth-gray-500)')}
            />
            <SAPDetailItem 
              label="Status" 
              value={getStatusBadge(assignment.vehicle?.status || 'N/A')} 
              icon={getIconWithColor(AlertTriangle, 'var(--auth-warning)')}
            />
          </div>
        </SAPCard>

        {/* Driver Information */}
        <SAPCard title="Driver Information" style={{ padding: 'var(--sap-space-lg)' }}>
          <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-md)' }}>
            <SAPDetailItem 
              label="Name" 
              value={assignment.driver?.name || 'N/A'} 
              icon={getIconWithColor(User, 'var(--auth-info)')}
            />
            <SAPDetailItem 
              label="Personal Number" 
              value={assignment.driver?.personal_number || 'N/A'} 
              icon={getIconWithColor(User, 'var(--auth-info)')}
            />
            <SAPDetailItem 
              label="Department" 
              value={assignment.driver?.department || 'N/A'} 
              icon={getIconWithColor(User, 'var(--auth-info)')}
            />
            <SAPDetailItem 
              label="Phone" 
              value={assignment.driver?.phone || 'N/A'} 
              icon={getIconWithColor(User, 'var(--auth-info)')}
            />
          </div>
        </SAPCard>

        {/* Request Information */}
        <SAPCard title="Request Information" style={{ padding: 'var(--sap-space-lg)' }}>
          <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-md)' }}>
            <SAPDetailItem 
              label="Requested By" 
              value={assignment.request?.requested_by_user?.name || 'N/A'} 
              icon={getIconWithColor(User, 'var(--auth-info)')}
            />
            <SAPDetailItem 
              label="Destination" 
              value={assignment.request?.destination_address || 'N/A'} 
              icon={getIconWithColor(MapPin, 'var(--auth-info)')}
            />
            <SAPDetailItem 
              label="Assigned By" 
              value={assignment.assignedBy?.name || 'N/A'} 
              icon={getIconWithColor(User, 'var(--auth-info)')}
            />
            <SAPDetailItem 
              label="Approved By" 
              value={assignment.approvedBy?.name || 'N/A'} 
              icon={getIconWithColor(User, 'var(--auth-info)')}
            />
          </div>
        </SAPCard>

        {/* Closure Information */}
        {assignment.closure && (
          <>
            <SAPCard title="Closure Information" style={{ padding: 'var(--sap-space-lg)' }}>
              <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-md)' }}>
                <SAPDetailItem 
                  label="Completion Status" 
                  value={assignment.closure.completion_status || 'N/A'} 
                  icon={getIconWithColor(CheckCircle, 'var(--auth-success)')}
                />
                <SAPDetailItem 
                  label="Quality Rating" 
                  value={getQualityRating(assignment.closure.quality_rating || 0)} 
                  icon={getIconWithColor(Star, 'var(--auth-warning)')}
                />
                <SAPDetailItem 
                  label="Closure Status" 
                  value={getClosureStatusBadge(assignment.closure.closure_status)} 
                  icon={getIconWithColor(AlertTriangle, 'var(--auth-warning)')}
                />
                <SAPDetailItem 
                  label="Closed At" 
                  value={assignment.closure.closed_at ? format(parseISO(assignment.closure.closed_at), 'MMM dd, yyyy HH:mm') : 'N/A'} 
                  icon={getIconWithColor(Clock, 'var(--auth-gray-500)')}
                />
                <SAPDetailItem 
                  label="Closed By" 
                  value={assignment.closure.closedBy?.name || 'N/A'} 
                  icon={getIconWithColor(User, 'var(--auth-info)')}
                />
              </div>
            </SAPCard>

            {/* Verification Information */}
            <SAPCard title="Verification Information" style={{ padding: 'var(--sap-space-lg)' }}>
              <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-md)' }}>
                <SAPDetailItem 
                  label="Verification Status" 
                  value={getClosureStatusBadge(assignment.closure.verification_status)} 
                  icon={getIconWithColor(FileCheck, 'var(--auth-success)')}
                />
                <SAPDetailItem 
                  label="Verified At" 
                  value={assignment.closure.verified_at ? format(parseISO(assignment.closure.verified_at), 'MMM dd, yyyy HH:mm') : 'N/A'} 
                  icon={getIconWithColor(Clock, 'var(--auth-gray-500)')}
                />
                <SAPDetailItem 
                  label="Verified By" 
                  value={assignment.closure.verifiedBy?.name || 'N/A'} 
                  icon={getIconWithColor(User, 'var(--auth-info)')}
                />
              </div>
            </SAPCard>

            {/* Notes */}
            {(assignment.closure.completion_notes || assignment.closure.verification_notes || assignment.closure.driver_feedback) && (
              <SAPCard title="Notes" style={{ gridColumn: '1 / -1', padding: 'var(--sap-space-lg)' }}>
                <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-xl)' }}>
                  {assignment.closure.completion_notes && (
                    <div>
                      <h4 style={{ fontWeight: 'var(--auth-font-semibold)', marginBottom: 'var(--sap-space-xs)', color: 'var(--auth-gray-900)' }}>Completion Notes</h4>
                      <p style={{ color: 'var(--auth-gray-700)', lineHeight: '1.5' }}>{assignment.closure.completion_notes}</p>
                    </div>
                  )}
                  {assignment.closure.verification_notes && (
                    <div>
                      <h4 style={{ fontWeight: 'var(--auth-font-semibold)', marginBottom: 'var(--sap-space-xs)', color: 'var(--auth-gray-900)' }}>Verification Notes</h4>
                      <p style={{ color: 'var(--auth-gray-700)', lineHeight: '1.5' }}>{assignment.closure.verification_notes}</p>
                    </div>
                  )}
                  {assignment.closure.driver_feedback && (
                    <div>
                      <h4 style={{ fontWeight: 'var(--auth-font-semibold)', marginBottom: 'var(--sap-space-xs)', color: 'var(--auth-gray-900)' }}>Driver Feedback</h4>
                      <p style={{ color: 'var(--auth-gray-700)', lineHeight: '1.5' }}>{assignment.closure.driver_feedback}</p>
                    </div>
                  )}
                </div>
              </SAPCard>
            )}
          </>
        )}
      </div>
    </DashboardLayout>
  );
}