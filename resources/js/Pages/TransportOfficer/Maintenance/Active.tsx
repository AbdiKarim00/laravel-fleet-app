import React from 'react';
import { Head, router } from '@inertiajs/react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { transportNavigationConfig } from '@/config/transportNavigation';
import { PageProps } from '@/types';
import {
  SAPCard,
  SAPTable,
  SAPButton,
  SAPBadge,
  SAPAlert,
  SAPPagination
} from '@/components/sap';
import {
  Activity,
  Eye,
  Edit,
  Calendar,
  Plus
} from 'lucide-react';

interface MaintenanceRecord {
  id: number;
  title: string;
  vehicle: {
    id: number;
    registration_number: string;
    make_model: string;
  };
  maintenance_type: string;
  status: string;
  priority: string;
  scheduled_date: string;
  estimated_cost?: number;
  service_provider?: string;
  assigned_to?: {
    id: number;
    name: string;
  };
}

interface PaginatedMaintenance {
  data: MaintenanceRecord[];
  current_page: number;
  last_page: number;
  per_page: number;
  total: number;
  from: number;
  to: number;
}

interface ActiveMaintenanceProps extends PageProps {
  maintenance: PaginatedMaintenance;
  error?: string;
}

export default function ActiveMaintenance({ maintenance, error }: ActiveMaintenanceProps) {
  const getStatusBadgeVariant = (status: string) => {
    switch (status.toLowerCase()) {
      case 'in_progress':
        return 'warning';
      case 'pending':
        return 'neutral';
      default:
        return 'neutral';
    }
  };

  const getPriorityBadgeVariant = (priority: string) => {
    switch (priority.toLowerCase()) {
      case 'critical':
      case 'urgent':
        return 'error';
      case 'high':
        return 'warning';
      case 'medium':
        return 'neutral';
      case 'low':
        return 'success';
      default:
        return 'neutral';
    }
  };

  const formatCurrency = (amount: number) => {
    return new Intl.NumberFormat('en-KE', {
      style: 'currency',
      currency: 'KES'
    }).format(amount);
  };

  const formatDate = (dateString: string) => {
    return new Date(dateString).toLocaleDateString('en-KE', {
      year: 'numeric',
      month: 'short',
      day: 'numeric'
    });
  };

  const handlePageChange = (page: number) => {
    router.get('/transport/maintenance/active', { page }, {
      preserveState: true,
      replace: true,
    });
  };

  const columns = [
    {
      key: 'vehicle',
      label: 'Vehicle',
      render: (record: MaintenanceRecord) => (
        <div>
          <div style={{ fontWeight: 'var(--auth-font-semibold)' }}>
            {record.vehicle.registration_number}
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            {record.vehicle.make_model}
          </div>
        </div>
      )
    },
    {
      key: 'maintenance_info',
      label: 'Maintenance',
      render: (record: MaintenanceRecord) => (
        <div>
          <div style={{ fontWeight: 'var(--auth-font-semibold)', marginBottom: 'var(--sap-space-xs)' }}>
            {record.title}
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            {record.maintenance_type.replace('_', ' ')}
          </div>
        </div>
      )
    },
    {
      key: 'status',
      label: 'Status',
      render: (record: MaintenanceRecord) => (
        <div>
          <SAPBadge variant={getStatusBadgeVariant(record.status)}>
            {record.status.replace('_', ' ')}
          </SAPBadge>
          <div style={{ marginTop: 'var(--sap-space-xs)' }}>
            <SAPBadge variant={getPriorityBadgeVariant(record.priority)} size="sm">
              {record.priority}
            </SAPBadge>
          </div>
        </div>
      )
    },
    {
      key: 'scheduled_date',
      label: 'Scheduled Date',
      render: (record: MaintenanceRecord) => (
        <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-xs)' }}>
          <Calendar size={14} style={{ color: 'var(--auth-gray-600)' }} />
          {formatDate(record.scheduled_date)}
        </div>
      )
    },
    {
      key: 'cost',
      label: 'Est. Cost',
      render: (record: MaintenanceRecord) => (
        <div>
          {record.estimated_cost ? (
            <div style={{ fontWeight: 'var(--auth-font-semibold)' }}>
              {formatCurrency(record.estimated_cost)}
            </div>
          ) : (
            <span style={{ color: 'var(--auth-gray-500)' }}>Not set</span>
          )}
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            {record.service_provider || 'No provider'}
          </div>
        </div>
      )
    },
    {
      key: 'assigned_to',
      label: 'Assigned To',
      render: (record: MaintenanceRecord) => (
        <span>{record.assigned_to?.name || 'Unassigned'}</span>
      )
    },
    {
      key: 'actions',
      label: 'Actions',
      render: (record: MaintenanceRecord) => (
        <div className="sap-action-group">
          <SAPButton
            variant="action"
            actionType="view"
            onClick={() => router.visit(`/transport/maintenance/${record.id}`)}
            title="View Details"
          >
            <Eye size={16} />
          </SAPButton>
          <SAPButton
            variant="action"
            actionType="implement"
            onClick={() => router.visit(`/transport/maintenance/${record.id}/edit`)}
            title="Edit Maintenance"
          >
            <Edit size={16} />
          </SAPButton>
        </div>
      )
    }
  ];

  return (
    <DashboardLayout
      title="Active Maintenance"
      subtitle="Currently pending and in-progress maintenance activities"
      breadcrumbs={[
        { label: 'Transport', href: '/transport' },
        { label: 'Maintenance', href: '/transport/maintenance' },
        { label: 'Active Maintenance' }
      ]}
      navigationConfig={transportNavigationConfig}
      dashboardType="transport"
      basePath="/transport"
      actions={
        <SAPButton
          variant="primary"
          onClick={() => router.visit('/transport/maintenance/schedule')}
          icon={<Plus size={16} />}
        >
          Schedule Maintenance
        </SAPButton>
      }
    >
      <Head title="Active Maintenance - Transport" />

      {/* Error Alert */}
      {error && (
        <SAPAlert
          variant="error"
          title="Data Loading Error"
          dismissible
          className="mb-4"
        >
          {error}
        </SAPAlert>
      )}

      <SAPCard
        title={`Active Maintenance (${maintenance.total || 0})`}
        subtitle="Maintenance activities that are pending or currently in progress"
        actions={
          <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
            <Activity size={16} style={{ color: 'var(--sap-warning)' }} />
            <span style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
              Real-time status
            </span>
          </div>
        }
      >
        <SAPTable
          columns={columns}
          data={maintenance.data || []}
          emptyMessage="No active maintenance activities"
          emptyIcon={<Activity size={48} style={{ opacity: 0.5 }} />}
        />

        {/* Pagination */}
        {maintenance.total > maintenance.per_page && (
          <SAPPagination
            currentPage={maintenance.current_page}
            lastPage={maintenance.last_page}
            total={maintenance.total}
            from={maintenance.from}
            to={maintenance.to}
            perPage={maintenance.per_page}
            onPageChange={handlePageChange}
          />
        )}
      </SAPCard>
    </DashboardLayout>
  );
}