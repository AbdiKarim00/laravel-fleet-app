import React, { ReactNode, FormHTMLAttributes } from 'react';

interface SAPFormProps extends FormHTMLAttributes<HTMLFormElement> {
  title?: string;
  subtitle?: string;
  children: ReactNode;
  actions?: ReactNode;
  loading?: boolean;
  className?: string;
}

export function SAPForm({ 
  title, 
  subtitle, 
  children, 
  actions, 
  loading = false,
  className = '',
  ...props 
}: SAPFormProps) {
  return (
    <div className={`sap-form-container ${className}`}>
      {(title || subtitle) && (
        <div className="sap-form-header">
          {title && <h2 className="sap-form-title">{title}</h2>}
          {subtitle && <p className="sap-form-subtitle">{subtitle}</p>}
        </div>
      )}
      
      <form className={`sap-form ${loading ? 'loading' : ''}`} {...props}>
        <div className="sap-form-content">
          {children}
        </div>
        
        {actions && (
          <div className="sap-form-actions">
            {actions}
          </div>
        )}
      </form>
      
      {loading && (
        <div className="sap-form-loading-overlay">
          <div className="sap-form-loading-spinner">
            <div className="animate-spin rounded-full h-8 w-8 border-b-2 border-primary"></div>
            <span>Processing...</span>
          </div>
        </div>
      )}
    </div>
  );
}

export default SAPForm;