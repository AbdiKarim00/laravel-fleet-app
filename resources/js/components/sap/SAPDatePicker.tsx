import React from 'react';
import { Calendar } from 'lucide-react';

interface SAPDatePickerProps {
  value?: string;
  onChange: (value: string) => void;
  placeholder?: string;
  min?: string;
  max?: string;
  disabled?: boolean;
  error?: string;
  label?: string;
  required?: boolean;
  className?: string;
}

export default function SAPDatePicker({
  value = '',
  onChange,
  placeholder = 'Select date',
  min,
  max,
  disabled = false,
  error,
  label,
  required = false,
  className = ''
}: SAPDatePickerProps) {
  const handleChange = (e: React.ChangeEvent<HTMLInputElement>) => {
    onChange(e.target.value);
  };

  return (
    <div className={`sap-date-picker ${className}`}>
      {label && (
        <label style={{
          display: 'block',
          marginBottom: 'var(--sap-space-xs)',
          fontSize: 'var(--sap-font-body)',
          fontWeight: 'var(--auth-font-medium)',
          color: 'var(--auth-gray-900)'
        }}>
          {label}
          {required && <span style={{ color: 'var(--sap-error)', marginLeft: '2px' }}>*</span>}
        </label>
      )}
      
      <div style={{ position: 'relative' }}>
        <input
          type="date"
          value={value}
          onChange={handleChange}
          placeholder={placeholder}
          min={min}
          max={max}
          disabled={disabled}
          style={{
            width: '100%',
            padding: 'var(--sap-space-sm) var(--sap-space-md)',
            paddingRight: '40px',
            border: `1px solid ${error ? 'var(--sap-error)' : 'var(--sap-border-color)'}`,
            borderRadius: 'var(--sap-border-radius)',
            fontSize: 'var(--sap-font-body)',
            backgroundColor: disabled ? 'var(--auth-gray-100)' : 'white',
            color: disabled ? 'var(--auth-gray-500)' : 'var(--auth-gray-900)',
            cursor: disabled ? 'not-allowed' : 'pointer',
            transition: 'border-color 0.2s ease, box-shadow 0.2s ease',
            outline: 'none'
          }}
          onFocus={(e) => {
            if (!disabled) {
              e.target.style.borderColor = 'var(--sap-primary)';
              e.target.style.boxShadow = '0 0 0 2px rgba(0, 123, 255, 0.25)';
            }
          }}
          onBlur={(e) => {
            e.target.style.borderColor = error ? 'var(--sap-error)' : 'var(--sap-border-color)';
            e.target.style.boxShadow = 'none';
          }}
        />
        
        <Calendar
          size={16}
          style={{
            position: 'absolute',
            right: 'var(--sap-space-sm)',
            top: '50%',
            transform: 'translateY(-50%)',
            color: disabled ? 'var(--auth-gray-400)' : 'var(--auth-gray-500)',
            pointerEvents: 'none'
          }}
        />
      </div>

      {error && (
        <div style={{
          marginTop: 'var(--sap-space-xs)',
          fontSize: 'var(--sap-font-caption)',
          color: 'var(--sap-error)'
        }}>
          {error}
        </div>
      )}
    </div>
  );
}