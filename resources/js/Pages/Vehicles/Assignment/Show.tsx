import { Head, router } from '@inertiajs/react';
import DashboardLayout from '../../../layouts/DashboardLayout';
import { transportNavigationConfig } from '../../../config/transportNavigation';
import { PageProps } from '../../../types';
import { Assignment } from '../../../types/assignment';
import {
  SAPCard,
  SAPButton,
  SAPBadge,
  SAPDetailItem,
  SAPAlert,
  SAPModal
} from '../../../components/sap';
import {
  ArrowLeft,
  Edit,
  UserX,
  RotateCcw,
  Calendar,
  MapPin,
  Car,
  User,
  Clock,
  AlertTriangle,
  CheckCircle,
  FileText,
  Settings
} from 'lucide-react';
import { format, parseISO } from 'date-fns';
import { useState } from 'react';

interface AssignmentShowProps extends PageProps {
  assignment: Assignment;
  canEdit: boolean;
  canEnd: boolean;
  canTransfer: boolean;
}

export default function Show({ 
  assignment, 
  canEdit = false, 
  canEnd = false, 
  canTransfer = false 
}: AssignmentShowProps) {
  const [showEndModal, setShowEndModal] = useState(false);
  const [showTransferModal, setShowTransferModal] = useState(false);
  const [actionLoading, setActionLoading] = useState(false);

  const handleEndAssignment = async () => {
    setActionLoading(true);
    try {
      await router.post(`/transport/assignments/${assignment.id}/end`, {
        end_reason: 'Assignment completed',
        end_date: new Date().toISOString().split('T')[0]
      }, {
        onSuccess: () => {
          setShowEndModal(false);
        },
        onFinish: () => setActionLoading(false)
      });
    } catch (error) {
      setActionLoading(false);
    }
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

  const getStatusBadge = (status: string) => {
    const variants = {
      pending: 'warning',
      planning: 'info',
      allocated: 'info',
      scheduled: 'success',
      active: 'success',
      in_progress: 'info',
      completed: 'success',
      verified: 'success',
      cancelled: 'neutral',
      disputed: 'error',
    } as const;

    return (
      <SAPBadge variant={variants[status as keyof typeof variants] || 'neutral'}>
        {status.charAt(0).toUpperCase() + status.slice(1)}
      </SAPBadge>
    );
  };

  const isActive = assignment.status === 'active' || assignment.status === 'in_progress';
  const isOverdue = assignment.expected_end_date && 
    new Date(assignment.expected_end_date) < new Date() && 
    isActive;

  return (
    <DashboardLayout
      title="Assignment Details"
      subtitle={`Assignment #${assignment.id} - ${assignment.purpose || 'Unknown Purpose'}`}
      breadcrumbs={[
        { label: 'Transport', href: '/transport' },
        { label: 'Vehicles', href: '/transport/vehicles' },
        { label: 'Assignments', href: '/transport/vehicles/assignments' },
        { label: `Assignment #${assignment.id}` }
      ]}
      navigationConfig={transportNavigationConfig}
      dashboardType="transport"
      basePath="/transport"
      actions={
        <>
          <SAPButton
            variant="secondary"
            onClick={() => router.visit('/transport/vehicles/assignments')}
            icon={<ArrowLeft size={16} />}
          >
            Back to Assignments
          </SAPButton>

          {canEdit && (
            <SAPButton
              variant="secondary"
              onClick={() => router.visit(`/transport/assignments/${assignment.id}/edit`)}
              icon={<Edit size={16} />}
            >
              Edit Assignment
            </SAPButton>
          )}

          {canTransfer && isActive && (
            <SAPButton
              variant="secondary"
              onClick={() => setShowTransferModal(true)}
              icon={<RotateCcw size={16} />}
            >
              Transfer Assignment
            </SAPButton>
          )}

          {canEnd && isActive && (
            <SAPButton
              variant="primary"
              onClick={() => setShowEndModal(true)}
              icon={<UserX size={16} />}
            >
              End Assignment
            </SAPButton>
          )}
        </>
      }
    >
      <Head title={`Assignment #${assignment.id} - Vehicle Assignment Details`} />

      {/* Overdue Alert */}
      {isOverdue && (
        <SAPAlert
          variant="warning"
          title="Assignment Overdue"
          icon={<AlertTriangle size={16} />}
        >
          This assignment is overdue and requires immediate attention.
        </SAPAlert>
      )}

      {/* Assignment Status and Basic Info */}
      <div style={{ display: 'grid', gridTemplateColumns: '2fr 1fr', gap: 'var(--sap-space-lg)', marginBottom: 'var(--sap-space-lg)' }}>
        <SAPCard
          title="Assignment Information"
          subtitle="Basic assignment details and purpose"
        >
          <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 'var(--sap-space-lg)' }}>
            <div>
              <SAPDetailItem label="Assignment ID" value={assignment.id.toString()} />
              <SAPDetailItem label="Purpose" value={assignment.purpose || 'Not specified'} />
              <SAPDetailItem label="Assignment Type" value={assignment.assignment_type || 'Regular'} />
            </div>
            <div>
              <SAPDetailItem 
                label="Status" 
                value={getStatusBadge(assignment.status)} 
              />
              <SAPDetailItem 
                label="Priority" 
                value={getPriorityBadge(assignment.priority)} 
              />
              <SAPDetailItem label="Created" value={format(parseISO(assignment.created_at), 'MMM dd, yyyy HH:mm')} />
            </div>
          </div>
        </SAPCard>

        <SAPCard
          title="Timeline"
          subtitle="Assignment schedule and dates"
          icon={<Clock size={16} />}
        >
          <div>
            <SAPDetailItem 
              label="Start Date" 
              value={assignment.start_date ? format(parseISO(assignment.start_date), 'MMM dd, yyyy HH:mm') : 'Not scheduled'}
            />
            
            {assignment.end_date ? (
              <SAPDetailItem 
                label="End Date" 
                value={format(parseISO(assignment.end_date), 'MMM dd, yyyy HH:mm')}
              />
            ) : assignment.expected_end_date ? (
              <SAPDetailItem 
                label="Expected End" 
                value={format(parseISO(assignment.expected_end_date), 'MMM dd, yyyy HH:mm')}
              />
            ) : (
              <SAPDetailItem label="End Date" value="Not specified" />
            )}

            {assignment.assigned_at && (
              <SAPDetailItem 
                label="Assigned At" 
                value={format(parseISO(assignment.assigned_at), 'MMM dd, yyyy HH:mm')}
              />
            )}
          </div>
        </SAPCard>
      </div>

      {/* Resource Assignment */}
      <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 'var(--sap-space-lg)', marginBottom: 'var(--sap-space-lg)' }}>
        <SAPCard
          title="Assigned Vehicle"
          subtitle="Vehicle details and information"
          icon={<Car size={16} />}
        >
          {assignment.vehicle ? (
            <div>
              <SAPDetailItem 
                label="Registration Number" 
                value={assignment.vehicle.registration_number}
              />
              <SAPDetailItem 
                label="Make & Model" 
                value={assignment.vehicle.make_model}
              />
              {assignment.vehicle.year_of_purchase && (
                <SAPDetailItem 
                  label="Year" 
                  value={assignment.vehicle.year_of_purchase.toString()}
                />
              )}
            </div>
          ) : (
            <div style={{ 
              textAlign: 'center', 
              padding: 'var(--sap-space-lg)', 
              color: 'var(--auth-gray-500)' 
            }}>
              <Car size={48} style={{ opacity: 0.3, marginBottom: 'var(--sap-space-sm)' }} />
              <p>No vehicle assigned</p>
            </div>
          )}
        </SAPCard>

        <SAPCard
          title="Assigned Driver"
          subtitle="Driver details and contact information"
          icon={<User size={16} />}
        >
          {assignment.driver ? (
            <div>
              <SAPDetailItem 
                label="Driver Name" 
                value={assignment.driver.name}
              />
              <SAPDetailItem 
                label="Personal Number" 
                value={assignment.driver.personal_number}
              />
              {assignment.driver.phone_number && (
                <SAPDetailItem 
                  label="Phone" 
                  value={assignment.driver.phone_number}
                />
              )}
            </div>
          ) : (
            <div style={{ 
              textAlign: 'center', 
              padding: 'var(--sap-space-lg)', 
              color: 'var(--auth-gray-500)' 
            }}>
              <User size={48} style={{ opacity: 0.3, marginBottom: 'var(--sap-space-sm)' }} />
              <p>No driver assigned</p>
            </div>
          )}
        </SAPCard>
      </div>

      {/* Location and Route Information */}
      {(assignment.pickup_location || assignment.destination) && (
        <SAPCard
          title="Location Details"
          subtitle="Pickup and destination information"
          icon={<MapPin size={16} />}
          style={{ marginBottom: 'var(--sap-space-lg)' }}
        >
          <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 'var(--sap-space-lg)' }}>
            <div>
              <SAPDetailItem 
                label="Pickup Location" 
                value={assignment.pickup_location || 'Not specified'}
              />
            </div>
            <div>
              <SAPDetailItem 
                label="Destination" 
                value={assignment.destination || 'Not specified'}
              />
            </div>
          </div>
        </SAPCard>
      )}

      {/* Additional Information */}
      {(assignment.notes || assignment.special_requirements?.length) && (
        <SAPCard
          title="Additional Information"
          subtitle="Notes and special requirements"
          icon={<FileText size={16} />}
        >
          {assignment.notes && (
            <SAPDetailItem 
              label="Notes" 
              value={assignment.notes}
            />
          )}
          
          {assignment.special_requirements?.length && (
            <SAPDetailItem 
              label="Special Requirements" 
              value={
                <ul style={{ margin: 0, paddingLeft: 'var(--sap-space-md)' }}>
                  {assignment.special_requirements.map((req, index) => (
                    <li key={index}>{req}</li>
                  ))}
                </ul>
              }
            />
          )}
        </SAPCard>
      )}

      {/* End Assignment Modal */}
      {showEndModal && (
        <SAPModal
          isOpen={showEndModal}
          onClose={() => setShowEndModal(false)}
          title="End Assignment"
          subtitle={`Are you sure you want to end this assignment?`}
        >
          <div style={{ padding: 'var(--sap-space-md)' }}>
            <p style={{ marginBottom: 'var(--sap-space-lg)', color: 'var(--auth-gray-600)' }}>
              This action will mark the assignment as completed and release the assigned resources.
            </p>

            <div style={{ display: 'flex', gap: 'var(--sap-space-sm)', justifyContent: 'flex-end' }}>
              <SAPButton 
                variant="secondary" 
                onClick={() => setShowEndModal(false)}
                disabled={actionLoading}
              >
                Cancel
              </SAPButton>
              <SAPButton
                variant="primary"
                onClick={handleEndAssignment}
                loading={actionLoading}
                icon={<UserX size={16} />}
              >
                End Assignment
              </SAPButton>
            </div>
          </div>
        </SAPModal>
      )}

      {/* Transfer Assignment Modal */}
      {showTransferModal && (
        <SAPModal
          isOpen={showTransferModal}
          onClose={() => setShowTransferModal(false)}
          title="Transfer Assignment"
          subtitle="Transfer this assignment to different resources"
        >
          <div style={{ padding: 'var(--sap-space-md)' }}>
            <p style={{ marginBottom: 'var(--sap-space-lg)', color: 'var(--auth-gray-600)' }}>
              Assignment transfer functionality will be implemented here.
            </p>

            <div style={{ display: 'flex', gap: 'var(--sap-space-sm)', justifyContent: 'flex-end' }}>
              <SAPButton variant="secondary" onClick={() => setShowTransferModal(false)}>
                Cancel
              </SAPButton>
              <SAPButton
                variant="primary"
                onClick={() => router.visit(`/transport/assignments/${assignment.id}/transfer`)}
              >
                Proceed to Transfer
              </SAPButton>
            </div>
          </div>
        </SAPModal>
      )}
    </DashboardLayout>
  );
}