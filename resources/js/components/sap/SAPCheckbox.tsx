import React from 'react';
import { Check } from 'lucide-react';

interface SAPCheckboxProps {
  checked?: boolean;
  onChange?: (checked: boolean) => void;
  disabled?: boolean;
  label?: string;
  className?: string;
  style?: React.CSSProperties;
  id?: string;
  name?: string;
}

export default function SAPCheckbox({
  checked = false,
  onChange,
  disabled = false,
  label,
  className = '',
  style,
  id,
  name,
  ...props
}: SAPCheckboxProps) {
  const handleChange = () => {
    if (!disabled) {
      onChange?.(!checked);
    }
  };

  return (
    <div
      className={`sap-checkbox-container ${className}`}
      style={{
        display: 'flex',
        alignItems: 'center',
        gap: 'var(--sap-space-sm)',
        ...style
      }}
      {...props}
    >
      <button
        type="button"
        role="checkbox"
        aria-checked={checked}
        onClick={handleChange}
        disabled={disabled}
        id={id}
        name={name}
        style={{
          position: 'relative',
          width: '20px',
          height: '20px',
          backgroundColor: checked 
            ? (disabled ? 'var(--sap-background-disabled)' : 'var(--brand-primary)') 
            : (disabled ? 'var(--sap-background-disabled)' : 'white'),
          border: checked 
            ? 'none'
            : `2px solid ${disabled ? 'var(--auth-gray-300)' : 'var(--auth-gray-400)'}`,
          borderRadius: 'var(--sap-border-radius-sm)',
          cursor: disabled ? 'not-allowed' : 'pointer',
          transition: 'all 0.2s ease',
          outline: 'none',
          display: 'flex',
          alignItems: 'center',
          justifyContent: 'center'
        }}
        onFocus={(e) => {
          if (!disabled) {
            e.target.style.boxShadow = '0 0 0 2px rgba(0, 102, 204, 0.2)';
          }
        }}
        onBlur={(e) => {
          e.target.style.boxShadow = 'none';
        }}
      >
        {checked && (
          <Check 
            size={14} 
            style={{ 
              color: disabled ? 'var(--auth-gray-400)' : 'white',
              strokeWidth: 3
            }} 
          />
        )}
      </button>
      
      {label && (
        <label
          htmlFor={id}
          style={{
            fontSize: 'var(--sap-font-body)',
            color: disabled ? 'var(--sap-text-disabled)' : 'var(--auth-gray-900)',
            cursor: disabled ? 'not-allowed' : 'pointer',
            userSelect: 'none'
          }}
          onClick={handleChange}
        >
          {label}
        </label>
      )}
    </div>
  );
}