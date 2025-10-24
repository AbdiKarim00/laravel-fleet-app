import React, { useEffect, useState } from 'react';
import { Head, router, usePage, useForm } from '@inertiajs/react';
import { toast } from 'sonner';
import DashboardLayout from '@/layouts/DashboardLayout';
import { transportNavigationConfig } from '@/config/transportNavigation';
import { PageProps } from '@/types';
import {
  SAPCard,
  SAPButton,
  SAPBadge,
  SAPMetricTile
} from '@/components/sap';
import StatusUpdateModal from '@/components/modals/StatusUpdateModal';
import {
  ArrowLeft,
  Edit,
  Car,
  Calendar,
  DollarSign,
  Clock,
  User,
  FileText,
  CheckCircle,
  AlertTriangle,
  RefreshCw
} from 'lucide-react';

interface Vehicle {
  id: number;
  registration_number: string;
  make_model: string;
  current_mileage?: number;
  activeAssignment?: {
    id: number;
    driver?: {
      name: string;
    };
  };
}

interface User {
  id: number;
  name: string;
  email: string;
}

interface ServiceProvider {
  id: number;
  name: string;
  contact_person: string;
  phone: string;
  location: string;
}

interface WorkOrder {
  id: number;
  work_order_number: string;
  work_description: string;
  status: string;
  status_label: string;
  assigned_date: string;
  expected_completion_date: string;
  actual_completion_date?: string;
  estimated_cost?: number;
  actual_cost?: number;
  quality_rating?: string;
  quality_rating_label?: string;
  completion_notes?: string;
  issues_encountered?: string;
  is_overdue: boolean;
  vehicle: Vehicle;
  assignedBy: User;
  completedBy?: User;
  created_at: string;
  updated_at: string;
}

interface StatusTransition {
  status: string;
  label: string;
  validation_requirements: string[];
  business_rules: string[];
  can_transition: boolean;
}

interface StatusUpdateData {
  status: string;
  actual_completion_date?: string;
  actual_cost?: number;
  quality_rating?: number;
  completion_notes?: string;
  issues_encountered?: string;
  cancellation_reason?: string;
  hold_reason?: string;
  resume_reason?: string;
  overdue_explanation?: string;
  confirmed?: boolean;
}

interface WorkOrderShowProps extends PageProps {
  provider: ServiceProvider;
  workOrder: WorkOrder;
  availableTransitions: Record<string, StatusTransition>;
  transitionHistory?: any[];
}

export default function WorkOrderShow({ provider, workOrder, availableTransitions, transitionHistory }: WorkOrderShowProps) {
  const { props } = usePage();
  const [showStatusModal, setShowStatusModal] = useState(false);
  const { post, processing } = useForm();

  // Handle toast notifications
  useEffect(() => {
    if (props.toast) {
      const { type, title, message } = props.toast as any;
      if (type === 'success') {
        toast.success(title, { description: message });
      } else if (type === 'error') {
        toast.error(title, { description: message });
      }
    }
  }, [props.toast]);

  const formatCurrency = (amount: number) => {
    return new Intl.NumberFormat('en-KE', {
      style: 'currency',
      currency: 'KES'
    }).format(amount);
  };

  const formatDate = (dateString: string) => {
    return new Date(dateString).toLocaleDateString('en-KE', {
      year: 'numeric',
      month: 'long',
      day: 'numeric'
    });
  };

  const getStatusBadgeVariant = (status: string) => {
    switch (status) {
      case 'completed': return 'success';
      case 'in_progress': return 'primary';
      case 'assigned': return 'warning';
      case 'cancelled': return 'error';
      default: return 'neutral';
    }
  };

  const getQualityBadgeVariant = (rating?: string) => {
    switch (rating) {
      case 'good': return 'success';
      case 'average': return 'warning';
      case 'poor': return 'error';
      default: return 'neutral';
    }
  };

  const handleStatusUpdate = async (data: StatusUpdateData): Promise<void> => {
    return new Promise((resolve, reject) => {
      post(route('transport.service-providers.work-orders.update-status', [provider.id, workOrder.id]), {
        data,
        onSuccess: () => {
          setShowStatusModal(false);
          resolve();
        },
        onError: (errors) => {
          reject(new Error(errors.message || 'Failed to update status'));
        }
      });
    });
  };

  const canUpdateStatus = Object.keys(availableTransitions || {}).length > 0;

  return (
    <DashboardLayout
      title={`Work Order ${workOrder.work_order_number}`}
      subtitle={`${provider.name} - ${workOrder.status_label}`}
      breadcrumbs={[
        { label: 'Transport', href: '/transport' },
        { label: 'Service Providers', href: '/transport/service-providers' },
        { label: provider.name, href: `/transport/service-providers/${provider.id}` },
        { label: workOrder.work_order_number }
      ]}
      navigationConfig={transportNavigationConfig}
      dashboardType="transport"
      basePath="/transport"
    >
      <Head title={`${workOrder.work_order_number} - Work Orders`} />

      {/* Status Overview */}
      <div style={{ display: 'grid', gridTemplateColumns: 'repeat(4, 1fr)', gap: 'var(--sap-space-lg)', marginBottom: 'var(--sap-space-lg)' }}>
        <SAPCard style={{ textAlign: 'center' }}>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)', marginBottom: 'var(--sap-space-xs)' }}>
            Status
          </div>
          <SAPBadge variant={getStatusBadgeVariant(workOrder.status)} size="lg">
            {workOrder.status_label}
          </SAPBadge>
          {workOrder.is_overdue && (
            <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--sap-error)', marginTop: 'var(--sap-space-xs)' }}>
              <AlertTriangle size={12} style={{ display: 'inline', marginRight: '4px' }} />
              Overdue
            </div>
          )}
          {canUpdateStatus && (
            <div style={{ marginTop: 'var(--sap-space-sm)' }}>
              <SAPButton
                variant="secondary"
                size="sm"
                onClick={() => setShowStatusModal(true)}
                disabled={processing}
                icon={<RefreshCw size={14} />}
              >
                Update Status
              </SAPButton>
            </div>
          )}
        </SAPCard>

        <SAPCard style={{ textAlign: 'center' }}>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)', marginBottom: 'var(--sap-space-xs)' }}>
            Estimated Cost
          </div>
          <div style={{ fontSize: 'var(--sap-font-header-3)', fontWeight: 'var(--auth-font-bold)', color: 'var(--auth-primary)' }}>
            {workOrder.estimated_cost ? formatCurrency(workOrder.estimated_cost) : 'Not set'}
          </div>
        </SAPCard>

        <SAPCard style={{ textAlign: 'center' }}>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)', marginBottom: 'var(--sap-space-xs)' }}>
            Actual Cost
          </div>
          <div style={{ fontSize: 'var(--sap-font-header-3)', fontWeight: 'var(--auth-font-bold)', color: workOrder.actual_cost ? 'var(--sap-success)' : 'var(--auth-gray-500)' }}>
            {workOrder.actual_cost ? formatCurrency(workOrder.actual_cost) : 'Pending'}
          </div>
        </SAPCard>

        <SAPCard style={{ textAlign: 'center' }}>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)', marginBottom: 'var(--sap-space-xs)' }}>
            Quality Rating
          </div>
          {workOrder.quality_rating_label ? (
            <SAPBadge variant={getQualityBadgeVariant(workOrder.quality_rating)} size="lg">
              {workOrder.quality_rating_label}
            </SAPBadge>
          ) : (
            <div style={{ color: 'var(--auth-gray-500)' }}>Not rated</div>
          )}
        </SAPCard>
      </div>

      {/* Main Content */}
      <div style={{ display: 'grid', gridTemplateColumns: '2fr 1fr', gap: 'var(--sap-space-lg)' }}>
        
        {/* Left Column */}
        <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
          
          {/* Work Order Details */}
          <SAPCard
            title="Work Order Details"
            subtitle="Description and requirements"
          >
            <div style={{ marginBottom: 'var(--sap-space-lg)' }}>
              <h5 style={{ marginBottom: 'var(--sap-space-sm)', color: 'var(--auth-gray-900)' }}>Work Description</h5>
              <p style={{ fontSize: 'var(--sap-font-body)', color: 'var(--auth-gray-700)', lineHeight: 1.5 }}>
                {workOrder.work_description}
              </p>
            </div>

            {workOrder.completion_notes && (
              <div style={{ marginBottom: 'var(--sap-space-lg)', paddingTop: 'var(--sap-space-lg)', borderTop: '1px solid var(--sap-border-color)' }}>
                <h5 style={{ marginBottom: 'var(--sap-space-sm)', color: 'var(--auth-gray-900)' }}>Completion Notes</h5>
                <p style={{ fontSize: 'var(--sap-font-body)', color: 'var(--auth-gray-700)', lineHeight: 1.5 }}>
                  {workOrder.completion_notes}
                </p>
              </div>
            )}

            {workOrder.issues_encountered && (
              <div style={{ paddingTop: 'var(--sap-space-lg)', borderTop: '1px solid var(--sap-border-color)' }}>
                <h5 style={{ marginBottom: 'var(--sap-space-sm)', color: 'var(--auth-gray-900)' }}>Issues Encountered</h5>
                <p style={{ fontSize: 'var(--sap-font-body)', color: 'var(--auth-gray-700)', lineHeight: 1.5 }}>
                  {workOrder.issues_encountered}
                </p>
              </div>
            )}
          </SAPCard>

          {/* Vehicle Information */}
          <SAPCard
            title="Vehicle Information"
            subtitle="Associated vehicle details"
            actions={
              <SAPButton
                variant="secondary"
                size="sm"
                onClick={() => router.visit(`/transport/vehicles/${workOrder.vehicle.id}`)}
                icon={<Car size={16} />}
              >
                View Vehicle
              </SAPButton>
            }
          >
            <div style={{ display: 'grid', gridTemplateColumns: 'repeat(2, 1fr)', gap: 'var(--sap-space-lg)' }}>
              <div>
                <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)', marginBottom: 'var(--sap-space-xs)' }}>
                  Registration Number
                </div>
                <div style={{ fontWeight: 'var(--auth-font-semibold)', fontSize: 'var(--sap-font-header-4)' }}>
                  {workOrder.vehicle.registration_number}
                </div>
              </div>
              
              <div>
                <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)', marginBottom: 'var(--sap-space-xs)' }}>
                  Make & Model
                </div>
                <div>{workOrder.vehicle.make_model}</div>
              </div>

              <div>
                <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)', marginBottom: 'var(--sap-space-xs)' }}>
                  Current Mileage
                </div>
                <div>{workOrder.vehicle.current_mileage?.toLocaleString() || 'Not recorded'} km</div>
              </div>

              {workOrder.vehicle.activeAssignment?.driver && (
                <div>
                  <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)', marginBottom: 'var(--sap-space-xs)' }}>
                    Assigned Driver
                  </div>
                  <div>{workOrder.vehicle.activeAssignment.driver.name}</div>
                </div>
              )}
            </div>
          </SAPCard>
        </div>

        {/* Right Column */}
        <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
          
          {/* Service Provider */}
          <SAPCard
            title="Service Provider"
            subtitle="Provider handling this work order"
          >
            <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-md)' }}>
              <div>
                <div style={{ fontWeight: 'var(--auth-font-semibold)', fontSize: 'var(--sap-font-header-4)', marginBottom: 'var(--sap-space-xs)' }}>
                  {provider.name}
                </div>
                <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                  Contact: {provider.contact_person}
                </div>
              </div>
              
              <div>
                <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                  Phone: {provider.phone}
                </div>
                <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                  Location: {provider.location}
                </div>
              </div>
            </div>
          </SAPCard>

          {/* Timeline */}
          <SAPCard
            title="Timeline"
            subtitle="Important dates"
          >
            <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-md)' }}>
              <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
                <Calendar size={16} style={{ color: 'var(--auth-primary)' }} />
                <div>
                  <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                    Assigned Date
                  </div>
                  <div style={{ fontWeight: 'var(--auth-font-semibold)' }}>
                    {formatDate(workOrder.assigned_date)}
                  </div>
                </div>
              </div>

              <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
                <Clock size={16} style={{ color: 'var(--sap-warning)' }} />
                <div>
                  <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                    Expected Completion
                  </div>
                  <div style={{ fontWeight: 'var(--auth-font-semibold)' }}>
                    {formatDate(workOrder.expected_completion_date)}
                  </div>
                </div>
              </div>

              {workOrder.actual_completion_date && (
                <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
                  <CheckCircle size={16} style={{ color: 'var(--sap-success)' }} />
                  <div>
                    <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                      Actual Completion
                    </div>
                    <div style={{ fontWeight: 'var(--auth-font-semibold)' }}>
                      {formatDate(workOrder.actual_completion_date)}
                    </div>
                  </div>
                </div>
              )}
            </div>
          </SAPCard>

          {/* Team */}
          <SAPCard
            title="Team"
            subtitle="People involved"
          >
            <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-md)' }}>
              <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
                <User size={16} style={{ color: 'var(--auth-primary)' }} />
                <div>
                  <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                    Assigned By
                  </div>
                  <div style={{ fontWeight: 'var(--auth-font-semibold)' }}>
                    {workOrder.assignedBy.name}
                  </div>
                </div>
              </div>

              {workOrder.completedBy && (
                <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
                  <CheckCircle size={16} style={{ color: 'var(--sap-success)' }} />
                  <div>
                    <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                      Completed By
                    </div>
                    <div style={{ fontWeight: 'var(--auth-font-semibold)' }}>
                      {workOrder.completedBy.name}
                    </div>
                  </div>
                </div>
              )}
            </div>
          </SAPCard>

          {/* Cost Summary */}
          <SAPCard
            title="Cost Summary"
            subtitle="Financial details"
          >
            <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-md)' }}>
              <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                <span>Estimated Cost:</span>
                <span style={{ fontWeight: 'var(--auth-font-semibold)' }}>
                  {workOrder.estimated_cost ? formatCurrency(workOrder.estimated_cost) : 'Not set'}
                </span>
              </div>

              <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                <span>Actual Cost:</span>
                <span style={{ fontWeight: 'var(--auth-font-semibold)' }}>
                  {workOrder.actual_cost ? formatCurrency(workOrder.actual_cost) : 'Pending'}
                </span>
              </div>

              {workOrder.estimated_cost && workOrder.actual_cost && (
                <div style={{ 
                  paddingTop: 'var(--sap-space-md)', 
                  borderTop: '1px solid var(--sap-border-color)',
                  display: 'flex', 
                  justifyContent: 'space-between', 
                  alignItems: 'center' 
                }}>
                  <span>Variance:</span>
                  <span style={{ 
                    fontWeight: 'var(--auth-font-semibold)',
                    color: workOrder.actual_cost > workOrder.estimated_cost ? 'var(--sap-error)' : 'var(--sap-success)'
                  }}>
                    {workOrder.actual_cost > workOrder.estimated_cost ? '+' : ''}
                    {formatCurrency(workOrder.actual_cost - workOrder.estimated_cost)}
                  </span>
                </div>
              )}
            </div>
          </SAPCard>
        </div>
      </div>

      {/* Back Button */}
      <div style={{ marginTop: 'var(--sap-space-lg)' }}>
        <SAPButton
          variant="ghost"
          onClick={() => router.visit(`/transport/service-providers/${provider.id}`)}
        >
          <ArrowLeft size={16} style={{ marginRight: 'var(--sap-space-xs)' }} />
          Back to {provider.name}
        </SAPButton>
      </div>

      {/* Status Update Modal */}
      {showStatusModal && (
        <StatusUpdateModal
          isOpen={showStatusModal}
          onClose={() => setShowStatusModal(false)}
          workOrder={{
            ...workOrder,
            serviceProvider: provider
          }}
          availableTransitions={availableTransitions || {}}
          onStatusUpdate={handleStatusUpdate}
          loading={processing}
        />
      )}
    </DashboardLayout>
  );
}