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
import SavedSearchManager from '@/components/search/SavedSearchManager';
import SearchResultHighlighter from '@/components/search/SearchResultHighlighter';
import CrossEntitySearch from '@/components/search/CrossEntitySearch';
import ExportButton from '@/components/export/ExportButton';
import {
  Users,
  Plus,
  Search,
  Filter,
  Phone,
  MapPin,
  Wrench,
  Star,
  TrendingUp,
  CheckCircle,
  Eye,
  Briefcase,
  Settings,
  BookOpen
} from 'lucide-react';

interface ServiceProvider {
  id: number;
  name: string;
  contact_person: string;
  phone: string;
  email?: string;
  location: string;
  services_offered: string[];
  services_offered_labels: string[];
  status: 'active' | 'inactive';
  status_label: string;
  average_rating?: number;
  total_jobs: number;
  total_spent: number;
  work_orders_count: number;
  active_work_orders_count: number;
  completed_work_orders_count: number;
  documents_count?: number;
  expired_documents_count?: number;
  expiring_documents_count?: number;
  created_at: string;
  // Policy flags
  monthly_spending?: number;
  needs_review?: boolean;
  spending_alert?: boolean;
}

interface ServiceProvidersIndexProps extends PageProps {
  providers?: {
    data?: ServiceProvider[];
    links?: any[];
    meta?: any;
  };
  filters?: {
    search?: string;
    status?: string;
    service?: string;
  };
  filterOptions?: {
    statuses?: Record<string, string>;
    services?: Record<string, string>;
  };
}

export default function ServiceProvidersIndex({ 
  providers = { data: [], meta: {}, links: [] }, 
  filters = {}, 
  filterOptions = { statuses: {}, services: {} }
}: ServiceProvidersIndexProps) {
  const { props } = usePage();
  const [searchTerm, setSearchTerm] = useState(filters?.search || '');
  const [selectedStatus, setSelectedStatus] = useState(filters?.status || '');
  const [selectedService, setSelectedService] = useState(filters?.service || '');
  
  // Advanced search state
  const [showAdvancedSearch, setShowAdvancedSearch] = useState(false);
  const [showSavedSearches, setShowSavedSearches] = useState(false);
  const [searchCriteria, setSearchCriteria] = useState<any>({});
  const [searchResults, setSearchResults] = useState<any>(null);
  const [searchStatistics, setSearchStatistics] = useState<any>(null);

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
    router.get('/transport/service-providers', {
      search: searchTerm,
      status: selectedStatus,
      service: selectedService,
    }, {
      preserveState: true,
      replace: true,
    });
  };

  const handleAdvancedSearch = async (criteria: any) => {
    try {
      const response = await fetch('/api/service-providers/search?' + new URLSearchParams(criteria));
      const data = await response.json();
      
      if (data.success) {
        setSearchResults(data.data);
        setSearchStatistics(data.statistics);
        setSearchCriteria(criteria);
        toast.success(`Found ${data.pagination.total} providers`);
      } else {
        toast.error('Search failed');
      }
    } catch (error) {
      toast.error('Search failed');
    }
  };

  const handleSaveCurrentSearch = async (searchData: any) => {
    try {
      const response = await fetch('/api/service-providers/search/saved', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
        },
        body: JSON.stringify({
          ...searchData,
          search_criteria: searchCriteria,
        }),
      });

      const data = await response.json();
      
      if (data.success) {
        toast.success('Search saved successfully');
      } else {
        toast.error(data.message || 'Failed to save search');
      }
    } catch (error) {
      toast.error('Failed to save search');
    }
  };

  const handleLoadSavedSearch = async (searchId: number) => {
    try {
      const response = await fetch(`/api/service-providers/search/saved/${searchId}`);
      const data = await response.json();
      
      if (data.success) {
        await handleAdvancedSearch(data.search_criteria);
        toast.success(`Loaded search: ${data.saved_search.name}`);
      } else {
        toast.error(data.message || 'Failed to load search');
      }
    } catch (error) {
      toast.error('Failed to load search');
    }
  };

  const clearFilters = () => {
    setSearchTerm('');
    setSelectedStatus('');
    setSelectedService('');
    setSearchCriteria({});
    setSearchResults(null);
    setSearchStatistics(null);
    router.get('/transport/service-providers', {}, {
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
      case 'services':
        delete newCriteria.servicesOffered;
        break;
      case 'location':
        delete newCriteria.location;
        break;
      case 'rating':
        delete newCriteria.minRating;
        delete newCriteria.maxRating;
        break;
      case 'jobs':
        delete newCriteria.minJobs;
        delete newCriteria.maxJobs;
        break;
      case 'spent':
        delete newCriteria.minSpent;
        delete newCriteria.maxSpent;
        break;
      case 'dateRange':
        delete newCriteria.createdAfter;
        delete newCriteria.createdBefore;
        break;
      case 'activeOrders':
        delete newCriteria.hasActiveWorkOrders;
        break;
      case 'expiringDocs':
        delete newCriteria.hasExpiringDocuments;
        break;
      case 'needsReview':
        delete newCriteria.needsPerformanceReview;
        break;
    }
    
    handleAdvancedSearch(newCriteria);
  };

  const handlePageChange = (page: number) => {
    const params: any = { page };

    if (searchTerm) params.search = searchTerm;
    if (selectedStatus) params.status = selectedStatus;
    if (selectedService) params.service = selectedService;

    router.get('/transport/service-providers', params, {
      preserveState: true,
      replace: true,
    });
  };

  const formatCurrency = (amount: number) => {
    return new Intl.NumberFormat('en-KE', {
      style: 'currency',
      currency: 'KES'
    }).format(amount);
  };

  const getStatusBadgeVariant = (status: string) => {
    return status === 'active' ? 'success' : 'neutral';
  };

  const getRatingBadgeVariant = (rating?: number) => {
    if (!rating) return 'neutral';
    if (rating >= 4.5) return 'success';
    if (rating >= 4.0) return 'primary';
    if (rating >= 3.5) return 'warning';
    return 'error';
  };

  // Use search results if available, otherwise use default providers data
  const displayData = searchResults || providers?.data || [];
  const displayMeta = searchResults ? { 
    total: searchResults.length, 
    current_page: 1, 
    last_page: 1,
    per_page: searchResults.length,
    from: searchResults.length > 0 ? 1 : 0,
    to: searchResults.length
  } : (providers?.meta || {});
  
  // Calculate summary statistics
  const providersData = Array.isArray(displayData) ? displayData : [];
  const providersMeta = displayMeta;
  const totalProviders = searchStatistics?.total_providers || providersMeta.total || providersData.length || 0;
  const activeProviders = searchStatistics?.active_providers || providersData.filter(p => p && p.status === 'active').length || 0;
  const totalJobs = searchStatistics?.total_jobs || providersData.reduce((sum, p) => sum + (p?.total_jobs || 0), 0) || 0;
  const totalSpent = searchStatistics?.total_spent || providersData.reduce((sum, p) => sum + (parseFloat(p?.total_spent?.toString() || '0') || 0), 0) || 0;

  // Pagination data
  const currentPage = providersMeta.current_page || 1;
  const lastPage = providersMeta.last_page || 1;
  const fromRecord = providersMeta.from || (providersData.length > 0 ? 1 : 0);
  const toRecord = providersMeta.to || providersData.length;
  const perPage = providersMeta.per_page || 15;

  const columns = [
    {
      key: 'provider_info',
      label: 'Service Provider',
      render: (provider: ServiceProvider) => (
        <div>
          <div style={{ fontWeight: 'var(--auth-font-semibold)', marginBottom: 'var(--sap-space-xs)', display: 'flex', alignItems: 'center', gap: 'var(--sap-space-xs)' }}>
            <SearchResultHighlighter
              text={provider.name}
              searchTerm={searchTerm}
            />
            {provider.needs_review && (
              <SAPBadge variant="warning" size="sm" title="Needs performance review">
                ⚠️
              </SAPBadge>
            )}
            {provider.spending_alert && (
              <SAPBadge variant="error" size="sm" title="High monthly spending">
                💰
              </SAPBadge>
            )}
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)', marginBottom: '2px' }}>
            <Users size={12} style={{ display: 'inline', marginRight: '4px' }} />
            <SearchResultHighlighter
              text={provider.contact_person || 'N/A'}
              searchTerm={searchTerm}
            />
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)', marginBottom: '2px' }}>
            <Phone size={12} style={{ display: 'inline', marginRight: '4px' }} />
            <SearchResultHighlighter
              text={provider.phone || 'N/A'}
              searchTerm={searchTerm}
            />
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            <MapPin size={12} style={{ display: 'inline', marginRight: '4px' }} />
            <SearchResultHighlighter
              text={provider.location || 'N/A'}
              searchTerm={searchTerm}
            />
          </div>
        </div>
      )
    },
    {
      key: 'services',
      label: 'Services',
      render: (provider: ServiceProvider) => (
        <div>
          <div style={{ display: 'flex', flexWrap: 'wrap', gap: 'var(--sap-space-xs)' }}>
            {(provider.services_offered_labels || []).slice(0, 3).map((service, index) => (
              <SAPBadge key={index} variant="neutral" style={{ fontSize: 'var(--sap-font-caption)' }}>
                {service}
              </SAPBadge>
            ))}
            {(provider.services_offered_labels || []).length > 3 && (
              <SAPBadge variant="neutral" style={{ fontSize: 'var(--sap-font-caption)' }}>
                +{(provider.services_offered_labels || []).length - 3} more
              </SAPBadge>
            )}
          </div>
        </div>
      )
    },
    {
      key: 'performance',
      label: 'Performance',
      render: (provider: ServiceProvider) => {
        if (!provider) return <div>-</div>;
        
        const rating = provider.average_rating ? parseFloat(provider.average_rating.toString()) : null;
        const totalJobs = provider.total_jobs || 0;
        
        return (
          <div style={{ textAlign: 'center' }}>
            <div style={{ marginBottom: 'var(--sap-space-xs)' }}>
              {rating && rating > 0 ? (
                <SAPBadge variant={getRatingBadgeVariant(rating)}>
                  <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-xs)' }}>
                    <Star size={12} />
                    {rating.toFixed(1)}
                  </div>
                </SAPBadge>
              ) : (
                <span style={{ color: 'var(--auth-gray-500)', fontSize: 'var(--sap-font-caption)' }}>
                  Not rated
                </span>
              )}
            </div>
            <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
              {totalJobs} jobs completed
            </div>
          </div>
        );
      }
    },
    {
      key: 'status',
      label: 'Status',
      render: (provider: ServiceProvider) => {
        if (!provider) return <div>-</div>;
        
        const activeJobs = provider.active_work_orders_count || 0;
        
        return (
          <div style={{ textAlign: 'center' }}>
            <SAPBadge variant={getStatusBadgeVariant(provider.status)}>
              {provider.status_label || 'Unknown'}
            </SAPBadge>
            <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)', marginTop: '2px' }}>
              {activeJobs} active jobs
            </div>
          </div>
        );
      }
    },
    {
      key: 'spending',
      label: 'Total Spent',
      render: (provider: ServiceProvider) => {
        if (!provider) return <div>-</div>;
        
        const totalSpent = parseFloat(provider.total_spent?.toString() || '0') || 0;
        
        return (
          <div style={{ textAlign: 'right' }}>
            <div style={{ fontWeight: 'var(--auth-font-semibold)' }}>
              {formatCurrency(totalSpent)}
            </div>
            <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
              Total spending
            </div>
          </div>
        );
      }
    },
    {
      key: 'documents',
      label: 'Documents',
      render: (provider: ServiceProvider) => (
        <div style={{ textAlign: 'center' }}>
          <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-xs)' }}>
            <SAPBadge variant="neutral">
              {provider.documents_count || 0} Total
            </SAPBadge>
            {(provider.expired_documents_count || 0) > 0 && (
              <SAPBadge variant="error" size="sm">
                {provider.expired_documents_count} Expired
              </SAPBadge>
            )}
            {(provider.expiring_documents_count || 0) > 0 && (
              <SAPBadge variant="warning" size="sm">
                {provider.expiring_documents_count} Expiring
              </SAPBadge>
            )}
          </div>
        </div>
      )
    },
    {
      key: 'actions',
      label: 'Actions',
      render: (provider: ServiceProvider) => (
        <div style={{ display: 'flex', gap: 'var(--sap-space-sm)' }}>
          <SAPButton
            variant="secondary"
            size="sm"
            onClick={() => router.visit(`/transport/service-providers/${provider.id}`)}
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
          <SAPButton
            variant="primary"
            size="sm"
            onClick={() => router.visit(`/transport/service-providers/${provider.id}/work-orders/create`)}
            style={{ 
              display: 'flex', 
              alignItems: 'center', 
              gap: 'var(--sap-space-xs)',
              minWidth: '110px',
              justifyContent: 'center'
            }}
          >
            <Briefcase size={14} />
            Assign Work
          </SAPButton>
        </div>
      )
    }
  ];

  return (
    <DashboardLayout
      title="Service Providers"
      subtitle="Manage garages, mechanics, and maintenance service providers"
      breadcrumbs={[
        { label: 'Transport', href: '/transport' },
        { label: 'Service Providers' }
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
            onClick={() => setShowSavedSearches(true)}
            icon={<BookOpen size={16} />}
          >
            Saved Searches
          </SAPButton>
          <SAPButton
            variant="secondary"
            onClick={() => setShowAdvancedSearch(true)}
            icon={<Settings size={16} />}
          >
            Advanced Search
          </SAPButton>
          <SAPButton
            variant="primary"
            onClick={() => router.visit('/transport/service-providers/create')}
            icon={<Plus size={16} />}
          >
            Add Provider
          </SAPButton>
        </div>
      }
    >
      <Head title="Service Providers - Transport" />

      {/* Summary Metrics */}
      <div className="sap-metrics-grid">
        <SAPMetricTile
          title="Total Providers"
          value={totalProviders}
          icon={<Users size={16} />}
          variant="primary"
        />

        <SAPMetricTile
          title="Active Providers"
          value={activeProviders}
          icon={<CheckCircle size={16} />}
          variant="success"
        />

        <SAPMetricTile
          title="Total Jobs"
          value={totalJobs}
          icon={<TrendingUp size={16} />}
          variant="neutral"
        />

        <SAPMetricTile
          title="Total Spent"
          value={formatCurrency(totalSpent)}
          icon={<Wrench size={16} />}
          variant="warning"
        />
      </div>

      {/* Cross-Entity Search */}
      <SAPCard
        title="Quick Search"
        subtitle="Search across service providers, work orders, and documents"
        style={{ marginBottom: 'var(--sap-space-lg)' }}
      >
        <CrossEntitySearch
          placeholder="Search providers, work orders, documents..."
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

      {/* Service Providers Table with Search & Filter */}
      <SAPCard
        title={`Service Providers (${totalProviders})`}
        subtitle={searchResults ? 
          `Search results - ${searchStatistics?.active_providers || 0} active, ${searchStatistics?.providers_needing_review || 0} need review` :
          "Find and manage registered garages and maintenance service providers"
        }
      >
        {/* Quick Search Section */}
        <div style={{ marginBottom: 'var(--sap-space-lg)', paddingBottom: 'var(--sap-space-lg)', borderBottom: '1px solid var(--sap-border-color)' }}>
          <div style={{ display: 'grid', gridTemplateColumns: 'repeat(3, 1fr)', gap: 'var(--sap-space-md)', marginBottom: 'var(--sap-space-md)' }}>
            <SAPInput
              placeholder="Search providers..."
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
              value={selectedService}
              onChange={(value) => setSelectedService(value)}
              options={[
                { value: '', label: 'All Services' },
                ...Object.entries(filterOptions?.services || {}).map(([value, label]) => ({ value, label }))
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
          data={providersData}
          emptyMessage="No service providers found"
          emptyIcon={<Users size={48} style={{ opacity: 0.5 }} />}
        />

        {/* Pagination */}
        {totalProviders > perPage && (
          <SAPPagination
            currentPage={currentPage}
            lastPage={lastPage}
            total={totalProviders}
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

      {/* Saved Search Manager */}
      <SavedSearchManager
        isOpen={showSavedSearches}
        onClose={() => setShowSavedSearches(false)}
        onLoadSearch={handleLoadSavedSearch}
        onSaveCurrentSearch={Object.keys(searchCriteria).length > 0 ? handleSaveCurrentSearch : undefined}
        currentSearchCriteria={searchCriteria}
        hasUnsavedChanges={Object.keys(searchCriteria).length > 0}
      />
    </DashboardLayout>
  );
}