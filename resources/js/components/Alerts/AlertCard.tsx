import React from 'react';
import { format } from 'date-fns';
import { 
  AlertTriangle, 
  Clock, 
  Wrench, 
  FileText, 
  Car, 
  User, 
  X, 
  Eye,
  CheckCircle 
} from 'lucide-react';

interface Alert {
  id: string;
  type: 'maintenance_due' | 'license_expiring' | 'booking_overdue' | 'vehicle_unavailable' | 'system_notification';
  severity: 'low' | 'medium' | 'high' | 'critical';
  title: string;
  message: string;
  actionRequired: boolean;
  dueDate?: string;
  relatedEntity?: {
    type: 'vehicle' | 'driver' | 'booking' | 'pool';
    id: string;
    name: string;
  };
  isRead: boolean;
  createdAt: string;
}

interface AlertCardProps {
  alert: Alert;
  onView?: (alert: Alert) => void;
  onMarkAsRead?: (alertId: string) => void;
  onDismiss?: (alertId: string) => void;
  compact?: boolean;
}

const AlertCard: React.FC<AlertCardProps> = ({
  alert,
  onView,
  onMarkAsRead,
  onDismiss,
  compact = false
}) => {
  const getAlertIcon = (type: string) => {
    switch (type) {
      case 'maintenance_due':
        return <Wrench size={16} />;
      case 'license_expiring':
        return <FileText size={16} />;
      case 'booking_overdue':
        return <Clock size={16} />;
      case 'vehicle_unavailable':
        return <Car size={16} />;
      case 'system_notification':
        return <AlertTriangle size={16} />;
      default:
        return <AlertTriangle size={16} />;
    }
  };

  const getSeverityColor = (severity: string) => {
    switch (severity) {
      case 'critical':
        return 'var(--sap-status-error)';
      case 'high':
        return 'var(--sap-status-warning)';
      case 'medium':
        return 'var(--sap-status-information)';
      case 'low':
        return 'var(--sap-status-neutral)';
      default:
        return 'var(--sap-status-information)';
    }
  };

  const getSeverityBackground = (severity: string) => {
    switch (severity) {
      case 'critical':
        return 'var(--sap-status-error-background)';
      case 'high':
        return 'var(--sap-status-warning-background)';
      case 'medium':
        return 'var(--sap-status-information-background)';
      case 'low':
        return 'var(--sap-status-neutral-background)';
      default:
        return 'var(--sap-status-information-background)';
    }
  };

  const formatTimeAgo = (dateString: string) => {
    const date = new Date(dateString);
    const now = new Date();
    const diffInMinutes = Math.floor((now.getTime() - date.getTime()) / (1000 * 60));
    
    if (diffInMinutes < 1) return 'Just now';
    if (diffInMinutes < 60) return `${diffInMinutes}m ago`;
    if (diffInMinutes < 1440) return `${Math.floor(diffInMinutes / 60)}h ago`;
    return `${Math.floor(diffInMinutes / 1440)}d ago`;
  };

  const severityColor = getSeverityColor(alert.severity);
  const severityBackground = getSeverityBackground(alert.severity);

  return (
    <div
      style={{
        backgroundColor: alert.isRead ? 'var(--sap-background-color)' : severityBackground,
        border: `1px solid ${severityColor}`,
        borderLeft: `4px solid ${severityColor}`,
        borderRadius: 'var(--sap-border-radius)',
        padding: compact ? 'var(--sap-space-sm)' : 'var(--sap-space-md)',
        marginBottom: 'var(--sap-space-sm)',
        transition: 'all 0.2s ease',
        cursor: onView ? 'pointer' : 'default',
        opacity: alert.isRead ? 0.8 : 1
      }}
      onClick={() => onView?.(alert)}
      onMouseEnter={(e) => {
        if (onView) {
          e.currentTarget.style.transform = 'translateX(2px)';
          e.currentTarget.style.boxShadow = 'var(--sap-shadow-level-2)';
        }
      }}
      onMouseLeave={(e) => {
        if (onView) {
          e.currentTarget.style.transform = 'translateX(0)';
          e.currentTarget.style.boxShadow = 'none';
        }
      }}
    >
      {/* Header */}
      <div style={{
        display: 'flex',
        justifyContent: 'space-between',
        alignItems: 'flex-start',
        marginBottom: compact ? 'var(--sap-space-xs)' : 'var(--sap-space-sm)'
      }}>
        <div style={{
          display: 'flex',
          alignItems: 'center',
          gap: 'var(--sap-space-xs)',
          flex: 1
        }}>
          <div style={{ color: severityColor }}>
            {getAlertIcon(alert.type)}
          </div>
          <h4 style={{
            margin: 0,
            fontSize: compact ? 'var(--sap-font-size-small)' : 'var(--sap-font-size-medium)',
            fontWeight: 'var(--sap-font-weight-semibold)',
            color: 'var(--sap-text-color)',
            flex: 1
          }}>
            {alert.title}
          </h4>
          <div style={{
            fontSize: 'var(--sap-font-size-small)',
            textTransform: 'uppercase',
            fontWeight: 'var(--sap-font-weight-medium)',
            padding: '2px 6px',
            backgroundColor: severityColor,
            color: 'white',
            borderRadius: '10px'
          }}>
            {alert.severity}
          </div>
        </div>

        {/* Actions */}
        <div style={{
          display: 'flex',
          gap: 'var(--sap-space-xs)',
          marginLeft: 'var(--sap-space-sm)'
        }}>
          {!alert.isRead && onMarkAsRead && (
            <button
              onClick={(e) => {
                e.stopPropagation();
                onMarkAsRead(alert.id);
              }}
              style={{
                background: 'none',
                border: 'none',
                cursor: 'pointer',
                padding: '2px',
                borderRadius: 'var(--sap-border-radius)',
                color: 'var(--sap-status-success)',
                display: 'flex',
                alignItems: 'center',
                justifyContent: 'center'
              }}
              title="Mark as read"
            >
              <CheckCircle size={14} />
            </button>
          )}
          
          {onView && (
            <button
              onClick={(e) => {
                e.stopPropagation();
                onView(alert);
              }}
              style={{
                background: 'none',
                border: 'none',
                cursor: 'pointer',
                padding: '2px',
                borderRadius: 'var(--sap-border-radius)',
                color: 'var(--sap-icon-color)',
                display: 'flex',
                alignItems: 'center',
                justifyContent: 'center'
              }}
              title="View details"
            >
              <Eye size={14} />
            </button>
          )}

          {onDismiss && (
            <button
              onClick={(e) => {
                e.stopPropagation();
                onDismiss(alert.id);
              }}
              style={{
                background: 'none',
                border: 'none',
                cursor: 'pointer',
                padding: '2px',
                borderRadius: 'var(--sap-border-radius)',
                color: 'var(--sap-text-color-secondary)',
                display: 'flex',
                alignItems: 'center',
                justifyContent: 'center'
              }}
              title="Dismiss"
            >
              <X size={14} />
            </button>
          )}
        </div>
      </div>

      {/* Message */}
      {!compact && (
        <p style={{
          margin: '0 0 var(--sap-space-sm)',
          fontSize: 'var(--sap-font-size-small)',
          color: 'var(--sap-text-color)',
          lineHeight: 1.4
        }}>
          {alert.message}
        </p>
      )}

      {/* Footer */}
      <div style={{
        display: 'flex',
        justifyContent: 'space-between',
        alignItems: 'center',
        fontSize: 'var(--sap-font-size-small)',
        color: 'var(--sap-text-color-secondary)'
      }}>
        <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
          {alert.relatedEntity && (
            <span>
              {alert.relatedEntity.type}: {alert.relatedEntity.name}
            </span>
          )}
          {alert.dueDate && (
            <span style={{ 
              color: severityColor,
              fontWeight: 'var(--sap-font-weight-medium)'
            }}>
              Due: {format(new Date(alert.dueDate), 'MMM dd, HH:mm')}
            </span>
          )}
        </div>
        
        <span>{formatTimeAgo(alert.createdAt)}</span>
      </div>

      {/* Action Required Indicator */}
      {alert.actionRequired && (
        <div style={{
          marginTop: 'var(--sap-space-sm)',
          padding: 'var(--sap-space-xs) var(--sap-space-sm)',
          backgroundColor: 'var(--sap-status-warning-background)',
          border: '1px solid var(--sap-status-warning)',
          borderRadius: 'var(--sap-border-radius)',
          fontSize: 'var(--sap-font-size-small)',
          color: 'var(--sap-status-warning)',
          fontWeight: 'var(--sap-font-weight-medium)',
          display: 'flex',
          alignItems: 'center',
          gap: 'var(--sap-space-xs)'
        }}>
          <AlertTriangle size={12} />
          Action Required
        </div>
      )}
    </div>
  );
};

export default AlertCard;