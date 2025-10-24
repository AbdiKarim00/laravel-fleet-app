import React from 'react';
import { InputProps } from './types';

interface SAPInputProps extends React.InputHTMLAttributes<HTMLInputElement>, InputProps {
  helpText?: string; // Backward compatibility
}

export default function SAPInput({
  type = 'text',
  value,
  onChange,
  placeholder,
  disabled = false,
  required = false,
  className = '',
  style,
  id,
  name,
  icon,
  helperText,
  helpText, // Backward compatibility
  error,
  label,
  ...props
}: SAPInputProps) {
  const inputClass = `sap-input ${className} ${icon ? 'pl-9' : ''}`.trim();

  return (
    <div className="relative w-full">
      {label && (
        <label htmlFor={id} style={{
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
      {icon && (
        <div className="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">
          {icon}
        </div>
      )}
      <input
        type={type}
        value={value || ''}
        onChange={onChange}
        placeholder={placeholder}
        disabled={disabled}
        required={required}
        id={id}
        name={name}
        className={inputClass}
        style={{
          width: '100%',
          padding: '0.5rem 0.75rem',
          paddingLeft: icon ? '2.25rem' : '0.75rem',
          border: '1px solid var(--sap-border-color)',
          borderRadius: 'var(--sap-border-radius)',
          fontSize: '0.875rem',
          lineHeight: '1.25rem',
          backgroundColor: disabled ? 'var(--sap-background-disabled)' : 'var(--sap-background-color)',
          color: disabled ? 'var(--sap-text-disabled)' : 'var(--auth-gray-900)',
          transition: 'border-color 0.2s ease, box-shadow 0.2s ease',
          ...style
        }}
        onFocus={(e: React.FocusEvent<HTMLInputElement>) => {
          const target = e.target as HTMLInputElement;
          target.style.borderColor = 'var(--brand-primary)';
          target.style.boxShadow = '0 0 0 2px rgba(0, 102, 204, 0.1)';
        }}
        onBlur={(e: React.FocusEvent<HTMLInputElement>) => {
          const target = e.target as HTMLInputElement;
          // Don't reset border if field is invalid (browser validation)
          if (!(target as HTMLInputElement).validity.valid) {
            return;
          }
          target.style.borderColor = 'var(--sap-border-color)';
          target.style.boxShadow = 'none';
        }}
        onInput={(e: React.FormEvent<HTMLInputElement>) => {
          const target = e.target as HTMLInputElement;
          // Clear browser validation message when user starts typing
          if (!(target as HTMLInputElement).validity.valid) {
            target.setCustomValidity('');
          }
        }}
      />
      {error && (
        <div style={{
          fontSize: '0.75rem',
          color: 'var(--auth-error)',
          marginTop: '0.25rem'
        }}>
          {error}
        </div>
      )}
      {(helperText || helpText) && !error && (
        <div style={{
          fontSize: '0.75rem',
          color: 'var(--auth-gray-600)',
          marginTop: '0.25rem'
        }}>
          {helperText || helpText}
        </div>
      )}
    </div>
  );
}