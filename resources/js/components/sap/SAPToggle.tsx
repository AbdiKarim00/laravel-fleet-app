import React from 'react';

interface SAPToggleProps {
  checked?: boolean;
  onChange?: (checked: boolean) => void;
  disabled?: boolean;
  label?: string;
  className?: string;
  style?: React.CSSProperties;
  id?: string;
}

export default function SAPToggle({
  checked = false,
  onChange,
  disabled = false,
  label,
  className = '',
  style,
  id,
  ...props
}: SAPToggleProps) {
  const handleToggle = () => {
    if (!disabled) {
      onChange?.(!checked);
    }
  };

  return (
    <div
      className={`sap-toggle-container ${className}`}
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
        role="switch"
        aria-checked={checked}
        onClick={handleToggle}
        disabled={disabled}
        id={id}
        style={{
          position: 'relative',
          width: '44px',
          height: '24px',
          backgroundColor: checked 
            ? (disabled ? 'var(--sap-background-disabled)' : 'var(--brand-primary)') 
            : (disabled ? 'var(--sap-background-disabled)' : 'var(--auth-gray-300)'),
          borderRadius: '12px',
          border: 'none',
          cursor: disabled ? 'not-allowed' : 'pointer',
          transition: 'background-color 0.2s ease',
          outline: 'none'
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
        <div
          style={{
            position: 'absolute',
            top: '2px',
            left: checked ? '22px' : '2px',
            width: '20px',
            height: '20px',
            backgroundColor: disabled ? 'var(--auth-gray-400)' : 'white',
            borderRadius: '50%',
            transition: 'left 0.2s ease',
            boxShadow: '0 1px 3px rgba(0, 0, 0, 0.2)'
          }}
        />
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
          onClick={handleToggle}
        >
          {label}
        </label>
      )}
    </div>
  );
}