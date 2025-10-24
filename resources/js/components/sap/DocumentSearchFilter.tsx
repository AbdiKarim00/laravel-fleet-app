import React, { useState, useEffect } from 'react';
import { router } from '@inertiajs/react';
import {
  SAPInput,
  SAPSelect,
  SAPButton,
  SAPBadge,
  SAPDatePicker
} from '@/components/sap';
import {
  Search,
  Filter,
  X,
  Calendar,
  FileText,
  AlertTriangle,
  CheckCircle,
  Clock
} from 'lucide-react';

interface DocumentSearchFilterProps {
  currentFilters: {
    search?: string;
    category?: string;
    status?: string;
    provider?: string;
    date_from?: string;
    date_to?: string;
    expiry_status?: string;
  };
  onFiltersChange: (filters: any) => void;
  providers?: Array<{ id: number; name: string }>;
  categories?: Record<string, string>;
  showProviderFilter?: boolean;
  className?: string;
}

export default function DocumentSearchFilter({
  currentFilters,
  onFiltersChange,
  providers = [],
  categories = {},
  showProviderFilter = true,
  className = ''
}: DocumentSearchFilterProps) {
  const [localFilters, setLocalFilters] = useState(currentFilters);
  const [isExpanded, setIsExpanded] = useState(false);
  const [searchTimeout, setSearchTimeout] = useState<NodeJS.Timeout | null>(null);

  // Document statuses
  const documentStatuses = {
    'verified': 'Verified',
    'pending': 'Pending Verification',
    'rejected': 'Rejected',
    'expired': 'Expired'
  };

  const expiryStatuses = {
    'valid': 'Valid',
    'expiring_soon': 'Expiring Soon',
    'expired': 'Expired',
    'no_expiry': 'No Expiry Date'
  };

  // Update local filters when props change
  useEffect(() => {
    setLocalFilters(currentFilters);
  }, [currentFilters]);

  // Debounced search
  useEffect(() => {
    if (searchTimeout) {
      clearTimeout(searchTimeout);
    }

    const timeout = setTimeout(() => {
      if (localFilters.search !== currentFilters.search) {
        handleFilterChange('search', localFilters.search);
      }
    }, 500);

    setSearchTimeout(timeout);

    return () => {
      if (timeout) clearTimeout(timeout);
    };
  }, [localFilters.search]);

  const handleFilterChange = (key: string, value: string) => {
    const newFilters = { ...currentFilters, [key]: value };
    if (!value) {
      delete newFilters[key];
    }
    onFiltersChange(newFilters);
  };

  const handleLocalFilterChange = (key: string, value: string) => {
    setLocalFilters(prev => ({
      ...prev,
      [key]: value
    }));
  };

  const clearAllFilters = () => {
    setLocalFilters({});
    onFiltersChange({});
  };

  const getActiveFilterCount = () => {
    return Object.keys(currentFilters).filter(key => currentFilters[key as keyof typeof currentFilters]).length;
  };

  const hasActiveFilters = getActiveFilterCount() > 0;

  return (
    <div className={`document-search-filter ${className}`}>
      {/* Search Bar */}
      <div style={{ display: 'flex', gap: 'var(--sap-space-md)', alignItems: 'center', marginBottom: 'var(--sap-space-md)' }}>
        <div style={{ position: 'relative', flex: 1 }}>
          <Search 
            size={16} 
            style={{ 
              position: 'absolute', 
              left: 'var(--sap-space-sm)', 
              top: '50%', 
              transform: 'translateY(-50%)', 
              color: 'var(--auth-gray-500)' 
            }} 
          />
          <SAPInput
            placeholder="Search documents by name, category, or provider..."
            value={localFilters.search || ''}
            onChange={(e) => handleLocalFilterChange('search', e.target.value)}
            style={{ paddingLeft: '40px' }}
          />
        </div>
        
        <SAPButton
          variant={isExpanded ? 'primary' : 'ghost'}
          onClick={() => setIsExpanded(!isExpanded)}
          style={{ position: 'relative' }}
        >
          <Filter size={16} style={{ marginRight: 'var(--sap-space-xs)' }} />
          Filters
          {hasActiveFilters && (
            <SAPBadge 
              variant="primary" 
              style={{ 
                position: 'absolute', 
                top: '-8px', 
                right: '-8px', 
                minWidth: '20px', 
                height: '20px',
                fontSize: '12px',
                padding: '0 6px'
              }}
            >
              {getActiveFilterCount()}
            </SAPBadge>
          )}
        </SAPButton>

        {hasActiveFilters && (
          <SAPButton
            variant="ghost"
            onClick={clearAllFilters}
            title="Clear all filters"
          >
            <X size={16} />
          </SAPButton>
        )}
      </div>

      {/* Active Filters Display */}
      {hasActiveFilters && (
        <div style={{ display: 'flex', flexWrap: 'wrap', gap: 'var(--sap-space-xs)', marginBottom: 'var(--sap-space-md)' }}>
          {Object.entries(currentFilters).map(([key, value]) => {
            if (!value) return null;
            
            let label = '';
            let displayValue = value;

            switch (key) {
              case 'search':
                label = 'Search';
                break;
              case 'category':
                label = 'Category';
                displayValue = categories[value] || value;
                break;
              case 'status':
                label = 'Status';
                displayValue = documentStatuses[value as keyof typeof documentStatuses] || value;
                break;
              case 'provider':
                label = 'Provider';
                const provider = providers.find(p => p.id.toString() === value);
                displayValue = provider?.name || value;
                break;
              case 'expiry_status':
                label = 'Expiry';
                displayValue = expiryStatuses[value as keyof typeof expiryStatuses] || value;
                break;
              case 'date_from':
                label = 'From';
                displayValue = new Date(value).toLocaleDateString();
                break;
              case 'date_to':
                label = 'To';
                displayValue = new Date(value).toLocaleDateString();
                break;
              default:
                label = key.replace('_', ' ');
            }

            return (
              <SAPBadge
                key={key}
                variant="neutral"
                style={{ 
                  display: 'flex', 
                  alignItems: 'center', 
                  gap: 'var(--sap-space-xs)',
                  cursor: 'pointer'
                }}
                onClick={() => handleFilterChange(key, '')}
              >
                <span style={{ fontSize: 'var(--sap-font-caption)' }}>
                  {label}: {displayValue}
                </span>
                <X size={12} />
              </SAPBadge>
            );
          })}
        </div>
      )}

      {/* Expanded Filters */}
      {isExpanded && (
        <div style={{
          padding: 'var(--sap-space-lg)',
          backgroundColor: 'var(--auth-gray-50)',
          borderRadius: 'var(--sap-border-radius)',
          border: '1px solid var(--sap-border-color)',
          marginBottom: 'var(--sap-space-md)'
        }}>
          <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))', gap: 'var(--sap-space-md)' }}>
            
            {/* Document Category */}
            <div>
              <label style={{ display: 'block', marginBottom: 'var(--sap-space-xs)', fontWeight: 'var(--auth-font-medium)', fontSize: 'var(--sap-font-caption)' }}>
                Category
              </label>
              <SAPSelect
                value={currentFilters.category || ''}
                onChange={(e) => handleFilterChange('category', e.target.value)}
                options={[
                  { value: '', label: 'All Categories' },
                  ...Object.entries(categories).map(([key, label]) => ({ value: key, label }))
                ]}
              />
            </div>

            {/* Document Status */}
            <div>
              <label style={{ display: 'block', marginBottom: 'var(--sap-space-xs)', fontWeight: 'var(--auth-font-medium)', fontSize: 'var(--sap-font-caption)' }}>
                Verification Status
              </label>
              <SAPSelect
                value={currentFilters.status || ''}
                onChange={(e) => handleFilterChange('status', e.target.value)}
                options={[
                  { value: '', label: 'All Statuses' },
                  ...Object.entries(documentStatuses).map(([key, label]) => ({ value: key, label }))
                ]}
              />
            </div>

            {/* Expiry Status */}
            <div>
              <label style={{ display: 'block', marginBottom: 'var(--sap-space-xs)', fontWeight: 'var(--auth-font-medium)', fontSize: 'var(--sap-font-caption)' }}>
                Expiry Status
              </label>
              <SAPSelect
                value={currentFilters.expiry_status || ''}
                onChange={(e) => handleFilterChange('expiry_status', e.target.value)}
                options={[
                  { value: '', label: 'All Documents' },
                  ...Object.entries(expiryStatuses).map(([key, label]) => ({ value: key, label }))
                ]}
              />
            </div>

            {/* Service Provider Filter */}
            {showProviderFilter && providers.length > 0 && (
              <div>
                <label style={{ display: 'block', marginBottom: 'var(--sap-space-xs)', fontWeight: 'var(--auth-font-medium)', fontSize: 'var(--sap-font-caption)' }}>
                  Service Provider
                </label>
                <SAPSelect
                  value={currentFilters.provider || ''}
                  onChange={(e) => handleFilterChange('provider', e.target.value)}
                  options={[
                    { value: '', label: 'All Providers' },
                    ...providers.map(provider => ({ value: provider.id.toString(), label: provider.name }))
                  ]}
                />
              </div>
            )}

            {/* Date Range */}
            <div>
              <label style={{ display: 'block', marginBottom: 'var(--sap-space-xs)', fontWeight: 'var(--auth-font-medium)', fontSize: 'var(--sap-font-caption)' }}>
                Upload Date From
              </label>
              <SAPInput
                type="date"
                value={currentFilters.date_from || ''}
                onChange={(e) => handleFilterChange('date_from', e.target.value)}
              />
            </div>

            <div>
              <label style={{ display: 'block', marginBottom: 'var(--sap-space-xs)', fontWeight: 'var(--auth-font-medium)', fontSize: 'var(--sap-font-caption)' }}>
                Upload Date To
              </label>
              <SAPInput
                type="date"
                value={currentFilters.date_to || ''}
                onChange={(e) => handleFilterChange('date_to', e.target.value)}
                min={currentFilters.date_from}
              />
            </div>
          </div>

          {/* Quick Filter Buttons */}
          <div style={{ marginTop: 'var(--sap-space-lg)', paddingTop: 'var(--sap-space-md)', borderTop: '1px solid var(--sap-border-color)' }}>
            <div style={{ fontSize: 'var(--sap-font-caption)', fontWeight: 'var(--auth-font-medium)', marginBottom: 'var(--sap-space-sm)', color: 'var(--auth-gray-700)' }}>
              Quick Filters:
            </div>
            <div style={{ display: 'flex', flexWrap: 'wrap', gap: 'var(--sap-space-xs)' }}>
              <SAPButton
                variant="ghost"
                size="sm"
                onClick={() => handleFilterChange('expiry_status', 'expiring_soon')}
                style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-xs)' }}
              >
                <AlertTriangle size={14} style={{ color: 'var(--sap-warning)' }} />
                Expiring Soon
              </SAPButton>
              
              <SAPButton
                variant="ghost"
                size="sm"
                onClick={() => handleFilterChange('expiry_status', 'expired')}
                style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-xs)' }}
              >
                <X size={14} style={{ color: 'var(--sap-error)' }} />
                Expired
              </SAPButton>
              
              <SAPButton
                variant="ghost"
                size="sm"
                onClick={() => handleFilterChange('status', 'pending')}
                style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-xs)' }}
              >
                <Clock size={14} style={{ color: 'var(--sap-warning)' }} />
                Pending Verification
              </SAPButton>
              
              <SAPButton
                variant="ghost"
                size="sm"
                onClick={() => handleFilterChange('status', 'verified')}
                style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-xs)' }}
              >
                <CheckCircle size={14} style={{ color: 'var(--sap-success)' }} />
                Verified
              </SAPButton>
            </div>
          </div>
        </div>
      )}
    </div>
  );
}