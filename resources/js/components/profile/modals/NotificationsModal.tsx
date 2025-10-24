import { useState } from 'react';
import { useForm } from '@inertiajs/react';
import {
  X,
  Bell,
  Check,
  Trash2,
  Search,
  Clock,
  AlertCircle,
  Info,
  CheckCircle,
  ExternalLink
} from 'lucide-react';
import { SAPButton } from '@/components/sap/SAPButton';
import { SAPInputField } from '@/components/sap/SAPFormField';
import NotificationDetailsModal from './NotificationDetailsModal';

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

interface NotificationsModalProps {
  isOpen: boolean;
  onClose: () => void;
  notifications?: Notification[];
  onRefresh?: () => void;
}

export default function NotificationsModal({ isOpen, onClose, notifications = [], onRefresh }: NotificationsModalProps) {
  const [filter, setFilter] = useState<'all' | 'unread' | 'read'>('all');
  const [searchTerm, setSearchTerm] = useState('');
  const [showSuccess, setShowSuccess] = useState(false);
  const [selectedNotification, setSelectedNotification] = useState<Notification | null>(null);
  const [showDetailsModal, setShowDetailsModal] = useState(false);

  const { post, processing } = useForm();

  const openDetailsModal = (notification: Notification) => {
    setSelectedNotification(notification);
    setShowDetailsModal(true);
  };

  const closeDetailsModal = () => {
    setShowDetailsModal(false);
    setSelectedNotification(null);
  };

  const markAsRead = (notificationId: string) => {
    post(`/notifications/${notificationId}/read`, {
      preserveScroll: true,
      preserveState: true,
      onSuccess: () => {
        setShowSuccess(true);
        setTimeout(() => setShowSuccess(false), 2000);
        onRefresh?.();
      }
    });
  };

  const markAllAsRead = () => {
    post('/notifications/mark-all-read', {
      preserveScroll: true,
      preserveState: true,
      onSuccess: () => {
        setShowSuccess(true);
        setTimeout(() => setShowSuccess(false), 2000);
        onRefresh?.();
      }
    });
  };

  const deleteNotification = (notificationId: string) => {
    post(`/notifications/${notificationId}/delete`, {
      preserveScroll: true,
      preserveState: true,
      onSuccess: () => {
        onRefresh?.();
      }
    });
  };

  const clearAllRead = () => {
    post('/notifications/clear-read', {
      preserveScroll: true,
      preserveState: true,
      onSuccess: () => {
        onRefresh?.();
      }
    });
  };

  const getNotificationIcon = (notification: Notification) => {
    const type = notification.data.type || 'info';
    switch (type) {
      case 'success':
        return <CheckCircle size={16} className="text-green-500" />;
      case 'warning':
        return <AlertCircle size={16} className="text-yellow-500" />;
      case 'error':
        return <AlertCircle size={16} className="text-red-500" />;
      default:
        return <Info size={16} className="text-blue-500" />;
    }
  };

  const formatTime = (dateString: string) => {
    const date = new Date(dateString);
    const now = new Date();
    const diffInHours = Math.floor((now.getTime() - date.getTime()) / (1000 * 60 * 60));

    if (diffInHours < 1) {
      return 'Just now';
    } else if (diffInHours < 24) {
      return `${diffInHours}h ago`;
    } else {
      const diffInDays = Math.floor(diffInHours / 24);
      return `${diffInDays}d ago`;
    }
  };

  // Use actual notifications or empty array (no mock data)
  const actualNotifications: Notification[] = notifications || [];

  const filteredNotifications = actualNotifications
    .filter(notification => {
      if (filter === 'unread') return !notification.read_at;
      if (filter === 'read') return notification.read_at;
      return true;
    })
    .filter(notification => {
      const title = notification.data.title || '';
      const message = notification.data.message || '';
      return title.toLowerCase().includes(searchTerm.toLowerCase()) ||
        message.toLowerCase().includes(searchTerm.toLowerCase());
    });

  const unreadCount = actualNotifications.filter(n => !n.read_at).length;

  if (!isOpen) return null;

  return (
    <div className="modal-overlay">
      <div className="modal-container notifications-modal">
        <div className="sap-form-container">
          <div className="sap-form-header">
            <h2 className="sap-form-title">
              <Bell size={20} />
              Notifications
              {unreadCount > 0 && (
                <span className="notification-badge">{unreadCount}</span>
              )}
            </h2>
            <button onClick={onClose} className="modal-close-btn">
              <X size={20} />
            </button>
          </div>

          <div className="sap-form-content" style={{ maxHeight: '60vh', overflowY: 'auto' }}>
            {/* Success Message */}
            {showSuccess && (
              <div className="sap-alert sap-alert-success">
                <div className="sap-alert-content">
                  <div className="sap-alert-icon">✓</div>
                  <div className="sap-alert-message">
                    Notifications updated successfully!
                  </div>
                </div>
              </div>
            )}

            {/* Search */}
            <div className="notification-search-container">
              <SAPInputField
                label=""
                name="search"
                type="text"
                value={searchTerm}
                onChange={(e) => setSearchTerm(e.target.value)}
                icon={<Search size={16} />}
                placeholder="Search notifications..."
              />
            </div>

            {/* Filter Tabs */}
            <div className="notification-filters">
              <button
                onClick={() => setFilter('all')}
                className={`filter-tab ${filter === 'all' ? 'active' : ''}`}
              >
                All ({actualNotifications.length})
              </button>
              <button
                onClick={() => setFilter('unread')}
                className={`filter-tab ${filter === 'unread' ? 'active' : ''}`}
              >
                Unread ({unreadCount})
              </button>
              <button
                onClick={() => setFilter('read')}
                className={`filter-tab ${filter === 'read' ? 'active' : ''}`}
              >
                Read ({actualNotifications.length - unreadCount})
              </button>
            </div>

            {/* Notifications List */}
            <div className="notifications-list-container">
              {filteredNotifications.length === 0 ? (
                <div className="empty-notifications">
                  <Bell size={48} />
                  <h3>No notifications</h3>
                  <p>
                    {searchTerm
                      ? `No notifications match "${searchTerm}"`
                      : filter === 'unread'
                        ? "You're all caught up!"
                        : "No notifications to show"
                    }
                  </p>
                </div>
              ) : (
                <div className="notifications-list">
                  {filteredNotifications.map((notification) => (
                    <div
                      key={notification.id}
                      className={`notification-item ${!notification.read_at ? 'unread' : ''}`}
                    >
                      <div className="notification-icon">
                        {getNotificationIcon(notification)}
                      </div>

                      <div className="notification-content">
                        <div className="notification-header">
                          <h4 className="notification-title">
                            {notification.data.title || 'Notification'}
                          </h4>
                          <div className="notification-time">
                            <Clock size={12} />
                            {formatTime(notification.created_at)}
                          </div>
                        </div>
                        <p className="notification-message">
                          {notification.data.message || 'No message content'}
                        </p>
                        <button
                          onClick={() => openDetailsModal(notification)}
                          className="notification-action"
                        >
                          <ExternalLink size={12} />
                          View Details
                        </button>
                      </div>

                      <div className="notification-controls">
                        {!notification.read_at && (
                          <SAPButton
                            variant="secondary"
                            size="sm"
                            onClick={() => markAsRead(notification.id)}
                            disabled={processing}
                            icon={<Check size={12} />}
                            title="Mark as read"
                          />
                        )}
                        <SAPButton
                          variant="secondary"
                          size="sm"
                          onClick={() => deleteNotification(notification.id)}
                          disabled={processing}
                          icon={<Trash2 size={12} />}
                          title="Delete notification"
                        />
                      </div>

                      {!notification.read_at && <div className="unread-indicator"></div>}
                    </div>
                  ))}
                </div>
              )}
            </div>
          </div>

          <div className="sap-form-actions">
            {unreadCount > 0 && (
              <SAPButton
                variant="primary"
                onClick={markAllAsRead}
                disabled={processing}
                loading={processing}
                icon={<Check size={16} />}
              >
                Mark All Read
              </SAPButton>
            )}
            <SAPButton
              variant="secondary"
              onClick={clearAllRead}
              disabled={processing}
              icon={<Trash2 size={16} />}
            >
              Clear Read
            </SAPButton>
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

      {/* Notification Details Modal */}
      <NotificationDetailsModal
        isOpen={showDetailsModal}
        onClose={closeDetailsModal}
        notification={selectedNotification}
        onRefresh={() => {
          onRefresh?.();
          closeDetailsModal();
        }}
      />
    </div>
  );
}