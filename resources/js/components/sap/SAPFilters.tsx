import React, { ReactNode } from 'react';
import { Search } from 'lucide-react';

interface SAPFilterField {
  key: string;
  label: string;
  type: 'text' | 'select' | 'date' | 'search';
  placeholder?: string;
  options?: Array<{ value: string; label: string }>;
  value: string;
  onChange: (value: string) => void;
  icon?: ReactNode;
  gridSpan?: number;
}

interface SAPFiltersProps {
  fields: SAPFilterField[];
  onSearch: () => void;
  onReset: () => void;
  searchLabel?: string;
  resetLabel?: string;
  className?: string;
}

export function SAPFilters({ 
  fields, 
  onSearch, 
  onReset, 
  searchLabel = 'Search',
  resetLabel = 'Reset',
  className = '' 
}: SAPFiltersProps) {
  return (
    <div className={`sap-filters ${className}`}>
      <div className="sap-filters-grid">
        {fields.map((field) => (
          <div 
            key={field.key} 
            className="sap-filter-group"
            style={{ gridColumn: field.gridSpan ? `span ${field.gridSpan}` : undefined }}
          >
            <label className="sap-filter-label">{field.label}</label>
            {field.type === 'search' && (
              <div style={{ position: 'relative' }}>
                <Search size={16} style={{ 
                  position: 'absolute', 
                  left: '12px', 
                  top: '50%', 
                  transform: 'translateY(-50%)', 
                  color: 'var(--auth-gray-400)' 
                }} />
                <input
                  type="text"
                  placeholder={field.placeholder}
                  value={field.value}
                  onChange={(e) => field.onChange(e.target.value)}
                  className="sap-filter-input"
                  style={{ paddingLeft: '40px' }}
                  onKeyDown={(e) => e.key === 'Enter' && onSearch()}
                />
              </div>
            )}
            {field.type === 'text' && (
              <input
                type="text"
                placeholder={field.placeholder}
                value={field.value}
                onChange={(e) => field.onChange(e.target.value)}
                className="sap-filter-input"
              />
            )}
            {field.type === 'date' && (
              <input
                type="date"
                value={field.value}
                onChange={(e) => field.onChange(e.target.value)}
                className="sap-filter-input"
              />
            )}
            {field.type === 'select' && (
              <select 
                value={field.value} 
                onChange={(e) => field.onChange(e.target.value)}
                className="sap-filter-input"
              >
                {field.options?.map((option) => (
                  <option key={option.value} value={option.value}>
                    {option.label}
                  </option>
                ))}
              </select>
            )}
          </div>
        ))}
        
        <div className="sap-filter-group" style={{ gridColumn: 'span 2' }}>
          <div style={{ display: 'flex', gap: 'var(--sap-space-sm)', justifyContent: 'flex-end' }}>
            <button onClick={onSearch} className="sap-btn sap-btn-primary">
              <Search size={16} />
              {searchLabel}
            </button>
            <button onClick={onReset} className="sap-btn sap-btn-ghost">
              {resetLabel}
            </button>
          </div>
        </div>
      </div>
    </div>
  );
}

export default SAPFilters;