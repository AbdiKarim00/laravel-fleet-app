import React, { useState } from 'react';
import SAPInput from '@/components/sap/SAPInput';
import SAPSelect from '@/components/sap/SAPSelect';
import SAPDatePicker from '@/components/sap/SAPDatePicker';
import SAPButton from '@/components/sap/SAPButton';
import { Filter, X } from 'lucide-react';

interface FilterOption {
  key: string;
  label: string;
  type: 'text' | 'select' | 'date' | 'number' | 'boolean';
  placeholder?: string;
  options?: { value: string; label: string }[];
}

interface FilterSearchBarProps {
  options: FilterOption[];
  filters: Record<string, string>;
  onFilterChange: (filters: Record<string, string>) => void;
  onSearch: (filters: Record<string, string>) => void;
  className?: string;
}

export function FilterSearchBar({
  options,
  filters,
  onFilterChange,
  onSearch,
  className = '',
}: FilterSearchBarProps) {
  const [localFilters, setLocalFilters] = useState<Record<string, string>>(filters);
  const [isExpanded, setIsExpanded] = useState(false);

  const handleInputChange = (key: string, value: string) => {
    const newFilters = { ...localFilters, [key]: value };
    setLocalFilters(newFilters);
  };

  const handleSearch = () => {
    onSearch(localFilters);
  };

  const handleClearFilters = () => {
    const newFilters = { ...localFilters };
    options.forEach(option => {
      newFilters[option.key] = '';
    });
    setLocalFilters(newFilters);
    onFilterChange(newFilters);
  };

  const hasActiveFilters = Object.values(localFilters).some(value => value !== '');

  const searchOptions = options.filter(option => option.key === 'search');
  const filterOptions = options.filter(option => option.key !== 'search');

  return (
    <div className={`filter-search-bar ${className}`}>
      {/* Search input */}
      {searchOptions.length > 0 && (
        <div className="mb-4">
          <SAPInput
            type="text"
            placeholder={searchOptions[0].placeholder || 'Search...'}
            value={localFilters[searchOptions[0].key] || ''}
            onChange={(e) => handleInputChange(searchOptions[0].key, e.target.value)}
            onKeyDown={(e) => e.key === 'Enter' && handleSearch()}
          />
        </div>
      )}

      {/* Filter toggle button */}
      <div className="flex items-center gap-2 mb-4">
        <SAPButton
          variant="secondary"
          onClick={() => setIsExpanded(!isExpanded)}
          icon={<Filter size={16} />}
        >
          Filters
        </SAPButton>
        
        {hasActiveFilters && (
          <SAPButton
            variant="secondary"
            onClick={handleClearFilters}
            icon={<X size={16} />}
          >
            Clear Filters
          </SAPButton>
        )}
        
        <SAPButton onClick={handleSearch}>
          Search
        </SAPButton>
      </div>

      {/* Expanded filters */}
      {isExpanded && filterOptions.length > 0 && (
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 mb-4 p-4 border rounded-lg">
          {filterOptions.map(option => (
            <div key={option.key} className="filter-item">
              <label className="block text-sm font-medium mb-1">
                {option.label}
              </label>
              
              {option.type === 'text' || option.type === 'number' ? (
                <SAPInput
                  type={option.type}
                  placeholder={option.placeholder}
                  value={localFilters[option.key] || ''}
                  onChange={(e) => handleInputChange(option.key, e.target.value)}
                />
              ) : option.type === 'select' && option.options ? (
                <SAPSelect
                  value={localFilters[option.key] || ''}
                  onChange={(value) => handleInputChange(option.key, value)}
                >
                  <option value="">{option.placeholder || 'Select...'}</option>
                  {option.options.map(opt => (
                    <option key={opt.value} value={opt.value}>
                      {opt.label}
                    </option>
                  ))}
                </SAPSelect>
              ) : option.type === 'date' ? (
                <SAPDatePicker
                  value={localFilters[option.key] || ''}
                  onChange={(value) => handleInputChange(option.key, value)}
                />
              ) : option.type === 'boolean' ? (
                <SAPSelect
                  value={localFilters[option.key] || ''}
                  onChange={(value) => handleInputChange(option.key, value)}
                >
                  <option value="">All</option>
                  <option value="true">Yes</option>
                  <option value="false">No</option>
                </SAPSelect>
              ) : null}
            </div>
          ))}
        </div>
      )}
    </div>
  );
}