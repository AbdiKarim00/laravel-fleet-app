import React from 'react';
import { useForm } from '@inertiajs/react';
import {
  X,
  Clock,
  AlertCircle,
  Info,
  CheckCircle,
  ExternalLink,
  Check,
  Trash2,
  Calendar,
  User,
  Car,
  Shield,
  Bell
} from 'lucide-react';
import { SAPButton } from '@/components/sap/SAPButton';

interface Notification {
  id: string;
  type: string;
  data: {
    title?: string;
    message?: string;
    type?: 'info' | 'success' | 'warning' | 'error';
    action_url?: string;
    [key: string]: any;
  };
  read_at: string | null;
  created_at: string;
}

interface NotificationDetailsModalProps {
  isOpen: boolean;
  onClose: () => void;
  notification: Notification | null;
  onRefresh?: () => void;
}

export default function NotificationDetailsModal({ 
  isOpen, 
  onClose, 
  notification,
  onRefresh 
}: NotificationDetailsModalProps) {
  const { post, processing } = useForm();

  if (!isOpen || !notification) return null;

  const markAsRead = () => {
    if (notification.read_at) return; // Already read
    
    post(`/notifications/${notification.id}/read`, {
      preserveScroll: true,
      preserveState: true,
      onSuccess: () => {
        onRefresh?.();
      }
    });
  };

  const deleteNotification = () => {
    post(`/notifications/${notification.id}/delete`, {
      preserveScroll: true,
      preserveState: true,
      onSuccess: () => {
        onRefresh?.();
        onClose();
      }
    });
  };

  const getNotificationIcon = () => {
    const type = notification.data.type || 'info';
    const iconSize = 24;
    
    switch (type) {
      case 'success':
        return <CheckCircle size={iconSize} className="text-green-500" />;
      case 'warning':
        return <AlertCircle size={iconSize} className="text-yellow-500" />;
      case 'error':
        return <AlertCircle size={iconSize} className="text-red-500" />;
      default:
        return <Info size={iconSize} className="text-blue-500" />;
    }
  };

  const getTypeIcon = () => {
    const notificationType = notification.type.toLowerCase();
    const iconSize = 20;
    
    if (notificationType.includes('vehicle') || notificationType.includes('maintenance')) {
      return <Car size={iconSize} className="text-gray-500" />;
    }
    if (notificationType.includes('license') || notificationType.includes('security')) {
      return <Shield size={iconSize} className="text-gray-500" />;
    }
    if (notificationType.includes('user') || notificationType.includes('profile')) {
      return <User size={iconSize} className="text-gray-500" />;
    }
    return <Bell size={iconSize} className="text-gray-500" />;
  };

  const formatDateTime = (dateString: string) => {
    const date = new Date(dateString);
    return date.toLocaleString('en-US', {
      year: 'numeric',
      month: 'long',
      day: 'numeric',
      hour: '2-digit',
      minute: '2-digit'
    });
  };

  const renderNotificationContent = () => {
    const data = notification.data;
    
    return (
      <div className="notification-details-content">
        {/* Main Message */}
        <div className="notification-message">
          <p>{data.message || 'No message content available'}</p>
        </div>

        {/* Additional Details */}
        {Object.keys(data).length > 3 && (
          <div className="notification-additional-details">
            <h4>Additional Information</h4>
            <div className="details-grid">
              {Object.entries(data).map(([key, value]) => {
                // Skip common fields already displayed
                if (['title', 'message', 'type', 'action_url'].includes(key)) return null;
                
                return (
                  <div key={key} className="detail-item">
                    <span className="detail-label">
                      {key.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase())}:
                    </span>
                    <span className="detail-value">
                      {typeof value === 'string' ? value : JSON.stringify(value)}
                    </span>
                  </div>
                );
              })}
            </div>
          </div>
        )}
      </div>
    );
  };

  return (
    <div className="modal-overlay">
      <div className="modal-container notification-details-modal">
        <div className="sap-form-container">
          <div className="sap-form-header">
            <div className="notification-details-header">
              <div className="notification-header-icon">
                {getNotificationIcon()}
              </div>
              <div className="notification-header-content">
                <h2 className="sap-form-title">
                  {notification.data.title || 'Notification Details'}
                </h2>
                <div className="notification-meta">
                  <div className="notification-type">
                    {getTypeIcon()}
                    <span>{notification.type.replace(/([A-Z])/g, ' $1').trim()}</span>
                  </div>
                  <div className="notification-timestamp">
                    <Clock size={16} />
                    <span>{formatDateTime(notification.created_at)}</span>
                  </div>
                </div>
              </div>
            </div>
            <button onClick={onClose} className="modal-close-btn">
              <X size={20} />
            </button>
          </div>

          <div className="sap-form-content">
            {/* Read Status */}
            {!notification.read_at && (
              <div className="notification-status-banner">
                <div className="unread-indicator-large"></div>
                <span>This notification is unread</span>
              </div>
            )}

            {/* Notification Content */}
            {renderNotificationContent()}
          </div>

          <div className="sap-form-actions">
            {/* Action URL Button */}
            {notification.data.action_url && (
              <SAPButton
                variant="primary"
                onClick={() => {
                  try {
                    const url = notification.data.action_url;
                    if (url && typeof url === 'string') {
                      // Check if it's a relative URL or absolute URL
                      if (url.startsWith('/')) {
                        window.location.href = url;
                      } else if (url.startsWith('http')) {
                        window.open(url, '_blank', 'noopener,noreferrer');
                      } else {
                        // Assume it's a relative path and prepend with base URL
                        window.location.href = `/${url}`;
                      }
                    }
                  } catch (error) {
                    console.error('Error navigating to action URL:', error);
                  }
                }}
                icon={<ExternalLink size={16} />}
              >
                View Details
              </SAPButton>
            )}

            {/* Mark as Read */}
            {!notification.read_at && (
              <SAPButton
                variant="secondary"
                onClick={markAsRead}
                disabled={processing}
                icon={<Check size={16} />}
              >
                Mark as Read
              </SAPButton>
            )}

            {/* Delete */}
            <SAPButton
              variant="secondary"
              onClick={deleteNotification}
              disabled={processing}
              icon={<Trash2 size={16} />}
            >
              Delete
            </SAPButton>

            {/* Close */}
            <SAPButton
              variant="secondary"
              onClick={onClose}
              disabled={processing}
            >
              Close
            </SAPButton>
          </div>
        </div>
      </div>
    </div>
  );
}