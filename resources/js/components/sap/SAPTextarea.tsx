import React from 'react';

interface SAPTextareaProps {
  value?: string;
  onChange?: (e: React.ChangeEvent<HTMLTextAreaElement>) => void;
  placeholder?: string;
  disabled?: boolean;
  required?: boolean;
  rows?: number;
  className?: string;
  style?: React.CSSProperties;
  id?: string;
  name?: string;
  label?: string;
  error?: string;
  helperText?: string;
}

export default function SAPTextarea({
  value,
  onChange,
  placeholder,
  disabled = false,
  required = false,
  rows = 3,
  className = '',
  style,
  id,
  name,
  label,
  error,
  helperText,
  ...props
}: SAPTextareaProps) {
  const textareaId = id || `textarea-${Math.random().toString(36).substr(2, 9)}`;
  
  return (
    <div className="sap-textarea-container" style={{ width: '100%' }}>
      {label && (
        <label 
          htmlFor={textareaId}
          style={{
            display: 'block',
            marginBottom: 'var(--sap-space-xs)',
            fontSize: 'var(--sap-font-caption)',
            fontWeight: 'var(--auth-font-medium)',
            color: 'var(--auth-gray-700)'
          }}
        >
          {label}
          {required && <span style={{ color: 'var(--sap-error)', marginLeft: '2px' }}>*</span>}
        </label>
      )}
      <textarea
        value={value}
        onChange={onChange}
        placeholder={placeholder}
        disabled={disabled}
        required={required}
        rows={rows}
        id={textareaId}
        name={name}
        className={`sap-textarea ${error ? 'sap-textarea-error' : ''} ${className}`}
        style={{
          width: '100%',
          padding: 'var(--sap-space-sm)',
          border: `1px solid ${error ? 'var(--sap-error)' : 'var(--sap-border-color)'}`,
          borderRadius: 'var(--sap-border-radius)',
          fontSize: 'var(--sap-font-body)',
          backgroundColor: disabled ? 'var(--sap-background-disabled)' : 'var(--sap-background-color)',
          color: disabled ? 'var(--sap-text-disabled)' : 'var(--auth-gray-900)',
          transition: 'border-color 0.2s ease, box-shadow 0.2s ease',
          resize: 'vertical',
          fontFamily: 'inherit',
          lineHeight: '1.5',
          ...style
        }}
        onFocus={(e) => {
          if (!error) {
            e.target.style.borderColor = 'var(--brand-primary)';
            e.target.style.boxShadow = '0 0 0 2px rgba(0, 102, 204, 0.1)';
          }
        }}
        onBlur={(e) => {
          // Don't reset border if field is invalid (browser validation)
          if (!e.target.validity.valid) {
            return;
          }
          e.target.style.borderColor = error ? 'var(--sap-error)' : 'var(--sap-border-color)';
          e.target.style.boxShadow = 'none';
        }}
        onInput={(e) => {
          // Clear browser validation message when user starts typing
          if (!e.target.validity.valid) {
            e.target.setCustomValidity('');
          }
        }}
      />
      {error && (
        <div 
          style={{
            marginTop: 'var(--sap-space-xs)',
            fontSize: 'var(--sap-font-caption)',
            color: 'var(--sap-error)'
          }}
        >
          {error}
        </div>
      )}
      {helperText && !error && (
        <div 
          style={{
            marginTop: 'var(--sap-space-xs)',
            fontSize: 'var(--sap-font-caption)',
            color: 'var(--auth-gray-600)'
          }}
        >
          {helperText}
        </div>
      )}
    </div>
  );
}