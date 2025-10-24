import React, { ReactNode, useState } from 'react';
import { CheckCircle, AlertTriangle, XCircle, Info, X } from 'lucide-react';
import { AlertProps } from './types';

interface SAPAlertProps extends AlertProps {
  children: ReactNode;
  onClose?: () => void;
  icon?: ReactNode;
  actions?: ReactNode;
}

const defaultIcons = {
  success: <CheckCircle size={20} />,
  warning: <AlertTriangle size={20} />,
  error: <XCircle size={20} />,
  info: <Info size={20} />
};

export function SAPAlert({
  variant = 'info',
  title,
  children,
  dismissible = false,
  onDismiss,
  icon,
  actions,
  className = ''
}: SAPAlertProps) {
  const [isVisible, setIsVisible] = useState(true);

  const handleDismiss = () => {
    setIsVisible(false);
    onDismiss?.();
  };

  if (!isVisible) return null;

  const alertIcon = icon !== undefined ? icon : defaultIcons[variant];

  return (
    <div className={`sap-alert sap-alert-${variant} ${className}`}>
      <div className="sap-alert-content">
        {alertIcon && (
          <div className="sap-alert-icon">
            {alertIcon}
          </div>
        )}
        
        <div className="sap-alert-body">
          {title && (
            <div className="sap-alert-title">
              {title}
            </div>
          )}
          <div className="sap-alert-message">
            {children}
          </div>
        </div>

        {actions && (
          <div className="sap-alert-actions">
            {actions}
          </div>
        )}

        {dismissible && (
          <button
            className="sap-alert-dismiss"
            onClick={handleDismiss}
            aria-label="Dismiss alert"
          >
            <X size={16} />
          </button>
        )}
      </div>
    </div>
  );
}

export default SAPAlert;