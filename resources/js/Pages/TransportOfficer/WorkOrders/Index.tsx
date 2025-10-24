import React, { useState, useEffect } from 'react';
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
  SAPInput,
  SAPSelect,
  SAPMetricTile,
  SAPPagination
} from '@/components/sap';
import AdvancedSearchModal from '@/components/modals/AdvancedSearchModal';
import FilterBar, { createFilterChips } from '@/components/search/FilterBar';
import SearchResultHighlighter from '@/components/search/SearchResultHighlighter';
import CrossEntitySearch from '@/components/search/CrossEntitySearch';
import ExportButton from '@/components/export/ExportButton';
import {
  Wrench,
  Plus,
  Search,
  Filter,
  Calendar,
  DollarSign,
  Star,
  TrendingUp,
  CheckCircle,
  Eye,
  Clock,
  AlertTriangle,
  Settings,
  Users,
} from 'lucide-react';

interface WorkOrder {
  id: number;
  service_provider: {
    id: number;
    name: string;
    location?: string;
  };
  vehicle?: {
    id: number;
    registration_number: string;
    make?: string;
    model?: string;
  };
  work_description: string;
  status: 'pending' | 'assigned' | 'in_progress' | 'completed' | 'cancelled';
  status_label: string;
  estimated_cost?: number;
  actual_cost?: number;
  quality_rating?: 'poor' | 'average' | 'good';
  scheduled_date?: string;
  completed_date?: string;
  created_at: string;
  updated_at: string;
}

interface WorkOrdersIndexProps extends PageProps {
  workOrders?: {
    data?: WorkOrder[];
    links?: any[];
    meta?: any;
  };
  filters?: {
    search?: string;
    status?: string;
    service_provider?: string;
    date_range?: string;
  };
  filterOptions?: {
    statuses?: Record<string, string>;
    serviceProviders?: Record<string, string>;
  };
  statistics?: {
    total_orders: number;
    active_orders: number;
    completed_orders: number;
    total_cost: number;
    avg_rating: number;
  };
}

export default function WorkOrdersIndex({ 
  workOrders = { data: [], meta: {}, links: [] }, 
  filters = {}, 
  filterOptions = { statuses: {}, serviceProviders: {} },
  statistics = {
    total_orders: 0,
    active_orders: 0,
    completed_orders: 0,
    total_cost: 0,
    avg_rating: 0,
  }
}: WorkOrdersIndexProps) {
  const { props } = usePage();
  const [searchTerm, setSearchTerm] = useState(filters?.search || '');
  const [selectedStatus, setSelectedStatus] = useState(filters?.status || '');
  const [selectedProvider, setSelectedProvider] = useState(filters?.service_provider || '');
  
  // Advanced search state
  const [showAdvancedSearch, setShowAdvancedSearch] = useState(false);
  const [searchCriteria, setSearchCriteria] = useState<any>({});
  const [searchResults, setSearchResults] = useState<any>(null);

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

  const handleSearch = () => {
    router.get('/transport/work-orders', {
      search: searchTerm,
      status: selectedStatus,
      service_provider: selectedProvider,
    }, {
      preserveState: true,
      replace: true,
    });
  };

  const handleAdvancedSearch = async (criteria: any) => {
    try {
      const response = await fetch('/api/work-orders/search?' + new URLSearchParams(criteria));
      const data = await response.json();
      
      if (data.success) {
        setSearchResults(data.data);
        setSearchCriteria(criteria);
        toast.success(`Found ${data.pagination.total} work orders`);
      } else {
        toast.error('Search failed');
      }
    } catch (error) {
      toast.error('Search failed');
    }
  };

  const clearFilters = () => {
    setSearchTerm('');
    setSelectedStatus('');
    setSelectedProvider('');
    setSearchCriteria({});
    setSearchResults(null);
    router.get('/transport/work-orders', {}, {
      preserveState: true,
      replace: true,
    });
  };

  const handleRemoveFilter = (filterId: string) => {
    const newCriteria = { ...searchCriteria };
    
    switch (filterId) {
      case 'search':
        delete newCriteria.searchTerm;
        break;
      case 'status':
        delete newCriteria.status;
        break;
      case 'provider':
        delete newCriteria.serviceProvider;
        break;
      case 'dateRange':
        delete newCriteria.createdAfter;
        delete newCriteria.createdBefore;
        break;
    }
    
    handleAdvancedSearch(newCriteria);
  };

  const handlePageChange = (page: number) => {
    const params: any = { page };

    if (searchTerm) params.search = searchTerm;
    if (selectedStatus) params.status = selectedStatus;
    if (selectedProvider) params.service_provider = selectedProvider;

    router.get('/transport/work-orders', params, {
      preserveState: true,
      replace: true,
    });
  };

  const formatCurrency = (amount?: number) => {
    if (!amount) return 'N/A';
    return new Intl.NumberFormat('en-KE', {
      style: 'currency',
      currency: 'KES'
    }).format(amount);
  };

  const getStatusBadgeVariant = (status: string) => {
    switch (status) {
      case 'completed':
        return 'success';
      case 'in_progress':
        return 'primary';
      case 'assigned':
        return 'warning';
      case 'cancelled':
        return 'error';
      default:
        return 'neutral';
    }
  };

  const getRatingBadgeVariant = (rating?: string) => {
    switch (rating) {
      case 'good':
        return 'success';
      case 'average':
        return 'warning';
      case 'poor':
        return 'error';
      default:
        return 'neutral';
    }
  };

  const getRatingIcon = (rating?: string) => {
    switch (rating) {
      case 'good':
        return '⭐⭐⭐';
      case 'average':
        return '⭐⭐';
      case 'poor':
        return '⭐';
      default:
        return 'N/A';
    }
  };

  // Use search results if available, otherwise use default data
  const displayData = searchResults || workOrders?.data || [];
  const displayMeta = searchResults ? { 
    total: searchResults.length, 
    current_page: 1, 
    last_page: 1,
    per_page: searchResults.length,
    from: searchResults.length > 0 ? 1 : 0,
    to: searchResults.length
  } : (workOrders?.meta || {});
  
  // Calculate summary statistics
  const workOrdersData = Array.isArray(displayData) ? displayData : [];
  const workOrdersMeta = displayMeta;
  const totalOrders = statistics.total_orders || workOrdersMeta.total || workOrdersData.length || 0;
  const activeOrders = statistics.active_orders || workOrdersData.filter(wo => ['assigned', 'in_progress'].includes(wo.status)).length || 0;
  const completedOrders = statistics.completed_orders || workOrdersData.filter(wo => wo.status === 'completed').length || 0;
  const totalCost = statistics.total_cost || workOrdersData.reduce((sum, wo) => sum + (wo.actual_cost || wo.estimated_cost || 0), 0) || 0;

  // Pagination data
  const currentPage = workOrdersMeta.current_page || 1;
  const lastPage = workOrdersMeta.last_page || 1;
  const fromRecord = workOrdersMeta.from || (workOrdersData.length > 0 ? 1 : 0);
  const toRecord = workOrdersMeta.to || workOrdersData.length;
  const perPage = workOrdersMeta.per_page || 15;

  const columns = [
    {
      key: 'work_order_info',
      label: 'Work Order',
      render: (workOrder: WorkOrder) => (
        <div>
          <div style={{ fontWeight: 'var(--auth-font-semibold)', marginBottom: 'var(--sap-space-xs)' }}>
            <SearchResultHighlighter
              text={`Work Order #${workOrder?.id || 'N/A'}`}
              searchTerm={searchTerm}
            />
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)', marginBottom: '2px' }}>
            <SearchResultHighlighter
              text={workOrder?.work_description || 'No description'}
              searchTerm={searchTerm}
            />
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-500)' }}>
            <Calendar size={12} style={{ display: 'inline', marginRight: '4px' }} />
            {workOrder?.created_at ? new Date(workOrder.created_at).toLocaleDateString() : 'N/A'}
          </div>
        </div>
      )
    },
    {
      key: 'service_provider',
      label: 'Service Provider',
      render: (workOrder: WorkOrder) => (
        <div>
          <div style={{ fontWeight: 'var(--auth-font-medium)', marginBottom: '2px' }}>
            <SearchResultHighlighter
              text={workOrder?.service_provider?.name || 'Unknown Provider'}
              searchTerm={searchTerm}
            />
          </div>
          {workOrder?.service_provider?.location && (
            <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
              <SearchResultHighlighter
                text={workOrder?.service_provider?.location || ''}
                searchTerm={searchTerm}
              />
            </div>
          )}
        </div>
      )
    },
    {
      key: 'vehicle',
      label: 'Vehicle',
      render: (workOrder: WorkOrder) => (
        <div>
          {workOrder.vehicle ? (
            <>
              <div style={{ fontWeight: 'var(--auth-font-medium)', marginBottom: '2px' }}>
                <SearchResultHighlighter
                  text={workOrder.vehicle.registration_number}
                  searchTerm={searchTerm}
                />
              </div>
              {(workOrder.vehicle.make || workOrder.vehicle.model) && (
                <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                  {workOrder.vehicle.make} {workOrder.vehicle.model}
                </div>
              )}
            </>
          ) : (
            <span style={{ color: 'var(--auth-gray-500)', fontSize: 'var(--sap-font-caption)' }}>
              No vehicle assigned
            </span>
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
          {workOrder.scheduled_date && (
            <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)', marginTop: '2px' }}>
              Scheduled: {new Date(workOrder.scheduled_date).toLocaleDateString()}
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
          <div style={{ fontWeight: 'var(--auth-font-semibold)' }}>
            {formatCurrency(workOrder.actual_cost || workOrder.estimated_cost)}
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            {workOrder.actual_cost ? 'Actual' : 'Estimated'}
          </div>
        </div>
      )
    },
    {
      key: 'quality',
      label: 'Quality',
      render: (workOrder: WorkOrder) => (
        <div style={{ textAlign: 'center' }}>
          {workOrder.quality_rating ? (
            <SAPBadge variant={getRatingBadgeVariant(workOrder.quality_rating)}>
              {getRatingIcon(workOrder.quality_rating)}
            </SAPBadge>
          ) : (
            <span style={{ color: 'var(--auth-gray-500)', fontSize: 'var(--sap-font-caption)' }}>
              Not rated
            </span>
          )}
        </div>
      )
    },
    {
      key: 'actions',
      label: 'Actions',
      render: (workOrder: WorkOrder) => (
        <div style={{ display: 'flex', gap: 'var(--sap-space-sm)' }}>
          <SAPButton
            variant="secondary"
            size="sm"
            onClick={() => router.visit(`/transport/service-providers/${workOrder.service_provider.id}/work-orders/${workOrder.id}`)}
            style={{ 
              display: 'flex', 
              alignItems: 'center', 
              gap: 'var(--sap-space-xs)',
              minWidth: '80px',
              justifyContent: 'center'
            }}
          >
            <Eye size={14} />
            View
          </SAPButton>
        </div>
      )
    }
  ];

  return (
    <DashboardLayout
      title="Work Orders"
      subtitle="Manage and track service provider work orders"
      breadcrumbs={[
        { label: 'Transport', href: '/transport' },
        { label: 'Work Orders' }
      ]}
      navigationConfig={transportNavigationConfig}
      dashboardType="transport"
      basePath="/transport"
      actions={
        <div style={{ display: 'flex', gap: 'var(--sap-space-sm)' }}>
          <ExportButton
            searchCriteria={searchCriteria}
            variant="secondary"
            onExportStart={() => toast.info('Starting export...')}
            onExportComplete={(result) => toast.success('Export completed successfully')}
          />
          <SAPButton
            variant="secondary"
            onClick={() => setShowAdvancedSearch(true)}
            icon={<Settings size={16} />}
          >
            Advanced Search
          </SAPButton>
          <SAPButton
            variant="primary"
            onClick={() => router.visit('/transport/service-providers')}
            icon={<Plus size={16} />}
          >
            Create Work Order
          </SAPButton>
        </div>
      }
    >
      <Head title="Work Orders - Transport" />

      {/* Summary Metrics */}
      <div className="sap-metrics-grid">
        <SAPMetricTile
          title="Total Orders"
          value={totalOrders}
          icon={<Wrench size={16} />}
          variant="primary"
        />

        <SAPMetricTile
          title="Active Orders"
          value={activeOrders}
          icon={<Clock size={16} />}
          variant="warning"
        />

        <SAPMetricTile
          title="Completed Orders"
          value={completedOrders}
          icon={<CheckCircle size={16} />}
          variant="success"
        />

        <SAPMetricTile
          title="Total Cost"
          value={formatCurrency(totalCost)}
          icon={<DollarSign size={16} />}
          variant="neutral"
        />
      </div>

      {/* Cross-Entity Search */}
      <SAPCard
        title="Quick Search"
        subtitle="Search across work orders, service providers, and documents"
        style={{ marginBottom: 'var(--sap-space-lg)' }}
      >
        <CrossEntitySearch
          placeholder="Search work orders, providers, documents..."
          onResultSelect={(result) => {
            if (result.url) {
              router.visit(result.url);
            }
          }}
        />
      </SAPCard>

      {/* Advanced Filter Bar */}
      {Object.keys(searchCriteria).length > 0 && (
        <FilterBar
          filters={createFilterChips(searchCriteria, filterOptions)}
          onRemoveFilter={handleRemoveFilter}
          onClearAll={clearFilters}
          onToggleAdvanced={() => setShowAdvancedSearch(true)}
          isAdvancedOpen={showAdvancedSearch}
        />
      )}

      {/* Work Orders Table with Search & Filter */}
      <SAPCard
        title={`Work Orders (${totalOrders})`}
        subtitle={searchResults ? 
          `Search results - ${activeOrders} active, ${completedOrders} completed` :
          "Track and manage all service provider work orders"
        }
      >
        {/* Quick Search Section */}
        <div style={{ marginBottom: 'var(--sap-space-lg)', paddingBottom: 'var(--sap-space-lg)', borderBottom: '1px solid var(--sap-border-color)' }}>
          <div style={{ display: 'grid', gridTemplateColumns: 'repeat(3, 1fr)', gap: 'var(--sap-space-md)', marginBottom: 'var(--sap-space-md)' }}>
            <SAPInput
              placeholder="Search work orders..."
              value={searchTerm}
              onChange={(e) => setSearchTerm(e.target.value)}
              onKeyPress={(e) => e.key === 'Enter' && handleSearch()}
            />
            
            <SAPSelect
              value={selectedStatus}
              onChange={(value) => setSelectedStatus(value)}
              options={[
                { value: '', label: 'All Statuses' },
                ...Object.entries(filterOptions?.statuses || {}).map(([value, label]) => ({ value, label }))
              ]}
            />

            <SAPSelect
              value={selectedProvider}
              onChange={(value) => setSelectedProvider(value)}
              options={[
                { value: '', label: 'All Providers' },
                ...Object.entries(filterOptions?.serviceProviders || {}).map(([value, label]) => ({ value, label }))
              ]}
            />
          </div>

          <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
            <div style={{ display: 'flex', gap: 'var(--sap-space-sm)' }}>
              <SAPButton onClick={handleSearch}>
                <Search size={16} style={{ marginRight: 'var(--sap-space-xs)' }} />
                Quick Search
              </SAPButton>
              <SAPButton variant="ghost" onClick={clearFilters}>
                Clear All
              </SAPButton>
            </div>
            
            <div style={{ display: 'flex', gap: 'var(--sap-space-sm)' }}>
              <SAPButton
                variant="secondary"
                onClick={() => setShowAdvancedSearch(true)}
              >
                <Filter size={16} style={{ marginRight: 'var(--sap-space-xs)' }} />
                Advanced Search
              </SAPButton>
            </div>
          </div>
        </div>

        {/* Table Section */}
        <SAPTable
          columns={columns}
          data={workOrdersData}
          emptyMessage="No work orders found"
          emptyIcon={<Wrench size={48} style={{ opacity: 0.5 }} />}
        />

        {/* Pagination */}
        {totalOrders > perPage && (
          <SAPPagination
            currentPage={currentPage}
            lastPage={lastPage}
            total={totalOrders}
            from={fromRecord}
            to={toRecord}
            perPage={perPage}
            onPageChange={handlePageChange}
          />
        )}
      </SAPCard>

      {/* Advanced Search Modal */}
      <AdvancedSearchModal
        isOpen={showAdvancedSearch}
        onClose={() => setShowAdvancedSearch(false)}
        initialCriteria={searchCriteria}
        filterOptions={filterOptions}
        onSearch={handleAdvancedSearch}
      />
    </DashboardLayout>
  );
}