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
  History,
  Eye,
  Calendar,
  CheckCircle,
  X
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
  completed_date?: string;
  actual_cost?: number;
  service_provider?: string;
  assigned_to?: {
    id: number;
    name: string;
  };
  created_by: {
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

interface MaintenanceHistoryProps extends PageProps {
  maintenance: PaginatedMaintenance;
  error?: string;
}

export default function MaintenanceHistory({ maintenance, error }: MaintenanceHistoryProps) {
  const getStatusBadgeVariant = (status: string) => {
    switch (status.toLowerCase()) {
      case 'completed':
        return 'success';
      case 'cancelled':
        return 'error';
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
    router.get('/transport/maintenance/history', { page }, {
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
            {record.status === 'completed' ? (
              <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-xs)' }}>
                <CheckCircle size={14} />
                Completed
              </div>
            ) : record.status === 'cancelled' ? (
              <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-xs)' }}>
                <X size={14} />
                Cancelled
              </div>
            ) : (
              record.status.replace('_', ' ')
            )}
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
      key: 'dates',
      label: 'Dates',
      render: (record: MaintenanceRecord) => (
        <div>
          <div style={{ fontSize: 'var(--sap-font-caption)', marginBottom: 'var(--sap-space-xs)' }}>
            <Calendar size={12} style={{ display: 'inline', marginRight: '4px' }} />
            Scheduled: {formatDate(record.scheduled_date)}
          </div>
          {record.completed_date && (
            <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--sap-success)' }}>
              <CheckCircle size={12} style={{ display: 'inline', marginRight: '4px' }} />
              Completed: {formatDate(record.completed_date)}
            </div>
          )}
        </div>
      )
    },
    {
      key: 'cost',
      label: 'Final Cost',
      render: (record: MaintenanceRecord) => (
        <div>
          {record.actual_cost ? (
            <div style={{ fontWeight: 'var(--auth-font-semibold)' }}>
              {formatCurrency(record.actual_cost)}
            </div>
          ) : (
            <span style={{ color: 'var(--auth-gray-500)' }}>Not recorded</span>
          )}
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            {record.service_provider || 'No provider'}
          </div>
        </div>
      )
    },
    {
      key: 'team',
      label: 'Team',
      render: (record: MaintenanceRecord) => (
        <div>
          <div style={{ fontSize: 'var(--sap-font-caption)', marginBottom: 'var(--sap-space-xs)' }}>
            Created: {record.created_by.name}
          </div>
          {record.assigned_to && (
            <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
              Assigned: {record.assigned_to.name}
            </div>
          )}
        </div>
      )
    },
    {
      key: 'actions',
      label: 'Actions',
      render: (record: MaintenanceRecord) => (
        <SAPButton
          variant="action"
          actionType="view"
          onClick={() => router.visit(`/transport/maintenance/${record.id}`)}
          title="View Details"
        >
          <Eye size={16} />
        </SAPButton>
      )
    }
  ];

  return (
    <DashboardLayout
      title="Maintenance History"
      subtitle="Completed and cancelled maintenance activities"
      breadcrumbs={[
        { label: 'Transport', href: '/transport' },
        { label: 'Maintenance', href: '/transport/maintenance' },
        { label: 'Maintenance History' }
      ]}
      navigationConfig={transportNavigationConfig}
      dashboardType="transport"
      basePath="/transport"
    >
      <Head title="Maintenance History - Transport" />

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
        title={`Maintenance History (${maintenance.total || 0})`}
        subtitle="Historical record of completed and cancelled maintenance activities"
        actions={
          <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
            <History size={16} style={{ color: 'var(--auth-gray-600)' }} />
            <span style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
              Historical data
            </span>
          </div>
        }
      >
        <SAPTable
          columns={columns}
          data={maintenance.data || []}
          emptyMessage="No maintenance history found"
          emptyIcon={<History size={48} style={{ opacity: 0.5 }} />}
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