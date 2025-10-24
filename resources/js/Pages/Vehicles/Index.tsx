import { useState, useMemo } from 'react';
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
  Car,
  Plus,
  Edit,
  Trash2,
  Eye,
  RefreshCw,
  Loader2,
  CheckCircle,
  AlertTriangle,
  Wrench
} from 'lucide-react';
import { Vehicle } from '@/types';
import { VehicleFilters } from '@/types/VehicleMetrics';
import { useVehicleMetrics } from '@/hooks/useVehicleMetrics';
import { getConditionBadgeVariant, getConditionDisplayName, getConditionOptions, VEHICLE_CONDITIONS } from '@/utils/vehicleConditions';
import ExportButton from '@/components/common/ExportButton';

// Extended Vehicle type with additional properties used in the component
type ExtendedVehicle = Vehicle & {
  vin?: string;
  current_assignment?: any;
  insurance_policy_number?: string;
  insurance_expiry?: string;
  active_insurance_renewal?: {
    status: 'pending' | 'approved' | 'rejected';
  } | null;
};

interface VehiclesIndexProps extends PageProps {
  vehicles: {
    data: ExtendedVehicle[];
    links?: any[];
    meta?: any;
    current_page?: number;
    last_page?: number;
    per_page?: number;
    total?: number;
    from?: number;
    to?: number;
  };
  filters: VehicleFilters;
  stats?: {
    total: number;
    serviceable: number;
    unserviceable: number;
    maintenance: number;
    marked_for_disposal: number;
    unknown: number;
    assigned: number;
    unassigned: number;
  };
}

export default function VehiclesIndex({ vehicles, filters, stats }: VehiclesIndexProps) {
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
  const perPage = vehicles?.per_page || 10;

  // Use backend-calculated metrics with real-time updates
  const currentFilters: VehicleFilters = useMemo(() => ({
    search: searchTerm || undefined,
    condition: selectedCondition !== 'all' ? selectedCondition : undefined,
  }), [searchTerm, selectedCondition]);

  const {
    metrics: realtimeMetrics,
    loading: metricsLoading,
    error: metricsError,
    refresh: refreshMetrics
  } = useVehicleMetrics({
    filters: currentFilters,
    autoRefresh: false, // Disable auto-refresh to prevent loops
    refreshInterval: 60000, // 1 minute
  });

  // Use real-time metrics if available, fallback to server-side stats, then client-side calculation
  const displayMetrics = realtimeMetrics?.combined_stats || stats || {
    total: totalVehicles,
    serviceable: vehiclesData.filter(vehicle => vehicle.asset_condition === VEHICLE_CONDITIONS.SERVICEABLE).length,
    unserviceable: vehiclesData.filter(vehicle => vehicle.asset_condition === VEHICLE_CONDITIONS.UNSERVICEABLE).length,
    maintenance: vehiclesData.filter(vehicle => vehicle.asset_condition === VEHICLE_CONDITIONS.UNSERVICEABLE).length, // MAINTENANCE maps to UNSERVICEABLE

    unknown: vehiclesData.filter(vehicle => !vehicle.asset_condition || vehicle.asset_condition === VEHICLE_CONDITIONS.UNKNOWN).length,
    assigned: vehiclesData.filter(vehicle => vehicle.current_assignment).length,
    unassigned: vehiclesData.filter(vehicle => !vehicle.current_assignment).length,
  };

  const handleSearch = () => {
    const params: any = {};

    if (searchTerm) params.search = searchTerm;
    if (selectedCondition !== 'all') params.condition = selectedCondition;

    router.get('/transport/vehicles', params, {
      preserveState: true,
      replace: true,
    });
  };

  const handleReset = () => {
    setSearchTerm('');
    setSelectedCondition('all');

    router.get('/transport/vehicles', {}, {
      preserveState: true,
      replace: true,
    });
  };

  const handleRefresh = () => {
    setIsRefreshing(true);

    // Refresh both page data and real-time metrics
    refreshMetrics();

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

    router.get('/transport/vehicles', params, {
      preserveState: true,
      replace: true,
    });
  };

  // Use consistent condition mapping utility

  const tableColumns = [
    {
      key: 'vehicle',
      label: 'Vehicle',
      render: (vehicle: ExtendedVehicle) => (
        <div>
          <div style={{ fontWeight: 'var(--auth-font-semibold)', marginBottom: 'var(--sap-space-xs)' }}>
            {vehicle?.registration_number || 'N/A'}
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            {vehicle?.make_model || 'N/A'}
          </div>
          {vehicle?.vin && (
            <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-500)' }}>
              VIN: {vehicle.vin}
            </div>
          )}
        </div>
      )
    },
    {
      key: 'condition',
      label: 'Condition',
      render: (vehicle: ExtendedVehicle) => (
        <SAPBadge variant={getConditionBadgeVariant(vehicle?.asset_condition)}>
          {getConditionDisplayName(vehicle?.asset_condition)}
        </SAPBadge>
      )
    },
    {
      key: 'insurance',
      label: 'Insurance',
      render: (vehicle: ExtendedVehicle) => (
        <div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)', marginBottom: 'var(--sap-space-xs)' }}>
            {vehicle?.insurance_policy_number || 'No policy'}
          </div>
          {/* Insurance renewal functionality would go here if DocumentRenewalButton component exists */}
        </div>
      )
    },
    {
      key: 'location',
      label: 'Location',
      render: (vehicle: ExtendedVehicle) => (
        <span>{vehicle?.current_location || 'Not Assigned'}</span>
      )
    },

    {
      key: 'actions',
      label: 'Actions',
      render: (vehicle: ExtendedVehicle) => (
        <div className="sap-action-group">
          <SAPButton
            variant="action"
            actionType="view"
            onClick={() => router.visit(`/transport/vehicles/${vehicle?.id}`)}
            title="View Vehicle"
          >
            <Eye size={16} />
          </SAPButton>

          <SAPButton
            variant="action"
            actionType="implement"
            onClick={() => router.visit(`/transport/vehicles/${vehicle?.id}/edit`)}
            title="Edit Vehicle"
          >
            <Edit size={16} />
          </SAPButton>

          <SAPButton
            variant="action"
            actionType="reject"
            onClick={() => {
              if (confirm('Are you sure you want to delete this vehicle?')) {
                setActionLoading(vehicle.id);
                router.delete(`/transport/vehicles/${vehicle.id}`, {
                  onFinish: () => setActionLoading(null)
                });
              }
            }}
            disabled={actionLoading === vehicle.id}
            title="Delete Vehicle"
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
      title="Fleet Management"
      subtitle="Manage vehicles, track conditions, and monitor assignments"
      breadcrumbs={[
        { label: 'Transport', href: '/transport' },
        { label: 'Fleet Management' }
      ]}
      navigationConfig={transportNavigationConfig}
      dashboardType="transport"
      basePath="/transport"
      actions={
        <>
          <SAPButton
            variant="secondary"
            onClick={handleRefresh}
            disabled={isRefreshing}
            icon={isRefreshing ? <Loader2 size={16} className="animate-spin" /> : <RefreshCw size={16} />}
          >
            {isRefreshing ? 'Refreshing...' : 'Refresh'}
          </SAPButton>

          <ExportButton
            reportType="Vehicles"
            exportEndpoint="/transport/vehicles/export"
            availableSections={[
              {
                key: 'vehicle_info',
                label: 'Vehicle Information',
                description: 'Basic vehicle details (registration, make/model, VIN)'
              },
              {
                key: 'condition_status',
                label: 'Condition Status',
                description: 'Vehicle condition and maintenance status'
              },
              {
                key: 'insurance_data',
                label: 'Insurance Data',
                description: 'Insurance policies and expiry dates'
              },
              {
                key: 'location_data',
                label: 'Location Data',
                description: 'Current location and pool assignments'
              }
            ]}
            availableFilters={[
              {
                key: 'search',
                label: 'Search Filter',
                options: searchTerm ? [{ value: searchTerm, label: `Search: "${searchTerm}"` }] : []
              },
              {
                key: 'condition',
                label: 'Condition Filter',
                options: selectedCondition && selectedCondition !== 'all' ? [{ value: selectedCondition, label: `Condition: ${selectedCondition}` }] : []
              }
            ].filter(filter => filter.options.length > 0)}
            variant="secondary"
          >
            Export
          </ExportButton>

          <SAPButton
            variant="primary"
            onClick={() => router.visit('/transport/vehicles/create')}
            icon={<Plus size={16} />}
          >
            Add Vehicle
          </SAPButton>
        </>
      }
    >
      <Head title="Fleet Management - Transport" />

      {/* Metrics Error Alert */}
      {metricsError && (
        <SAPAlert
          variant="warning"
          title="Metrics Loading Issue"
          dismissible
          className="mb-4"
        >
          {metricsError}. Using cached data.
        </SAPAlert>
      )}

      {/* Metrics Overview - Using Backend-Calculated Metrics */}
      <div className="sap-metrics-grid">
        <SAPMetricTile
          title="Total Vehicles"
          value={metricsLoading ? '...' : displayMetrics.total}
          icon={metricsLoading ? <Loader2 size={16} className="animate-spin" /> : <Car size={16} />}
          variant="primary"
        />

        <SAPMetricTile
          title="Serviceable"
          value={metricsLoading ? '...' : displayMetrics.serviceable}
          icon={metricsLoading ? <Loader2 size={16} className="animate-spin" /> : <CheckCircle size={16} />}
          variant="success"
        />

        <SAPMetricTile
          title="Maintenance"
          value={metricsLoading ? '...' : displayMetrics.maintenance}
          icon={metricsLoading ? <Loader2 size={16} className="animate-spin" /> : <Wrench size={16} />}
          variant="warning"
        />

        <SAPMetricTile
          title="Unserviceable"
          value={metricsLoading ? '...' : displayMetrics.unserviceable}
          icon={metricsLoading ? <Loader2 size={16} className="animate-spin" /> : <AlertTriangle size={16} />}
          variant="error"
        />
      </div>

      {/* Filters */}
      <SAPFilterCard
        title="Filters"
        subtitle="Search and filter vehicles by condition and location"
        fields={[
          {
            name: 'search',
            label: 'Search',
            type: 'search',
            placeholder: 'Search vehicles...',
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

      {/* Vehicles Table */}
      <SAPCard
        title={`Fleet Vehicles (${totalVehicles})`}
        subtitle="Manage your fleet vehicles and track their status"
      >
        <SAPTable
          columns={tableColumns}
          data={vehiclesData}
          emptyMessage="No vehicles found"
          emptyIcon={<Car size={48} style={{ opacity: 0.5 }} />}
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