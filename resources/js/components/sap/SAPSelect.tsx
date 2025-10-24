import React, { useState, useRef, useEffect } from 'react';
import { ChevronDown } from 'lucide-react';

interface SAPSelectOption {
  value: string;
  label: string;
}

interface SAPSelectProps {
  label?: string;
  value?: string;
  onChange?: (value: string) => void;
  placeholder?: string;
  options?: SAPSelectOption[];
  disabled?: boolean;
  required?: boolean;
  className?: string;
  style?: React.CSSProperties;
  children?: React.ReactNode;
  error?: string;
  helperText?: string;
  dropDirection?: 'down' | 'up';
}

export default function SAPSelect({
  label,
  value,
  onChange,
  placeholder = 'Select an option',
  options = [],
  disabled = false,
  required = false,
  className = '',
  style,
  children,
  error,
  helperText,
  dropDirection = 'down',
  ...props
}: SAPSelectProps) {
  const selectId = `sap-select-${Math.random().toString(36).substr(2, 9)}`;
  const [isOpen, setIsOpen] = useState(false);
  const selectRef = useRef<HTMLDivElement>(null);

  const selectedOption = options?.find(option => option.value === value);

  useEffect(() => {
    const handleClickOutside = (event: MouseEvent) => {
      if (selectRef.current && !selectRef.current.contains(event.target as Node)) {
        setIsOpen(false);
      }
    };

    document.addEventListener('mousedown', handleClickOutside);
    return () => document.removeEventListener('mousedown', handleClickOutside);
  }, []);

  const handleSelect = (optionValue: string) => {
    onChange?.(optionValue);
    setIsOpen(false);
  };

  return (
    <div
      ref={selectRef}
      className={`sap-select ${className}`}
      style={{
        position: 'relative',
        width: '100%',
        ...style
      }}
      {...props}
    >
      {label && (
        <label htmlFor={selectId} style={{
          fontSize: '0.875rem',
          fontWeight: '600',
          color: 'var(--auth-gray-700)',
          marginBottom: '0.25rem',
          display: 'block'
        }}>
          {label}
          {required && <span style={{ color: 'var(--sap-color-danger)' }}> *</span>}
        </label>
      )}
      <button
        type="button"
        onClick={() => !disabled && setIsOpen(!isOpen)}
        disabled={disabled}
        style={{
          width: '100%',
          padding: 'var(--sap-space-sm)',
          border: '1px solid var(--sap-border-color)',
          borderRadius: 'var(--sap-border-radius)',
          fontSize: 'var(--sap-font-body)',
          backgroundColor: disabled ? 'var(--sap-background-disabled)' : 'var(--sap-background-color)',
          color: disabled ? 'var(--sap-text-disabled)' : 'var(--auth-gray-900)',
          cursor: disabled ? 'not-allowed' : 'pointer',
          display: 'flex',
          alignItems: 'center',
          justifyContent: 'space-between',
          textAlign: 'left',
          transition: 'border-color 0.2s ease, box-shadow 0.2s ease',
          borderColor: isOpen ? 'var(--brand-primary)' : 'var(--sap-border-color)',
          boxShadow: isOpen ? '0 0 0 2px rgba(0, 102, 204, 0.1)' : 'none'
        }}
      >
        <span style={{
          color: selectedOption ? 'var(--auth-gray-900)' : 'var(--auth-gray-500)'
        }}>
          {selectedOption ? selectedOption.label : placeholder}
        </span>
        <ChevronDown 
          size={16} 
          style={{
            transform: isOpen 
              ? (dropDirection === 'up' ? 'rotate(0deg)' : 'rotate(180deg)')
              : (dropDirection === 'up' ? 'rotate(180deg)' : 'rotate(0deg)'),
            transition: 'transform 0.2s ease'
          }}
        />
      </button>

      {error && (
        <div style={{
          color: 'var(--auth-error)',
          fontSize: 'var(--sap-font-caption)',
          marginTop: '0.25rem'
        }}>
          {error}
        </div>
      )}

      {helperText && !error && (
        <div style={{
          color: 'var(--auth-gray-600)',
          fontSize: 'var(--sap-font-caption)',
          marginTop: '0.25rem'
        }}>
          {helperText}
        </div>
      )}

      {isOpen && (
        <div
          style={{
            position: 'absolute',
            ...(dropDirection === 'up' 
              ? { bottom: '100%', marginBottom: '2px' }
              : { top: '100%', marginTop: '2px' }
            ),
            left: 0,
            right: 0,
            zIndex: 1000,
            backgroundColor: 'var(--sap-background-color)',
            border: '1px solid var(--sap-border-color)',
            borderRadius: 'var(--sap-border-radius)',
            boxShadow: '0 4px 12px rgba(0, 0, 0, 0.1)',
            maxHeight: '200px',
            overflowY: 'auto'
          }}
        >
          {options?.map((option) => (
            <button
              key={option.value}
              type="button"
              onClick={() => handleSelect(option.value)}
              style={{
                width: '100%',
                padding: 'var(--sap-space-sm)',
                border: 'none',
                backgroundColor: option.value === value ? 'var(--sap-background-selected)' : 'var(--sap-background-color)',
                color: 'var(--auth-gray-900)',
                cursor: 'pointer',
                textAlign: 'left',
                fontSize: 'var(--sap-font-body)',
                transition: 'background-color 0.2s ease'
              }}
              onMouseEnter={(e) => {
                if (option.value !== value) {
                  e.currentTarget.style.backgroundColor = 'var(--sap-background-hover)';
                }
              }}
              onMouseLeave={(e) => {
                if (option.value !== value) {
                  e.currentTarget.style.backgroundColor = 'var(--sap-background-color)';
                }
              }}
            >
              {option.label}
            </button>
          ))}
          {children && React.Children.map(children, child => {
            if (React.isValidElement(child) && child.type === 'option') {
              // Add type assertion to access props safely
              const childProps = child.props as { value: string; children: React.ReactNode };
              const optionValue = childProps.value;
              const optionLabel = childProps.children;
              return (
                <button
                  key={optionValue}
                  type="button"
                  onClick={() => handleSelect(optionValue)}
                  style={{
                    width: '100%',
                    padding: 'var(--sap-space-sm)',
                    border: 'none',
                    backgroundColor: optionValue === value ? 'var(--sap-background-selected)' : 'var(--sap-background-color)',
                    color: 'var(--auth-gray-900)',
                    cursor: 'pointer',
                    textAlign: 'left',
                    fontSize: 'var(--sap-font-body)',
                    transition: 'background-color 0.2s ease'
                  }}
                  onMouseEnter={(e) => {
                    if (optionValue !== value) {
                      e.currentTarget.style.backgroundColor = 'var(--sap-background-hover)';
                    }
                  }}
                  onMouseLeave={(e) => {
                    if (optionValue !== value) {
                      e.currentTarget.style.backgroundColor = 'var(--sap-background-color)';
                    }
                  }}
                >
                  {optionLabel}
                </button>
              );
            }
            return null;
          })}
        </div>
      )}
    </div>
  );
}