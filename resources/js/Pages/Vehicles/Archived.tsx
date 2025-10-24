import { useState } from 'react';
import { Head, router } from '@inertiajs/react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { transportNavigationConfig } from '@/config/transportNavigation';
import { PageProps } from '@/types';
import {
  SAPCard,
  SAPMetricTile,
  SAPTable,
  SAPButton,
  SAPFilterCard,
  SAPBadge,
  SAPPagination,
  SAPAlert
} from '@/components/sap';
import {
  ArrowLeft,
  RefreshCw,
  Loader2,
  Eye,
  RotateCcw,
  Trash2,
  Car,
  Archive,
  AlertTriangle,
  CheckCircle
} from 'lucide-react';
import { Vehicle } from '@/types';
import { getConditionBadgeVariant, getConditionDisplayName, getConditionOptions, VEHICLE_CONDITIONS } from '@/utils/vehicleConditions';

// Extended Vehicle interface for archived vehicles
type ArchivedVehicle = Vehicle & {
  deleted_at: string;
};

interface ArchivedVehiclesProps extends PageProps {
  vehicles: {
    data: ArchivedVehicle[];
    links?: any[];
    meta?: any;
    current_page?: number;
    last_page?: number;
    per_page?: number;
    total?: number;
    from?: number;
    to?: number;
  };
  filters: {
    search?: string;
    condition?: string;
  };
  stats: {
    total: number;
    serviceable: number;
    unserviceable: number;
    marked_for_disposal: number;
    unknown: number;
  };
}

export default function ArchivedVehicles({ vehicles, filters, stats }: ArchivedVehiclesProps) {
  const [searchTerm, setSearchTerm] = useState(filters.search || '');
  const [selectedCondition, setSelectedCondition] = useState(filters.condition || 'all');
  const [isRefreshing, setIsRefreshing] = useState(false);
  const [actionLoading, setActionLoading] = useState<number | null>(null);

  // Ensure vehicles is properly structured
  const vehiclesData = vehicles?.data || [];
  const totalVehicles = vehicles?.total || vehicles?.meta?.total || vehiclesData.length;
  const currentPage = vehicles?.current_page || vehicles?.meta?.current_page || 1;
  const lastPage = vehicles?.last_page || vehicles?.meta?.last_page || 1;
  const fromRecord = vehicles?.from || vehicles?.meta?.from || (vehiclesData.length > 0 ? 1 : 0);
  const toRecord = vehicles?.to || vehicles?.meta?.to || vehiclesData.length;
  const perPage = vehicles?.per_page || 15;

  const handleSearch = () => {
    const params: any = {};

    if (searchTerm) params.search = searchTerm;
    if (selectedCondition !== 'all') params.condition = selectedCondition;

    router.get('/transport/vehicles/archived', params, {
      preserveState: true,
      replace: true,
    });
  };

  const handleReset = () => {
    setSearchTerm('');
    setSelectedCondition('all');

    router.get('/transport/vehicles/archived', {}, {
      preserveState: true,
      replace: true,
    });
  };

  const handleRefresh = () => {
    setIsRefreshing(true);
    router.reload({
      onFinish: () => {
        setTimeout(() => setIsRefreshing(false), 500);
      }
    });
  };

  const handlePageChange = (page: number) => {
    const params: any = { page };

    if (searchTerm) params.search = searchTerm;
    if (selectedCondition !== 'all') params.condition = selectedCondition;

    router.get('/transport/vehicles/archived', params, {
      preserveState: true,
      replace: true,
    });
  };

  const handleRestore = (vehicleId: number) => {
    if (confirm('Are you sure you want to restore this vehicle?')) {
      setActionLoading(vehicleId);
      router.post(`/transport/vehicles/${vehicleId}/restore`, {}, {
        onFinish: () => setActionLoading(null)
      });
    }
  };

  const handlePermanentDelete = (vehicleId: number) => {
    if (confirm('Are you sure you want to permanently delete this vehicle? This action cannot be undone.')) {
      setActionLoading(vehicleId);
      router.delete(`/transport/vehicles/${vehicleId}/force-delete`, {
        onFinish: () => setActionLoading(null)
      });
    }
  };

  const tableColumns = [
    {
      key: 'vehicle',
      label: 'Vehicle',
      render: (vehicle: ArchivedVehicle) => (
        <div>
          <div style={{ fontWeight: 'var(--auth-font-semibold)', marginBottom: 'var(--sap-space-xs)' }}>
            {vehicle?.registration_number || 'N/A'}
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            {vehicle?.make_model || 'N/A'}
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-500)' }}>
            Archived: {vehicle?.deleted_at ? new Date(vehicle.deleted_at).toLocaleDateString() : 'N/A'}
          </div>
        </div>
      )
    },
    {
      key: 'condition',
      label: 'Condition',
      render: (vehicle: ArchivedVehicle) => (
        <SAPBadge variant={getConditionBadgeVariant(vehicle?.asset_condition)}>
          {getConditionDisplayName(vehicle?.asset_condition)}
        </SAPBadge>
      )
    },
    {
      key: 'location',
      label: 'Last Location',
      render: (vehicle: ArchivedVehicle) => (
        <span>{vehicle?.current_location || 'Unknown'}</span>
      )
    },
    {
      key: 'pool',
      label: 'Pool',
      render: (vehicle: ArchivedVehicle) => (
        <span>{vehicle?.pool_id || 'Unassigned'}</span>
      )
    },
    {
      key: 'actions',
      label: 'Actions',
      render: (vehicle: ArchivedVehicle) => (
        <div className="sap-action-group">
          <SAPButton
            variant="action"
            actionType="implement"
            onClick={() => handleRestore(vehicle?.id)}
            disabled={actionLoading === vehicle?.id}
            title="Restore Vehicle"
          >
            {actionLoading === vehicle?.id ? (
              <Loader2 size={16} className="animate-spin" />
            ) : (
              <RotateCcw size={16} />
            )}
          </SAPButton>

          <SAPButton
            variant="action"
            actionType="reject"
            onClick={() => handlePermanentDelete(vehicle.id)}
            disabled={actionLoading === vehicle.id}
            title="Permanently Delete Vehicle"
          >
            {actionLoading === vehicle.id ? (
              <Loader2 size={16} className="animate-spin" />
            ) : (
              <Trash2 size={16} />
            )}
          </SAPButton>
        </div>
      )
    }
  ];

  return (
    <DashboardLayout
      title="Archived Vehicles"
      subtitle="Manage archived vehicles and restore them if needed"
      breadcrumbs={[
        { label: 'Transport', href: '/transport' },
        { label: 'Fleet Management', href: '/transport/vehicles' },
        { label: 'Archived Vehicles' }
      ]}
      navigationConfig={transportNavigationConfig}
      dashboardType="transport"
      basePath="/transport"
      actions={
        <>
          <SAPButton
            variant="secondary"
            onClick={() => router.visit('/transport/vehicles')}
            icon={<ArrowLeft size={16} />}
          >
            Back to Vehicles
          </SAPButton>

          <SAPButton
            variant="secondary"
            onClick={handleRefresh}
            disabled={isRefreshing}
            icon={isRefreshing ? <Loader2 size={16} className="animate-spin" /> : <RefreshCw size={16} />}
          >
            {isRefreshing ? 'Refreshing...' : 'Refresh'}
          </SAPButton>
        </>
      }
    >
      <Head title="Archived Vehicles - Transport" />

      {/* Warning Alert */}
      <SAPAlert
        variant="warning"
        title="Archived Vehicles"
        className="mb-4"
      >
        These vehicles have been archived and are no longer active in the fleet. You can restore them or permanently delete them.
      </SAPAlert>

      {/* Metrics Overview */}
      <div className="sap-metrics-grid">
        <SAPMetricTile
          title="Total Archived"
          value={stats.total}
          icon={<Archive size={16} />}
          variant="neutral"
        />

        <SAPMetricTile
          title="Serviceable"
          value={stats.serviceable}
          icon={<CheckCircle size={16} />}
          variant="success"
        />

        <SAPMetricTile
          title="Unserviceable"
          value={stats.unserviceable}
          icon={<AlertTriangle size={16} />}
          variant="error"
        />

        <SAPMetricTile
          title="Marked for Disposal"
          value={stats.marked_for_disposal}
          icon={<Trash2 size={16} />}
          variant="neutral"
        />
      </div>

      {/* Filters */}
      <SAPFilterCard
        title="Filters"
        subtitle="Search and filter archived vehicles"
        fields={[
          {
            name: 'search',
            label: 'Search',
            type: 'search',
            placeholder: 'Search archived vehicles...',
            value: searchTerm,
            onChange: setSearchTerm,
            onKeyDown: (e) => e.key === 'Enter' && handleSearch()
          },
          {
            name: 'condition',
            label: 'Condition',
            type: 'select',
            value: selectedCondition,
            onChange: setSelectedCondition,
            options: [
              { value: 'all', label: 'All conditions' },
              ...getConditionOptions()
            ]
          }
        ]}
        onSearch={handleSearch}
        onReset={handleReset}
      />

      {/* Archived Vehicles Table */}
      <SAPCard
        title={`Archived Vehicles (${totalVehicles})`}
        subtitle="Vehicles that have been removed from active fleet"
      >
        <SAPTable
          columns={tableColumns}
          data={vehiclesData}
          emptyMessage="No archived vehicles found"
          emptyIcon={<Archive size={48} style={{ opacity: 0.5 }} />}
        />

        {/* Pagination */}
        {totalVehicles > perPage && (
          <SAPPagination
            currentPage={currentPage}
            lastPage={lastPage}
            total={totalVehicles}
            from={fromRecord}
            to={toRecord}
            perPage={perPage}
            onPageChange={handlePageChange}
          />
        )}
      </SAPCard>
    </DashboardLayout>
  );
}