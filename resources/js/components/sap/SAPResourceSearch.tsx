import React, { useState, useEffect, useRef } from 'react';
import { Search, X, Car, Users, MapPin, Calendar, Fuel, Wrench } from 'lucide-react';

interface SearchOption {
  id: number;
  label: string;
  subtitle?: string;
  status?: string;
  location?: string;
  metadata?: Record<string, any>;
  disabled?: boolean;
}

interface SAPResourceSearchProps {
  label: string;
  placeholder: string;
  value?: string;
  onChange: (value: string, option?: SearchOption) => void;
  onSearch: (query: string, filters: Record<string, any>) => Promise<SearchOption[]>;
  error?: string;
  required?: boolean;
  icon?: React.ReactNode;
  filters?: Array<{
    key: string;
    label: string;
    type: 'select' | 'text';
    options?: Array<{ value: string; label: string }>;
    placeholder?: string;
  }>;
  selectedOption?: SearchOption;
}

export function SAPResourceSearch({
  label,
  placeholder,
  value = '',
  onChange,
  onSearch,
  error,
  required,
  icon,
  filters = [],
  selectedOption
}: SAPResourceSearchProps) {
  const [isOpen, setIsOpen] = useState(false);
  const [searchQuery, setSearchQuery] = useState('');
  const [searchResults, setSearchResults] = useState<SearchOption[]>([]);
  const [isLoading, setIsLoading] = useState(false);
  const [filterValues, setFilterValues] = useState<Record<string, any>>({});
  const [showFilters, setShowFilters] = useState(false);
  
  const searchRef = useRef<HTMLDivElement>(null);
  const inputRef = useRef<HTMLInputElement>(null);

  // Close dropdown when clicking outside
  useEffect(() => {
    function handleClickOutside(event: MouseEvent) {
      if (searchRef.current && !searchRef.current.contains(event.target as Node)) {
        setIsOpen(false);
        setShowFilters(false);
      }
    }
    document.addEventListener('mousedown', handleClickOutside);
    return () => document.removeEventListener('mousedown', handleClickOutside);
  }, []);

  // Debounced search
  useEffect(() => {
    const timeoutId = setTimeout(() => {
      if (searchQuery.length >= 2 || Object.keys(filterValues).some(key => filterValues[key])) {
        performSearch();
      } else {
        setSearchResults([]);
      }
    }, 300);

    return () => clearTimeout(timeoutId);
  }, [searchQuery, filterValues]);

  const performSearch = async () => {
    setIsLoading(true);
    try {
      const results = await onSearch(searchQuery, filterValues);
      setSearchResults(results);
    } catch (error) {
      console.error('Search error:', error);
      setSearchResults([]);
    } finally {
      setIsLoading(false);
    }
  };

  const handleInputChange = (e: React.ChangeEvent<HTMLInputElement>) => {
    const query = e.target.value;
    setSearchQuery(query);
    setIsOpen(true);
    
    if (!query && !selectedOption) {
      onChange('');
    }
  };

  const handleOptionSelect = (option: SearchOption) => {
    setSearchQuery(option.label);
    onChange(option.id.toString(), option);
    setIsOpen(false);
    setShowFilters(false);
  };

  const handleClear = () => {
    setSearchQuery('');
    onChange('');
    setSearchResults([]);
    inputRef.current?.focus();
  };

  const handleFilterChange = (key: string, value: string) => {
    const newFilters = { ...filterValues, [key]: value };
    if (!value) {
      delete newFilters[key];
    }
    setFilterValues(newFilters);
  };

  const getStatusColor = (status?: string) => {
    switch (status?.toLowerCase()) {
      case 'available': return 'text-green-600';
      case 'maintenance': return 'text-yellow-600';
      case 'assigned': return 'text-blue-600';
      case 'unavailable': return 'text-red-600';
      default: return 'text-gray-600';
    }
  };

  return (
    <div className="sap-form-field" ref={searchRef}>
      <label className="sap-form-label">
        {label}
        {required && <span className="sap-form-required">*</span>}
      </label>

      <div className="relative">
        {/* Search Input */}
        <div className="sap-form-input-container">
          {icon && (
            <div className="sap-form-input-icon left">
              {icon}
            </div>
          )}
          
          <input
            ref={inputRef}
            type="text"
            className={`sap-form-input ${icon ? 'has-left-icon' : ''} has-right-icon`}
            placeholder={placeholder}
            value={selectedOption ? selectedOption.label : searchQuery}
            onChange={handleInputChange}
            onFocus={() => setIsOpen(true)}
            autoComplete="off"
          />
          
          <div className="sap-form-input-icon right flex gap-1">
            {filters.length > 0 && (
              <button
                type="button"
                onClick={() => setShowFilters(!showFilters)}
                className={`p-1 rounded hover:bg-gray-100 ${showFilters ? 'bg-blue-50 text-blue-600' : ''}`}
                title="Filters"
              >
                <Search size={14} />
              </button>
            )}
            
            {(searchQuery || selectedOption) && (
              <button
                type="button"
                onClick={handleClear}
                className="p-1 rounded hover:bg-gray-100"
                title="Clear"
              >
                <X size={14} />
              </button>
            )}
          </div>
        </div>

        {/* Filters */}
        {showFilters && filters.length > 0 && (
          <div className="absolute top-full left-0 right-0 z-20 bg-white border border-gray-200 rounded-md shadow-lg p-4 mt-1">
            <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
              {filters.map((filter) => (
                <div key={filter.key}>
                  <label className="block text-sm font-medium text-gray-700 mb-1">
                    {filter.label}
                  </label>
                  {filter.type === 'select' ? (
                    <select
                      className="w-full px-3 py-2 border border-gray-300 rounded-md text-sm"
                      value={filterValues[filter.key] || ''}
                      onChange={(e) => handleFilterChange(filter.key, e.target.value)}
                    >
                      <option value="">All</option>
                      {filter.options?.map((option) => (
                        <option key={option.value} value={option.value}>
                          {option.label}
                        </option>
                      ))}
                    </select>
                  ) : (
                    <input
                      type="text"
                      className="w-full px-3 py-2 border border-gray-300 rounded-md text-sm"
                      placeholder={filter.placeholder}
                      value={filterValues[filter.key] || ''}
                      onChange={(e) => handleFilterChange(filter.key, e.target.value)}
                    />
                  )}
                </div>
              ))}
            </div>
          </div>
        )}

        {/* Search Results */}
        {isOpen && (searchQuery.length >= 2 || Object.keys(filterValues).length > 0) && (
          <div className="absolute top-full left-0 right-0 z-10 bg-white border border-gray-200 rounded-md shadow-lg mt-1 max-h-80 overflow-y-auto">
            {isLoading ? (
              <div className="p-4 text-center text-gray-500">
                <div className="animate-spin rounded-full h-6 w-6 border-b-2 border-blue-600 mx-auto mb-2"></div>
                Searching...
              </div>
            ) : searchResults.length > 0 ? (
              <div className="py-2">
                {searchResults.map((option) => (
                  <button
                    key={option.id}
                    type="button"
                    className={`w-full px-4 py-3 text-left hover:bg-gray-50 border-b border-gray-100 last:border-b-0 ${
                      option.disabled ? 'opacity-50 cursor-not-allowed' : 'cursor-pointer'
                    }`}
                    onClick={() => !option.disabled && handleOptionSelect(option)}
                    disabled={option.disabled}
                  >
                    <div className="flex items-start justify-between">
                      <div className="flex-1">
                        <div className="font-medium text-gray-900">{option.label}</div>
                        {option.subtitle && (
                          <div className="text-sm text-gray-600 mt-1">{option.subtitle}</div>
                        )}
                        <div className="flex items-center gap-4 mt-2 text-xs text-gray-500">
                          {option.location && (
                            <div className="flex items-center gap-1">
                              <MapPin size={12} />
                              {option.location}
                            </div>
                          )}
                          {option.metadata?.lastUsed && (
                            <div className="flex items-center gap-1">
                              <Calendar size={12} />
                              Last used: {option.metadata.lastUsed}
                            </div>
                          )}
                          {option.metadata?.fuelType && (
                            <div className="flex items-center gap-1">
                              <Fuel size={12} />
                              {option.metadata.fuelType}
                            </div>
                          )}
                          {option.metadata?.nextMaintenance && (
                            <div className="flex items-center gap-1">
                              <Wrench size={12} />
                              Service: {option.metadata.nextMaintenance}
                            </div>
                          )}
                        </div>
                      </div>
                      <div className="ml-4 text-right">
                        {option.status && (
                          <div className={`text-sm font-medium ${getStatusColor(option.status)}`}>
                            {option.status}
                          </div>
                        )}
                        {option.metadata?.dailyRate && (
                          <div className="text-sm text-gray-600 mt-1">
                            KES {option.metadata.dailyRate}/day
                          </div>
                        )}
                      </div>
                    </div>
                  </button>
                ))}
              </div>
            ) : (
              <div className="p-4 text-center text-gray-500">
                {searchQuery.length < 2 && Object.keys(filterValues).length === 0
                  ? 'Type at least 2 characters to search'
                  : 'No results found'
                }
              </div>
            )}
          </div>
        )}
      </div>

      {error && (
        <div className="sap-form-error">
          <span>{error}</span>
        </div>
      )}
    </div>
  );
}

export default SAPResourceSearch;