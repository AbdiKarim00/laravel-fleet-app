import React, { ReactNode, InputHTMLAttributes, SelectHTMLAttributes, TextareaHTMLAttributes } from 'react';
import { AlertCircle, Eye, EyeOff } from 'lucide-react';

interface BaseFieldProps {
  label: string;
  error?: string;
  required?: boolean;
  helpText?: string;
  className?: string;
}

interface SAPInputFieldProps extends BaseFieldProps, Omit<InputHTMLAttributes<HTMLInputElement>, 'className'> {
  type?: 'text' | 'email' | 'password' | 'number' | 'tel' | 'url' | 'search' | 'date' | 'time' | 'datetime-local';
  icon?: ReactNode;
  showPasswordToggle?: boolean;
}

interface SAPSelectFieldProps extends BaseFieldProps, Omit<SelectHTMLAttributes<HTMLSelectElement>, 'className'> {
  options: Array<{ value: string; label: string; disabled?: boolean }>;
  placeholder?: string;
}

interface SAPTextareaFieldProps extends BaseFieldProps, Omit<TextareaHTMLAttributes<HTMLTextAreaElement>, 'className'> {
  rows?: number;
}

export function SAPInputField({ 
  label, 
  error, 
  required, 
  helpText, 
  className = '',
  type = 'text',
  icon,
  showPasswordToggle = false,
  ...props 
}: SAPInputFieldProps) {
  const [showPassword, setShowPassword] = React.useState(false);
  const inputType = type === 'password' && showPassword ? 'text' : type;

  return (
    <div className={`sap-form-field ${error ? 'error' : ''} ${className}`}>
      <label className="sap-form-label">
        {label}
        {required && <span className="sap-form-required">*</span>}
      </label>
      
      <div className="sap-form-input-container">
        {icon && (
          <div className="sap-form-input-icon left">
            {icon}
          </div>
        )}
        
        <input
          type={inputType}
          className={`sap-form-input ${icon ? 'has-left-icon' : ''} ${showPasswordToggle ? 'has-right-icon' : ''}`}
          {...props}
          value={props.value ?? ''}
        />
        
        {showPasswordToggle && type === 'password' && (
          <button
            type="button"
            className="sap-form-input-icon right"
            onClick={() => setShowPassword(!showPassword)}
            aria-label={showPassword ? 'Hide password' : 'Show password'}
          >
            {showPassword ? <EyeOff size={16} /> : <Eye size={16} />}
          </button>
        )}
      </div>
      
      {error && (
        <div className="sap-form-error">
          <AlertCircle size={14} />
          <span>{error}</span>
        </div>
      )}
      
      {helpText && !error && (
        <div className="sap-form-help">
          {helpText}
        </div>
      )}
    </div>
  );
}

export function SAPSelectField({ 
  label, 
  error, 
  required, 
  helpText, 
  className = '',
  options,
  placeholder,
  ...props 
}: SAPSelectFieldProps) {
  return (
    <div className={`sap-form-field ${error ? 'error' : ''} ${className}`}>
      <label className="sap-form-label">
        {label}
        {required && <span className="sap-form-required">*</span>}
      </label>
      
      <select className="sap-form-select" {...props} value={props.value ?? ''}>
        {placeholder && (
          <option value="" disabled>
            {placeholder}
          </option>
        )}
        {options.map((option) => (
          <option 
            key={option.value} 
            value={option.value}
            disabled={option.disabled}
          >
            {option.label}
          </option>
        ))}
      </select>
      
      {error && (
        <div className="sap-form-error">
          <AlertCircle size={14} />
          <span>{error}</span>
        </div>
      )}
      
      {helpText && !error && (
        <div className="sap-form-help">
          {helpText}
        </div>
      )}
    </div>
  );
}

export function SAPTextareaField({ 
  label, 
  error, 
  required, 
  helpText, 
  className = '',
  rows = 4,
  ...props 
}: SAPTextareaFieldProps) {
  return (
    <div className={`sap-form-field ${error ? 'error' : ''} ${className}`}>
      <label className="sap-form-label">
        {label}
        {required && <span className="sap-form-required">*</span>}
      </label>
      
      <textarea 
        className="sap-form-textarea"
        rows={rows}
        {...props}
        value={props.value ?? ''}
      />
      
      {error && (
        <div className="sap-form-error">
          <AlertCircle size={14} />
          <span>{error}</span>
        </div>
      )}
      
      {helpText && !error && (
        <div className="sap-form-help">
          {helpText}
        </div>
      )}
    </div>
  );
}

export default { SAPInputField, SAPSelectField, SAPTextareaField };