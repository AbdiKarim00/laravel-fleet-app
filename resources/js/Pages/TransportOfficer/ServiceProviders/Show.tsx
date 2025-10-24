import React, { useEffect } from 'react';
import { Head, router, usePage } from '@inertiajs/react';
import { toast } from 'sonner';
import DashboardLayout from '@/layouts/DashboardLayout';
import { transportNavigationConfig } from '@/config/transportNavigation';
import { PageProps } from '@/types';
import {
  SAPCard,
  SAPTable,
  SAPButton,
  SAPBadge,
  SAPMetricTile
} from '@/components/sap';
import {
  ArrowLeft,
  Edit,
  Plus,
  Users,
  Phone,
  Mail,
  MapPin,
  Star,
  TrendingUp,
  CheckCircle,
  Clock,
  AlertTriangle,
  Wrench
} from 'lucide-react';

interface ServiceProvider {
  id: number;
  name: string;
  contact_person: string;
  phone: string;
  email?: string;
  address: string;
  location: string;
  services_offered: string[];
  services_offered_labels: string[];
  status: 'active' | 'inactive';
  status_label: string;
  notes?: string;
  average_rating?: number;
  total_jobs: number;
  total_spent: number;
  created_at: string;
  created_by: {
    name: string;
  };
  work_orders: WorkOrder[];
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
  is_overdue: boolean;
  vehicle: {
    id: number;
    registration_number: string;
    make: string;
    model: string;
  };
  assigned_by: {
    name: string;
  };
  completed_by?: {
    name: string;
  };
}



interface ServiceProviderShowProps extends PageProps {
  provider: ServiceProvider;
  stats: {
    total_work_orders: number;
    active_work_orders: number;
    completed_work_orders: number;
    overdue_work_orders: number;
    recent_performance: {
      average_completion_time?: number;
      on_time_completion_rate?: number;
      average_cost_variance?: number;
      quality_distribution: Record<string, number>;
    };
  };
}

export default function ServiceProviderShow({ provider, stats }: ServiceProviderShowProps) {
  const { props } = usePage();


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

  const getStatusBadgeVariant = (status: string) => {
    switch (status) {
      case 'completed': return 'success';
      case 'in_progress': return 'primary';
      case 'assigned': return 'warning';
      case 'cancelled': return 'error';
      default: return 'neutral';
    }
  };

  const getRatingBadgeVariant = (rating?: number) => {
    if (!rating) return 'neutral';
    if (rating >= 4.5) return 'success';
    if (rating >= 4.0) return 'primary';
    if (rating >= 3.5) return 'warning';
    return 'error';
  };

  const workOrderColumns = [
    {
      key: 'work_order_info',
      label: 'Work Order',
      render: (workOrder: WorkOrder) => (
        <div>
          <div style={{ fontWeight: 'var(--auth-font-semibold)', marginBottom: 'var(--sap-space-xs)' }}>
            {workOrder.work_order_number}
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)', marginBottom: '2px' }}>
            {workOrder.vehicle.registration_number} - {workOrder.vehicle.make} {workOrder.vehicle.model}
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            {workOrder.work_description}
          </div>
        </div>
      )
    },
    {
      key: 'dates',
      label: 'Timeline',
      render: (workOrder: WorkOrder) => (
        <div>
          <div style={{ fontSize: 'var(--sap-font-caption)', marginBottom: '2px' }}>
            <strong>Assigned:</strong> {new Date(workOrder.assigned_date).toLocaleDateString()}
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', marginBottom: '2px' }}>
            <strong>Expected:</strong> {new Date(workOrder.expected_completion_date).toLocaleDateString()}
          </div>
          {workOrder.actual_completion_date && (
            <div style={{ fontSize: 'var(--sap-font-caption)' }}>
              <strong>Completed:</strong> {new Date(workOrder.actual_completion_date).toLocaleDateString()}
            </div>
          )}
        </div>
      )
    },
    {
      key: 'status',
      label: 'Status',
      render: (workOrder: WorkOrder) => (
        <div style={{ textAlign: 'center' }}>
          <SAPBadge variant={getStatusBadgeVariant(workOrder.status)}>
            {workOrder.status_label}
          </SAPBadge>
          {workOrder.is_overdue && (
            <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--sap-error)', marginTop: '2px' }}>
              <AlertTriangle size={12} style={{ display: 'inline', marginRight: '2px' }} />
              Overdue
            </div>
          )}
        </div>
      )
    },
    {
      key: 'cost',
      label: 'Cost',
      render: (workOrder: WorkOrder) => (
        <div style={{ textAlign: 'right' }}>
          {workOrder.actual_cost ? (
            <>
              <div style={{ fontWeight: 'var(--auth-font-semibold)' }}>
                {formatCurrency(workOrder.actual_cost)}
              </div>
              {workOrder.estimated_cost && (
                <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                  Est: {formatCurrency(workOrder.estimated_cost)}
                </div>
              )}
            </>
          ) : workOrder.estimated_cost ? (
            <div style={{ color: 'var(--auth-gray-600)' }}>
              {formatCurrency(workOrder.estimated_cost)} (est)
            </div>
          ) : (
            <span style={{ color: 'var(--auth-gray-500)' }}>-</span>
          )}
        </div>
      )
    },
    {
      key: 'quality',
      label: 'Quality',
      render: (workOrder: WorkOrder) => (
        <div style={{ textAlign: 'center' }}>
          {workOrder.quality_rating_label ? (
            <SAPBadge variant={
              workOrder.quality_rating === 'good' ? 'success' :
              workOrder.quality_rating === 'average' ? 'warning' : 'error'
            }>
              {workOrder.quality_rating_label}
            </SAPBadge>
          ) : (
            <span style={{ color: 'var(--auth-gray-500)', fontSize: 'var(--sap-font-caption)' }}>
              Not rated
            </span>
          )}
        </div>
      )
    }
  ];

  return (
    <DashboardLayout
      title={provider.name}
      subtitle="Service provider details and performance"
      breadcrumbs={[
        { label: 'Transport', href: '/transport' },
        { label: 'Service Providers', href: '/transport/service-providers' },
        { label: provider.name }
      ]}
      navigationConfig={transportNavigationConfig}
      dashboardType="transport"
      basePath="/transport"
    >
      <Head title={`${provider.name} - Service Providers`} />

      {/* Provider Overview */}
      <div style={{ display: 'grid', gridTemplateColumns: '2fr 1fr', gap: 'var(--sap-space-lg)', marginBottom: 'var(--sap-space-lg)' }}>
        
        {/* Basic Information */}
        <SAPCard
          title="Provider Information"
          subtitle="Contact details and services offered"
          actions={
            <div style={{ display: 'flex', gap: 'var(--sap-space-sm)' }}>
              <SAPButton
                variant="ghost"
                onClick={() => router.visit(`/transport/service-providers/${provider.id}/edit`)}
              >
                <Edit size={16} style={{ marginRight: 'var(--sap-space-xs)' }} />
                Edit
              </SAPButton>
              <SAPButton
                onClick={() => router.visit(`/transport/service-providers/${provider.id}/work-orders/create`)}
              >
                <Plus size={16} style={{ marginRight: 'var(--sap-space-xs)' }} />
                Assign Work
              </SAPButton>
            </div>
          }
        >
          <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(250px, 1fr))', gap: 'var(--sap-space-lg)' }}>
            
            <div>
              <h4 style={{ marginBottom: 'var(--sap-space-md)', color: 'var(--auth-gray-900)' }}>Contact Details</h4>
              <div style={{ display: 'flex', alignItems: 'center', marginBottom: 'var(--sap-space-sm)' }}>
                <Users size={16} style={{ marginRight: 'var(--sap-space-sm)', color: 'var(--auth-gray-600)' }} />
                <span>{provider.contact_person}</span>
              </div>
              <div style={{ display: 'flex', alignItems: 'center', marginBottom: 'var(--sap-space-sm)' }}>
                <Phone size={16} style={{ marginRight: 'var(--sap-space-sm)', color: 'var(--auth-gray-600)' }} />
                <span>{provider.phone}</span>
              </div>
              {provider.email && (
                <div style={{ display: 'flex', alignItems: 'center', marginBottom: 'var(--sap-space-sm)' }}>
                  <Mail size={16} style={{ marginRight: 'var(--sap-space-sm)', color: 'var(--auth-gray-600)' }} />
                  <span>{provider.email}</span>
                </div>
              )}
              <div style={{ display: 'flex', alignItems: 'flex-start', marginBottom: 'var(--sap-space-sm)' }}>
                <MapPin size={16} style={{ marginRight: 'var(--sap-space-sm)', color: 'var(--auth-gray-600)', marginTop: '2px' }} />
                <div>
                  <div style={{ fontWeight: 'var(--auth-font-medium)' }}>{provider.location}</div>
                  <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                    {provider.address}
                  </div>
                </div>
              </div>
            </div>

            <div>
              <h4 style={{ marginBottom: 'var(--sap-space-md)', color: 'var(--auth-gray-900)' }}>Services Offered</h4>
              <div style={{ display: 'flex', flexWrap: 'wrap', gap: 'var(--sap-space-xs)' }}>
                {(provider.services_offered_labels || []).map((service, index) => (
                  <SAPBadge key={index} variant="neutral">
                    {service}
                  </SAPBadge>
                ))}
              </div>
              
              {provider.notes && (
                <div style={{ marginTop: 'var(--sap-space-md)' }}>
                  <h5 style={{ marginBottom: 'var(--sap-space-sm)', color: 'var(--auth-gray-900)' }}>Notes</h5>
                  <p style={{ fontSize: 'var(--sap-font-body)', color: 'var(--auth-gray-700)' }}>
                    {provider.notes}
                  </p>
                </div>
              )}
            </div>
          </div>
        </SAPCard>

        {/* Status and Rating */}
        <SAPCard
          title="Status & Performance"
          subtitle="Current status and performance metrics"
        >
          <div style={{ textAlign: 'center', marginBottom: 'var(--sap-space-lg)' }}>
            <SAPBadge 
              variant={provider.status === 'active' ? 'success' : 'neutral'}
              style={{ fontSize: 'var(--sap-font-body)', padding: 'var(--sap-space-sm) var(--sap-space-md)' }}
            >
              {provider.status_label}
            </SAPBadge>
          </div>

          {(() => {
            const rating = provider.average_rating ? parseFloat(provider.average_rating.toString()) : null;
            return rating && rating > 0 ? (
              <div style={{ textAlign: 'center', marginBottom: 'var(--sap-space-lg)' }}>
                <div style={{ fontSize: 'var(--sap-font-header-3)', fontWeight: 'var(--auth-font-bold)', marginBottom: 'var(--sap-space-xs)' }}>
                  {rating.toFixed(1)}/5.0
                </div>
                <div style={{ display: 'flex', justifyContent: 'center', marginBottom: 'var(--sap-space-xs)' }}>
                  {[1, 2, 3, 4, 5].map((star) => (
                    <Star
                      key={star}
                      size={16}
                      style={{
                        color: star <= rating ? 'var(--sap-warning)' : 'var(--auth-gray-300)',
                        fill: star <= rating ? 'var(--sap-warning)' : 'none'
                      }}
                    />
                  ))}
                </div>
                <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                  Average Rating
                </div>
              </div>
            ) : null;
          })()}

          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            <div style={{ marginBottom: 'var(--sap-space-xs)' }}>
              <strong>Registered:</strong> {new Date(provider.created_at).toLocaleDateString()}
            </div>
            <div>
              <strong>Added by:</strong> {provider.created_by.name}
            </div>
          </div>
        </SAPCard>
      </div>

      {/* Performance Metrics */}
      <div className="sap-metrics-grid" style={{ marginBottom: 'var(--sap-space-lg)' }}>
        <SAPMetricTile
          title="Total Work Orders"
          value={stats.total_work_orders}
          icon={<Wrench size={16} />}
          variant="primary"
        />

        <SAPMetricTile
          title="Active Jobs"
          value={stats.active_work_orders}
          icon={<Clock size={16} />}
          variant="warning"
        />

        <SAPMetricTile
          title="Completed Jobs"
          value={stats.completed_work_orders}
          icon={<CheckCircle size={16} />}
          variant="success"
        />

        <SAPMetricTile
          title="Overdue Jobs"
          value={stats.overdue_work_orders}
          icon={<AlertTriangle size={16} />}
          variant="error"
        />
      </div>

      {/* Document Management Section */}


      {/* Recent Work Orders */}
      <SAPCard
        title={`Recent Work Orders (${provider.work_orders.length})`}
        subtitle="Latest work assignments and their status"
        actions={
          <SAPButton
            variant="ghost"
            onClick={() => router.visit(`/transport/service-providers/${provider.id}/work-orders`)}
          >
            View All
          </SAPButton>
        }
      >
        <SAPTable
          columns={workOrderColumns}
          data={provider.work_orders}
          emptyMessage="No work orders found"
          emptyIcon={<Wrench size={48} style={{ opacity: 0.5 }} />}
        />
      </SAPCard>

      {/* Back Button */}
      <div style={{ marginTop: 'var(--sap-space-lg)' }}>
        <SAPButton
          variant="ghost"
          onClick={() => router.visit('/transport/service-providers')}
        >
          <ArrowLeft size={16} style={{ marginRight: 'var(--sap-space-xs)' }} />
          Back to Service Providers
        </SAPButton>
      </div>


    </DashboardLayout>
  );
}