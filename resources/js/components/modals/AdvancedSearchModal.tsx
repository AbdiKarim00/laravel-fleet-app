import React, { useState, useEffect } from 'react';
import { router } from '@inertiajs/react';
import { toast } from 'sonner';
import {
  SAPModal,
  SAPButton,
  SAPInput,
  SAPSelect,
  SAPCheckbox,
  SAPDatePicker,
  SAPSlider,
  SAPBadge,
  SAPTabs,
  SAPTabsContent,
  SAPTabsList,
  SAPTabsTrigger,
} from '@/components/sap';
import {
  Search,
  Filter,
  Save,
  X,
  Calendar,
  Star,
  MapPin,
  Wrench,
  TrendingUp,
  AlertTriangle,
  FileText,
  Clock,
} from 'lucide-react';

interface SearchCriteria {
  searchTerm?: string;
  status?: string | string[];
  servicesOffered?: string[];
  location?: string;
  minRating?: number;
  maxRating?: number;
  minJobs?: number;
  maxJobs?: number;
  minSpent?: number;
  maxSpent?: number;
  createdAfter?: string;
  createdBefore?: string;
  hasActiveWorkOrders?: boolean;
  hasExpiringDocuments?: boolean;
  needsPerformanceReview?: boolean;
  sortBy?: string;
  sortDirection?: string;
}

interface SavedSearch {
  id: number;
  name: string;
  description?: string;
  summary: {
    filters_count: number;
    summary_text: string;
    sort: string;
  };
  is_default: boolean;
  last_used_at?: string;
}

interface AdvancedSearchModalProps {
  isOpen: boolean;
  onClose: () => void;
  initialCriteria?: SearchCriteria;
  filterOptions?: {
    statuses?: Record<string, string>;
    services?: Record<string, string>;
  };
  onSearch: (criteria: SearchCriteria) => void;
}

export default function AdvancedSearchModal({
  isOpen,
  onClose,
  initialCriteria = {},
  filterOptions = { statuses: {}, services: {} },
  onSearch,
}: AdvancedSearchModalProps) {
  const [criteria, setCriteria] = useState<SearchCriteria>(initialCriteria);
  const [savedSearches, setSavedSearches] = useState<SavedSearch[]>([]);
  const [sharedSearches, setSharedSearches] = useState<SavedSearch[]>([]);
  const [isLoading, setIsLoading] = useState(false);
  const [isSaving, setIsSaving] = useState(false);
  const [showSaveForm, setShowSaveForm] = useState(false);
  const [saveForm, setSaveForm] = useState({
    name: '',
    description: '',
    isDefault: false,
    isShared: false,
  });

  // Load saved searches when modal opens
  useEffect(() => {
    if (isOpen) {
      loadSavedSearches();
    }
  }, [isOpen]);

  const loadSavedSearches = async () => {
    try {
      const response = await fetch('/api/service-providers/search/saved');
      const data = await response.json();
      
      if (data.success) {
        setSavedSearches(data.saved_searches || []);
        setSharedSearches(data.shared_searches || []);
      }
    } catch (error) {
      console.error('Failed to load saved searches:', error);
    }
  };

  const handleCriteriaChange = (key: keyof SearchCriteria, value: any) => {
    setCriteria(prev => ({
      ...prev,
      [key]: value,
    }));
  };

  const handleServicesChange = (service: string, checked: boolean) => {
    const currentServices = criteria.servicesOffered || [];
    if (checked) {
      handleCriteriaChange('servicesOffered', [...currentServices, service]);
    } else {
      handleCriteriaChange('servicesOffered', currentServices.filter(s => s !== service));
    }
  };

  const handleSearch = () => {
    setIsLoading(true);
    onSearch(criteria);
    onClose();
    setIsLoading(false);
  };

  const handleSaveSearch = async () => {
    if (!saveForm.name.trim()) {
      toast.error('Please enter a name for the search');
      return;
    }

    setIsSaving(true);
    try {
      const response = await fetch('/api/service-providers/search/saved', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
        },
        body: JSON.stringify({
          name: saveForm.name,
          description: saveForm.description,
          search_criteria: criteria,
          is_default: saveForm.isDefault,
          is_shared: saveForm.isShared,
        }),
      });

      const data = await response.json();
      
      if (data.success) {
        toast.success('Search saved successfully');
        setShowSaveForm(false);
        setSaveForm({ name: '', description: '', isDefault: false, isShared: false });
        loadSavedSearches();
      } else {
        toast.error(data.message || 'Failed to save search');
      }
    } catch (error) {
      toast.error('Failed to save search');
    } finally {
      setIsSaving(false);
    }
  };

  const handleLoadSavedSearch = async (searchId: number) => {
    try {
      const response = await fetch(`/api/service-providers/search/saved/${searchId}`);
      const data = await response.json();
      
      if (data.success) {
        setCriteria(data.search_criteria);
        toast.success(`Loaded search: ${data.saved_search.name}`);
      } else {
        toast.error(data.message || 'Failed to load search');
      }
    } catch (error) {
      toast.error('Failed to load search');
    }
  };

  const clearCriteria = () => {
    setCriteria({});
  };

  const getActiveFiltersCount = () => {
    let count = 0;
    if (criteria.searchTerm) count++;
    if (criteria.status) count++;
    if (criteria.servicesOffered?.length) count++;
    if (criteria.location) count++;
    if (criteria.minRating !== undefined || criteria.maxRating !== undefined) count++;
    if (criteria.minJobs !== undefined || criteria.maxJobs !== undefined) count++;
    if (criteria.minSpent !== undefined || criteria.maxSpent !== undefined) count++;
    if (criteria.createdAfter || criteria.createdBefore) count++;
    if (criteria.hasActiveWorkOrders !== undefined) count++;
    if (criteria.hasExpiringDocuments !== undefined) count++;
    if (criteria.needsPerformanceReview !== undefined) count++;
    return count;
  };

  return (
    <SAPModal
      isOpen={isOpen}
      onClose={onClose}
      title="Advanced Search"
      size="lg"
    >
      <div style={{ padding: 'var(--sap-space-lg)' }}>
        <SAPTabs defaultValue="search">
          <SAPTabsList>
            <SAPTabsTrigger value="search">
              <Search size={16} style={{ marginRight: 'var(--sap-space-xs)' }} />
              Search Criteria
            </SAPTabsTrigger>
            <SAPTabsTrigger value="saved">
              <Save size={16} style={{ marginRight: 'var(--sap-space-xs)' }} />
              Saved Searches
            </SAPTabsTrigger>
          </SAPTabsList>

          <SAPTabsContent value="search">
            <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
              {/* Basic Search */}
              <div>
                <h4 style={{ marginBottom: 'var(--sap-space-md)', display: 'flex', alignItems: 'center', gap: 'var(--sap-space-xs)' }}>
                  <Search size={16} />
                  Basic Search
                </h4>
                <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 'var(--sap-space-md)' }}>
                  <SAPInput
                    label="Search Term"
                    placeholder="Provider name, contact, email..."
                    value={criteria.searchTerm || ''}
                    onChange={(e) => handleCriteriaChange('searchTerm', e.target.value)}
                  />
                  <SAPInput
                    label="Location"
                    placeholder="City, area, or region..."
                    value={criteria.location || ''}
                    onChange={(e) => handleCriteriaChange('location', e.target.value)}
                  />
                </div>
              </div>

              {/* Status and Services */}
              <div>
                <h4 style={{ marginBottom: 'var(--sap-space-md)', display: 'flex', alignItems: 'center', gap: 'var(--sap-space-xs)' }}>
                  <Filter size={16} />
                  Status & Services
                </h4>
                <div style={{ marginBottom: 'var(--sap-space-md)' }}>
                  <SAPSelect
                    label="Status"
                    value={criteria.status as string || ''}
                    onChange={(value) => handleCriteriaChange('status', value)}
                    options={[
                      { value: '', label: 'All Statuses' },
                      ...Object.entries(filterOptions?.statuses || {}).map(([value, label]) => ({ value, label }))
                    ]}
                  />
                </div>
                <div>
                  <label style={{ display: 'block', marginBottom: 'var(--sap-space-sm)', fontWeight: 'var(--auth-font-medium)' }}>
                    Services Offered
                  </label>
                  <div style={{ display: 'grid', gridTemplateColumns: 'repeat(2, 1fr)', gap: 'var(--sap-space-sm)' }}>
                    {Object.entries(filterOptions?.services || {}).map(([value, label]) => (
                      <SAPCheckbox
                        key={value}
                        label={label}
                        checked={(criteria.servicesOffered || []).includes(value)}
                        onChange={(checked) => handleServicesChange(value, checked)}
                      />
                    ))}
                  </div>
                </div>
              </div>

              {/* Performance Metrics */}
              <div>
                <h4 style={{ marginBottom: 'var(--sap-space-md)', display: 'flex', alignItems: 'center', gap: 'var(--sap-space-xs)' }}>
                  <Star size={16} />
                  Performance Metrics
                </h4>
                <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 'var(--sap-space-lg)' }}>
                  <div>
                    <label style={{ display: 'block', marginBottom: 'var(--sap-space-sm)', fontWeight: 'var(--auth-font-medium)' }}>
                      Rating Range
                    </label>
                    <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 'var(--sap-space-sm)' }}>
                      <SAPInput
                        type="number"
                        placeholder="Min (0-5)"
                        min="0"
                        max="5"
                        step="0.1"
                        value={criteria.minRating || ''}
                        onChange={(e) => handleCriteriaChange('minRating', e.target.value ? parseFloat(e.target.value) : undefined)}
                      />
                      <SAPInput
                        type="number"
                        placeholder="Max (0-5)"
                        min="0"
                        max="5"
                        step="0.1"
                        value={criteria.maxRating || ''}
                        onChange={(e) => handleCriteriaChange('maxRating', e.target.value ? parseFloat(e.target.value) : undefined)}
                      />
                    </div>
                  </div>
                  <div>
                    <label style={{ display: 'block', marginBottom: 'var(--sap-space-sm)', fontWeight: 'var(--auth-font-medium)' }}>
                      Jobs Completed
                    </label>
                    <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 'var(--sap-space-sm)' }}>
                      <SAPInput
                        type="number"
                        placeholder="Min jobs"
                        min="0"
                        value={criteria.minJobs || ''}
                        onChange={(e) => handleCriteriaChange('minJobs', e.target.value ? parseInt(e.target.value) : undefined)}
                      />
                      <SAPInput
                        type="number"
                        placeholder="Max jobs"
                        min="0"
                        value={criteria.maxJobs || ''}
                        onChange={(e) => handleCriteriaChange('maxJobs', e.target.value ? parseInt(e.target.value) : undefined)}
                      />
                    </div>
                  </div>
                </div>
              </div>

              {/* Date Range */}
              <div>
                <h4 style={{ marginBottom: 'var(--sap-space-md)', display: 'flex', alignItems: 'center', gap: 'var(--sap-space-xs)' }}>
                  <Calendar size={16} />
                  Date Range
                </h4>
                <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 'var(--sap-space-md)' }}>
                  <SAPInput
                    type="date"
                    label="Created After"
                    value={criteria.createdAfter || ''}
                    onChange={(e) => handleCriteriaChange('createdAfter', e.target.value)}
                  />
                  <SAPInput
                    type="date"
                    label="Created Before"
                    value={criteria.createdBefore || ''}
                    onChange={(e) => handleCriteriaChange('createdBefore', e.target.value)}
                  />
                </div>
              </div>

              {/* Special Filters */}
              <div>
                <h4 style={{ marginBottom: 'var(--sap-space-md)', display: 'flex', alignItems: 'center', gap: 'var(--sap-space-xs)' }}>
                  <AlertTriangle size={16} />
                  Special Filters
                </h4>
                <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}>
                  <SAPCheckbox
                    label="Has active work orders"
                    checked={criteria.hasActiveWorkOrders === true}
                    onChange={(checked) => handleCriteriaChange('hasActiveWorkOrders', checked ? true : undefined)}
                  />
                  <SAPCheckbox
                    label="Has expiring documents (next 30 days)"
                    checked={criteria.hasExpiringDocuments === true}
                    onChange={(checked) => handleCriteriaChange('hasExpiringDocuments', checked ? true : undefined)}
                  />
                  <SAPCheckbox
                    label="Needs performance review"
                    checked={criteria.needsPerformanceReview === true}
                    onChange={(checked) => handleCriteriaChange('needsPerformanceReview', checked ? true : undefined)}
                  />
                </div>
              </div>

              {/* Sorting */}
              <div>
                <h4 style={{ marginBottom: 'var(--sap-space-md)', display: 'flex', alignItems: 'center', gap: 'var(--sap-space-xs)' }}>
                  <TrendingUp size={16} />
                  Sorting
                </h4>
                <div style={{ display: 'grid', gridTemplateColumns: '2fr 1fr', gap: 'var(--sap-space-md)' }}>
                  <SAPSelect
                    label="Sort By"
                    value={criteria.sortBy || 'created_at'}
                    onChange={(value) => handleCriteriaChange('sortBy', value)}
                    options={[
                      { value: 'name', label: 'Provider Name' },
                      { value: 'rating', label: 'Average Rating' },
                      { value: 'total_jobs', label: 'Total Jobs' },
                      { value: 'total_spent', label: 'Total Spent' },
                      { value: 'created_at', label: 'Date Created' },
                      { value: 'performance', label: 'Performance Score' },
                    ]}
                  />
                  <SAPSelect
                    label="Direction"
                    value={criteria.sortDirection || 'desc'}
                    onChange={(value) => handleCriteriaChange('sortDirection', value)}
                    options={[
                      { value: 'asc', label: 'Ascending' },
                      { value: 'desc', label: 'Descending' },
                    ]}
                  />
                </div>
              </div>
            </div>
          </SAPTabsContent>

          <SAPTabsContent value="saved">
            <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
              {/* My Saved Searches */}
              <div>
                <h4 style={{ marginBottom: 'var(--sap-space-md)' }}>My Saved Searches</h4>
                {savedSearches.length > 0 ? (
                  <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}>
                    {savedSearches.map((search) => (
                      <div
                        key={search.id}
                        style={{
                          padding: 'var(--sap-space-md)',
                          border: '1px solid var(--sap-border-color)',
                          borderRadius: 'var(--sap-border-radius)',
                          cursor: 'pointer',
                        }}
                        onClick={() => handleLoadSavedSearch(search.id)}
                      >
                        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'flex-start', marginBottom: 'var(--sap-space-xs)' }}>
                          <div style={{ fontWeight: 'var(--auth-font-semibold)' }}>
                            {search.name}
                            {search.is_default && (
                              <SAPBadge variant="primary" size="sm" style={{ marginLeft: 'var(--sap-space-xs)' }}>
                                Default
                              </SAPBadge>
                            )}
                          </div>
                          <SAPBadge variant="neutral" size="sm">
                            {search.summary.filters_count} filters
                          </SAPBadge>
                        </div>
                        <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                          {search.summary.summary_text}
                        </div>
                        {search.last_used_at && (
                          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-500)', marginTop: 'var(--sap-space-xs)' }}>
                            Last used: {new Date(search.last_used_at).toLocaleDateString()}
                          </div>
                        )}
                      </div>
                    ))}
                  </div>
                ) : (
                  <div style={{ textAlign: 'center', padding: 'var(--sap-space-xl)', color: 'var(--auth-gray-500)' }}>
                    No saved searches yet
                  </div>
                )}
              </div>

              {/* Shared Searches */}
              {sharedSearches.length > 0 && (
                <div>
                  <h4 style={{ marginBottom: 'var(--sap-space-md)' }}>Shared Searches</h4>
                  <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}>
                    {sharedSearches.map((search) => (
                      <div
                        key={search.id}
                        style={{
                          padding: 'var(--sap-space-md)',
                          border: '1px solid var(--sap-border-color)',
                          borderRadius: 'var(--sap-border-radius)',
                          cursor: 'pointer',
                        }}
                        onClick={() => handleLoadSavedSearch(search.id)}
                      >
                        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'flex-start', marginBottom: 'var(--sap-space-xs)' }}>
                          <div style={{ fontWeight: 'var(--auth-font-semibold)' }}>
                            {search.name}
                          </div>
                          <SAPBadge variant="neutral" size="sm">
                            {search.summary.filters_count} filters
                          </SAPBadge>
                        </div>
                        <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                          {search.summary.summary_text}
                        </div>
                      </div>
                    ))}
                  </div>
                </div>
              )}
            </div>
          </SAPTabsContent>
        </SAPTabs>

        {/* Action Buttons */}
        <div style={{ 
          display: 'flex', 
          justifyContent: 'space-between', 
          alignItems: 'center',
          marginTop: 'var(--sap-space-xl)',
          paddingTop: 'var(--sap-space-lg)',
          borderTop: '1px solid var(--sap-border-color)'
        }}>
          <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
            <SAPBadge variant="neutral">
              {getActiveFiltersCount()} active filters
            </SAPBadge>
            {getActiveFiltersCount() > 0 && (
              <SAPButton variant="ghost" size="sm" onClick={clearCriteria}>
                Clear All
              </SAPButton>
            )}
          </div>

          <div style={{ display: 'flex', gap: 'var(--sap-space-sm)' }}>
            <SAPButton variant="ghost" onClick={onClose}>
              Cancel
            </SAPButton>
            {getActiveFiltersCount() > 0 && (
              <SAPButton
                variant="secondary"
                onClick={() => setShowSaveForm(true)}
              >
                <Save size={16} style={{ marginRight: 'var(--sap-space-xs)' }} />
                Save Search
              </SAPButton>
            )}
            <SAPButton
              variant="primary"
              onClick={handleSearch}
              disabled={isLoading}
            >
              <Search size={16} style={{ marginRight: 'var(--sap-space-xs)' }} />
              {isLoading ? 'Searching...' : 'Search'}
            </SAPButton>
          </div>
        </div>
      </div>

      {/* Save Search Modal */}
      {showSaveForm && (
        <SAPModal
          isOpen={showSaveForm}
          onClose={() => setShowSaveForm(false)}
          title="Save Search"
          size="sm"
        >
          <div style={{ padding: 'var(--sap-space-lg)' }}>
            <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-md)' }}>
              <SAPInput
                label="Search Name"
                placeholder="Enter a name for this search..."
                value={saveForm.name}
                onChange={(e) => setSaveForm(prev => ({ ...prev, name: e.target.value }))}
                required
              />
              <SAPInput
                label="Description (Optional)"
                placeholder="Describe what this search is for..."
                value={saveForm.description}
                onChange={(e) => setSaveForm(prev => ({ ...prev, description: e.target.value }))}
              />
              <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}>
                <SAPCheckbox
                  label="Set as default search"
                  checked={saveForm.isDefault}
                  onChange={(checked) => setSaveForm(prev => ({ ...prev, isDefault: checked }))}
                />
                <SAPCheckbox
                  label="Share with other users"
                  checked={saveForm.isShared}
                  onChange={(checked) => setSaveForm(prev => ({ ...prev, isShared: checked }))}
                />
              </div>
            </div>

            <div style={{ 
              display: 'flex', 
              justifyContent: 'flex-end', 
              gap: 'var(--sap-space-sm)',
              marginTop: 'var(--sap-space-xl)',
              paddingTop: 'var(--sap-space-lg)',
              borderTop: '1px solid var(--sap-border-color)'
            }}>
              <SAPButton variant="ghost" onClick={() => setShowSaveForm(false)}>
                Cancel
              </SAPButton>
              <SAPButton
                variant="primary"
                onClick={handleSaveSearch}
                disabled={isSaving || !saveForm.name.trim()}
              >
                {isSaving ? 'Saving...' : 'Save Search'}
              </SAPButton>
            </div>
          </div>
        </SAPModal>
      )}
    </SAPModal>
  );
}