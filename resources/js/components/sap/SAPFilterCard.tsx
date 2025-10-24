import React from 'react';
import { SAPCard, SAPButton } from '@/components/sap';
import { Search, Filter } from 'lucide-react';

interface FilterField {
  name: string;
  label: string;
  type: 'search' | 'select';
  placeholder?: string;
  value: string;
  onChange: (value: string) => void;
  onKeyDown?: (e: React.KeyboardEvent) => void;
  options?: Array<{ value: string; label: string }>;
  icon?: React.ReactNode;
}

interface SAPFilterCardProps {
  title?: string;
  subtitle?: string;
  fields: FilterField[];
  onSearch: () => void;
  onReset: () => void;
  searchLabel?: string;
  resetLabel?: string;
}

const inputStyle = {
  width: '100%',
  padding: 'var(--sap-space-sm)',
  border: '1px solid var(--sap-border-color)',
  borderRadius: 'var(--sap-border-radius)',
  fontSize: 'var(--sap-font-body)',
  backgroundColor: 'var(--sap-background-color)',
  color: 'var(--auth-gray-900)',
  outline: 'none',
  transition: 'border-color 0.2s ease',
};

const labelStyle = {
  display: 'block',
  marginBottom: 'var(--sap-space-xs)',
  fontSize: 'var(--sap-font-caption)',
  fontWeight: '500',
  color: 'var(--auth-gray-800)'
};

export default function SAPFilterCard({
  title = "Filters",
  subtitle = "Filter and search results",
  fields,
  onSearch,
  onReset,
  searchLabel = "Search",
  resetLabel = "Reset"
}: SAPFilterCardProps) {
  return (
    <SAPCard title={title} subtitle={subtitle}>
      <div style={{ 
        display: 'grid', 
        gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))', 
        gap: 'var(--sap-space-md)',
        marginBottom: 'var(--sap-space-md)'
      }}>
        {fields.map((field) => (
          <div key={field.name}>
            <label style={labelStyle}>
              {field.label}
            </label>
            
            {field.type === 'search' ? (
              <div style={{ position: 'relative' }}>
                {field.icon || (
                  <Search 
                    size={16} 
                    style={{ 
                      position: 'absolute', 
                      left: 'var(--sap-space-sm)', 
                      top: '50%', 
                      transform: 'translateY(-50%)',
                      color: 'var(--auth-gray-600)',
                      pointerEvents: 'none'
                    }} 
                  />
                )}
                <input
                  type="text"
                  placeholder={field.placeholder || `Search ${field.label.toLowerCase()}...`}
                  value={field.value}
                  onChange={(e) => field.onChange(e.target.value)}
                  onKeyDown={field.onKeyDown}
                  style={{
                    ...inputStyle,
                    paddingLeft: field.icon || field.icon === null ? 'var(--sap-space-sm)' : '40px'
                  }}
                  onFocus={(e) => {
                    e.target.style.borderColor = 'var(--sap-primary-color)';
                  }}
                  onBlur={(e) => {
                    e.target.style.borderColor = 'var(--sap-border-color)';
                  }}
                />
              </div>
            ) : (
              <select
                value={field.value}
                onChange={(e) => field.onChange(e.target.value)}
                style={inputStyle}
                onFocus={(e) => {
                  e.target.style.borderColor = 'var(--sap-primary-color)';
                }}
                onBlur={(e) => {
                  e.target.style.borderColor = 'var(--sap-border-color)';
                }}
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
      </div>
      
      <div style={{ display: 'flex', gap: 'var(--sap-space-sm)' }}>
        <SAPButton
          variant="primary"
          onClick={onSearch}
          icon={<Search size={16} />}
        >
          {searchLabel}
        </SAPButton>
        <SAPButton
          variant="secondary"
          onClick={onReset}
          icon={<Filter size={16} />}
        >
          {resetLabel}
        </SAPButton>
      </div>
    </SAPCard>
  );
}