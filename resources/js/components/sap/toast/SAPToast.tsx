import React from 'react';
import { CheckCircle, XCircle, AlertTriangle, Info, X } from 'lucide-react';
import { useToastContext } from './ToastProvider';

export default function SAPToast() {
  const { toasts, removeToast } = useToastContext();

  if (!toasts.length) return null;

  const getToastStyles = (type: string) => {
    switch (type) {
      case 'success':
        return {
          container: 'sap-toast sap-toast-success',
          icon: <CheckCircle size={16} />,
          iconColor: 'text-green-600'
        };
      case 'error':
        return {
          container: 'sap-toast sap-toast-error',
          icon: <XCircle size={16} />,
          iconColor: 'text-red-600'
        };
      case 'warning':
        return {
          container: 'sap-toast sap-toast-warning',
          icon: <AlertTriangle size={16} />,
          iconColor: 'text-amber-600'
        };
      case 'info':
      default:
        return {
          container: 'sap-toast sap-toast-info',
          icon: <Info size={16} />,
          iconColor: 'text-blue-600'
        };
    }
  };

  return (
    <div className="sap-toast-container">
      {toasts.map(toast => {
        const styles = getToastStyles(toast.type);
        return (
          <div
            key={toast.id}
            className={styles.container}
            role="alert"
            aria-live="polite"
          >
            <div className="sap-toast-content">
              <div className={`sap-toast-icon ${styles.iconColor}`}>
                {styles.icon}
              </div>
              <div className="sap-toast-message">
                {toast.message}
              </div>
            </div>
            <button
              className="sap-toast-close"
              onClick={() => removeToast(toast.id)}
              aria-label="Close notification"
            >
              <X size={14} />
            </button>
          </div>
        );
      })}
    </div>
  );
}
