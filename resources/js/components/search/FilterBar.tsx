import React, { useState } from 'react';
import { X, Filter, ChevronDown, ChevronUp } from 'lucide-react';
import { SAPBadge, SAPButton } from '@/components/sap';

interface FilterChip {
  id: string;
  label: string;
  value: any;
  type: 'text' | 'select' | 'range' | 'date' | 'boolean';
  removable?: boolean;
}

interface FilterBarProps {
  filters: FilterChip[];
  onRemoveFilter: (filterId: string) => void;
  onClearAll: () => void;
  onToggleAdvanced?: () => void;
  showAdvancedToggle?: boolean;
  isAdvancedOpen?: boolean;
  className?: string;
}

export default function FilterBar({
  filters,
  onRemoveFilter,
  onClearAll,
  onToggleAdvanced,
  showAdvancedToggle = true,
  isAdvancedOpen = false,
  className = '',
}: FilterBarProps) {
  const [isCollapsed, setIsCollapsed] = useState(false);

  const formatFilterValue = (filter: FilterChip): string => {
    switch (filter.type) {
      case 'range':
        if (Array.isArray(filter.value)) {
          const [min, max] = filter.value;
          if (min !== undefined && max !== undefined) {
            return `${min} - ${max}`;
          } else if (min !== undefined) {
            return `≥ ${min}`;
          } else if (max !== undefined) {
            return `≤ ${max}`;
          }
        }
        return String(filter.value);
      
      case 'date':
        if (Array.isArray(filter.value)) {
          const [start, end] = filter.value;
          if (start && end) {
            return `${new Date(start).toLocaleDateString()} - ${new Date(end).toLocaleDateString()}`;
          } else if (start) {
            return `From ${new Date(start).toLocaleDateString()}`;
          } else if (end) {
            return `Until ${new Date(end).toLocaleDateString()}`;
          }
        }
        return filter.value ? new Date(filter.value).toLocaleDateString() : '';
      
      case 'boolean':
        return filter.value ? 'Yes' : 'No';
      
      case 'select':
        if (Array.isArray(filter.value)) {
          return filter.value.length > 3 
            ? `${filter.value.slice(0, 3).join(', ')} +${filter.value.length - 3} more`
            : filter.value.join(', ');
        }
        return String(filter.value);
      
      default:
        return String(filter.value);
    }
  };

  const getFilterVariant = (filter: FilterChip): 'primary' | 'secondary' | 'success' | 'warning' | 'error' | 'neutral' => {
    switch (filter.type) {
      case 'text':
        return 'primary';
      case 'select':
        return 'secondary';
      case 'range':
        return 'warning';
      case 'date':
        return 'success';
      case 'boolean':
        return 'neutral';
      default:
        return 'neutral';
    }
  };

  const visibleFilters = isCollapsed ? filters.slice(0, 5) : filters;
  const hiddenCount = filters.length - 5;

  if (filters.length === 0) {
    return null;
  }

  return (
    <div className={`filter-bar ${className}`} style={{
      display: 'flex',
      alignItems: 'center',
      gap: 'var(--sap-space-sm)',
      padding: 'var(--sap-space-md)',
      backgroundColor: 'var(--sap-background-level-1)',
      border: '1px solid var(--sap-border-color)',
      borderRadius: 'var(--sap-border-radius)',
      flexWrap: 'wrap',
    }}>
      {/* Filter Icon and Count */}
      <div style={{
        display: 'flex',
        alignItems: 'center',
        gap: 'var(--sap-space-xs)',
        color: 'var(--auth-gray-600)',
        fontSize: 'var(--sap-font-caption)',
        fontWeight: 'var(--auth-font-medium)',
        minWidth: 'fit-content',
      }}>
        <Filter size={14} />
        <span>{filters.length} filter{filters.length !== 1 ? 's' : ''}</span>
      </div>

      {/* Filter Chips */}
      <div style={{
        display: 'flex',
        alignItems: 'center',
        gap: 'var(--sap-space-xs)',
        flexWrap: 'wrap',
        flex: 1,
      }}>
        {visibleFilters.map((filter) => (
          <div
            key={filter.id}
            style={{
              display: 'flex',
              alignItems: 'center',
              gap: 'var(--sap-space-xs)',
              padding: 'var(--sap-space-xs) var(--sap-space-sm)',
              backgroundColor: 'var(--sap-background-level-2)',
              border: '1px solid var(--sap-border-color)',
              borderRadius: 'var(--sap-border-radius-sm)',
              fontSize: 'var(--sap-font-caption)',
              maxWidth: '200px',
            }}
          >
            <span style={{
              fontWeight: 'var(--auth-font-medium)',
              color: 'var(--auth-gray-700)',
            }}>
              {filter.label}:
            </span>
            <span style={{
              color: 'var(--auth-gray-600)',
              overflow: 'hidden',
              textOverflow: 'ellipsis',
              whiteSpace: 'nowrap',
            }}>
              {formatFilterValue(filter)}
            </span>
            {filter.removable !== false && (
              <button
                onClick={() => onRemoveFilter(filter.id)}
                style={{
                  display: 'flex',
                  alignItems: 'center',
                  justifyContent: 'center',
                  width: '16px',
                  height: '16px',
                  border: 'none',
                  background: 'none',
                  cursor: 'pointer',
                  color: 'var(--auth-gray-500)',
                  borderRadius: '50%',
                  transition: 'all 0.2s ease',
                }}
                onMouseEnter={(e) => {
                  e.currentTarget.style.backgroundColor = 'var(--sap-background-level-3)';
                  e.currentTarget.style.color = 'var(--auth-gray-700)';
                }}
                onMouseLeave={(e) => {
                  e.currentTarget.style.backgroundColor = 'transparent';
                  e.currentTarget.style.color = 'var(--auth-gray-500)';
                }}
                title={`Remove ${filter.label} filter`}
              >
                <X size={12} />
              </button>
            )}
          </div>
        ))}

        {/* Show More/Less Button */}
        {filters.length > 5 && (
          <SAPButton
            variant="ghost"
            size="sm"
            onClick={() => setIsCollapsed(!isCollapsed)}
            style={{
              fontSize: 'var(--sap-font-caption)',
              padding: 'var(--sap-space-xs) var(--sap-space-sm)',
            }}
          >
            {isCollapsed ? (
              <>
                <ChevronDown size={12} style={{ marginRight: 'var(--sap-space-xs)' }} />
                +{hiddenCount} more
              </>
            ) : (
              <>
                <ChevronUp size={12} style={{ marginRight: 'var(--sap-space-xs)' }} />
                Show less
              </>
            )}
          </SAPButton>
        )}
      </div>

      {/* Action Buttons */}
      <div style={{
        display: 'flex',
        alignItems: 'center',
        gap: 'var(--sap-space-xs)',
        minWidth: 'fit-content',
      }}>
        {/* Clear All Button */}
        <SAPButton
          variant="ghost"
          size="sm"
          onClick={onClearAll}
          style={{
            fontSize: 'var(--sap-font-caption)',
            color: 'var(--auth-gray-600)',
          }}
        >
          Clear All
        </SAPButton>

        {/* Advanced Search Toggle */}
        {showAdvancedToggle && onToggleAdvanced && (
          <SAPButton
            variant={isAdvancedOpen ? 'primary' : 'secondary'}
            size="sm"
            onClick={onToggleAdvanced}
            style={{
              fontSize: 'var(--sap-font-caption)',
            }}
          >
            <Filter size={12} style={{ marginRight: 'var(--sap-space-xs)' }} />
            Advanced
          </SAPButton>
        )}
      </div>
    </div>
  );
}

// Helper function to create filter chips from search criteria
export function createFilterChips(criteria: any, filterOptions: any = {}): FilterChip[] {
  const chips: FilterChip[] = [];

  if (criteria.searchTerm) {
    chips.push({
      id: 'search',
      label: 'Search',
      value: criteria.searchTerm,
      type: 'text',
    });
  }

  if (criteria.status) {
    const statusLabel = Array.isArray(criteria.status) 
      ? criteria.status.map(s => filterOptions.statuses?.[s] || s).join(', ')
      : filterOptions.statuses?.[criteria.status] || criteria.status;
    
    chips.push({
      id: 'status',
      label: 'Status',
      value: statusLabel,
      type: 'select',
    });
  }

  if (criteria.servicesOffered?.length) {
    const serviceLabels = criteria.servicesOffered.map(
      (s: string) => filterOptions.services?.[s] || s
    );
    
    chips.push({
      id: 'services',
      label: 'Services',
      value: serviceLabels,
      type: 'select',
    });
  }

  if (criteria.location) {
    chips.push({
      id: 'location',
      label: 'Location',
      value: criteria.location,
      type: 'text',
    });
  }

  if (criteria.minRating !== undefined || criteria.maxRating !== undefined) {
    chips.push({
      id: 'rating',
      label: 'Rating',
      value: [criteria.minRating, criteria.maxRating],
      type: 'range',
    });
  }

  if (criteria.minJobs !== undefined || criteria.maxJobs !== undefined) {
    chips.push({
      id: 'jobs',
      label: 'Jobs',
      value: [criteria.minJobs, criteria.maxJobs],
      type: 'range',
    });
  }

  if (criteria.minSpent !== undefined || criteria.maxSpent !== undefined) {
    chips.push({
      id: 'spent',
      label: 'Spending',
      value: [criteria.minSpent, criteria.maxSpent],
      type: 'range',
    });
  }

  if (criteria.createdAfter || criteria.createdBefore) {
    chips.push({
      id: 'dateRange',
      label: 'Created',
      value: [criteria.createdAfter, criteria.createdBefore],
      type: 'date',
    });
  }

  if (criteria.hasActiveWorkOrders === true) {
    chips.push({
      id: 'activeOrders',
      label: 'Active Orders',
      value: true,
      type: 'boolean',
    });
  }

  if (criteria.hasExpiringDocuments === true) {
    chips.push({
      id: 'expiringDocs',
      label: 'Expiring Docs',
      value: true,
      type: 'boolean',
    });
  }

  if (criteria.needsPerformanceReview === true) {
    chips.push({
      id: 'needsReview',
      label: 'Needs Review',
      value: true,
      type: 'boolean',
    });
  }

  return chips;
}