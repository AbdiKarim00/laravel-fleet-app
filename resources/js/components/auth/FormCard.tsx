import React from 'react';

interface FormCardProps {
  children: React.ReactNode;
  title?: string;
  subtitle?: string;
  className?: string;
  isLoading?: boolean;
}

export const FormCard: React.FC<FormCardProps> = ({
  children,
  title = 'Sign In',
  subtitle = 'Enter your credentials to access the fleet management system',
  className = '',
  isLoading = false,
}) => {
  return (
    <div 
      className={`form-card fade-in-up ${className} ${isLoading ? 'form-card--loading' : ''}`}
      role="region"
      aria-label="Login form"
    >
      <div className="form-header">
        <h2 className="form-title" id="form-title">
          {title}
        </h2>
        {subtitle && (
          <p className="form-subtitle" id="form-subtitle">
            {subtitle}
          </p>
        )}
      </div>
      <div className="form-content">
        {children}
      </div>
    </div>
  );
};